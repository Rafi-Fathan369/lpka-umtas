<?php

namespace App\Services\PublicWebsite;

use App\Models\Agenda;
use App\Models\Division;
use App\Models\OrganizationMember;
use App\Models\Ormawa;
use App\Models\Post;
use App\Models\ProposalFollowUp;
use App\Models\PublicSiteSetting;
use App\Models\QuickLink;
use App\Models\ServiceType;
use App\Services\Agendas\AgendaCalendarQuery;

class PublicSiteQuery
{
    /** @return list<int> */
    public function linkedLpjIds(): array
    {
        return array_values(ServiceType::whereNotNull('lpj_service_type_id')->pluck('lpj_service_type_id')
            ->merge(ProposalFollowUp::distinct()->pluck('lpj_service_type_id'))->unique()->map(fn ($id): int => (int) $id)->all());
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function catalogue(array $filters): array
    {
        $search = trim($filters['q'] ?? '');
        $division = $filters['bagian'] ?? '';
        $services = ServiceType::publiclyAvailable()->with(['division', 'requirements', 'workflowSteps'])
            ->withCount(['requirements', 'requirements as required_documents_count' => fn ($query) => $query->where('is_required', true)]);
        if ($search !== '') {
            $services->where(fn ($query) => $query->whereLike('name', '%'.$search.'%')->orWhereLike('code', '%'.$search.'%')->orWhereLike('description', '%'.$search.'%'));
        }
        if ($division === 'lpka') {
            $services->whereNull('division_id');
        } elseif ($division !== '') {
            $services->whereHas('division', fn ($query) => $query->where('code', $division));
        }

        return ['services' => $services->orderBy('name')->paginate(12)->withQueryString(), 'search' => $search,
            'selectedDivision' => $division, 'divisions' => Division::active()->orderBy('id')->get(['id', 'code', 'name']),
            'linkedLpjIds' => $this->linkedLpjIds()];
    }

    /** @return array<string, mixed> */
    public function division(Division $division): array
    {
        return [
            'linkedLpjIds' => $this->linkedLpjIds(),
            'division' => $division,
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

    /** @return array<string, mixed> */
    public function homepage(): array
    {
        $agendas = app(AgendaCalendarQuery::class)->homepage();

        return [
            'agendas' => $agendas,
            'homeCalendar' => app(HomepageCalendar::class)->present($agendas),
            'posts' => Post::published()->with('category:id,name')->latest('published_at')->orderByDesc('id')->limit(3)->get(['id', 'category_id', 'title', 'slug', 'excerpt', 'thumbnail', 'thumbnail_alt', 'published_at']),
        ];
    }
}
