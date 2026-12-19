<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use ZipArchive;

class DocxPreviewService
{
    private const MAX_XML_BYTES = 5242880; // 5 MB batas aman terhadap zip bomb

    /**
     * Ubah isi file .docx lokal menjadi HTML aman (semua teks di-escape)
     * tanpa bergantung pada layanan eksternal.
     */
    public static function toSafeHtml(string $filePath): ?string
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return null;
        }

        $xmlContent = self::extractEntryFromZip($filePath, 'word/document.xml');
        if ($xmlContent === null || trim($xmlContent) === '') {
            return null;
        }

        $dom = new DOMDocument();
        $prevUseErrors = libxml_use_internal_errors(true);
        try {
            // LIBXML_NONET mencegah external entity / network access (proteksi XXE)
            $loaded = $dom->loadXML($xmlContent, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prevUseErrors);
        }

        if (!$loaded) {
            return null;
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $bodyNodes = $xpath->query('/w:document/w:body');
        if ($bodyNodes === false || $bodyNodes->length === 0) {
            return null;
        }

        $body = $bodyNodes->item(0);
        if (!$body instanceof DOMElement) {
            return null;
        }

        $parts = [];
        foreach ($body->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }

            if ($child->localName === 'p') {
                $paragraphHtml = self::renderParagraph($child, $xpath);
                if ($paragraphHtml !== '') {
                    $parts[] = $paragraphHtml;
                }
            } elseif ($child->localName === 'tbl') {
                $tableHtml = self::renderTable($child, $xpath);
                if ($tableHtml !== '') {
                    $parts[] = $tableHtml;
                }
            }
        }

        if (empty($parts)) {
            return null;
        }

        return '<div class="sd-docx-content">' . implode("\n", $parts) . '</div>';
    }

    private static function renderParagraph(DOMElement $p, DOMXPath $xpath): string
    {
        $styleNode = $xpath->query('./w:pPr/w:pStyle/@w:val', $p)?->item(0);
        $styleVal = $styleNode ? strtolower((string) $styleNode->nodeValue) : '';
        $isList = ($xpath->query('./w:pPr/w:numPr', $p)?->length ?? 0) > 0;

        $inner = self::renderRuns($p, $xpath);
        if (trim(strip_tags($inner)) === '') {
            return '';
        }

        if (str_contains($styleVal, 'heading1') || $styleVal === 'title') {
            return '<h2 class="sd-docx-h1">' . $inner . '</h2>';
        }
        if (str_contains($styleVal, 'heading2') || $styleVal === 'subtitle') {
            return '<h3 class="sd-docx-h2">' . $inner . '</h3>';
        }
        if (str_contains($styleVal, 'heading3')) {
            return '<h4 class="sd-docx-h3">' . $inner . '</h4>';
        }
        if ($isList) {
            return '<p class="sd-docx-list">&bull;&nbsp;' . $inner . '</p>';
        }

        return '<p class="sd-docx-p">' . $inner . '</p>';
    }

    private static function renderRuns(DOMElement $container, DOMXPath $xpath): string
    {
        $runs = $xpath->query('.//w:r', $container);
        if ($runs === false || $runs->length === 0) {
            return '';
        }

        $html = '';
        foreach ($runs as $run) {
            if (!$run instanceof DOMElement) {
                continue;
            }

            $bold = ($xpath->query('./w:rPr/w:b[not(@w:val="0") and not(@w:val="false")]', $run)?->length ?? 0) > 0;
            $italic = ($xpath->query('./w:rPr/w:i[not(@w:val="0") and not(@w:val="false")]', $run)?->length ?? 0) > 0;
            $underline = ($xpath->query('./w:rPr/w:u[not(@w:val="none")]', $run)?->length ?? 0) > 0;

            $chunk = '';
            foreach ($run->childNodes as $node) {
                if (!$node instanceof DOMElement) {
                    continue;
                }
                if ($node->localName === 't') {
                    $chunk .= htmlspecialchars($node->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                } elseif ($node->localName === 'tab') {
                    $chunk .= '&emsp;';
                } elseif ($node->localName === 'br') {
                    $chunk .= '<br>';
                }
            }

            if ($chunk === '') {
                continue;
            }

            if ($bold) {
                $chunk = '<strong>' . $chunk . '</strong>';
            }
            if ($italic) {
                $chunk = '<em>' . $chunk . '</em>';
            }
            if ($underline) {
                $chunk = '<u>' . $chunk . '</u>';
            }

            $html .= $chunk;
        }

        return $html;
    }

    private static function renderTable(DOMElement $tbl, DOMXPath $xpath): string
    {
        $rows = $xpath->query('./w:tr', $tbl);
        if ($rows === false || $rows->length === 0) {
            return '';
        }

        $rowsHtml = '';
        foreach ($rows as $rowIndex => $tr) {
            if (!$tr instanceof DOMElement) {
                continue;
            }
            $cells = $xpath->query('./w:tc', $tr);
            if ($cells === false || $cells->length === 0) {
                continue;
            }

            $tag = $rowIndex === 0 ? 'th' : 'td';
            $cellsHtml = '';
            foreach ($cells as $tc) {
                if (!$tc instanceof DOMElement) {
                    continue;
                }
                $cellParts = [];
                $paragraphs = $xpath->query('./w:p', $tc);
                if ($paragraphs !== false) {
                    foreach ($paragraphs as $p) {
                        if ($p instanceof DOMElement) {
                            $text = self::renderRuns($p, $xpath);
                            if (trim(strip_tags($text)) !== '') {
                                $cellParts[] = $text;
                            }
                        }
                    }
                }
                $cellsHtml .= '<' . $tag . '>' . implode('<br>', $cellParts) . '</' . $tag . '>';
            }

            if ($cellsHtml !== '') {
                $rowsHtml .= '<tr>' . $cellsHtml . '</tr>';
            }
        }

        if ($rowsHtml === '') {
            return '';
        }

        return '<div class="sd-docx-table-wrap"><table class="sd-docx-table">' . $rowsHtml . '</table></div>';
    }

    /**
     * Ekstrak entry tertentu dari arsip ZIP (.docx) menggunakan ZipArchive jika tersedia,
     * atau pembaca ZIP pure-PHP (zlib) sebagai fallback jika ekstensi ext-zip tidak aktif.
     */
    private static function extractEntryFromZip(string $filePath, string $entryName): ?string
    {
        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($filePath) !== true) {
                return null;
            }
            try {
                $stat = $zip->statName($entryName);
                if ($stat === false || ($stat['size'] ?? 0) > self::MAX_XML_BYTES) {
                    return null;
                }
                $content = $zip->getFromName($entryName);
                return $content === false ? null : $content;
            } finally {
                $zip->close();
            }
        }

        // Fallback pure-PHP membaca Central Directory ZIP (mendukung method 0=stored dan 8=deflate)
        $data = @file_get_contents($filePath);
        if ($data === false || strlen($data) < 22) {
            return null;
        }

        $eocdPos = strrpos($data, "PK\x05\x06");
        if ($eocdPos === false || $eocdPos + 22 > strlen($data)) {
            return null;
        }

        $eocd = unpack('ventries/VcdSize/VcdOffset', substr($data, $eocdPos + 10, 10));
        if (!$eocd) {
            return null;
        }

        $offset = (int) $eocd['cdOffset'];
        $end = $offset + (int) $eocd['cdSize'];
        $dataLen = strlen($data);
        if ($offset < 0 || $end > $dataLen) {
            return null;
        }

        while ($offset + 46 <= $end) {
            if (substr($data, $offset, 4) !== "PK\x01\x02") {
                break;
            }

            $cd = unpack(
                'vmethod/vmodTime/vmodDate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/VlocalOffset',
                substr($data, $offset + 10, 36)
            );
            if (!$cd) {
                break;
            }

            $name = substr($data, $offset + 46, (int) $cd['nameLen']);
            $offset += 46 + (int) $cd['nameLen'] + (int) $cd['extraLen'] + (int) $cd['commentLen'];

            if ($name !== $entryName) {
                continue;
            }

            if ((int) $cd['uncompSize'] > self::MAX_XML_BYTES) {
                return null;
            }

            $localOffset = (int) $cd['localOffset'];
            if ($localOffset < 0 || $localOffset + 30 > $dataLen || substr($data, $localOffset, 4) !== "PK\x03\x04") {
                return null;
            }

            $lh = unpack('vnameLen/vextraLen', substr($data, $localOffset + 26, 4));
            if (!$lh) {
                return null;
            }

            $dataStart = $localOffset + 30 + (int) $lh['nameLen'] + (int) $lh['extraLen'];
            $compSize = (int) $cd['compSize'];
            if ($dataStart + $compSize > $dataLen) {
                return null;
            }

            $raw = substr($data, $dataStart, $compSize);
            $method = (int) $cd['method'];

            if ($method === 0) {
                return $raw;
            }
            if ($method === 8 && function_exists('gzinflate')) {
                $inflated = @gzinflate($raw);
                return $inflated === false ? null : $inflated;
            }

            return null;
        }

        return null;
    }
}
