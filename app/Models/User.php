<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property int|null $division_id
 * @property string|null $nim
 * @property string|null $phone
 * @property string|null $avatar_path
 * @property string|null $study_program
 * @property string|null $faculty
 * @property int|null $entry_year
 * @property int|null $ormawa_id
 * @property bool $has_local_password
 * @property bool $is_active
 * @property-read Division|null $division
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'division_id', 'nim', 'phone', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    use SoftDeletes;

    protected $attributes = ['is_active' => true, 'has_local_password' => true];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    use HasRoles {
        assignRole as private assignSpatieRole;
        syncRoles as private syncSpatieRoles;
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->exists && $user->isDirty('division_id') && $user->hasRole('kepala_bagian')) {
                $user->validateHeadDivision();
            }
        });
    }

    /** Scope submission notifications to retained internal submission records.
     * @return MorphMany<DatabaseNotification, $this>
     */
    public function activeNotifications(): MorphMany
    {
        return $this->notifications()->where(fn (Builder $query) => $query->whereNull('data->submission_id')
            ->orWhereIn('data->submission_id', Submission::operational()->select('submissions.id')));
    }

    /** @return BelongsTo<Division, $this> */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function canAccessApplication(): bool
    {
        return ! $this->trashed() && $this->is_active && (! $this->hasRole('kepala_bagian') || $this->hasActiveDivision());
    }

    public function hasActiveDivision(): bool
    {
        return $this->division_id !== null && Division::active()->whereKey($this->division_id)->exists();
    }

    /** @param mixed ...$roles */
    public function assignRole(...$roles): static
    {
        $this->validateRoleDivisions($roles);

        return $this->assignSpatieRole(...$roles);
    }

    /** @param mixed ...$roles */
    public function syncRoles(...$roles): static
    {
        // Validate before Spatie detaches existing roles.
        $this->validateRoleDivisions($roles);

        return $this->syncSpatieRoles(...$roles);
    }

    /** @param array<mixed> $roles */
    private function validateRoleDivisions(array $roles): void
    {
        foreach (collect($roles)->flatten() as $role) {
            if ($role !== null && $role !== '' && $this->getStoredRole($role)->name === 'kepala_bagian') {
                $this->validateHeadDivision();
            }
        }
    }

    private function validateHeadDivision(): void
    {
        if (! $this->hasActiveDivision()) {
            throw ValidationException::withMessages([
                'division_id' => 'Kepala Bagian wajib memiliki bagian yang aktif.',
            ]);
        }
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
            'division_id' => 'integer',
            'is_active' => 'boolean',
            'entry_year' => 'integer',
            'has_local_password' => 'boolean',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /** @return HasMany<Submission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    /** @return HasMany<SubmissionFile, $this> */
    public function submissionFiles(): HasMany
    {
        return $this->hasMany(SubmissionFile::class, 'uploaded_by');
    }

    /** @return HasMany<SubmissionHistory, $this> */
    public function submissionHistories(): HasMany
    {
        return $this->hasMany(SubmissionHistory::class);
    }

    /** @return HasMany<SubmissionComment, $this> */
    public function submissionComments(): HasMany
    {
        return $this->hasMany(SubmissionComment::class);
    }

    /** @return HasMany<SubmissionApproval, $this> */
    public function submissionApprovals(): HasMany
    {
        return $this->hasMany(SubmissionApproval::class, 'approver_id');
    }

    /** @return HasMany<Questionnaire, $this> */
    public function questionnaires(): HasMany
    {
        return $this->hasMany(Questionnaire::class, 'created_by');
    }

    /** @return HasMany<QuestionnaireResponse, $this> */
    public function questionnaireResponses(): HasMany
    {
        return $this->hasMany(QuestionnaireResponse::class);
    }

    /** @return HasMany<ReportArchive, $this> */
    public function reportArchives(): HasMany
    {
        return $this->hasMany(ReportArchive::class, 'uploaded_by');
    }

    /** @return HasMany<ReportArchiveFileVersion, $this> */
    public function reportArchiveFiles(): HasMany
    {
        return $this->hasMany(ReportArchiveFileVersion::class, 'uploaded_by');
    }

    /** @return HasMany<AuditLog, $this> */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_user_id');
    }

    /** @return HasMany<ExternalIdentity, $this> */
    public function externalIdentities(): HasMany
    {
        return $this->hasMany(ExternalIdentity::class);
    }
}
