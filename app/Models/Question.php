<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $questionnaire_id
 * @property string $question_text
 * @property string $question_type
 * @property bool $is_required
 * @property int $sort_order
 * @property int|null $rating_min
 * @property int|null $rating_max
 * @property-read Collection<int, QuestionOption> $options
 */
#[Fillable(['question_text', 'question_type', 'is_required', 'sort_order', 'rating_min', 'rating_max'])]
class Question extends Model
{
    public const TYPES = ['text', 'textarea', 'radio', 'checkbox', 'select', 'rating'];

    public const CHOICE_TYPES = ['radio', 'checkbox', 'select'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'sort_order' => 'integer', 'rating_min' => 'integer', 'rating_max' => 'integer'];
    }

    public function hasChoices(): bool
    {
        return in_array($this->question_type, self::CHOICE_TYPES, true);
    }

    /** @return BelongsTo<Questionnaire, $this> */
    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(Questionnaire::class);
    }

    /** @return HasMany<QuestionOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }

    /** @return HasMany<Answer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }
}
