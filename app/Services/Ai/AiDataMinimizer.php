<?php

namespace App\Services\Ai;

class AiDataMinimizer
{
    /** @param list<string|null> $identifiers */
    public function text(string $text, array $identifiers = []): string
    {
        foreach ($identifiers as $identifier) {
            if (is_string($identifier) && mb_strlen($identifier) >= 3) {
                $text = preg_replace('/'.preg_quote($identifier, '/').'/iu', '[identitas dihapus]', $text) ?? '';
            }
        }

        return trim(preg_replace('/[\w.+-]+@[\w.-]+\.[a-z]{2,}|\b(?:\+?\d[\s-]?){10,16}\b|\bNIM\s*[:=]?\s*\d{5,20}\b/iu', '[identitas dihapus]', $text) ?? '');
    }
}
