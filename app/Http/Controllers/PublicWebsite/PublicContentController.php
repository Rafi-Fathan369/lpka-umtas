<?php

namespace App\Http\Controllers\PublicWebsite;

use App\Actions\PublicWebsite\SavePublicContentAction;
use App\Enums\OrmawaCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicWebsite\SavePublicContentRequest;
use App\Models\Division;
use App\Models\OrganizationMember;
use App\Models\PostCategory;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\PublicWebsite\PublicContentRegistry;
use App\Services\PublicWebsite\PublicMedia;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class PublicContentController extends Controller
{
    public function __construct(private PublicContentRegistry $registry) {}

    public function index(string $section): View
    {
        Gate::authorize('managePublicContent', [User::class, $section]);

        $query = $this->registry->model($section)->newQuery();
        if ($section === 'services-page') {
            $query->where('key', 'institution');
        }
        if ($section === 'organization') {
            $query->with('parent')->orderBy('sort_order')->orderBy('id');
        } else {
            $query->latest('updated_at');
        }

        return view('public-content.index', ['section' => $section, 'registry' => $this->registry, 'records' => $query->paginate(20)]);
    }

    public function create(string $section): View
    {
        Gate::authorize('managePublicContent', [User::class, $section]);
        abort_unless($this->registry->canCreate($section), 403);

        return $this->form($section, $this->registry->model($section));
    }

    public function edit(string $section, string $record): View
    {
        Gate::authorize('managePublicContent', [User::class, $section]);

        return $this->form($section, $this->registry->model($section)->newQuery()->findOrFail($record));
    }

    private function form(string $section, Model $record): View
    {
        if ($section === 'services-page') {
            abort_unless($record->getAttribute('key') === 'institution', 404);
        }
        $actor = auth()->user();

        return view('public-content.form', ['section' => $section, 'record' => $record, 'registry' => $this->registry,
            'recoverable' => $actor instanceof User && $actor->can('managePublicContent', [User::class, 'news']) && $actor->can('managePublicContent', [User::class, 'settings']) ? array_slice(app(PublicMedia::class)->recoverable(), 0, 100, true) : [],
            'choices' => ['category' => OrmawaCategory::options(), 'category_id' => PostCategory::orderBy('name')->pluck('name', 'id')->all(), 'division_id' => Division::orderBy('name')->pluck('name', 'id')->all(), 'parent_id' => OrganizationMember::where('id', '!=', $record->getKey() ?? 0)->orderBy('sort_order')->pluck('position', 'id')->all(), 'status' => ['DRAFT' => 'Draf', 'PUBLISHED' => 'Publikasi']]]);
    }

    public function store(SavePublicContentRequest $request, SavePublicContentAction $action): RedirectResponse
    {
        return $this->save($request, $action);
    }

    public function update(SavePublicContentRequest $request, SavePublicContentAction $action): RedirectResponse
    {
        return $this->save($request, $action);
    }

    private function save(SavePublicContentRequest $request, SavePublicContentAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $section = $request->section();
        try {
            $record = $action->execute($section, $request->record() ?? $this->registry->model($section), $actor, $request->validated());
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('PUBLIC_CONTENT_SAVE_FAILED', ['exception_type' => class_basename($exception)]);

            return back()->withInput($request->except(array_merge($this->registry->uploadFields($section), ['_token', 'password', 'receipt_secret'])))->withErrors(['media' => 'Konten belum tersimpan. Periksa berkas atau coba kembali; berkas sebelumnya tetap dipertahankan.']);
        }

        return to_route('public-content.edit', [$section, $record->getKey()])->with('status', 'Konten berhasil disimpan. Periksa gambar tersimpan di preview; gambar publik mengikuti status publikasi.');
    }

    public function destroy(string $section, string $record): RedirectResponse
    {
        Gate::authorize('managePublicContent', [User::class, $section]);
        abort_unless(in_array($section, ['news', 'downloads', 'organization'], true), 403);
        DB::transaction(function () use ($record, $section): void {
            $model = $this->registry->model($section)->newQuery()->whereKey($record)->lockForUpdate()->firstOrFail();
            if ($model instanceof OrganizationMember && $model->children()->exists()) {
                throw ValidationException::withMessages(['organization' => 'Pindahkan anggota di bawah jabatan ini terlebih dahulu sebelum menghapusnya.']);
            }
            $model->delete();
            app(AuditRecorder::class)->record('PUBLIC_CONTENT_DELETED', auth()->user() instanceof User ? auth()->user() : null, $model, metadata: ['section' => $section]);
        });
        Log::notice('PUBLIC_CONTENT_DELETED', ['actor_id' => auth()->id(), 'section' => $section, 'subject_id' => $record]);

        return to_route('public-content.index', $section)->with('status', $section === 'organization' ? 'Data struktur berhasil dihapus.' : 'Konten dihapus dari publikasi.');
    }
}
