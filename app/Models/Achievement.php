<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

/**
 * @property int $id
 * @property int|null $owner_id
 * @property int|null $entered_by
 * @property string $entry_token
 * @property string $source
 * @property string $competition
 * @property string $field
 * @property string $organizer
 * @property int $year
 * @property int $revision
 * @property string $status
 * @property int|null $academic_year_id
 * @property string|null $award_subtype
 * @property bool $correction_required
 * @property bool $survey_imported
 * @property-read AchievementAcademicYear|null $academicYear
 * @property bool $is_reported
 * @property CarbonImmutable|null $activity_date
 * @property CarbonImmutable|null $certificate_date
 * @property CarbonImmutable|null $verified_at
 * @property CarbonImmutable|null $archived_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read AchievementOption $level
 * @property-read AchievementOption $category
 * @property-read AchievementOption $rank
 * @property-read AchievementOption $participation
 * @property-read AchievementOption $format
 * @property-read User|null $owner
 * @property-read User|null $entrant
 * @property-read User|null $verifier
 */
class Achievement extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['survey_imported' => 'boolean', 'academic_year_id' => 'integer', 'correction_required' => 'boolean', 'owner_id' => 'integer', 'entered_by' => 'integer', 'year' => 'integer', 'revision' => 'integer', 'is_reported' => 'boolean', 'activity_date' => 'immutable_date', 'certificate_date' => 'immutable_date', 'verified_at' => 'immutable_datetime', 'archived_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<AchievementAcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AchievementAcademicYear::class);
    }

    /** @return BelongsTo<User, $this> */
    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by')->withTrashed();
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Gunakan tindakan prestasi terotorisasi.'));
        static::deleting(fn () => throw new LogicException('Arsipkan prestasi dengan alasan; riwayat dipertahankan.'));
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function entrant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    /** @return BelongsTo<AchievementOption, $this> */
    public function level(): BelongsTo
    {
        return $this->belongsTo(AchievementOption::class, 'level_id');
    }

    /** @return BelongsTo<AchievementOption, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(AchievementOption::class, 'category_id');
    }

    /** @return BelongsTo<AchievementOption, $this> */
    public function rank(): BelongsTo
    {
        return $this->belongsTo(AchievementOption::class, 'rank_id');
    }

    /** @return BelongsTo<AchievementOption, $this> */
    public function participation(): BelongsTo
    {
        return $this->belongsTo(AchievementOption::class, 'participation_id');
    }

    /** @return BelongsTo<AchievementOption, $this> */
    public function format(): BelongsTo
    {
        return $this->belongsTo(AchievementOption::class, 'format_id');
    }

    /** @return HasMany<AchievementParticipant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(AchievementParticipant::class)->orderBy('id');
    }

    /** @return HasMany<AchievementAdviser, $this> */
    public function advisers(): HasMany
    {
        return $this->hasMany(AchievementAdviser::class)->orderBy('id');
    }

    /** @return HasMany<AchievementFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(AchievementFile::class)->orderByDesc('id');
    }

    /** @return HasMany<AchievementHistory, $this> */
    public function histories(): HasMany
    {
        return $this->hasMany(AchievementHistory::class)->orderByDesc('id');
    }

    /** @return HasMany<AchievementVerification, $this> */
    public function verifications(): HasMany
    {
        return $this->hasMany(AchievementVerification::class)->orderByDesc('id');
    }
}
