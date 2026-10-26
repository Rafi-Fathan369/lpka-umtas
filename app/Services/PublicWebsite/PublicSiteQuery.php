<?php

namespace App\Services\PublicWebsite;

use App\Models\AchievementAcademicYear;
use App\Models\Agenda;
use App\Models\Division;
use App\Models\OrganizationMember;
use App\Models\Ormawa;
use App\Models\Page;
use App\Models\Post;
use App\Models\PublicSiteSetting;
use App\Models\QuickLink;
use App\Models\ServiceType;
use App\Models\User;
use App\Services\Achievements\AchievementLeaderboard;
use App\Services\Agendas\AgendaCalendarQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PublicSiteQuery
{
    /** A bounded preview of the same published catalogue; achievement intake has its own dashboard area.
     * @return Collection<int, ServiceType>
     */
    public function studentServices(): Collection
    {
        return $this->catalogueServices(true)
            ->with('division')->orderBy('name')->orderBy('id')->limit(6)->get();
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function catalogue(array $filters, bool $student = false): array
    {
        $search = trim($filters['q'] ?? '');
        $division = $filters['bagian'] ?? '';
        $services = $this->catalogueServices($student)->with(['division', 'requirements', 'workflowSteps'])
            ->withCount(['requirements', 'requirements as required_documents_count' => fn ($query) => $query->where('is_required', true)]);
        if ($search !== '') {
            $services->where(fn ($query) => $query->whereLike('name', '%'.$search.'%')->orWhereLike('code', '%'.$search.'%')->orWhereLike('description', '%'.$search.'%'));
        }
        if ($division === 'lpka') {
            $services->whereNull('division_id');
        } elseif ($division !== '') {
            $services->whereHas('division', fn ($query) => $query->where('code', $division));
        }

        return ['services' => $services->orderBy('name')->when($student, fn (Builder $query) => $query->orderBy('id'))->paginate(12)->withQueryString(), 'search' => $search,
            'selectedDivision' => $division, 'divisions' => Division::active()->orderBy('id')->get(['id', 'code', 'name'])];
    }

    /** @return Builder<ServiceType> */
    private function catalogueServices(bool $student): Builder
    {
        return ServiceType::publiclyAvailable()->when($student, fn (Builder $query) => $query->where('achievement_register_enabled', false));
    }

    public function studentService(string $slug): ServiceType
    {
        return $this->catalogueServices(true)->with(['division', 'requirements'])->where('slug', $slug)->firstOrFail();
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function division(Division $division, array $filters = [], ?User $viewer = null): array
    {
        return [
            'division' => $division,
            'publicAchievements' => $division->code === 'PMB' ? app(AchievementLeaderboard::class)->forPublic(filled($filters['academic_year_id'] ?? null) ? (int) $filters['academic_year_id'] : null, page: (int) ($filters['prestasi_page'] ?? 1), viewer: $viewer) : null,
            'managers' => OrganizationMember::where('is_active', true)->where('division_id', $division->id)
                ->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'position', 'photo', 'photo_alt']),
            'services' => ServiceType::publiclyAvailable()->where('division_id', $division->id)
                ->with(['division', 'requirements', 'workflowSteps'])->orderBy('name')->get(),
            'posts' => Post::published()->where('division_id', $division->id)->with('category:id,name')
                ->latest('published_at')->orderByDesc('id')->paginate(6, ['id', 'category_id', 'title', 'slug', 'excerpt', 'thumbnail', 'thumbnail_alt', 'published_at']),
            'agendas' => Agenda::published()->where('division_id', $division->id)
                ->where(fn ($query) => $query->where('start_at', '>=', now('UTC'))->orWhere('end_at', '>', now('UTC')))
                ->orderBy('start_at')->orderBy('id')->limit(3)->get(Agenda::PUBLIC_COLUMNS),
            // Presentation placement only: ORMAWA ownership and authorization remain unchanged.
            'ormawas' => $division->code === 'PMB' ? Ormawa::active()->ordered()->limit(6)
                ->get(['id', 'name', 'slug', 'category', 'abbreviation', 'logo', 'logo_alt', 'description']) : collect(),
        ];
    }

    /** @return array<string, mixed> */
    public function navigation(): array
    {
        $links = QuickLink::published()->orderBy('sort_order')->orderBy('id')->limit(6)->get(['id', 'name', 'url']);

        return [
            'site' => PublicSiteSetting::where('key', 'institution')->first(),
            'publicDivisions' => Division::active()->orderBy('id')->get(['id', 'slug', 'name', 'code']),
            'publicLinks' => $links,
            'publicSocialLinks' => $links->filter(function (QuickLink $link): bool {
                $host = strtolower((string) parse_url((string) $link->getAttribute('url'), PHP_URL_HOST));

                return in_array(preg_replace('/^www\./', '', $host), ['instagram.com', 'facebook.com', 'youtube.com', 'youtu.be', 'linkedin.com', 'x.com', 'twitter.com', 'tiktok.com'], true);
            }),
        ];
    }

    /** @return array{url: string, alt: string, x: int, y: int}|null */
    public function pageBanner(?PublicSiteSetting $site): ?array
    {
        $about = Page::published()->where('slug', 'tentang-lpka')
            ->first(['slug', 'banner_image', 'banner_alt', 'banner_x', 'banner_y']);
        $media = app(PublicMedia::class);

        if ($about && $media->path($about->banner_image) !== null) {
            return [
                'url' => route('public.image', ['profile', $about->slug]),
                'alt' => $about->banner_alt ?: 'Dokumentasi LPKA UMTAS',
                'x' => max(0, min(100, (int) ($about->banner_x ?? 50))),
                'y' => max(0, min(100, (int) ($about->banner_y ?? 50))),
            ];
        }

        if ($site && $media->path($site->hero_image) !== null) {
            return ['url' => route('public.image', ['hero', 'institution']),
                'alt' => $site->hero_alt ?: 'Dokumentasi LPKA UMTAS', 'x' => 50, 'y' => 50];
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function homepage(): array
    {
        $agendas = app(AgendaCalendarQuery::class)->homepage();
        $pmb = Division::active()->where('code', 'PMB')->first(['slug']);

        return [
            'agendas' => $agendas,
            'achievementPmbSlug' => $pmb?->slug,
            // The homepage needs only publication visibility for its link, never participant identities or scores.
            'publicAchievements' => $pmb ? ['visible' => AchievementAcademicYear::where('is_active', true)->first(['public_publication'])->public_publication ?? true] : null,
            'homeCalendar' => app(HomepageCalendar::class)->present($agendas),
            'posts' => Post::published()->with('category:id,name')->latest('published_at')->orderByDesc('id')->limit(3)->get(['id', 'category_id', 'title', 'slug', 'excerpt', 'thumbnail', 'thumbnail_alt', 'published_at']),
        ];
    }
}
