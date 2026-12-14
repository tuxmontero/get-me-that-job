<?php

namespace App\Filament\Pages;

use App\Models\Target;
use App\Models\User;
use App\Services\Materials\PdfExporter;
use App\Services\Reports\ReportGenerator;
use App\Support\WorkContext;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Reports extends Page
{
    protected static ?string $slug = 'reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 30;

    protected string $view = 'filament.pages.reports';

    public ?int $targetId = null;

    public string $type = 'company';

    public string $locale = 'es';

    public ?string $reportTitle = null;

    public ?string $previewContent = null;

    public function mount(): void
    {
        $target = app(WorkContext::class)->target();

        if ($target !== null) {
            $this->targetId = $target->id;
            $this->locale = in_array($target->process_language, ['es', 'en'], true) ? $target->process_language : app()->getLocale();
        }
    }

    public function getTitle(): string|Htmlable
    {
        return __('reports.page.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('reports.page.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('reports.page.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('reports.page.navigation');
    }

    /** @return array<int, string> */
    public function targets(): array
    {
        $user = Auth::user();

        return $user instanceof User
            ? Target::query()->where('user_id', $user->id)->orderBy('company_name')->get()->mapWithKeys(fn (Target $target): array => [$target->id => $target->company_name.' · '.$target->role_title])->all()
            : [];
    }

    /** @return array<string, string> */
    public function types(): array
    {
        $types = [];
        foreach (ReportGenerator::TYPES as $type) {
            $types[$type] = __('reports.titles.'.$type);
        }

        return $types;
    }

    public function generate(): void
    {
        $target = $this->selectedTarget();

        if ($target === null) {
            Notification::make()->title(__('reports.errors.no_target'))->warning()->send();

            return;
        }

        $report = app(ReportGenerator::class)->generate($target, $this->type, $this->locale);
        $this->reportTitle = $report['title'];
        $this->previewContent = $report['markdown'];
        Notification::make()->title(__('reports.notifications.generated'))->success()->send();
    }

    public function download(): ?StreamedResponse
    {
        if ($this->previewContent === null) {
            return null;
        }

        return response()->streamDownload(
            fn () => print $this->previewContent,
            Str::slug((string) $this->reportTitle).'.md',
            ['Content-Type' => 'text/markdown; charset=UTF-8'],
        );
    }

    public function downloadPdf(): ?StreamedResponse
    {
        if ($this->previewContent === null) {
            return null;
        }

        $pdf = app(PdfExporter::class)->render($this->previewContent, (string) $this->reportTitle);

        return response()->streamDownload(
            fn () => print $pdf,
            Str::slug((string) $this->reportTitle).'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    protected function selectedTarget(): ?Target
    {
        $user = Auth::user();

        return $this->targetId !== null && $user instanceof User
            ? Target::query()->where('user_id', $user->id)->find($this->targetId)
            : null;
    }
}
