<?php

namespace App\DTOs\Ai;

final readonly class AiResult
{
    public const NOTICE = 'Bantuan ini bersifat saran. Verifikasi akhir dilakukan oleh pemeriksa LPKA yang berwenang.';

    /** @param list<SourceReference> $sources
     * @param  list<string>  $suggestions
     */
    public function __construct(public string $status, public string $text, public array $sources = [], public array $suggestions = [], public string $kind = 'source') {}

    public function notice(): string
    {
        if ($this->kind === 'greeting') {
            return '';
        }

        return $this->kind === 'general' ? 'Jawaban pengetahuan umum dari AI, bukan keterangan resmi LPKA. Informasi terkini dan keputusan penting perlu diperiksa kembali.' : self::NOTICE;
    }
}
