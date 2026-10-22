<?php

namespace App\Models;

use App\Enums\AgendaCategory;
use App\Enums\AgendaVisibility;
use Carbon\CarbonImmutable;
use Database\Factories\AgendaFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property AgendaCategory $category
 * @property AgendaVisibility $visibility
 * @property CarbonImmutable $start_at
 * @property CarbonImmutable|null $end_at
 * @property string|null $location
 * @property bool $is_active
 * @property bool $attachment_is_public
 * @property int|null $division_id
 * @property int|null $source_submission_id
 * @property-read Submission|null $sourceSubmission
 * @property-read Division|null $division
 * @property-read AgendaFileVersion|null $currentFile
 */
#[Fillable(['title', 'category', 'description', 'start_at', 'end_at', 'location', 'visibility', 'is_active', 'attachment_is_public', 'division_id', 'created_by', 'updated_by'])]
class Agenda extends Model
{
    /** @use HasFactory<AgendaFactory> */
    use HasFactory, SoftDeletes;

    protected $attributes = ['visibility' => 'INTERNAL', 'is_active' => false, 'attachment_is_public' => false];

    protected $hidden = ['source_submission_id', 'sourceSubmission'];

    public const PUBLIC_COLUMNS = ['id', 'title', 'description', 'category', 'visibility', 'start_at', 'end_at', 'location', 'is_active', 'attachment_is_public', 'division_id'];

    protected function casts(): array
    {
        return ['category' => AgendaCategory::class, 'visibility' => AgendaVisibility::class, 'start_at' => 'immutable_datetime', 'end_at' => 'immutable_datetime', 'is_active' => 'boolean', 'attachment_is_public' => 'boolean', 'division_id' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (Agenda $agenda): void {
            if ($agenda->exists && $agenda->getRawOriginal('source_submission_id') !== null && $agenda->isDirty('source_submission_id')) {
                throw new LogicException('Referensi surat asal tidak dapat diganti.');
            }
            if ($agenda->source_submission_id !== null) {
                $source = Submission::find($agenda->source_submission_id);
                if (! $source?->isLetter() || ! $source->letterDetail) {
                    throw ValidationException::withMessages(['source_submission_id' => 'Sumber harus berupa surat masuk.']);
                }
            }
            Validator::make($agenda->getAttributes(), [
                'title' => ['required', 'string', 'max:255'], 'category' => ['required', Rule::enum(AgendaCategory::class)],
                'visibility' => ['required', Rule::enum(AgendaVisibility::class)], 'description' => ['nullable', 'string', 'max:50000'],
                'start_at' => ['required', 'date'], 'end_at' => ['nullable', 'date', 'after_or_equal:start_at'], 'location' => ['nullable', 'string', 'max:255'],
                'is_active' => ['required', 'boolean'], 'attachment_is_public' => ['required', 'boolean'],
            ])->validate();
            if (! $agenda->isPublished() || ($agenda->exists && $agenda->isDirty('visibility'))) {
                $agenda->attachment_is_public = false;
            }
        });
        static::deleting(function (Agenda $agenda): void {
            if ($agenda->isForceDeleting() || $agenda->is_active || $agenda->fileVersions()->exists()) {
                throw new LogicException('Nonaktifkan agenda; agenda dengan riwayat lampiran harus dipertahankan.');
            }
        });
    }

    /** @return Attribute<CarbonImmutable, DateTimeInterface|string|null> */
    protected function startAt(): Attribute
    {
        return Attribute::make(set: fn (DateTimeInterface|string|null $value) => $this->utcValue($value));
    }

    /** @return Attribute<CarbonImmutable|null, DateTimeInterface|string|null> */
    protected function endAt(): Attribute
    {
        return Attribute::make(set: fn (DateTimeInterface|string|null $value) => $this->utcValue($value));
    }

    private function utcValue(DateTimeInterface|string|null $value): ?string
    {
        return $value instanceof DateTimeInterface ? CarbonImmutable::instance($value)->utc()->format('Y-m-d H:i:s') : $value;
    }

    public function isPublished(): bool
    {
        return ! $this->trashed() && $this->is_active && $this->visibility === AgendaVisibility::PUBLIC;
    }

    /** @param Builder<Agenda> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('visibility', AgendaVisibility::PUBLIC->value)->where('is_active', true);
    }

    /** @return BelongsTo<Division, $this> */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /** @return BelongsTo<Submission, $this> */
    public function sourceSubmission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'source_submission_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }

    /** @return HasMany<AgendaFileVersion, $this> */
    public function fileVersions(): HasMany
    {
        return $this->hasMany(AgendaFileVersion::class)->orderByDesc('version');
    }

    /** @return HasOne<AgendaFileVersion, $this> */
    public function currentFile(): HasOne
    {
        return $this->hasOne(AgendaFileVersion::class)->where('is_current', true);
    }
}
