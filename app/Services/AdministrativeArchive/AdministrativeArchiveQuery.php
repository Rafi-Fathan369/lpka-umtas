<?php

namespace App\Services\AdministrativeArchive;

use App\Enums\ServiceFormProfile;
use App\Models\AdministrativeDocumentEntry;
use App\Models\Division;
use App\Models\Ormawa;
use App\Models\User;
use App\Services\Submissions\SubmissionAccessQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class AdministrativeArchiveQuery
{
    /** @return Builder<AdministrativeDocumentEntry> */
    public function visibleTo(User $actor): Builder
    {
        Gate::forUser($actor)->authorize('viewAny', AdministrativeDocumentEntry::class);
        $roots = app(SubmissionAccessQuery::class)->visibleTo($actor)->where(fn (Builder $state) => $state->where('status', 'COMPLETED')->orWhere(fn (Builder $proposal) => $proposal->where('status', 'APPROVED')->whereHas('proposalFollowUp')))->select('submissions.id');

        return AdministrativeDocumentEntry::whereIn('submission_id', $roots)->where(function (Builder $query): void {
            $query->where(function (Builder $proposal): void {
                $proposal->where('kind', 'PROPOSAL')->whereNotNull('submission_file_id')->whereHas('submission', fn (Builder $root) => $root->where('status', 'APPROVED')->whereHas('proposalFollowUp'));
            })->orWhere(function (Builder $lpj): void {
                $lpj->where('kind', 'LPJ')->whereNotNull('submission_file_id')->whereHas('submission', fn (Builder $root) => $root->where('form_profile', ServiceFormProfile::LPJ->value));
            })->orWhere(function (Builder $sk): void {
                $sk->where('kind', 'SK_KEPENGURUSAN')->whereNotNull('submission_output_file_id')->whereHas('submission', fn (Builder $root) => $root->where('form_profile', ServiceFormProfile::ORMAWA_SK->value));
            })->orWhere(function (Builder $letter): void {
                $letter->where('kind', 'SURAT_MASUK')->whereNotNull('submission_file_id')->whereHas('submission', fn (Builder $root) => $root->where('form_profile', ServiceFormProfile::CORRESPONDENCE->value));
            });
        });
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function execute(User $actor, array $filters): array
    {
        $base = $this->visibleTo($actor);
        $query = clone $base;
        $query->where('is_active', $filters['is_active'] ?? true);
        if (! empty($filters['year'])) {
            $query->whereYear('document_date', $filters['year']);
        }
        if (! empty($filters['kind'])) {
            $query->where('kind', $filters['kind']);
        }
        foreach (['ormawa_id', 'title', 'submitter', 'status', 'division_id'] as $field) {
            if (! empty($filters[$field])) {
                $query->whereHas('submission', function (Builder $root) use ($field, $filters): void {
                    if (in_array($field, ['title', 'submitter'], true)) {
                        $column = $field === 'submitter' ? 'submitter_label' : 'title';
                        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], (string) $filters[$field]).'%';
                        $root->whereRaw($column." LIKE ? ESCAPE '!'", [$pattern]);
                    } else {
                        $root->where($field, $filters[$field]);
                    }
                });
            }
        }
        $ormawaIds = (clone $base)->join('submissions', 'submissions.id', '=', 'administrative_document_entries.submission_id')->select('submissions.ormawa_id')->distinct();

        $entries = $query->with(['submission.serviceType', 'submission.division', 'submission.ormawa', 'submission.letterDetail.currentDisposition', 'submission.proposalFollowUp.lpj', 'submission.parentProposalLink.proposal', 'sourceFile', 'outputFile'])->latest('document_date')->latest('id')->paginate(20)->withQueryString();
        $entries->getCollection()->each(function (AdministrativeDocumentEntry $entry): void {
            $entry->sourceFile?->setRelation('submission', $entry->submission);
            $entry->outputFile?->setRelation('submission', $entry->submission);
        });

        return ['entries' => $entries,
            'divisions' => Division::whereIn('id', (clone $base)->join('submissions', 'submissions.id', '=', 'administrative_document_entries.submission_id')->select('submissions.division_id')->distinct())->orderBy('name')->get(['id', 'name', 'code']),
            'ormawas' => Ormawa::whereIn('id', $ormawaIds)->orderBy('name')->get(['id', 'name']), 'filters' => $filters];
    }
}
