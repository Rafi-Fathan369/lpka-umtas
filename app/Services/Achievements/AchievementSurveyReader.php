<?php

namespace App\Services\Achievements;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class AchievementSurveyReader
{
    /** Read the supplied questionnaire format without executing formulas or external links.
     * @return array<int, array<string, string>>
     */
    public function read(string $path): array
    {
        if (! is_file($path) || filesize($path) > 20971520) {
            throw new RuntimeException('Berkas XLSX tidak tersedia atau melebihi 20 MB.');
        }
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas bukan workbook XLSX yang dapat dibaca.');
        }
        try {
            $strings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                foreach ($this->xml($zip, 'xl/sharedStrings.xml')->xpath('//*[local-name()="si"]') ?: [] as $item) {
                    $strings[] = $this->text($item);
                }
            }
            $rows = [];
            foreach ($this->xml($zip, 'xl/worksheets/sheet1.xml')->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $row) {
                $number = (int) $row['r'];
                if ($number < 1 || $number > 10001) {
                    throw new RuntimeException('Nomor baris atau jumlah baris tidak didukung.');
                }
                $cells = [];
                foreach ($row->xpath('./*[local-name()="c"]') ?: [] as $cell) {
                    if ($cell->xpath('./*[local-name()="f"]')) {
                        throw new RuntimeException('Workbook impor harus berupa jawaban asli tanpa rumus.');
                    }
                    $values = $cell->xpath('./*[local-name()="v"]');
                    $value = $values ? (string) $values[0] : '';
                    if ((string) $cell['t'] === 's') {
                        $value = $strings[(int) $value] ?? '';
                    } elseif ((string) $cell['t'] === 'inlineStr') {
                        $value = $this->text($cell);
                    }
                    if ($value !== '') {
                        $column = preg_replace('/\d+/', '', (string) $cell['r']);
                        if (! is_string($column) || ! preg_match('/^[A-Z]{1,2}$/D', $column)) {
                            throw new RuntimeException('Kolom workbook tidak didukung.');
                        }
                        $cells[$column] = trim($value);
                    }
                }
                if ($cells !== []) {
                    $rows[$number] = $cells;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function xml(ZipArchive $zip, string $name): SimpleXMLElement
    {
        $stat = $zip->statName($name);
        if (! $stat || $stat['size'] > 20971520) {
            throw new RuntimeException('Bagian workbook tidak tersedia atau terlalu besar.');
        }
        $value = $zip->getFromName($name);
        if ($value === false || preg_match('/<!DOCTYPE|<!ENTITY/i', $value)) {
            throw new RuntimeException('XML workbook tidak aman.');
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($value, SimpleXMLElement::class, LIBXML_NONET);
            if (! $xml) {
                throw new RuntimeException('XML workbook tidak dapat dibaca.');
            }

            return $xml;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function text(SimpleXMLElement $element): string
    {
        return implode('', array_map(fn ($part) => (string) $part, $element->xpath('.//*[local-name()="t"]') ?: []));
    }
}
