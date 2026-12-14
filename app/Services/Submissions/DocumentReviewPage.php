<?php

namespace App\Services\Submissions;

use App\Models\Submission;
use App\Models\SubmissionComment;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DocumentReviewPage
{
    /** @return array<string, mixed> */
    public function data(Request $request, Submission $submission, SubmissionFile $file): array
    {
        Gate::authorize('view', $submission);
        abort_if($submission->isLetter(), 404);
        $path = app(SubmissionPdf::class)->path($submission, $file);
        $digest = hash_file('sha256', $path);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $request->validate(['review_page' => ['nullable', 'integer', 'between:1,100000']]);
        $internal = Gate::allows('internal', [SubmissionComment::class, $submission]);
        $reviews = $submission->reviews()->where('submission_file_id', $file->id)
            ->when(! $internal, fn ($query) => $query->where('visibility', 'APPLICANT'))
            ->with(['annotations', 'reviewer:id,name'])->latest('id')->paginate(10, ['*'], 'review_page')->withQueryString();
        $numbered = DB::table('submission_pdf_annotations as a')->join('submission_reviews as r', 'r.id', '=', 'a.submission_review_id')
            ->where('r.submission_file_id', $file->id)->whereNotNull('a.comment')->where('a.comment', '!=', '')
            ->selectRaw('a.id, r.visibility, ROW_NUMBER() OVER (PARTITION BY r.visibility ORDER BY a.id) as comment_number');
        $ids = $reviews->getCollection()->flatMap(fn ($review) => $review->annotations->pluck('id'));
        $numbers = DB::query()->fromSub(clone $numbered, 'numbered')->whereIn('id', $ids)->pluck('comment_number', 'id');
        $nextCommentNumber = (int) DB::query()->fromSub($numbered, 'numbered')->where('visibility', 'APPLICANT')->max('comment_number') + 1;
        $annotations = [];
        foreach ($reviews as $review) {
            abort_unless(hash_equals((string) $review->getAttribute('file_sha256'), (string) $digest), 409, 'Isi PDF berbeda dari versi yang diperiksa. Hubungi Admin LPKA.');
            foreach ($review->annotations as $a) {
                $number = $numbers->get($a->id);
                $annotations[] = ['id' => $a->id, 'page' => $a->getAttribute('page'), 'tool' => $a->getAttribute('tool'),
                    'geometry' => $a->getAttribute('geometry'), 'comment' => $a->getAttribute('comment'),
                    'comment_number' => $number === null ? null : ($review->getAttribute('visibility') === 'INTERNAL' ? 'I'.$number : (string) $number),
                    'author' => $review->reviewer->name ?? 'Pemeriksa'];
            }
        }
        $canReview = ! $actor->hasRole('mahasiswa') && Gate::allows('actOnCurrentStep', $submission) && $file->is_current;
        $approval = app(DocumentEndorsement::class)->approval($actor, $submission, $file);
        $canEndorse = $approval && ! $submission->endorsements()->where('submission_file_id', $file->id)->where('submission_approval_id', $approval->id)->exists();
        $baseEndorsement = app(DocumentEndorsement::class)->base($submission, $file, $canEndorse ? $approval : null);
        $signingAssets = $canEndorse ? app(SigningAssets::class)->current($actor) : collect();

        return compact('submission', 'file', 'digest', 'reviews', 'annotations', 'canReview', 'canEndorse', 'internal', 'nextCommentNumber', 'baseEndorsement', 'signingAssets');
    }
}
