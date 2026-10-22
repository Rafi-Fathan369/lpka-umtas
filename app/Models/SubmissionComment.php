<?php

namespace App\Models;

use Database\Factories\SubmissionCommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property-read Submission $submission
 * @property string $visibility
 */
#[Fillable(['user_id', 'visibility', 'body'])]
class SubmissionComment extends Model
{
    /** @use HasFactory<SubmissionCommentFactory> */
    use HasFactory;

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
