<?php

namespace App\Filament\Pages;

use App\Enums\MaterialType;
use App\Models\ApplicationMaterial;
use App\Models\Target;
use App\Models\User;
use App\Services\Materials\MaterialsWriter;
use App\Services\Materials\PdfExporter;
use App\Support\WorkContext;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Materials extends Page
{
    protected static ?string $slug = 'materials';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 26;

    protected string $view = 'filament.pages.materials';

    public ?int $targetId = null;

    public string $type = 'cv';

    public string $locale = 'es';

    public ?int $materialId = null;

    public ?string $previewContent = null;

    /** @var array<string, mixed>|null */
    public ?array $coverage = null;

    /** @var array{added: array<int, string>, removed: array<int, string>}|null */
    public ?array $diff = null;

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
        return __('materials.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('materials.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('materials.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('materials.navigation');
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
        return collect(MaterialType::cases())->mapWithKeys(fn (MaterialType $type): array => [$type->value => $type->getLabel()])->all();
    }

    public function generate(): void
    {
        $target = $this->selectedTarget();

        if ($target === null) {
            Notification::make()->title(__('materials.errors.no_target'))->warning()->send();

            return;
        }

        $type = MaterialType::tryFrom($this->type);

        if ($type === null) {
            return;
        }

        $material = app(MaterialsWriter::class)->generate($target, $type, $this->locale);

        $this->materialId = $material->id;
        $this->previewContent = (string) $material->content;
        $this->coverage = is_array($material->keyword_coverage) ? $material->keyword_coverage : null;
        $this->diff = $type === MaterialType::Cv
            ? app(MaterialsWriter::class)->diffAgainstBase($target, (string) $material->content, $this->locale)
            : null;

        Notification::make()->title(__('materials.notifications.generated', ['version' => $material->version]))->success()->send();
    }

    public function show(int $id): void
    {
        $material = $this->materialQuery()->find($id);

        if ($material === null) {
            return;
        }

        $this->materialId = $material->id;
        $this->type = $material->type->value;
        $this->locale = $material->language;
        $this->previewContent = (string) $material->content;
        $this->coverage = is_array($material->keyword_coverage) ? $material->keyword_coverage : null;
        $this->diff = null;
    }

    /** @return Collection<int, ApplicationMaterial> */
    public function history(): Collection
    {
        return $this->materialQuery()->latest('id')->limit(20)->get();
    }

    public function download(): ?StreamedResponse
    {
        $material = $this->materialId !== null ? $this->materialQuery()->find($this->materialId) : null;

        if ($material === null) {
            return null;
        }

        return response()->streamDownload(
            fn () => print $material->content,
            Str::slug($material->type->value.'-'.$material->language.'-v'.$material->version).'.md',
            ['Content-Type' => 'text/markdown; charset=UTF-8'],
        );
    }

    public function downloadPdf(): ?StreamedResponse
    {
        $material = $this->materialId !== null ? $this->materialQuery()->find($this->materialId) : null;

        if ($material === null) {
            return null;
        }

        $pdf = app(PdfExporter::class)->render((string) $material->content, $material->type->getLabel());

        return response()->streamDownload(
            fn () => print $pdf,
            Str::slug($material->type->value.'-'.$material->language.'-v'.$material->version).'.pdf',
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

    /** @return Builder<ApplicationMaterial> */
    protected function materialQuery(): Builder
    {
        $user = Auth::user();

        return ApplicationMaterial::query()
            ->when($user instanceof User, fn ($query) => $query->where('user_id', $user->id), fn ($query) => $query->whereRaw('1 = 0'))
            ->when($this->targetId !== null, fn ($query) => $query->where('target_id', $this->targetId));
    }
}
