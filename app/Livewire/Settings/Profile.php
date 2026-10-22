<?php

namespace App\Livewire\Settings;

use App\Concerns\ProfileValidationRules;
use App\Models\Ormawa;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Users\AccountProfile;
use App\Services\Users\AdminAccountGuard;
use App\Services\Users\ProfilePhoto;
use Closure;
use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

#[Title('Profile settings')]
class Profile extends Component
{
    use ProfileValidationRules;
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    public string $nim = '';

    public string $phone = '';

    public string $study_program = '';

    public string $faculty = '';

    public string $entry_year = '';

    public string $ormawa_id = '';

    public ?TemporaryUploadedFile $photo = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->nim = Auth::user()->nim ?? '';
        foreach (['phone', 'study_program', 'faculty', 'entry_year', 'ormawa_id'] as $field) {
            $this->$field = (string) (Auth::user()->getAttribute($field) ?? '');
        }
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->canAccessApplication(), 403);
        foreach (['name', 'email', 'nim', 'phone', 'study_program', 'faculty', 'entry_year'] as $field) {
            $this->$field = trim($this->$field);
        }
        $rules = $this->profileRules($user->id);
        $rules['email'][] = function (string $attribute, mixed $value, Closure $fail) use ($user): void {
            if (is_string($value) && User::withTrashed()->whereKeyNot($user->id)->whereRaw('LOWER(email) = ?', [Str::lower($value)])->exists()) {
                $fail('Email sudah digunakan akun lain.');
            }
        };
        $rules['phone'] = ['required', 'string', 'max:20', 'regex:/^(?:\+[1-9][0-9]{7,14}|(?:62|0)8[0-9]{7,12})$/'];
        if ($user->hasRole('mahasiswa')) {
            $rules['nim'] = ['required', 'string', 'max:50', Rule::unique('users', 'nim')->ignore($user->id)];
            $rules['study_program'] = ['required', 'string', 'max:150'];
            $rules['faculty'] = ['nullable', 'string', 'max:150'];
            $rules['entry_year'] = ['required', 'integer', 'between:1900,'.now('Asia/Jakarta')->year];
            $rules['ormawa_id'] = ['nullable', 'integer', Rule::exists('ormawas', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $user->ormawa_id))];
        }
        $validated = $this->validate($rules, ['required' => ':attribute wajib diisi.', 'unique' => ':attribute sudah digunakan akun lain.', 'phone.regex' => 'Gunakan format internasional dengan + dan kode negara, atau nomor seluler Indonesia seperti 081234567890.'], ['phone' => 'Nomor WhatsApp', 'nim' => 'NIM', 'study_program' => 'Program Studi', 'entry_year' => 'Tahun angkatan']);
        foreach (['faculty', 'ormawa_id'] as $field) {
            if (array_key_exists($field, $validated) && blank($validated[$field])) {
                $validated[$field] = null;
            }
        }
        $oldEmail = $user->email;
        $user = DB::transaction(function () use ($user, $validated): User {
            $guard = app(AdminAccountGuard::class);
            $subject = $user->hasRole('super_admin') ? $guard->lockSelf($user) : User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($subject->canAccessApplication(), 403);
            $emailChanged = $validated['email'] !== $subject->email;
            if ($emailChanged && $subject->hasRole('super_admin')) {
                $guard->protectLastAdministrator($subject, $subject->is_active, false, $subject->hasRole('super_admin'));
            }
            $subject->forceFill($validated);
            if ($emailChanged) {
                $subject->email_verified_at = null;
            }
            $subject->save();
            app(AuditRecorder::class)->record('USER_ACCOUNT_UPDATED', $subject, $subject, $subject->division_id);

            return $subject;
        });
        Auth::setUser($user);
        if ($oldEmail !== $user->email) {
            $user->sendEmailVerificationNotification();
        }
        Flux::toast(variant: 'success', text: 'Profil berhasil disimpan.');
    }

    public function savePhoto(ProfilePhoto $photos): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessApplication(), 403);
        $this->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        $path = $photos->store($user, $this->photo);
        try {
            $old = DB::transaction(function () use ($user, $path): ?string {
                $subject = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                abort_unless($subject->canAccessApplication(), 403);
                $old = $subject->avatar_path;
                $subject->forceFill(['avatar_path' => $path])->save();
                app(AuditRecorder::class)->record('USER_ACCOUNT_UPDATED', $subject, $subject, $subject->division_id);
                Auth::setUser($subject);

                return $old;
            });
        } catch (Throwable $e) {
            $photos->remove($user, $path);
            throw $e;
        }
        $photos->remove($user, $old);
        $this->reset('photo');
        Flux::toast(variant: 'success', text: 'Foto profil diperbarui.');
    }

    public function updatedPhoto(): void
    {
        $this->validate(['photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096']]);
    }

    public function removePhoto(ProfilePhoto $photos): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessApplication(), 403);
        $old = DB::transaction(function () use ($user): ?string {
            $subject = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($subject->canAccessApplication(), 403);
            $old = $subject->avatar_path;
            $subject->forceFill(['avatar_path' => null])->save();
            app(AuditRecorder::class)->record('USER_ACCOUNT_UPDATED', $subject, $subject, $subject->division_id);
            Auth::setUser($subject);

            return $old;
        });
        $photos->remove($user, $old);
        $this->reset('photo');
        Flux::toast(variant: 'success', text: 'Foto dihapus. Avatar inisial digunakan.');
    }

    #[Computed]
    public function completion(): int
    {
        return app(AccountProfile::class)->percentage(Auth::user());
    }

    /** @return list<string> */
    #[Computed]
    public function missingFields(): array
    {
        return app(AccountProfile::class)->missing(Auth::user());
    }

    /** @return Collection<int, Ormawa> */
    #[Computed]
    public function organizations(): Collection
    {
        return Ormawa::where('is_active', true)->orWhere('id', Auth::user()->getAttribute('ormawa_id'))->orderBy('name')->get(['id', 'name', 'is_active']);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Flux::toast(text: __('A new verification link has been sent to your email address.'));
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        $user = Auth::user();

        return $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        $user = Auth::user();

        return ! $user instanceof MustVerifyEmail || $user->hasVerifiedEmail();
    }
}
