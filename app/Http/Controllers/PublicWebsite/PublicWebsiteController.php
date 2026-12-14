<?php

namespace App\Http\Controllers\PublicWebsite;

use App\Enums\OrmawaCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicWebsite\PublicAchievementRequest;
use App\Http\Requests\PublicWebsite\ServiceCatalogueRequest;
use App\Models\Division;
use App\Models\Download;
use App\Models\Faq;
use App\Models\OrganizationMember;
use App\Models\Ormawa;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PublicSiteSetting;
use App\Models\QuickLink;
use App\Models\ServiceType;
use App\Services\PublicWebsite\PublicSiteQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicWebsiteController extends Controller
{
    public function home(PublicSiteQuery $query): Response
    {
        return response()->view('public.home', $query->homepage())->header('Cache-Control', 'no-store');
    }

    public function greeting(): View
    {
        $greeting = PublicSiteSetting::where('key', 'institution')->first();
        abort_unless($greeting?->hasPublishedGreeting(), 404);

        return view('public.greeting', compact('greeting'));
    }

    public function profile(string $slug): View|RedirectResponse
    {
        if ($slug === 'visi-misi') {
            return to_route('public.profile', 'tentang-lpka', 301);
        }
        abort_unless(in_array($slug, ['tentang-lpka', 'visi-misi', 'struktur-organisasi', 'tugas-fungsi'], true), 404);
        $page = Page::published()->where('slug', $slug)->firstOrFail();

        $members = collect();
        if ($slug === 'struktur-organisasi') {
            $members = OrganizationMember::with('division')->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()->groupBy('parent_id');
        }

        return view('public.profile', compact('page', 'members'));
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

    public function division(PublicAchievementRequest $request, string $slug, PublicSiteQuery $query): View|Response
    {
        $division = Division::active()->where('slug', $slug)->firstOrFail();

        $data = $query->division($division, $request->validated(), $request->user());

        return $division->code === 'PMB' ? response()->view('public.division', $data)->header('Cache-Control', 'no-store') : view('public.division', $data);
    }

    public function services(ServiceCatalogueRequest $request, PublicSiteQuery $query): View
    {
        return view('public.services', $query->catalogue($request->validated()));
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
