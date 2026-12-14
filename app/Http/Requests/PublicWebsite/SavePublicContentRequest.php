<?php

namespace App\Http\Requests\PublicWebsite;

use App\Enums\OrmawaCategory;
use App\Models\OrganizationMember;
use App\Models\Ormawa;
use App\Models\User;
use App\Rules\SafeInstagramUrl;
use App\Services\PublicWebsite\PublicContentRegistry;
use App\Services\PublicWebsite\PublicUploadValidator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class SavePublicContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $section = $this->route('section');

        if (! is_string($section) || ! Gate::allows('managePublicContent', [User::class, $section])) {
            return false;
        }
        foreach (app(PublicContentRegistry::class)->uploadFields($section) as $field) {
            if ($this->filled('reuse_'.$field) && (! Gate::allows('managePublicContent', [User::class, 'news']) || ! Gate::allows('managePublicContent', [User::class, 'settings']))) {
                return false;
            }
        }

        return true;
    }

    public function record(): ?Model
    {
        $id = $this->route('record');
        if ($id === null) {
            return null;
        }
        abort_unless(is_string($id), 404);

        $record = app(PublicContentRegistry::class)->model($this->section())->newQuery()->whereKey($id)->firstOrFail();
        abort_if($this->section() === 'services-page' && $record->getAttribute('key') !== 'institution', 404);

        return $record;
    }

    public function section(): string
    {
        $section = $this->route('section');
        abort_unless(is_string($section), 404);

        return $section;
    }

    protected function prepareForValidation(): void
    {
        if ($this->section() === 'ormawas' && ! $this->filled('slug')) {
            $record = $this->record();
            $name = $this->input('name');
            if ($record) {
                $this->merge(['slug' => $record->getAttribute('slug')]);
            } elseif (is_string($name)) {
                $this->merge(['slug' => Ormawa::availableSlug($name)]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $section = $this->section();
        $registry = app(PublicContentRegistry::class);
        abort_if(! $this->route('record') && ! $registry->canCreate($section), 403);
        $record = $this->record();
        $short = ['nullable', 'string', 'max:255'];
        $body = ['nullable', 'string', 'max:50000'];
        $active = ['required', 'boolean'];
        $image = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:4096'];
        $order = ['required', 'integer', 'min:0', 'max:4294967295'];
        $slug = ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique($registry->model($section)->getTable(), 'slug')->ignore($record?->getKey())];
        $rules = match ($section) {
            'pages' => ['title' => ['required', 'string', 'max:255'], 'content' => $body, 'meta_description' => ['nullable', 'string', 'max:500'], 'is_active' => $active],
            'divisions' => ['description' => $body, 'duties' => $body, 'hero_image' => $image, 'hero_alt' => ['nullable', 'required_with:hero_image', 'string', 'max:255']],
            'categories' => ['name' => ['required', 'string', 'max:255'], 'slug' => $slug],
            'faqs' => ['question' => ['required', 'string', 'max:255'], 'answer' => ['required', 'string', 'max:10000'], 'sort_order' => $order, 'is_active' => $active],
            'organization' => ['name' => $short, 'position' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:2000'], 'parent_id' => ['nullable', 'integer', 'exists:organization_members,id'], 'division_id' => ['nullable', 'integer', 'exists:divisions,id'], 'photo' => $image, 'photo_alt' => ['nullable', 'required_with:photo', 'string', 'max:255'], 'photo_x' => ['sometimes', 'integer', 'between:0,100'], 'photo_y' => ['sometimes', 'integer', 'between:0,100'], 'sort_order' => $order, 'is_active' => $active],
            'ormawas' => ['name' => ['required', 'string', 'max:255'], 'abbreviation' => $short, 'slug' => $slug, 'category' => ['required', Rule::enum(OrmawaCategory::class)], 'logo' => $image, 'logo_alt' => ['nullable', 'required_with:logo', 'string', 'max:255'], 'description' => $body, 'instagram_url' => ['nullable', 'string', 'max:2048', new SafeInstagramUrl], 'sort_order' => $order, 'is_active' => $active],
            'news' => ['title' => ['required', 'string', 'max:255'], 'slug' => $slug, 'category_id' => ['required', 'integer', 'exists:post_categories,id'], 'division_id' => ['nullable', 'integer', 'exists:divisions,id'], 'excerpt' => ['nullable', 'string', 'max:1000'], 'content' => ['required', 'string', 'max:50000'], 'thumbnail' => $image, 'thumbnail_alt' => ['nullable', 'required_with:thumbnail', 'string', 'max:255'], 'status' => ['required', Rule::in(['DRAFT', 'PUBLISHED'])], 'published_at' => ['nullable', 'required_if:status,PUBLISHED', 'date']],
            'links' => ['name' => ['required', 'string', 'max:255'], 'url' => ['nullable', 'required_if:is_active,1', 'required_if:is_active,true', 'url:http,https', 'max:2048'], 'description' => $body, 'sort_order' => $order, 'is_active' => $active],
            'downloads' => ['title' => ['required', 'string', 'max:255'], 'slug' => $slug, 'description' => $body, 'category' => $short, 'file' => [$record ? 'nullable' : 'required', 'file', 'max:20480', 'extensions:pdf,docx,xlsx'], 'is_active' => $active, 'published_at' => ['nullable', 'required_if:is_active,1', 'required_if:is_active,true', 'date']],
            'services-page' => ['services_hero_image' => $image, 'services_hero_alt' => ['nullable', 'required_with:services_hero_image', 'string', 'max:255'], 'services_hero_x' => ['required', 'integer', 'between:0,100'], 'services_hero_y' => ['required', 'integer', 'between:0,100'], 'services_hero_shade' => ['required', 'integer', 'between:0,70']],
            'settings' => ['institution_name' => ['required', 'string', 'max:255'], 'hero_title' => $short, 'short_description' => ['nullable', 'string', 'max:500'], 'hero_image' => $image, 'hero_alt' => ['nullable', 'required_with:hero_image', 'string', 'max:255'], 'greeting_name' => $short, 'greeting_position' => $short, 'greeting_content' => $body, 'greeting_photo' => $image, 'greeting_photo_alt' => ['nullable', 'required_with:greeting_photo', 'string', 'max:255'], 'greeting_is_active' => ['sometimes', 'boolean'], 'structure_image' => $image, 'structure_image_alt' => ['nullable', 'required_with:structure_image', 'string', 'max:255'], 'email' => ['nullable', 'email', 'max:255'], 'phone' => ['nullable', 'string', 'max:50'], 'address' => $body, 'office_hours' => $short],
            default => abort(404),
        };
        if ($section === 'pages') {
            $profileRules = [
                'goals' => $body, 'role_content' => $body, 'activities' => $body,
                'functions' => $body, 'programs' => $body, 'banner_image' => $image,
                'banner_alt' => ['nullable', 'required_with:banner_image', 'string', 'max:255'],
                'banner_x' => ['sometimes', 'integer', 'between:0,100'],
                'banner_y' => ['sometimes', 'integer', 'between:0,100'],
            ];
            $allowed = $registry->fields($section, $record);
            foreach ($profileRules as $field => $rule) {
                $rules[$field] = isset($allowed[$field]) ? $rule : ['prohibited'];
            }
            if (! isset($allowed['banner_image'])) {
                $rules['remove_banner_image'] = ['prohibited'];
                $rules['reuse_banner_image'] = ['prohibited'];
            }
        }
        foreach (['file_path', 'stored_name', 'original_name', 'mime_type', 'file_size', 'uploaded_by', 'author_id', 'key'] as $metadata) {
            $rules[$metadata] = ['prohibited'];
        }
        foreach ($registry->uploadFields($section, $record) as $field) {
            if ($field !== 'file') {
                $rules['remove_'.$field] = ['sometimes', 'boolean'];
                $rules['reuse_'.$field] = ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/D'];
            }
        }
        if (in_array($section, ['pages', 'divisions'], true)) {
            $rules['slug'] = ['prohibited'];
        }

        return $rules;
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty()) {
                foreach (app(PublicContentRegistry::class)->uploadFields($this->section()) as $field) {
                    $upload = $this->file($field);
                    if ($upload instanceof UploadedFile) {
                        if ($this->boolean('remove_'.$field)) {
                            $validator->errors()->add($field, 'Pilih unggah atau hapus gambar, bukan keduanya.');

                            continue;
                        }
                        try {
                            app(PublicUploadValidator::class)->validate($upload, $field);
                        } catch (ValidationException $exception) {
                            foreach ($exception->errors()[$field] as $message) {
                                $validator->errors()->add($field, $message);
                            }
                        }
                    }
                }
            }
            if ($this->section() !== 'organization' || $validator->errors()->isNotEmpty() || ! $this->filled('parent_id')) {
                return;
            }
            $seen = [];
            $cursor = $this->integer('parent_id');
            $record = $this->record();
            while ($cursor) {
                if (isset($seen[$cursor]) || $cursor === $record?->getKey()) {
                    $validator->errors()->add('parent_id', 'Atasan tidak boleh membentuk lingkaran struktur.');

                    return;
                }
                $seen[$cursor] = true;
                $cursor = OrganizationMember::whereKey($cursor)->firstOrFail()->getAttribute('parent_id');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['uploaded' => 'Unggahan tidak berhasil diterima server. Gambar maksimal 4 MB; pilih kembali berkas atau hubungi pengelola untuk memeriksa batas PHP.', 'required' => ':attribute wajib diisi.', 'required_if' => ':attribute wajib diisi saat dipublikasikan.', 'required_with' => ':attribute wajib diisi ketika mengunggah foto.', 'unique' => ':attribute sudah digunakan.', 'prohibited' => ':attribute tidak boleh ditentukan dari formulir.', 'exists' => ':attribute tidak ditemukan.', 'url' => 'Gunakan alamat HTTP atau HTTPS yang lengkap.', 'mimes' => 'Jenis berkas tidak diizinkan.', 'extensions' => 'Ekstensi berkas tidak diizinkan.', 'max' => ':attribute melebihi batas :max.', 'date' => ':attribute harus berupa tanggal yang valid.'];
    }
}
