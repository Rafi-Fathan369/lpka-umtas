<?php

namespace App\Services\Users;

use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AccountProfile
{
    /** @return array<string, string> */
    public function fields(User $user): array
    {
        $fields = ['name' => 'Nama lengkap', 'email' => 'Email', 'phone' => 'Nomor WhatsApp'];
        if ($user->hasRole('mahasiswa')) {
            $fields += ['nim' => 'NIM', 'study_program' => 'Program Studi', 'entry_year' => 'Tahun angkatan'];
        }

        return $fields;
    }

    /** @return list<string> */
    public function missing(User $user): array
    {
        return array_values(array_filter($this->fields($user), fn (string $label, string $field): bool => blank($user->getAttribute($field)), ARRAY_FILTER_USE_BOTH));
    }

    public function percentage(User $user): int
    {
        $total = count($this->fields($user));

        return (int) round(($total - count($this->missing($user))) / $total * 100);
    }

    public function assertReady(User $user, ServiceType $service): void
    {
        if ($user->hasRole('mahasiswa') && $service->requires_complete_profile && $this->missing($user) !== []) {
            throw ValidationException::withMessages(['profile' => 'Lengkapi Profil sebelum mengajukan layanan: '.implode(', ', $this->missing($user)).'.']);
        }
    }
}
