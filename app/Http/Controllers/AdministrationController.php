<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AdministrationController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->canAccessApplication() && $user->hasRole('super_admin') && ! $user->hasAnyRole(['mahasiswa', 'kepala_bagian']), 403);

        return view('administration.index');
    }
}
