<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['option_id', 'answer_text'])]
class Answer extends Model
{
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Jawaban yang dikirim tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Jawaban yang dikirim tidak dapat dihapus.'));
    }

    /** @return BelongsTo<QuestionnaireResponse, $this> */
    public function response(): BelongsTo
    {
        return $this->belongsTo(QuestionnaireResponse::class, 'response_id');
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /** @return BelongsTo<QuestionOption, $this> */
    public function option(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class, 'option_id');
    }
}
