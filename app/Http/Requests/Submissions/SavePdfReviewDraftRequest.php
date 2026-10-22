<?php

namespace App\Http\Requests\Submissions;

use App\Services\Submissions\ReviewInput;

class SavePdfReviewDraftRequest extends SavePdfReviewRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return app(ReviewInput::class)->rules(true);
    }
}
