<?php

namespace App\Actions\PublicWebsite;

use App\Models\Division;
use App\Models\OrganizationMember;
use App\Models\Page;
use App\Models\PublicSiteSetting;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\PublicWebsite\PublicMedia;
use App\Services\PublicWebsite\PublicProfileContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PopulatePublicProfileAction
{
    public function __construct(private SavePublicContentAction $save) {}

    /** @return array{pages: int, members: int, changed: int} */
    public function execute(User $actor): array
    {
        Gate::forUser($actor)->authorize('managePublicContent', [User::class, 'pages']);
        Gate::forUser($actor)->authorize('managePublicContent', [User::class, 'organization']);

        return DB::transaction(function () use ($actor): array {
            $changed = 0;
            foreach (PublicProfileContent::pages() as $slug => $data) {
                $page = Page::where('slug', $slug)->lockForUpdate()->first() ?? new Page(['slug' => $slug]);
                $changed += $this->store('pages', $page, $actor, $data);
                if ($slug === 'tentang-lpka' && blank($page->getAttribute('banner_image'))) {
                    // Reuse the already published home photograph without copying bytes or accepting a client path.
                    $site = PublicSiteSetting::where('key', 'institution')->first();
                    $path = app(PublicMedia::class)->path($site?->getAttribute('hero_image'));
                    if ($path !== null) {
                        $page->fill(['banner_image' => $path, 'banner_alt' => $site?->getAttribute('hero_alt') ?: 'Dokumentasi lembaga LPKA UMTAS']);
                        $page->save();
                        app(AuditRecorder::class)->record('PUBLIC_CONTENT_SAVED', $actor, $page, metadata: ['section' => 'pages']);
                        $changed++;
                    }
                }
            }
            $heads = OrganizationMember::where('position', 'Kepala LPKA')->whereNull('division_id')->lockForUpdate()->get();
            if ($heads->count() > 1) {
                throw ValidationException::withMessages(['organization' => 'Lebih dari satu Kepala LPKA ditemukan; tentukan referensi resmi sebelum mengisi profil.']);
            }
            $head = $heads->first() ?? new OrganizationMember;
            $changed += $this->store('organization', $head, $actor, PublicProfileContent::members()['HEAD'] + ['parent_id' => null, 'division_id' => null, 'sort_order' => 1, 'is_active' => true]);
            foreach (['PMB', 'KWI', 'KAL'] as $index => $code) {
                $division = Division::where('code', $code)->sole();
                $rows = OrganizationMember::where('division_id', $division->id)->lockForUpdate()->get();
                if ($rows->count() > 1) {
                    throw ValidationException::withMessages(['organization' => 'Referensi pengelola '.$code.' ambigu; tidak ada data yang diubah.']);
                }
                $member = $rows->first() ?? new OrganizationMember;
                $changed += $this->store('organization', $member, $actor, PublicProfileContent::members()[$code] + ['parent_id' => $head->getKey(), 'division_id' => $division->id, 'sort_order' => $index + 2, 'is_active' => true]);
            }
            // Retain any old reference row and its history, but exclude it from the internal chart.
            foreach (OrganizationMember::where('position', 'Wakil Rektor III')->lockForUpdate()->get() as $reference) {
                if ($reference->children()->exists()) {
                    throw ValidationException::withMessages(['organization' => 'Referensi Wakil Rektor III masih mempunyai anak; struktur tidak diubah.']);
                }
                $changed += $this->store('organization', $reference, $actor, ['is_active' => false]);
            }

            return ['pages' => 3, 'members' => 4, 'changed' => $changed];
        });
    }

    /** @param array<string, mixed> $data */
    private function store(string $section, Model $record, User $actor, array $data): int
    {
        // Compare on a copy: SavePublicContentAction locks and fills the original itself.
        $candidate = clone $record;
        $candidate->fill($data);
        if ($record->exists && ! $candidate->isDirty()) {
            return 0;
        }
        $saved = $this->save->execute($section, $record, $actor, $data);
        $record->setRawAttributes($saved->getAttributes(), true);
        $record->exists = true;

        return 1;
    }
}
