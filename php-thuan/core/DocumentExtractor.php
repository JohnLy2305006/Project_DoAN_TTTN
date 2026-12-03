<?php

declare(strict_types=1);

class DocumentExtractor
{
    public static function extractTextLines(string $filePath, string $ext): array
    {
        $ext = strtolower($ext);

        return match ($ext) {
            'pdf' => self::extractPdfLines($filePath),
            'docx' => self::extractDocxLines($filePath),
            'odt' => self::extractOdtLines($filePath),
            'rtf' => self::extractRtfLines($filePath),
            'html', 'htm', 'xml' => self::extractHtmlOrXmlLines($filePath),
            'doc' => self::extractLegacyDocLines($filePath),
            'pptx' => self::extractPptxFlatLines($filePath),
            'txt', 'md', 'log', 'csv', 'tsv' => self::extractPlainTextLines($filePath),
            default => self::extractPlainTextFallback($filePath),
        };
    }

    public static function extractPlainTextLines(string $filePath): array
    {
        $raw = file_get_contents($filePath);
        if ($raw === false) {
            return [];
        }
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252,ISO-8859-1');
        }
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];

        return array_values(array_map('trim', $lines));
    }

    private static function extractPlainTextFallback(string $filePath): array
    {
        $raw = file_get_contents($filePath);
        if ($raw === false || $raw === '' || str_contains($raw, "\x00")) {
            return [];
        }

        return self::extractPlainTextLines($filePath);
    }

    public static function extractPdfLines(string $filePath): array
    {
        $raw = file_get_contents($filePath);
        if ($raw === false || $raw === '') {
            return [];
        }

        $objects = self::parsePdfObjects($raw);
        $cmapsByObj = [];
        $fontToCmapObj = [];
        $boldFontObjs = [];
        $fallbackCmap = [];

        foreach ($objects as $objId => $body) {
            if (preg_match('/\/ToUnicode\s+(\d+)\s+\d+\s+R/', $body, $fm)) {
                $fontToCmapObj[$objId] = (int) $fm[1];
            }
            if (preg_match('/\/(?:BaseFont|FontName)\s*\/[^\s\/>]*Bold/i', $body)) {
                $boldFontObjs[$objId] = true;
            }
            $stream = self::decodePdfObjectStream($body);
            if ($stream !== null && (str_contains($stream, 'beginbfchar') || str_contains($stream, 'beginbfrange'))) {
                $cmap = [];
                self::parsePdfCMap($stream, $cmap);
                if (! empty($cmap)) {
                    $cmapsByObj[$objId] = $cmap;
                    if (empty($fallbackCmap)) {
                        $fallbackCmap = $cmap;
                    }
                }
            }
        }

        $textBlocks = [];
        $usedContentObjs = [];

        // Duyệt theo từng /Page để khớp đúng bảng mã /F1, /F2... của từng trang
        foreach ($objects as $body) {
            if (! preg_match('/\/Type\s*\/Page\b(?!s)/', $body)) {
                continue;
            }
            [$pageFontCmaps, $pageBoldFonts] = self::resolvePageFontResources($body, $objects, $fontToCmapObj, $cmapsByObj, $boldFontObjs);
            $contentRefs = self::resolvePageContentRefs($body, $objects);
            $pageStream = '';
            foreach ($contentRefs as $cObjId) {
                $usedContentObjs[$cObjId] = true;
                if (! isset($objects[$cObjId])) {
                    continue;
                }
                $stream = self::decodePdfObjectStream($objects[$cObjId]);
                if ($stream !== null && str_contains($stream, 'BT') && str_contains($stream, 'ET')) {
                    $pageStream .= "\n" . self::stripPdfHeaderFooterArtifacts($stream);
                }
            }
            if ($pageStream !== '') {
                $extracted = self::extractTextFromPdfContentStream($pageStream, $pageFontCmaps, $fallbackCmap, $pageBoldFonts);
                if ($extracted !== '') {
                    $textBlocks[] = $extracted;
                }
            }
        }

        // Fallback cho PDF đơn giản không có cấu trúc /Type /Page chuẩn
        if (empty($textBlocks)) {
            foreach ($objects as $objId => $body) {
                if (isset($usedContentObjs[$objId])) {
                    continue;
                }
                $stream = self::decodePdfObjectStream($body);
                if ($stream !== null && str_contains($stream, 'BT') && str_contains($stream, 'ET')) {
                    $extracted = self::extractTextFromPdfContentStream(
                        self::stripPdfHeaderFooterArtifacts($stream),
                        [],
                        $fallbackCmap
                    );
                    if ($extracted !== '') {
                        $textBlocks[] = $extracted;
                    }
                }
            }
            if (empty($textBlocks)) {
                foreach (self::extractPdfStreams($raw) as $stream) {
                    if (str_contains($stream, 'BT') && str_contains($stream, 'ET')) {
                        $extracted = self::extractTextFromPdfContentStream($stream, [], $fallbackCmap);
                        if ($extracted !== '') {
                            $textBlocks[] = $extracted;
                        }
                    }
                }
            }
        }

        $combined = implode("\n", $textBlocks);
        if (trim($combined) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $combined) ?: [];
        $result = [];
        foreach ($lines as $line) {
            $cleaned = trim(preg_replace('/[ \t]+/', ' ', $line) ?? $line);
            if ($cleaned !== '') {
                $result[] = $cleaned;
            }
        }

        return $result;
    }

    private static function parsePdfObjects(string $raw): array
    {
        $objects = [];
        if (preg_match_all('/(?:^|\r|\n)(\d+)\s+\d+\s+obj\b(.*?)endobj/s', $raw, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $objects[(int) $m[1]] = $m[2];
            }
        }

        return $objects;
    }

    private static function decodePdfObjectStream(string $body): ?string
    {
        if (! preg_match('/<<(.*?)>>\s*stream\r?\n(.*?)\r?\n?endstream/s', $body, $m)) {
            return null;
        }
        $dict = $m[1];
        $data = $m[2];
        if (preg_match('/\/FlateDecode\b/i', $dict)) {
            $decoded = @gzuncompress($data);
            if ($decoded === false) {
                $decoded = @gzinflate($data);
            }
            if ($decoded === false && strlen($data) > 2) {
                $decoded = @gzinflate(substr($data, 2));
            }
            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $data;
    }

    private static function resolvePageFontResources(
        string $pageBody,
        array $objects,
        array $fontToCmapObj,
        array $cmapsByObj,
        array $boldFontObjs
    ): array {
        $resText = $pageBody;
        if (preg_match('/\/Resources\s+(\d+)\s+\d+\s+R/', $pageBody, $rm)) {
            $resText = $objects[(int) $rm[1]] ?? $pageBody;
        }
        $fontBlock = $resText;
        if (preg_match('/\/Font\s+(\d+)\s+\d+\s+R/', $resText, $fm)) {
            $fontBlock = $objects[(int) $fm[1]] ?? $resText;
        } elseif (preg_match('/\/Font\s*<<(.*?)>>/s', $resText, $fm)) {
            $fontBlock = $fm[1];
        }

        $cmaps = [];
        $bolds = [];
        if (preg_match_all('/\/([A-Za-z0-9_.\-]+)\s+(\d+)\s+\d+\s+R/', $fontBlock, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $fontName = $m[1];
                $fontObjId = (int) $m[2];
                if (isset($fontToCmapObj[$fontObjId])) {
                    $cmapObjId = $fontToCmapObj[$fontObjId];
                    if (isset($cmapsByObj[$cmapObjId])) {
                        $cmaps[$fontName] = $cmapsByObj[$cmapObjId];
                    }
                }
                if (isset($boldFontObjs[$fontObjId])) {
                    $bolds[$fontName] = true;
                }
            }
        }

        return [$cmaps, $bolds];
    }

    private static function stripPdfHeaderFooterArtifacts(string $stream): string
    {
        if (! str_contains($stream, '/Artifact')) {
            return $stream;
        }
        $pattern = '/\/Artifact\s*<<(?:(?!(?:BDC|BMC)).)*?\/Subtype\s*\/(?:Header|Footer)\b.*?>>\s*BDC\b/s';
        $result = '';
        $cursor = 0;
        $len = strlen($stream);

        while ($cursor < $len && preg_match($pattern, $stream, $m, PREG_OFFSET_CAPTURE, $cursor)) {
            $startPos = $m[0][1];
            $afterBdc = $startPos + strlen($m[0][0]);
            $result .= substr($stream, $cursor, $startPos - $cursor);

            $depth = 1;
            $scan = $afterBdc;
            while ($depth > 0 && preg_match('/\b(BDC|BMC|EMC)\b/', $stream, $tm, PREG_OFFSET_CAPTURE, $scan)) {
                $tag = $tm[1][0];
                $scan = $tm[0][1] + strlen($tag);
                if ($tag === 'EMC') {
                    $depth--;
                } else {
                    $depth++;
                }
            }
            $cursor = ($depth === 0) ? $scan : $afterBdc;
        }
        $result .= substr($stream, $cursor);

        return $result;
    }

    private static function resolvePageContentRefs(string $pageBody, array $objects): array
    {
        $refs = [];
        if (preg_match('/\/Contents\s*\[(.*?)\]/s', $pageBody, $m)) {
            if (preg_match_all('/(\d+)\s+\d+\s+R/', $m[1], $rm)) {
                foreach ($rm[1] as $id) {
                    $refs[] = (int) $id;
                }
            }
        } elseif (preg_match('/\/Contents\s+(\d+)\s+\d+\s+R/', $pageBody, $m)) {
            $objId = (int) $m[1];
            if (isset($objects[$objId]) && preg_match('/^\s*\[(.*?)\]/s', $objects[$objId], $arrM)) {
                if (preg_match_all('/(\d+)\s+\d+\s+R/', $arrM[1], $rm)) {
                    foreach ($rm[1] as $id) {
                        $refs[] = (int) $id;
                    }
                }
            } else {
                $refs[] = $objId;
            }
        }

        return $refs;
    }

    private static function extractPdfStreams(string $raw): array
    {
        $streams = [];
        if (! preg_match_all('/<<(.*?)>>\s*stream\r?\n(.*?)\r?\n?endstream/s', $raw, $matches, PREG_SET_ORDER)) {
            return $streams;
        }

        foreach ($matches as $m) {
            $dict = $m[1];
            $data = $m[2];
            if (preg_match('/\/FlateDecode\b/i', $dict)) {
                $decoded = @gzuncompress($data);
                if ($decoded === false) {
                    $decoded = @gzinflate($data);
                }
                if ($decoded === false && strlen($data) > 2) {
                    $decoded = @gzinflate(substr($data, 2));
                }
                if ($decoded !== false) {
                    $data = $decoded;
                }
            }
            $streams[] = $data;
        }

        return $streams;
    }

    private static function parsePdfCMap(string $stream, array &$cmap): void
    {
        if (preg_match_all('/beginbfchar\s*(.*?)\s*endbfchar/s', $stream, $blocks)) {
            foreach ($blocks[1] as $block) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $block, $pairs, PREG_SET_ORDER)) {
                    foreach ($pairs as $p) {
                        $src = strtoupper($p[1]);
                        $cmap[$src] = self::hexUtf16ToUtf8($p[2]);
                    }
                }
            }
        }

        if (preg_match_all('/beginbfrange\s*(.*?)\s*endbfrange/s', $stream, $blocks)) {
            foreach ($blocks[1] as $block) {
                // Dạng 1: <start> <end> [<dst0> <dst1> ...]
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*\[(.*?)\]/s', $block, $arrRanges, PREG_SET_ORDER)) {
                    foreach ($arrRanges as $r) {
                        $start = (int) hexdec($r[1]);
                        $end = (int) hexdec($r[2]);
                        $padLen = strlen($r[1]);
                        if (preg_match_all('/<([0-9A-Fa-f]+)>/', $r[3], $dstItems)) {
                            $idx = 0;
                            $limit = min($end, $start + count($dstItems[1]) - 1);
                            for ($c = $start; $c <= $limit; $c++) {
                                $srcHex = strtoupper(str_pad(dechex($c), $padLen, '0', STR_PAD_LEFT));
                                $cmap[$srcHex] = self::hexUtf16ToUtf8($dstItems[1][$idx++]);
                            }
                        }
                    }
                    $block = preg_replace('/<[0-9A-Fa-f]+>\s*<[0-9A-Fa-f]+>\s*\[.*?\]/s', '', $block) ?? $block;
                }

                // Dạng 2: <start> <end> <dstStart>
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $block, $ranges, PREG_SET_ORDER)) {
                    foreach ($ranges as $r) {
                        $start = (int) hexdec($r[1]);
                        $end = (int) hexdec($r[2]);
                        $dst = (int) hexdec($r[3]);
                        $padLen = strlen($r[1]);
                        $dstLen = strlen($r[3]);
                        $limit = min($end, $start + 512);
                        for ($c = $start; $c <= $limit; $c++) {
                            $srcHex = strtoupper(str_pad(dechex($c), $padLen, '0', STR_PAD_LEFT));
                            $dstHex = str_pad(dechex($dst + ($c - $start)), $dstLen, '0', STR_PAD_LEFT);
                            $cmap[$srcHex] = self::hexUtf16ToUtf8($dstHex);
                        }
                    }
                }
            }
        }
    }

    private static function hexUtf16ToUtf8(string $hex): string
    {
        $hex = preg_replace('/[^0-9A-Fa-f]/', '', $hex) ?? '';
        if ($hex === '') {
            return '';
        }
        if (strlen($hex) % 2 !== 0) {
            $hex = '0' . $hex;
        }
        $bin = @hex2bin($hex);
        if ($bin === false) {
            return '';
        }
        if (strlen($bin) >= 2 && strlen($bin) % 2 === 0) {
            $utf8 = @mb_convert_encoding($bin, 'UTF-8', 'UTF-16BE');
            if ($utf8 !== false) {
                return $utf8;
            }
        }

        return @mb_convert_encoding($bin, 'UTF-8', 'Windows-1252') ?: '';
    }

    private static function extractTextFromPdfContentStream(
        string $stream,
        array $fontCmaps,
        array $fallbackCmap,
        array $boldFonts = []
    ): string {
        if (! preg_match_all('/BT\b(.*?)ET\b/s', $stream, $btMatches)) {
            return '';
        }

        $lines = [];
        $currSegs = [];
        $activeFont = '';
        $fontSize = 12.0;
        $pageLastY = null;
        $prevBlockX = null;
        $prevBlockText = '';
        $prevBlockFontSize = 12.0;

        $flushLine = function () use (&$lines, &$currSegs, &$prevBlockX, &$prevBlockText): void {
            if (empty($currSegs)) {
                $prevBlockX = null;
                $prevBlockText = '';
                return;
            }
            $rawLine = '';
            $totalNonSpace = 0;
            $boldNonSpace = 0;
            $annotated = '';
            $prevBold = false;
            foreach ($currSegs as [$txt, $isBold]) {
                $rawLine .= $txt;
                $compact = preg_replace('/\s+/u', '', $txt) ?? '';
                $cLen = mb_strlen($compact);
                $totalNonSpace += $cLen;
                if ($isBold) {
                    $boldNonSpace += $cLen;
                }
                if ($isBold && ! $prevBold && preg_match('/^\s*([a-fA-F][\.\):])/u', $txt)) {
                    $annotated .= preg_replace('/^(\s*)([a-fA-F][\.\):])/u', '$1*$2', $txt, 1) ?? $txt;
                } else {
                    $annotated .= $txt;
                }
                $prevBold = $isBold;
            }
            $trimmed = trim(preg_replace('/[ \t]+/', ' ', $rawLine) ?? $rawLine);
            if ($trimmed !== '') {
                $annotatedTrimmed = trim(preg_replace('/[ \t]+/', ' ', $annotated) ?? $annotated);
                // Nếu cả dòng phương án (bắt đầu bằng a./b./...) được in đậm -> đánh dấu * đầu dòng
                if (preg_match('/^[a-fA-F][\.\):]/u', $trimmed)
                    && ! str_starts_with($annotatedTrimmed, '*')
                    && $totalNonSpace > 0
                    && ($boldNonSpace / $totalNonSpace) >= 0.7) {
                    $annotatedTrimmed = '*' . $annotatedTrimmed;
                }
                $lines[] = $annotatedTrimmed;
            }
            $currSegs = [];
            $prevBlockX = null;
            $prevBlockText = '';
        };

        $appendText = function (string $txt, bool $isBold) use (&$currSegs): void {
            if ($txt === '') {
                return;
            }
            if (! empty($currSegs)) {
                $lastIdx = count($currSegs) - 1;
                if ($currSegs[$lastIdx][1] === $isBold) {
                    $currSegs[$lastIdx][0] .= $txt;
                    return;
                }
            }
            $currSegs[] = [$txt, $isBold];
        };

        $estimateWidth = static function (string $text, float $fs): float {
            $w = 0.0;
            $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($chars as $ch) {
                if ($ch === ' ' || $ch === "\t") {
                    $w += 0.25 * $fs;
                } elseif (str_contains('ilI1.,:;!|()[]\'"', $ch)) {
                    $w += 0.28 * $fs;
                } elseif (preg_match('/^[A-ZÀÁÂÃÈÉÊÌÍÒÓÔÕÙÚĂĐĨŨƠƯẠ-ỸMW@]$/u', $ch)) {
                    $w += 0.68 * $fs;
                } else {
                    $w += 0.50 * $fs;
                }
            }
            return $w;
        };

        foreach ($btMatches[1] as $block) {
            $tokens = self::tokenizePdfTextBlock($block, $fontCmaps, $fallbackCmap, $activeFont, $boldFonts);
            $usedTm = false;
            $blockX = null;
            $blockText = '';
            $pendingGapCheck = false;
            foreach ($tokens as $tok) {
                if ($tok['type'] === 'op') {
                    $op = $tok['val'];
                    if ($op === 'Tf' && isset($tok['size']) && $tok['size'] > 0) {
                        $fontSize = (float) $tok['size'];
                    } elseif ($op === 'T*' || $op === "'" || $op === '"') {
                        $flushLine();
                    } elseif (($op === 'Td' || $op === 'TD') && isset($tok['y']) && abs($tok['y']) > 0.5) {
                        $flushLine();
                    } elseif ($op === 'Tm' && isset($tok['y'])) {
                        $usedTm = true;
                        $blockX = $tok['x'] ?? null;
                        if ($pageLastY !== null && abs($tok['y'] - $pageLastY) > 2.0) {
                            $flushLine();
                        } elseif (! empty($currSegs) && $blockX !== null) {
                            $pendingGapCheck = true;
                        }
                        $pageLastY = $tok['y'];
                    }
                } elseif ($tok['type'] === 'text') {
                    if ($pendingGapCheck && $tok['val'] !== '' && $prevBlockX !== null && $blockX !== null) {
                        $pendingGapCheck = false;
                        $endsWithSpace = (bool) preg_match('/\s$/u', $prevBlockText);
                        $startsWithSpace = (bool) preg_match('/^\s/u', $tok['val']);
                        if (! $endsWithSpace && ! $startsWithSpace) {
                            $expectedEnd = $prevBlockX + $estimateWidth($prevBlockText, $prevBlockFontSize);
                            $gap = $blockX - $expectedEnd;
                            $isListPrefix = (bool) preg_match('/^[a-fA-F][\.\):]$/u', trim($prevBlockText));
                            if ($gap > 0.65 * $fontSize || ($isListPrefix && ($blockX - $prevBlockX) > 0.9 * $fontSize)) {
                                $appendText(' ', ! empty($tok['bold']));
                            }
                        }
                    }
                    $blockText .= $tok['val'];
                    $appendText($tok['val'], ! empty($tok['bold']));
                }
            }
            if (! $usedTm) {
                $flushLine();
                $pageLastY = null;
            } elseif ($blockX !== null) {
                $prevBlockX = $blockX;
                $prevBlockText = $blockText;
                $prevBlockFontSize = $fontSize;
            }
        }
        $flushLine();

        return implode("\n", $lines);
    }

    private static function tokenizePdfTextBlock(
        string $block,
        array $fontCmaps,
        array $fallbackCmap,
        string &$activeFont,
        array $boldFonts = []
    ): array {
        $tokens = [];
        $len = strlen($block);
        $i = 0;
        $numBuffer = [];
        $lastName = '';

        $currentCmap = function () use ($fontCmaps, $fallbackCmap, &$activeFont): array {
            if ($activeFont !== '' && isset($fontCmaps[$activeFont])) {
                return $fontCmaps[$activeFont];
            }
            return $fallbackCmap;
        };
        $isCurrentBold = static function () use ($boldFonts, &$activeFont): bool {
            return $activeFont !== '' && ! empty($boldFonts[$activeFont]);
        };

        while ($i < $len) {
            $ch = $block[$i];

            if ($ch === ' ' || $ch === "\t" || $ch === "\r" || $ch === "\n") {
                $i++;
                continue;
            }

            if ($ch === '%') {
                while ($i < $len && $block[$i] !== "\n" && $block[$i] !== "\r") {
                    $i++;
                }
                continue;
            }

            if ($ch === '/') {
                if (preg_match('/^\/([A-Za-z0-9_.\-]+)/', substr($block, $i), $nm)) {
                    $lastName = $nm[1];
                    $i += strlen($nm[0]);
                } else {
                    $i++;
                }
                continue;
            }

            if ($ch === '(') {
                [$lit, $nextPos] = self::readPdfLiteralString($block, $i);
                $i = $nextPos;
                $tokens[] = ['type' => 'text', 'val' => self::decodePdfLiteral($lit), 'bold' => $isCurrentBold()];
                continue;
            }

            if ($ch === '<' && ($i + 1 >= $len || $block[$i + 1] !== '<')) {
                $end = strpos($block, '>', $i + 1);
                if ($end === false) {
                    break;
                }
                $hex = substr($block, $i + 1, $end - $i - 1);
                $i = $end + 1;
                $tokens[] = ['type' => 'text', 'val' => self::decodePdfHex($hex, $currentCmap()), 'bold' => $isCurrentBold()];
                continue;
            }

            if ($ch === '[') {
                $i++;
                $arrText = '';
                $cmap = $currentCmap();
                while ($i < $len && $block[$i] !== ']') {
                    if ($block[$i] === '(') {
                        [$lit, $nextPos] = self::readPdfLiteralString($block, $i);
                        $i = $nextPos;
                        $arrText .= self::decodePdfLiteral($lit);
                    } elseif ($block[$i] === '<') {
                        $end = strpos($block, '>', $i + 1);
                        if ($end === false) {
                            $i = $len;
                            break;
                        }
                        $hex = substr($block, $i + 1, $end - $i - 1);
                        $i = $end + 1;
                        $arrText .= self::decodePdfHex($hex, $cmap);
                    } elseif (preg_match('/^-?\d+(?:\.\d+)?/', substr($block, $i), $nm)) {
                        if ((float) $nm[0] < -220) {
                            $arrText .= ' ';
                        }
                        $i += strlen($nm[0]);
                    } else {
                        $i++;
                    }
                }
                if ($i < $len && $block[$i] === ']') {
                    $i++;
                }
                $tokens[] = ['type' => 'text', 'val' => $arrText, 'bold' => $isCurrentBold()];
                continue;
            }

            if (preg_match('/^[+-]?(?:\d+\.?\d*|\.\d+)/', substr($block, $i), $nm)) {
                $numBuffer[] = (float) $nm[0];
                if (count($numBuffer) > 6) {
                    array_shift($numBuffer);
                }
                $i += strlen($nm[0]);
                continue;
            }

            if (preg_match('/^[A-Za-z\*\'\"]+/', substr($block, $i), $om)) {
                $op = $om[0];
                $i += strlen($op);
                if ($op === 'Tf' && $lastName !== '') {
                    $activeFont = $lastName;
                }
                $entry = ['type' => 'op', 'val' => $op];
                if ($op === 'Tf' && count($numBuffer) >= 1) {
                    $entry['size'] = $numBuffer[count($numBuffer) - 1];
                } elseif (($op === 'Td' || $op === 'TD') && count($numBuffer) >= 2) {
                    $entry['y'] = $numBuffer[count($numBuffer) - 1];
                } elseif ($op === 'Tm' && count($numBuffer) >= 6) {
                    $entry['x'] = $numBuffer[count($numBuffer) - 2];
                    $entry['y'] = $numBuffer[count($numBuffer) - 1];
                }
                $numBuffer = [];
                $tokens[] = $entry;
                continue;
            }

            $i++;
        }

        return $tokens;
    }

    private static function readPdfLiteralString(string $s, int $start): array
    {
        $len = strlen($s);
        $i = $start + 1;
        $depth = 1;
        $out = '';

        while ($i < $len && $depth > 0) {
            $c = $s[$i];
            if ($c === '\\') {
                if ($i + 1 >= $len) {
                    break;
                }
                $next = $s[$i + 1];
                if ($next === 'n') {
                    $out .= "\n";
                    $i += 2;
                } elseif ($next === 'r') {
                    $out .= "\r";
                    $i += 2;
                } elseif ($next === 't') {
                    $out .= "\t";
                    $i += 2;
                } elseif ($next === 'b' || $next === 'f') {
                    $i += 2;
                } elseif ($next >= '0' && $next <= '7') {
                    $oct = substr($s, $i + 1, 3);
                    if (preg_match('/^[0-7]{1,3}/', $oct, $om)) {
                        $out .= chr(octdec($om[0]) & 0xFF);
                        $i += 1 + strlen($om[0]);
                    } else {
                        $i += 2;
                    }
                } elseif ($next === "\r" || $next === "\n") {
                    $i += ($next === "\r" && ($s[$i + 2] ?? '') === "\n") ? 3 : 2;
                } else {
                    $out .= $next;
                    $i += 2;
                }
                continue;
            }
            if ($c === '(') {
                $depth++;
                $out .= $c;
            } elseif ($c === ')') {
                $depth--;
                if ($depth > 0) {
                    $out .= $c;
                }
            } else {
                $out .= $c;
            }
            $i++;
        }

        return [$out, $i];
    }

    private static function decodePdfLiteral(string $lit): string
    {
        if (str_starts_with($lit, "\xFE\xFF")) {
            return @mb_convert_encoding(substr($lit, 2), 'UTF-8', 'UTF-16BE') ?: '';
        }
        if (mb_check_encoding($lit, 'UTF-8')) {
            return $lit;
        }

        return @mb_convert_encoding($lit, 'UTF-8', 'Windows-1252') ?: $lit;
    }

    private static function decodePdfHex(string $hex, array $cmap): string
    {
        $clean = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', $hex) ?? '');
        if ($clean === '') {
            return '';
        }

        if (! empty($cmap)) {
            $out = '';
            $len = strlen($clean);
            $step = isset($cmap[substr($clean, 0, 4)]) ? 4 : 2;
            for ($i = 0; $i < $len; $i += $step) {
                $chunk = substr($clean, $i, $step);
                if (isset($cmap[$chunk])) {
                    $out .= $cmap[$chunk];
                } elseif ($step === 4 && isset($cmap[substr($chunk, 0, 2)])) {
                    $out .= $cmap[substr($chunk, 0, 2)];
                } else {
                    $out .= self::hexUtf16ToUtf8($chunk);
                }
            }
            return $out;
        }

        return self::hexUtf16ToUtf8($clean);
    }

    public static function extractDocxLines(string $filePath): array
    {
        if (! class_exists('ZipArchive')) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $xmlContent = $zip->getFromName('word/document.xml');
        $numberingXml = $zip->getFromName('word/numbering.xml');
        $zip->close();

        if ($xmlContent === false) {
            return [];
        }

        $numMap = $numberingXml !== false ? self::parseDocxNumbering($numberingXml) : [];

        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xmlContent);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded) {
            return [];
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $lines = [];
        $listCounters = [];
        $paragraphs = $xpath->query('//w:body/w:p | //w:body/w:tbl//w:p');
        if ($paragraphs !== false) {
            foreach ($paragraphs as $p) {
                $prefix = '';
                $isLetteredList = false;
                $numIdNode = $xpath->query('./w:pPr/w:numPr/w:numId/@w:val', $p)->item(0);
                if ($numIdNode !== null) {
                    $numId = trim((string) $numIdNode->nodeValue);
                    $ilvlNode = $xpath->query('./w:pPr/w:numPr/w:ilvl/@w:val', $p)->item(0);
                    $ilvl = $ilvlNode !== null ? trim((string) $ilvlNode->nodeValue) : '0';
                    if (isset($numMap[$numId][$ilvl])) {
                        $spec = $numMap[$numId][$ilvl];
                        $index = $listCounters[$numId][$ilvl] ?? (int) ($spec['start'] ?? 1);
                        $listCounters[$numId][$ilvl] = $index + 1;
                        $formatted = self::formatDocxListLabel($spec, $index);
                        if ($formatted !== '') {
                            $prefix = $formatted . ' ';
                            $isLetteredList = in_array($spec['fmt'] ?? '', ['lowerLetter', 'upperLetter'], true);
                        }
                    }
                }

                $pBoldDefault = self::hasDocxBoldFlag($xpath, './w:pPr/w:rPr/w:b', $p);
                $runs = $xpath->query('.//w:r', $p);
                $buf = '';
                $totalNonSpace = 0;
                $boldNonSpace = 0;

                if ($runs !== false && $runs->length > 0) {
                    foreach ($runs as $run) {
                        $bNodes = $xpath->query('./w:rPr/w:b', $run);
                        $isRunBold = ($bNodes !== false && $bNodes->length > 0)
                            ? self::hasDocxBoldFlag($xpath, './w:rPr/w:b', $run)
                            : $pBoldDefault;

                        $runNodes = $xpath->query('.//w:t | .//w:tab | .//w:br', $run);
                        $runText = '';
                        if ($runNodes !== false) {
                            foreach ($runNodes as $node) {
                                if ($node->localName === 'tab') {
                                    $runText .= ' ';
                                } elseif ($node->localName === 'br') {
                                    $runText .= "\n";
                                } else {
                                    $runText .= $node->textContent;
                                }
                            }
                        }
                        if ($runText === '') {
                            continue;
                        }
                        $compact = preg_replace('/\s+/u', '', $runText) ?? '';
                        $cLen = mb_strlen($compact);
                        $totalNonSpace += $cLen;
                        if ($isRunBold) {
                            $boldNonSpace += $cLen;
                        }
                        if ($isRunBold && ! $isLetteredList && preg_match('/^\s*([a-fA-F][\.\):])/u', $runText)) {
                            $runText = preg_replace('/^(\s*)([a-fA-F][\.\):])/u', '$1*$2', $runText, 1) ?? $runText;
                        }
                        $buf .= $runText;
                    }
                } else {
                    $textNodes = $xpath->query('.//w:t | .//w:tab | .//w:br', $p);
                    if ($textNodes !== false) {
                        foreach ($textNodes as $node) {
                            if ($node->localName === 'tab') {
                                $buf .= ' ';
                            } elseif ($node->localName === 'br') {
                                $buf .= "\n";
                            } else {
                                $buf .= $node->textContent;
                            }
                        }
                    }
                }

                $rawTrimmed = trim($buf);
                if ($rawTrimmed === '') {
                    continue;
                }

                // Nếu đoạn là câu hỏi mới (Câu N: hoặc N:), reset counter nếu một numId được tái sử dụng
                if ($prefix === '' && preg_match('/^(?:(?:Câu|Cau|Question|Q|Bài|Bai)\s+\d+\s*[:.\)]|\d+\s*[:.\)])/iu', $rawTrimmed)) {
                    $listCounters = [];
                }

                if ($prefix !== '') {
                    $isMajorityBold = $totalNonSpace > 0 && ($boldNonSpace / $totalNonSpace) >= 0.7;
                    $fullLine = ($isLetteredList && $isMajorityBold ? '*' : '') . $prefix . $rawTrimmed;
                    $lines[] = $fullLine;
                    continue;
                }

                foreach (explode("\n", $buf) as $part) {
                    $trimmed = trim($part);
                    if ($trimmed === '') {
                        continue;
                    }
                    if (! str_starts_with($trimmed, '*')
                        && preg_match('/^[a-fA-F][\.\):]/u', $trimmed)
                        && ! preg_match('/\s+[b-fB-F][\.\):]/u', $trimmed)
                        && $totalNonSpace > 0
                        && ($boldNonSpace / $totalNonSpace) >= 0.7) {
                        $trimmed = '*' . $trimmed;
                    }
                    $lines[] = $trimmed;
                }
            }
        }

        return $lines;
    }

    private static function parseDocxNumbering(string $xml): array
    {
        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (! $loaded) {
            return [];
        }

        $xp = new DOMXPath($dom);
        $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $abstracts = [];
        $absNodes = $xp->query('//w:abstractNum');
        if ($absNodes !== false) {
            foreach ($absNodes as $abs) {
                $absId = $abs->getAttribute('w:abstractNumId');
                $lvls = [];
                foreach ($xp->query('./w:lvl', $abs) ?: [] as $lvl) {
                    $ilvl = $lvl->getAttribute('w:ilvl');
                    $fmt = $xp->evaluate('string(./w:numFmt/@w:val)', $lvl);
                    $txt = $xp->evaluate('string(./w:lvlText/@w:val)', $lvl);
                    $startRaw = $xp->evaluate('string(./w:start/@w:val)', $lvl);
                    $lvls[$ilvl] = [
                        'fmt' => $fmt !== '' ? $fmt : 'decimal',
                        'txt' => $txt !== '' ? $txt : '%1.',
                        'start' => is_numeric($startRaw) ? (int) $startRaw : 1,
                    ];
                }
                $abstracts[$absId] = $lvls;
            }
        }

        $map = [];
        $numNodes = $xp->query('//w:num');
        if ($numNodes !== false) {
            foreach ($numNodes as $num) {
                $numId = $num->getAttribute('w:numId');
                $absId = $xp->evaluate('string(./w:abstractNumId/@w:val)', $num);
                $levels = $abstracts[$absId] ?? [];
                foreach ($xp->query('./w:lvlOverride', $num) ?: [] as $ov) {
                    $ilvl = $ov->getAttribute('w:ilvl');
                    $startOverride = $xp->evaluate('string(./w:startOverride/@w:val)', $ov);
                    if (is_numeric($startOverride) && isset($levels[$ilvl])) {
                        $levels[$ilvl]['start'] = (int) $startOverride;
                    }
                }
                $map[$numId] = $levels;
            }
        }

        return $map;
    }

    private static function formatDocxListLabel(array $spec, int $index): string
    {
        $fmt = (string) ($spec['fmt'] ?? '');
        $txt = (string) ($spec['txt'] ?? '%1.');
        if ($fmt === 'bullet' || $fmt === 'none' || $index < 1) {
            return '';
        }

        $token = match ($fmt) {
            'lowerLetter' => chr(ord('a') + (($index - 1) % 26)),
            'upperLetter' => chr(ord('A') + (($index - 1) % 26)),
            'decimal' => (string) $index,
            default => '',
        };
        if ($token === '') {
            return '';
        }

        $label = str_replace('%1', $token, $txt);
        return trim($label);
    }

    private static function hasDocxBoldFlag(DOMXPath $xpath, string $query, DOMNode $context): bool
    {
        $nodes = $xpath->query($query, $context);
        if ($nodes === false || $nodes->length === 0) {
            return false;
        }
        $el = $nodes->item(0);
        if (! $el instanceof DOMElement) {
            return false;
        }
        $val = strtolower(trim($el->getAttribute('w:val')));
        return $val !== '0' && $val !== 'false';
    }

    public static function extractOdtLines(string $filePath): array
    {
        if (! class_exists('ZipArchive')) {
            return [];
        }
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }
        $xml = $zip->getFromName('content.xml');
        $zip->close();
        if ($xml === false) {
            return [];
        }

        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (! $loaded) {
            return [];
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('text', 'urn:oasis:names:tc:opendocument:xmlns:text:1.0');
        $nodes = $xpath->query('//text:p | //text:h');
        $lines = [];
        if ($nodes !== false) {
            foreach ($nodes as $n) {
                $txt = trim($n->textContent);
                if ($txt !== '') {
                    $lines[] = $txt;
                }
            }
        }

        return $lines;
    }

    public static function extractOdsRows(string $filePath): array
    {
        if (! class_exists('ZipArchive')) {
            return [];
        }
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }
        $xml = $zip->getFromName('content.xml');
        $zip->close();
        if ($xml === false) {
            return [];
        }

        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (! $loaded) {
            return [];
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('table', 'urn:oasis:names:tc:opendocument:xmlns:table:1.0');
        $rowNodes = $xpath->query('//table:table[1]/table:table-row');
        $rows = [];
        if ($rowNodes !== false) {
            foreach ($rowNodes as $r) {
                $cells = $xpath->query('./table:table-cell', $r);
                $rowArr = [];
                if ($cells !== false) {
                    foreach ($cells as $c) {
                        $repeat = max(1, (int) ($c->getAttribute('table:number-columns-repeated') ?: 1));
                        $val = trim($c->textContent);
                        if ($repeat > 16 && $val === '') {
                            continue;
                        }
                        for ($k = 0; $k < min($repeat, 20); $k++) {
                            $rowArr[] = $val;
                        }
                    }
                }
                if (! empty(array_filter($rowArr, fn ($v) => $v !== ''))) {
                    $rows[] = $rowArr;
                }
            }
        }

        return $rows;
    }

    public static function extractRtfLines(string $filePath): array
    {
        $raw = file_get_contents($filePath);
        if ($raw === false) {
            return [];
        }
        $raw = str_replace(["\\par\r\n", "\\par\n", "\\par ", "\\par", "\\line "], "\n", $raw);
        $raw = preg_replace_callback('/\\\\u(-?\d+)\??/', function ($m): string {
            $code = (int) $m[1];
            if ($code < 0) {
                $code += 65536;
            }
            return mb_chr($code, 'UTF-8') ?: '';
        }, $raw) ?? $raw;
        $raw = preg_replace_callback('/\\\\\'([0-9a-fA-F]{2})/', function ($m): string {
            return @mb_convert_encoding(chr((int) hexdec($m[1])), 'UTF-8', 'Windows-1252') ?: '';
        }, $raw) ?? $raw;
        $raw = preg_replace('/\{\\\\\*[^{}]*\}/', '', $raw) ?? $raw;
        $raw = preg_replace('/\\\\[a-zA-Z]+-?\d* ?/', '', $raw) ?? $raw;
        $raw = str_replace(['{', '}'], '', $raw);

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        return array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));
    }

    public static function extractHtmlOrXmlLines(string $filePath): array
    {
        $raw = file_get_contents($filePath);
        if ($raw === false) {
            return [];
        }
        $raw = preg_replace('#<(?:script|style)\b[^>]*>.*?</(?:script|style)>#is', '', $raw) ?? $raw;
        $raw = preg_replace('#<(?:br|/p|/div|/li|/tr|/h[1-6])\b[^>]*>#i', "\n", $raw) ?? $raw;
        $plain = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = preg_split('/\r\n|\r|\n/', $plain) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));
    }

    public static function extractLegacyDocLines(string $filePath): array
    {
        $raw = file_get_contents($filePath);
        if ($raw === false || $raw === '') {
            return [];
        }

        // Trích xuất chuỗi UTF-16LE có thể đọc được trong tài liệu Word cũ (.doc)
        $chunks = [];
        if (preg_match_all('/(?:[\x20-\x7E]\x00|[\x00-\xFF][\x01-\x1F]){8,}/', $raw, $m)) {
            foreach ($m[0] as $bin) {
                $utf8 = @mb_convert_encoding($bin, 'UTF-8', 'UTF-16LE');
                if ($utf8 !== false) {
                    $clean = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', ' ', $utf8) ?? '');
                    if ($clean !== '') {
                        $chunks[] = $clean;
                    }
                }
            }
        }
        $combined = str_replace("\r", "\n", implode("\n", $chunks));
        $lines = preg_split('/\r\n|\r|\n/', $combined) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));
    }

    private static function extractPptxFlatLines(string $filePath): array
    {
        $slides = self::extractPptxSlides($filePath);
        $lines = [];
        foreach ($slides as $slide) {
            foreach ($slide['lines'] as $l) {
                $lines[] = $l;
            }
        }

        return $lines;
    }

    public static function extractPptxSlides(string $filePath): array
    {
        if (! class_exists('ZipArchive')) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $slideFiles = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && preg_match('#^ppt/slides/slide(\d+)\.xml$#', $name, $m)) {
                $slideFiles[(int) $m[1]] = $name;
            }
        }
        ksort($slideFiles);

        $slides = [];
        foreach ($slideFiles as $num => $entryName) {
            $xmlContent = $zip->getFromName($entryName);
            if ($xmlContent === false) {
                continue;
            }

            $dom = new DOMDocument();
            $prev = libxml_use_internal_errors(true);
            $loaded = $dom->loadXML($xmlContent);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);

            if (! $loaded) {
                continue;
            }

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
            $paras = $xpath->query('//a:p');
            $lines = [];
            if ($paras !== false) {
                foreach ($paras as $p) {
                    $tNodes = $xpath->query('.//a:t', $p);
                    $line = '';
                    if ($tNodes !== false) {
                        foreach ($tNodes as $t) {
                            $line .= $t->textContent;
                        }
                    }
                    $line = trim($line);
                    if ($line !== '') {
                        $lines[] = $line;
                    }
                }
            }
            $slides[] = [
                'slide' => $num,
                'lines' => $lines,
            ];
        }

        $zip->close();

        return $slides;
    }

    public static function extractXlsxRows(string $filePath): array
    {
        if (! class_exists('ZipArchive')) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $dom = new DOMDocument();
            $prev = libxml_use_internal_errors(true);
            if ($dom->loadXML($ssXml)) {
                $xpath = new DOMXPath($dom);
                $xpath->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $items = $xpath->query('//s:si');
                if ($items !== false) {
                    foreach ($items as $si) {
                        $tNodes = $xpath->query('.//s:t', $si);
                        $txt = '';
                        if ($tNodes !== false) {
                            foreach ($tNodes as $t) {
                                $txt .= $t->textContent;
                            }
                        }
                        $sharedStrings[] = $txt;
                    }
                }
            }
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($sheetXml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded) {
            return [];
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $rowNodes = $xpath->query('//s:sheetData/s:row');
        $rows = [];

        if ($rowNodes !== false) {
            foreach ($rowNodes as $rNode) {
                $rowArr = [];
                $cells = $xpath->query('./s:c', $rNode);
                if ($cells !== false) {
                    foreach ($cells as $c) {
                        $ref = (string) $c->getAttribute('r');
                        $colLetters = preg_replace('/\d+/', '', $ref) ?? 'A';
                        $colIdx = self::columnLettersToIndex($colLetters);
                        $type = (string) $c->getAttribute('t');
                        $val = '';

                        if ($type === 'inlineStr') {
                            $tNodes = $xpath->query('.//s:t', $c);
                            if ($tNodes !== false) {
                                foreach ($tNodes as $t) {
                                    $val .= $t->textContent;
                                }
                            }
                        } else {
                            $vNode = $xpath->query('./s:v', $c)?->item(0);
                            $rawVal = $vNode ? (string) $vNode->textContent : '';
                            if ($type === 's') {
                                $val = $sharedStrings[(int) $rawVal] ?? '';
                            } else {
                                $val = $rawVal;
                            }
                        }
                        $rowArr[$colIdx] = trim($val);
                    }
                }
                if (! empty($rowArr)) {
                    $maxCol = max(array_keys($rowArr));
                    $normalized = [];
                    for ($i = 0; $i <= $maxCol; $i++) {
                        $normalized[] = $rowArr[$i] ?? '';
                    }
                    $rows[] = $normalized;
                }
            }
        }

        return $rows;
    }

    private static function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }
}
