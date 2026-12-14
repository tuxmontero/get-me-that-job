<?php

namespace App\Filament\Pages;

use App\Models\Deck;
use App\Models\User;
use App\Services\Questions\AnkiPackageImporter;
use App\Services\Questions\FlashcardExporter;
use App\Services\Questions\FlashcardImportService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CardTools extends Page
{
    use WithFileUploads;

    protected static ?string $slug = 'card-tools';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 26;

    protected string $view = 'filament.pages.card-tools';

    public ?int $deckId = null;

    public mixed $upload = null;

    public string $format = 'tsv';

    public string $paste = '';

    public string $sourceName = 'Card import';

    public string $license = 'unknown';

    public bool $redistributable = false;

    /** @var array{front: int, back: int, tags: int} */
    public array $mapping = ['front' => 0, 'back' => 1, 'tags' => 2];

    /** @var array{headers: array<int, string>, rows: array<int, array<string, mixed>>, errors: array<int, string>}|null */
    public ?array $preview = null;

    public function getTitle(): string|Htmlable
    {
        return __('cards.tools.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('cards.tools.heading');
    }

    public static function getNavigationLabel(): string
    {
        return __('cards.tools.navigation');
    }

    /** @return array<int, string> */
    public function decks(): array
    {
        $user = Auth::user();

        return $user instanceof User
            ? Deck::query()->where('user_id', $user->id)->orderBy('name')->pluck('name', 'id')->all()
            : [];
    }

    public function previewImport(): void
    {
        $content = $this->importContent();
        $format = $this->effectiveFormat($content);

        if ($content === '') {
            Notification::make()->title(__('cards.tools.no_content'))->warning()->send();

            return;
        }

        try {
            $this->preview = app(FlashcardImportService::class)->preview($content, $format, $this->mapping);
        } catch (Throwable $exception) {
            Notification::make()->title(__('cards.tools.import_failed'))->body($exception->getMessage())->danger()->send();
        }
    }

    public function confirmImport(): void
    {
        $deck = $this->selectedDeck();

        if ($deck === null) {
            Notification::make()->title(__('cards.tools.choose_deck'))->warning()->send();

            return;
        }

        $content = $this->importContent();
        $format = $this->effectiveFormat($content);

        try {
            $created = app(FlashcardImportService::class)->import($content, $format, $deck, $this->mapping);
        } catch (Throwable $exception) {
            Notification::make()->title(__('cards.tools.import_failed'))->body($exception->getMessage())->danger()->send();

            return;
        }

        $this->preview = null;
        $this->paste = '';
        $this->upload = null;
        Notification::make()->title(__('cards.tools.imported', ['count' => $created]))->success()->send();
    }

    public function importAnki(): void
    {
        $this->validate(['upload' => ['required', 'file', 'max:51200']]);

        $path = $this->upload?->getRealPath();

        if (! is_string($path)) {
            return;
        }

        try {
            $created = app(AnkiPackageImporter::class)->import($path, $this->user());
        } catch (Throwable $exception) {
            Notification::make()->title(__('cards.tools.import_failed'))->body($exception->getMessage())->danger()->send();

            return;
        }

        $this->upload = null;
        Notification::make()->title(__('cards.tools.imported', ['count' => $created]))->success()->send();
    }

    public function export(): ?StreamedResponse
    {
        $deck = $this->selectedDeck();

        if ($deck === null) {
            Notification::make()->title(__('cards.tools.choose_deck'))->warning()->send();

            return null;
        }

        $tsv = app(FlashcardExporter::class)->toTsv($deck);

        return response()->streamDownload(
            fn () => print $tsv,
            (Str::slug($deck->name) !== '' ? Str::slug($deck->name) : 'deck').'.tsv',
            ['Content-Type' => 'text/tab-separated-values; charset=UTF-8'],
        );
    }

    protected function selectedDeck(): ?Deck
    {
        $user = Auth::user();

        return $this->deckId !== null && $user instanceof User
            ? Deck::query()->where('user_id', $user->id)->find($this->deckId)
            : null;
    }

    protected function user(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    protected function importContent(): string
    {
        if ($this->upload !== null) {
            return (string) file_get_contents($this->upload->getRealPath());
        }

        return trim($this->paste);
    }

    protected function effectiveFormat(string $content): string
    {
        if ($this->format !== 'auto') {
            return $this->format;
        }

        $trim = ltrim($content);

        return match (true) {
            str_starts_with($trim, '{'), str_starts_with($trim, '[') => 'json',
            str_starts_with($trim, 'flashcards:') => 'yaml',
            default => 'tsv',
        };
    }
}
