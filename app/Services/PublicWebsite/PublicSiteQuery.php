<?php

namespace App\Services\PublicWebsite;

use App\Models\Division;
use App\Models\Download;
use App\Models\Post;
use App\Models\PublicSiteSetting;
use App\Models\QuickLink;
use App\Models\ServiceType;

class PublicSiteQuery
{
    /** @return array<string, mixed> */
    public function navigation(): array
    {
        return ['site' => PublicSiteSetting::where('key', 'institution')->first(), 'publicDivisions' => Division::active()->orderBy('id')->get(['id', 'slug', 'name', 'code'])];
    }

    /** @return array<string, mixed> */
    public function homepage(): array
    {
        return [
            'services' => ServiceType::available()->with('division:id,name')->orderBy('name')->limit(8)->get(['id', 'division_id', 'name', 'slug', 'description', 'allow_guest']),
            'divisions' => Division::active()->orderBy('id')->get(['id', 'slug', 'name', 'code', 'description']),
            'posts' => Post::published()->with('category:id,name')->latest('published_at')->limit(3)->get(['id', 'category_id', 'title', 'slug', 'excerpt', 'thumbnail', 'thumbnail_alt', 'published_at']),
            'links' => QuickLink::published()->orderBy('sort_order')->orderBy('id')->limit(6)->get(),
            'downloads' => Download::published()->latest('published_at')->limit(5)->get(['id', 'title', 'slug', 'category', 'file_size']),
        ];
    }
}
