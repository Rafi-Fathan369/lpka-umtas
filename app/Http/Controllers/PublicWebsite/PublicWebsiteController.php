<?php

namespace App\Http\Controllers\PublicWebsite;

use App\Enums\OrmawaCategory;
use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Download;
use App\Models\Faq;
use App\Models\Ormawa;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\QuickLink;
use App\Models\ServiceType;
use App\Services\PublicWebsite\PublicSiteQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PublicWebsiteController extends Controller
{
    public function home(PublicSiteQuery $query): View
    {
        return view('public.home', $query->homepage());
    }

    public function profile(string $slug): View
    {
        abort_unless(in_array($slug, ['tentang-lpka', 'visi-misi', 'struktur-organisasi', 'tugas-fungsi'], true), 404);
        $page = Page::published()->where('slug', $slug)->firstOrFail();

        return view('public.page', compact('page'));
    }

    public function ormawas(Request $request): View
    {
        $category = $request->query('kategori');
        abort_if($category !== null && (! is_string($category) || OrmawaCategory::tryFrom($category) === null), 404);
        $query = Ormawa::active()->ordered();
        if ($category !== null) {
            $query->where('category', $category);
        }

        return view('public.ormawas', ['ormawas' => $query->paginate(12)->withQueryString(), 'selectedCategory' => $category]);
    }

    public function ormawa(string $slug): View
    {
        return view('public.ormawa', ['ormawa' => Ormawa::active()->where('slug', $slug)->firstOrFail()]);
    }

    public function division(string $slug): View
    {
        $division = Division::active()->where('slug', $slug)->firstOrFail();

        return view('public.division', [
            'division' => $division,
            'services' => ServiceType::publiclyAvailable()->where('division_id', $division->id)->orderBy('name')->get(['id', 'name', 'slug', 'description', 'allow_guest']),
            'posts' => Post::published()->where('division_id', $division->id)->with('category')->latest('published_at')->paginate(6),
        ]);
    }

    public function services(): View
    {
        return view('public.services', ['services' => ServiceType::publiclyAvailable()->with(['division', 'requirements', 'workflowSteps'])->withCount(['requirements', 'requirements as required_documents_count' => fn ($query) => $query->where('is_required', true)])->orderBy('name')->paginate(12)]);
    }

    public function service(string $slug): View
    {
        return view('public.service', ['service' => ServiceType::publiclyAvailable()->with(['division', 'requirements', 'workflowSteps'])->where('slug', $slug)->firstOrFail()]);
    }

    public function guide(): View
    {
        return view('public.page', ['page' => Page::published()->where('slug', 'panduan')->firstOrFail(), 'members' => collect()]);
    }

    public function faq(): View
    {
        return view('public.faq', ['faqs' => Faq::where('is_active', true)->orderBy('sort_order')->orderBy('id')->paginate(15)]);
    }

    public function news(Request $request): View
    {
        $category = $request->query('kategori');
        abort_if($category !== null && ! is_string($category), 404);
        $posts = Post::published()->with('category')->latest('published_at');
        if ($category) {
            $posts->whereHas('category', fn ($query) => $query->where('slug', $category));
        }

        return view('public.news', ['posts' => $posts->paginate(9)->withQueryString(), 'categories' => PostCategory::whereHas('posts', fn ($query) => $query->published())->orderBy('name')->get(), 'selectedCategory' => $category]);
    }

    public function article(string $slug): View
    {
        return view('public.article', ['post' => Post::published()->with('category')->where('slug', $slug)->firstOrFail()]);
    }

    public function portal(): View
    {
        return view('public.portal', ['links' => QuickLink::published()->orderBy('sort_order')->orderBy('id')->paginate(20)]);
    }

    public function downloads(): View
    {
        return view('public.downloads', ['downloads' => Download::published()->latest('published_at')->paginate(15, ['title', 'slug', 'description', 'category', 'file_size', 'published_at'])]);
    }

    public function contact(): View
    {
        return view('public.contact');
    }
}
