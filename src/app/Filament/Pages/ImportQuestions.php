<?php

namespace App\Filament\Pages;

use App\Services\Questions\QuestionImportPreview;
use App\Services\Questions\QuestionImportService;
use App\Services\Questions\SafeUrl;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * @property Schema $form
 */
class ImportQuestions extends Page
{
    protected static ?string $slug = 'questions/import';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected string $view = 'filament.pages.import-questions';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<int, array<string, mixed>> */
    public array $previewItems = [];

    public string $previewFormat = '';

    /** @var array<int, string> */
    public array $previewDuplicates = [];

    public ?string $loadedContent = null;

    public function getTitle(): string|Htmlable
    {
        return __('bank.import.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('bank.import.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('bank.import.subheading');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('url')
                    ->label(__('bank.import.fields.url'))
                    ->url()
                    ->helperText(__('bank.import.helpers.url')),
                FileUpload::make('file')
                    ->label(__('bank.import.fields.file'))
                    ->disk('local')
                    ->directory('imports')
                    ->acceptedFileTypes(['text/plain', 'text/markdown', 'application/json', 'application/x-yaml', 'text/csv'])
                    ->maxSize(5120)
                    ->helperText(__('bank.import.helpers.file')),
                Select::make('format')
                    ->label(__('bank.import.fields.format'))
                    ->options(['auto' => 'auto', 'yaml' => 'YAML', 'json' => 'JSON', 'csv' => 'CSV', 'tsv' => 'TSV', 'markdown' => 'Markdown'])
                    ->default('auto'),
                TextInput::make('license')
                    ->label(__('bank.import.fields.license'))
                    ->default('personal-use')
                    ->required(),
            ])
            ->statePath('data');
    }

    public function preview(QuestionImportService $importer, SafeUrl $safeUrl): void
    {
        $data = $this->form->getState();
        $content = null;
        $url = trim((string) ($data['url'] ?? ''));

        if ($url !== '') {
            try {
                $content = $safeUrl->fetch($url);
            } catch (\Throwable $exception) {
                Notification::make()->title(__('bank.import.errors.fetch'))->body($exception->getMessage())->danger()->send();

                return;
            }
        } elseif (is_string($data['file'] ?? null) && $data['file'] !== '') {
            $content = Storage::disk('local')->get($data['file']);
        }

        if (! is_string($content) || trim($content) === '') {
            Notification::make()->title(__('bank.import.errors.content'))->danger()->send();

            return;
        }

        try {
            $preview = $importer->preview($content, (string) ($data['format'] ?? 'auto'));
        } catch (\Throwable $exception) {
            Notification::make()->title(__('bank.import.errors.parse'))->body($exception->getMessage())->danger()->send();

            return;
        }

        $this->loadedContent = $content;
        $this->previewItems = $preview->items;
        $this->previewFormat = $preview->format;
        $this->previewDuplicates = $preview->duplicates;

        Notification::make()->title(__('bank.import.notifications.previewed', ['count' => $preview->count()]))->success()->send();
    }

    public function import(QuestionImportService $importer): void
    {
        if ($this->previewItems === []) {
            Notification::make()->title(__('bank.import.errors.no_preview'))->warning()->send();

            return;
        }

        $data = $this->form->getState();
        $preview = new QuestionImportPreview($this->previewFormat, $this->previewItems, [], $this->previewDuplicates);

        $created = $importer->import(
            $preview,
            (string) (parse_url((string) ($data['url'] ?? ''), PHP_URL_HOST) ?: 'Importación de '.data_get(Auth::user(), 'name', 'usuario')),
            filled($data['url'] ?? null) ? (string) $data['url'] : null,
            (string) ($data['license'] ?? 'personal-use'),
            false,
        );

        Notification::make()->title(__('bank.import.notifications.imported', ['count' => $created]))->success()->send();

        $this->previewItems = [];
        $this->loadedContent = null;
    }
}
