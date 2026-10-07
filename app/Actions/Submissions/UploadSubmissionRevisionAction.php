<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class UploadSubmissionRevisionAction
{
    public function __construct(private UploadSubmissionFileAction $upload) {}

    public function execute(Submission $submission, int $requirementId, UploadedFile $file, User $actor): SubmissionFile
    {
        return $this->upload->execute($submission, $requirementId, $file, $actor);
    }
}
