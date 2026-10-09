<?php

namespace App\Services\PublicWebsite;

use App\Models\Division;
use App\Models\Ormawa;
use App\Models\Post;
use App\Models\PublicSiteSetting;
use App\Models\QuickLink;
use App\Services\Agendas\AgendaCalendarQuery;

class PublicSiteQuery
{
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
        return [
            'agendas' => app(AgendaCalendarQuery::class)->homepage(),
            'ormawas' => Ormawa::active()->ordered()->limit(6)->get(['id', 'name', 'slug', 'category', 'abbreviation', 'logo', 'logo_alt']),
            'posts' => Post::published()->with('category:id,name')->latest('published_at')->limit(3)->get(['id', 'category_id', 'title', 'slug', 'excerpt', 'thumbnail', 'thumbnail_alt', 'published_at']),
        ];
    }
}
