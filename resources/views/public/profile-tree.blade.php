<ul class="profile-tree {{ $depth === 0 ? 'profile-tree-root' : 'profile-tree-children' }} {{ ($supporting ?? false) ? 'profile-tree-support' : '' }}">
@foreach($nodes ?? $members->get($parentId, collect()) as $member)
    @if(!isset($visited[$member->id]))
        @php
            $portraitAvailable = app(\App\Services\PublicWebsite\PublicMedia::class)->path($member->photo) !== null;
            $initials = collect(preg_split('/\s+/u', trim($member->name ?: $member->position)) ?: [])->reject(fn ($word) => in_array($word, ['Ir.', 'Dr.', 'Drs.', 'Prof.'], true))->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
        @endphp
        <li>
            <article class="profile-member {{ $depth === 0 ? 'profile-member-head' : '' }}" data-profile-reveal data-profile-order="{{ $loop->index }}" data-profile-member>
                <div class="profile-member-portrait">
                    @if($portraitAvailable)<img src="{{ route('public.image', ['organization', $member->id]) }}" alt="{{ $member->photo_alt ?: 'Foto '.$member->name }}" width="400" height="520" loading="lazy" style="object-position:{{ (int) $member->photo_x }}% {{ (int) $member->photo_y }}%">
                    @else<span class="profile-member-initials" aria-label="Avatar inisial {{ $member->name ?: $member->position }}">{{ $initials }}</span>@endif
                </div>
                <div class="profile-member-info">
                    <p class="public-eyebrow">{{ ($supporting ?? false) ? 'Staf pendukung' : ($member->division?->code ?? 'LPKA UMTAS') }}</p>
                    <h2>{{ $member->name ?: $member->position }}</h2>
                    @if(filled($member->name))<p class="profile-member-position">{{ $member->position }}</p>@endif
                    @if(filled($member->description))<details class="profile-member-details"><summary>Ringkasan tugas <x-public-division-icon name="arrow" /></summary><p>{{ $member->description }}</p></details>@endif
                    @if($member->division?->is_active)<a class="profile-member-link" href="{{ route('public.division', $member->division->slug) }}">Kenali bagian {{ $member->division->code }} <x-public-division-icon name="arrow" /></a>@endif
                </div>
            </article>
            @if($members->has($member->id))
                @php
                    $childNodes = $members->get($member->id);
                    $divisionNodes = $childNodes->filter(fn ($child) => $child->division_id !== null);
                    $supportNodes = $childNodes->filter(fn ($child) => $child->division_id === null);
                @endphp
                @if($divisionNodes->isNotEmpty())@include('public.profile-tree', ['nodes' => $divisionNodes, 'parentId' => $member->id, 'visited' => $visited + [$member->id => true], 'depth' => $depth + 1, 'supporting' => false])@endif
                @if($supportNodes->isNotEmpty())<section class="profile-supporting" aria-label="Staf pendukung"><p class="profile-support-caption">Dukungan operasional <span>Di bawah koordinasi {{ $member->position }}</span></p>@include('public.profile-tree', ['nodes' => $supportNodes, 'parentId' => $member->id, 'visited' => $visited + [$member->id => true], 'depth' => $depth + 1, 'supporting' => true])</section>@endif
            @endif
        </li>
    @endif
@endforeach
</ul>
