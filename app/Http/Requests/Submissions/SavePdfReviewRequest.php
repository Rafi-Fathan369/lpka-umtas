<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\ProposalV5;
use App\Services\Submissions\ReviewInput;
use Illuminate\Foundation\Http\FormRequest;

class SavePdfReviewRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('annotation_payload')) {
            $this->merge(['annotations' => json_decode((string) $this->input('annotation_payload'), true)]);
        }
    }

    public function authorize(): bool
    {
        return $this->user() instanceof User && $this->route('submission') instanceof Submission && app(ProposalV5::class)->head($this->user(), $this->route('submission'));
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return app(ReviewInput::class)->rules();
    }
}
