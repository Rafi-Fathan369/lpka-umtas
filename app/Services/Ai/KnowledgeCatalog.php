<?php

namespace App\Services\Ai;

use App\DTOs\Ai\KnowledgeDocument;
use App\Enums\ServiceFormProfile;
use App\Models\Division;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Post;
use App\Models\ServiceType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class KnowledgeCatalog
{
    public const TYPES = ['page', 'faq', 'division', 'service', 'post'];

    /** @return Builder<Page>|Builder<Faq>|Builder<Division>|Builder<ServiceType>|Builder<Post> */
    private function query(string $type): Builder
    {
        return match ($type) {
            'page' => Page::published()->whereIn('slug', ['tentang-lpka', 'visi-misi', 'struktur-organisasi', 'tugas-fungsi', 'panduan']),
            'faq' => Faq::where('is_active', true),
            'division' => Division::active(),
            'service' => ServiceType::publiclyAvailable()->with(['division', 'requirements']),
            'post' => Post::published(),
            default => throw new \InvalidArgumentException('Sumber tidak diizinkan.'),
        };
    }

    /** @return LengthAwarePaginator<int, Page>|LengthAwarePaginator<int, Faq>|LengthAwarePaginator<int, Division>|LengthAwarePaginator<int, ServiceType>|LengthAwarePaginator<int, Post> */
    public function candidates(string $type): LengthAwarePaginator
    {
        return $this->query($type)->orderBy('id')->paginate(20)->withQueryString();
    }

    /** @return list<int> */
    public function starterIds(string $type): array
    {
        return array_values($this->query($type)->orderBy('id')->limit(25)->pluck('id')->map(fn ($id) => (int) $id)->all());
    }

    public function resolve(string $type, int $id): ?KnowledgeDocument
    {
        if (! in_array($type, self::TYPES, true)) {
            return null;
        }
        $model = $this->query($type)->whereKey($id)->first();
        if (! $model) {
            return null;
        }
        [$title, $content, $url] = match (true) {
            $model instanceof Page => [$model->title, $model->content, $model->slug === 'panduan' ? route('public.guide') : route('public.profile', $model->slug)],
            $model instanceof Faq => [$model->question, $model->question."\n".$model->answer, route('public.faq')],
            $model instanceof Division => [$model->name, $model->description."\n".$model->duties, route('public.division', $model->slug)],
            $model instanceof Post => [$model->title, $model->excerpt."\n".$model->content, route('public.article', $model->slug)],
            $model instanceof ServiceType => [$model->name, $this->serviceContent($model), route('public.service', $model->slug)],
        };
        $text = html_entity_decode(strip_tags((string) $content), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return new KnowledgeDocument($type, $id, mb_substr((string) $title, 0, 255), mb_substr($text, 0, AiLimits::get('source_chars', 20000, 30000)), $url);
    }

    private function serviceContent(ServiceType $service): string
    {
        // Put the channel first so bounded content always changes when intake changes.
        $intake = $service->acceptsInternalSubmissions()
            ? 'Pengajuan melalui sistem internal LPKA.'
            : 'Isi formulir eksternal melalui halaman layanan. Respons eksternal tidak dilacak atau disetujui melalui sistem LPKA.';
        $requirements = $service->acceptsInternalSubmissions()
            ? $service->requirements->map(fn ($r) => $r->name.' — '.($r->is_required ? 'Wajib' : 'Opsional').': '.$r->description)->implode("\n")
            : '';

        if ($service->form_profile === ServiceFormProfile::CORRESPONDENCE) {
            $intake = 'Kirim Surat melalui satu formulir publik tanpa login, satu PDF dan kunci tanda terima untuk cek status. Buka halaman layanan untuk tautan Kirim Surat.';
        }

        return $service->submission_method->label()."\n".$intake."\n".$service->name."\n".($service->division_id === null ? 'LPKA / tingkat lembaga' : $service->division->name)."\n".$service->description."\n".$requirements;
    }
}
