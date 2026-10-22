<?php

namespace App\Http\Controllers\ServiceMaster;

use App\Actions\Services\SetupRevisionV2ServicesAction;
use App\Enums\ServiceFormProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceMaster\SetupRevisionV2ServicesRequest;
use App\Models\Division;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class OperationalServiceSetupController extends Controller
{
    public function profile(string $profile): View|RedirectResponse
    {
        Gate::authorize('create', ServiceType::class);
        $definition = $this->definition($profile);
        $existing = ServiceType::where('form_profile', $definition[0])->first();
        if ($existing) {
            return to_route('services.edit', $existing);
        }

        return view('service-master.profile-setup', ['profile' => $profile, 'label' => $definition[1],
            'divisions' => Division::active()->orderBy('name')->get()]);
    }

    public function setupProfile(SetupRevisionV2ServicesRequest $request, string $profile, SetupRevisionV2ServicesAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $definition = $this->definition($profile);
        $messages = $action->execute($actor, $request->validated(), $profile);
        $service = ServiceType::where('form_profile', $definition[0])->firstOrFail();

        return to_route('services.edit', $service)->with('setup_messages', $messages)->with('status', 'Profil layanan tersedia. Periksa dokumen, alur dan kesiapan sebelum dipublikasikan.');
    }

    /** @return array{ServiceFormProfile, string} */
    private function definition(string $profile): array
    {
        return match ($profile) {
            'lpj' => [ServiceFormProfile::LPJ, 'LPJ / Laporan Kegiatan'],
            'sk' => [ServiceFormProfile::ORMAWA_SK, 'SK Kepengurusan ORMAWA'],
            'correspondence' => [ServiceFormProfile::CORRESPONDENCE, 'Kirim Surat'],
            default => abort(404),
        };
    }

    public function index(): RedirectResponse
    {
        Gate::authorize('create', ServiceType::class);

        return to_route('services.index');
    }

    public function store(SetupRevisionV2ServicesRequest $request, SetupRevisionV2ServicesAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return to_route('services.index')->with('setup_messages', $action->execute($actor, $request->validated()));
    }
}
