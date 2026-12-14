<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StudentServiceIndexRequest extends FormRequest
{
    protected $redirectRoute = 'student-services.index';

    public function authorize(): bool
    {
        return Gate::allows('viewStudentServices', User::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1'], 'tab' => ['nullable', 'in:catalogue,applications']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['q.string' => 'Kata pencarian harus berupa teks.', 'q.max' => 'Kata pencarian maksimal 100 karakter.',
            'page.integer' => 'Nomor halaman harus berupa bilangan bulat.', 'page.min' => 'Nomor halaman minimal 1.'];
    }
}
