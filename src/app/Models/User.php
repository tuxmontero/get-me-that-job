<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name', 'email', 'password', 'locale', 'timezone', 'notify_email', 'notify_ntfy', 'ntfy_topic',
    'notification_webhook_url', 'active_profile_id', 'active_target_id', 'weekly_hours_available',
    'app_authentication_secret', 'app_authentication_recovery_codes',
])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'app';
    }

    /** @return HasOne<CandidateProfile, $this> */
    public function profile(): HasOne
    {
        return $this->hasOne(CandidateProfile::class)->where('is_default', true);
    }

    /** @return HasMany<CandidateProfile, $this> */
    public function profiles(): HasMany
    {
        return $this->hasMany(CandidateProfile::class)->orderByDesc('is_default')->orderBy('name');
    }

    /** @return BelongsTo<CandidateProfile, $this> */
    public function activeProfile(): BelongsTo
    {
        return $this->belongsTo(CandidateProfile::class, 'active_profile_id');
    }

    /** @return BelongsTo<Target, $this> */
    public function activeTarget(): BelongsTo
    {
        return $this->belongsTo(Target::class, 'active_target_id');
    }

    /** @return HasOne<AiSetting, $this> */
    public function aiSetting(): HasOne
    {
        return $this->hasOne(AiSetting::class);
    }

    /** @return HasMany<Target, $this> */
    public function targets(): HasMany
    {
        return $this->hasMany(Target::class);
    }

    /** @return HasMany<UserSkill, $this> */
    public function userSkills(): HasMany
    {
        return $this->hasMany(UserSkill::class);
    }

    /** @return HasMany<Story, $this> */
    public function stories(): HasMany
    {
        return $this->hasMany(Story::class);
    }

    /** @return HasMany<PortfolioProject, $this> */
    public function portfolioProjects(): HasMany
    {
        return $this->hasMany(PortfolioProject::class);
    }

    /** @return HasMany<Application, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** @return HasMany<ExamSession, $this> */
    public function examSessions(): HasMany
    {
        return $this->hasMany(ExamSession::class);
    }

    /** @return HasMany<ReviewCard, $this> */
    public function reviewCards(): HasMany
    {
        return $this->hasMany(ReviewCard::class);
    }

    /** @return HasMany<Contact, $this> */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /** @return HasMany<MockInterview, $this> */
    public function mockInterviews(): HasMany
    {
        return $this->hasMany(MockInterview::class);
    }

    /** @return HasMany<ProfileSuggestion, $this> */
    public function profileSuggestions(): HasMany
    {
        return $this->hasMany(ProfileSuggestion::class);
    }

    /** @return HasMany<ProfileExperience, $this> */
    public function profileExperiences(): HasMany
    {
        return $this->hasMany(ProfileExperience::class);
    }

    /** @return HasMany<Deck, $this> */
    public function decks(): HasMany
    {
        return $this->hasMany(Deck::class);
    }

    /** @return HasMany<StudySession, $this> */
    public function studySessions(): HasMany
    {
        return $this->hasMany(StudySession::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active_profile_id' => 'integer',
            'active_target_id' => 'integer',
            'weekly_hours_available' => 'float',
            'notify_email' => 'boolean',
            'notify_ntfy' => 'boolean',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[\SensitiveParameter] ?string $secret): void
    {
        $this->forceFill(['app_authentication_secret' => $secret])->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    /** @return array<int, string>|null */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        $codes = $this->app_authentication_recovery_codes;

        return is_array($codes) ? $codes : null;
    }

    /** @param array<int, string>|null $codes */
    public function saveAppAuthenticationRecoveryCodes(#[\SensitiveParameter] ?array $codes): void
    {
        $this->forceFill(['app_authentication_recovery_codes' => $codes])->save();
    }
}
