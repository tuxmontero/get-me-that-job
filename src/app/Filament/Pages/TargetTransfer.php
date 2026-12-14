<?php

namespace App\Filament\Pages;

use App\Models\Target;
use App\Models\User;
use App\Services\Portability\First90Exporter;
use App\Services\Portability\TargetExporter;
use App\Services\Portability\TargetImporter;
use App\Support\WorkContext;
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

class TargetTransfer extends Page
{
    use WithFileUploads;

    protected static ?string $slug = 'portability';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 31;

    protected string $view = 'filament.pages.target-transfer';

    public ?int $targetId = null;

    public mixed $upload = null;

    public function mount(): void
    {
        $requested = request()->query('target');
        $user = Auth::user();

        if (is_numeric($requested) && $user instanceof User) {
            $this->targetId = $user->targets()->whereKey((int) $requested)->value('id');
        }

        $this->targetId ??= app(WorkContext::class)->target()?->id;
    }

    public function getTitle(): string|Htmlable
    {
        return __('portability.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('portability.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('portability.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('portability.navigation');
    }

    /** @return array<int, string> */
    public function targets(): array
    {
        $user = Auth::user();

        return $user instanceof User
            ? Target::query()->where('user_id', $user->id)->orderBy('company_name')->get()->mapWithKeys(fn (Target $target): array => [$target->id => $target->company_name.' · '.$target->role_title])->all()
            : [];
    }

    public function exportTarget(): ?StreamedResponse
    {
        $target = $this->selectedTarget();

        if ($target === null) {
            Notification::make()->title(__('portability.errors.no_target'))->warning()->send();

            return null;
        }

        $json = json_encode(app(TargetExporter::class)->export($target), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return response()->streamDownload(
            fn () => print $json,
            Str::slug($target->company_name.'-target').'.json',
            ['Content-Type' => 'application/json; charset=UTF-8'],
        );
    }

    public function exportFirst90(): ?StreamedResponse
    {
        $target = $this->selectedTarget();

        if ($target === null) {
            Notification::make()->title(__('portability.errors.no_target'))->warning()->send();

            return null;
        }

        $json = json_encode(app(First90Exporter::class)->export($target), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return response()->streamDownload(
            fn () => print $json,
            Str::slug($target->company_name.'-first90').'.json',
            ['Content-Type' => 'application/json; charset=UTF-8'],
        );
    }

    public function importTarget(): void
    {
        $user = Auth::user();

        $this->validate(['upload' => ['required', 'file', 'max:10240']]);

        if (! $user instanceof User || $this->upload === null) {
            return;
        }

        try {
            $contents = (string) file_get_contents($this->upload->getRealPath());
            $payload = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);

            if (! is_array($payload)) {
                throw new \InvalidArgumentException('The JSON root must be an object.');
            }

            $target = app(TargetImporter::class)->import($payload, $user);
        } catch (Throwable $exception) {
            Notification::make()->title(__('portability.errors.import'))->body($exception->getMessage())->danger()->send();

            return;
        }

        $this->upload = null;
        $this->targetId = $target->id;
        Notification::make()->title(__('portability.notifications.imported', ['company' => $target->company_name]))->success()->send();
    }

    protected function selectedTarget(): ?Target
    {
        $user = Auth::user();

        return $this->targetId !== null && $user instanceof User
            ? Target::query()->where('user_id', $user->id)->find($this->targetId)
            : null;
    }
}
