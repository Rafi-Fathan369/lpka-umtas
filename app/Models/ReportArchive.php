<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['report_type_id', 'division_id', 'title', 'description', 'year', 'period', 'reporting_period_type', 'period_start', 'period_end', 'document_number', 'document_date', 'is_active'])]
class ReportArchive extends Model
{
    public const PERIODS = ['MONTHLY' => 'Bulanan', 'QUARTERLY' => 'Triwulan', 'SEMESTER' => 'Semester', 'ANNUAL' => 'Tahunan', 'ACTIVITY' => 'Kegiatan', 'OTHER' => 'Lainnya'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'year' => 'integer', 'period_start' => 'date', 'period_end' => 'date', 'document_date' => 'date'];
    }

    /** @return BelongsTo<ReportType, $this> */
    public function reportType(): BelongsTo
    {
        return $this->belongsTo(ReportType::class);
    }

    /** @return BelongsTo<Division, $this> */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    /** @return HasMany<ReportArchiveFileVersion, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(ReportArchiveFileVersion::class)->orderByDesc('version');
    }
}
