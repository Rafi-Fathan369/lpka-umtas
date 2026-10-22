<?php

namespace App\Actions\PublicWebsite;

use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EnsurePublicStaffAction
{
    public function execute(User $actor): OrganizationMember
    {
        Gate::forUser($actor)->authorize('managePublicContent', [User::class, 'organization']);

        return DB::transaction(function () use ($actor): OrganizationMember {
            $head = OrganizationMember::where('position', 'Kepala LPKA')->whereNull('division_id')->lockForUpdate()->sole();
            // A non-division child is a public supporting position, never an account role.
            $existing = OrganizationMember::where('parent_id', $head->id)->whereNull('division_id')->orderBy('sort_order')->orderBy('id')->lockForUpdate()->first();
            if ($existing !== null) {
                return $existing;
            }

            /** @var OrganizationMember $staff */
            $staff = app(SavePublicContentAction::class)->execute('organization', new OrganizationMember, $actor, [
                'name' => null,
                'position' => 'Staf LPKA',
                'description' => 'Dukungan administrasi dan operasional LPKA.',
                'parent_id' => $head->id,
                'division_id' => null,
                'sort_order' => 5,
                'is_active' => true,
            ]);

            return $staff;
        });
    }
}
