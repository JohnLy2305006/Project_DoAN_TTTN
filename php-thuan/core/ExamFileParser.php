<?php

declare(strict_types=1);

class ExamFileParser
{
    public static function parse(string $filePath, string $ext): array
    {
        $ext = strtolower($ext);

        return match ($ext) {
            'json' => self::parseJson($filePath),
            'csv', 'tsv' => self::parseCsv($filePath, $ext === 'tsv' ? "\t" : null),
            'xlsx' => self::parseRows(DocumentExtractor::extractXlsxRows($filePath)),
            'ods' => self::parseRows(DocumentExtractor::extractOdsRows($filePath)),
            default => self::parseTextLines(DocumentExtractor::extractTextLines($filePath, $ext)),
        };
    }

    private static function parseJson(string $filePath): array
    {
        $raw = file_get_contents($filePath);
        if ($raw === false) {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }
        $list = isset($decoded['questions']) && is_array($decoded['questions'])
            ? $decoded['questions']
            : $decoded;

        $questions = [];
        foreach ($list as $item) {
            if (! is_array($item)) {
                continue;
            }
            $content = trim((string) ($item['noi_dung'] ?? $item['question'] ?? ''));
            if ($content === '') {
                continue;
            }
            $optsRaw = $item['phuong_an'] ?? $item['options'] ?? [];
            $options = [];
            $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
            if (is_array($optsRaw)) {
                $idx = 0;
                foreach ($optsRaw as $k => $v) {
                    $label = is_string($k) && preg_match('/^[A-F]$/i', $k)
                        ? strtoupper($k)
                        : ($letters[$idx] ?? null);
                    $val = trim((string) $v);
                    if ($label !== null && $val !== '') {
                        $options[$label] = $val;
                    }
                    $idx++;
                }
            }
            $ans = strtoupper(trim((string) ($item['dap_an_dung'] ?? $item['answer'] ?? '')));
            $questions[] = [
                'noi_dung' => $content,
                'loai_cau_hoi' => empty($options) ? 'tu_luan' : 'trac_nghiem',
                'phuong_an' => $options,
                'dap_an_dung' => $ans !== '' ? $ans : null,
                'giai_thich' => trim((string) ($item['giai_thich'] ?? $item['explanation'] ?? '')) ?: null,
                'diem' => max(0.25, (float) ($item['diem'] ?? $item['score'] ?? 1)),
            ];
        }

        return $questions;
    }

    private static function parseCsv(string $filePath, ?string $forcedDelimiter = null): array
    {
        $raw = file_get_contents($filePath);
        if ($raw === false) {
            return [];
        }
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252,ISO-8859-1');
        }

        $firstLine = strtok($raw, "\r\n") ?: '';
        $delimiter = $forcedDelimiter ?? (substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',');

        $rows = [];
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return [];
        }
        fwrite($handle, $raw);
        rewind($handle);
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (! empty(array_filter($row, fn ($v) => trim((string) $v) !== ''))) {
                $rows[] = array_map(fn ($v) => trim((string) $v), $row);
            }
        }
        fclose($handle);

        return self::parseRows($rows);
    }

    private static function parseRows(array $rows): array
    {
        if (empty($rows)) {
            return [];
        }

        $first = mb_strtolower(implode(' ', $rows[0]));
        if (str_contains($first, 'câu hỏi') || str_contains($first, 'cau hoi') || str_contains($first, 'nội dung') || str_contains($first, 'question') || str_contains($first, 'đáp án')) {
            array_shift($rows);
        }

        $questions = [];
        foreach ($rows as $row) {
            $content = trim((string) ($row[0] ?? ''));
            if ($content === '') {
                continue;
            }
            $options = [];
            $letters = ['A', 'B', 'C', 'D'];
            for ($i = 0; $i < 4; $i++) {
                $val = trim((string) ($row[$i + 1] ?? ''));
                if ($val !== '') {
                    $options[$letters[$i]] = $val;
                }
            }
            $ans = strtoupper(trim((string) ($row[5] ?? '')));
            if (in_array($ans, ['1', '2', '3', '4'], true)) {
                $ans = $letters[(int) $ans - 1] ?? $ans;
            }
            $explain = trim((string) ($row[6] ?? ''));
            $scoreRaw = str_replace(',', '.', trim((string) ($row[7] ?? '1')));
            $score = is_numeric($scoreRaw) && (float) $scoreRaw > 0 ? (float) $scoreRaw : 1.0;

            $questions[] = [
                'noi_dung' => $content,
                'loai_cau_hoi' => empty($options) ? 'tu_luan' : 'trac_nghiem',
                'phuong_an' => $options,
                'dap_an_dung' => $ans !== '' ? $ans : null,
                'giai_thich' => $explain !== '' ? $explain : null,
                'diem' => $score,
            ];
        }

        return $questions;
    }

    private static function parseTextLines(array $lines): array
    {
        $expanded = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                $expanded[] = '';
                continue;
            }
            // Tách trường hợp nhiều phương án nằm trên cùng một dòng: "A. ... B. ... C. ..." hoặc "a.Design b.Format..."
            if (preg_match('/^\*?[A-Fa-f]\*?[\.\):]/u', $line) && preg_match('/\s+\*?[B-Fb-f]\*?[\.\):]/u', $line)) {
                $parts = preg_split('/\s+(?=\*?[A-Fa-f]\*?[\.\):])/u', $line) ?: [$line];
                foreach ($parts as $p) {
                    $p = trim($p);
                    if ($p !== '') {
                        $expanded[] = $p;
                    }
                }
            } elseif (preg_match('/^(.*?)\s+(\*?[Aa]\*?[\.\):]\S?.*\s+\*?[Bb]\*?[\.\):].*)$/u', $line, $qm)) {
                // Dòng chứa cả phần hỏi lẫn dãy đáp án: "...slide? a.Design b.Format c.Insert d.Transitions"
                $qPart = trim($qm[1]);
                if ($qPart !== '') {
                    $expanded[] = $qPart;
                }
                $parts = preg_split('/\s+(?=\*?[A-Fa-f]\*?[\.\):])/u', trim($qm[2])) ?: [trim($qm[2])];
                foreach ($parts as $p) {
                    $p = trim($p);
                    if ($p !== '') {
                        $expanded[] = $p;
                    }
                }
            } elseif (preg_match('/^(.*?[:?\)])\s+(\*?[Aa]\*?[\.\):].*)$/u', $line, $qm)) {
                // Dòng câu hỏi có phương án A dính ngay cuối: "...tùy biến là: a.Save, Undo, Redo"
                $qPart = trim($qm[1]);
                if ($qPart !== '') {
                    $expanded[] = $qPart;
                }
                $optA = trim($qm[2]);
                if ($optA !== '') {
                    $expanded[] = $optA;
                }
            } else {
                $expanded[] = $line;
            }
        }

        $questions = [];
        $current = null;
        $hasExplicitQuestion = false;

        $flush = function () use (&$questions, &$current): void {
            if ($current === null) {
                return;
            }
            $current['noi_dung'] = trim($current['noi_dung']);
            if ($current['noi_dung'] !== '' && (! empty($current['phuong_an']) || ! empty($current['_explicit']))) {
                $current['loai_cau_hoi'] = empty($current['phuong_an']) ? 'tu_luan' : 'trac_nghiem';
                unset($current['_explicit']);
                $questions[] = $current;
            }
            $current = null;
        };

        $initQuestion = function (string $text, bool $explicit = false): array {
            $score = 1.0;
            if (preg_match('/\((\d+(?:[.,]\d+)?)\s*(?:điểm|diem|đ|pts?)\)/iu', $text, $sm)) {
                $score = max(0.25, (float) str_replace(',', '.', $sm[1]));
                $text = trim(str_replace($sm[0], '', $text));
            }
            return [
                'noi_dung' => $text,
                'loai_cau_hoi' => 'trac_nghiem',
                'phuong_an' => [],
                'dap_an_dung' => null,
                'giai_thich' => null,
                'diem' => $score,
                '_explicit' => $explicit,
            ];
        };

        foreach ($expanded as $line) {
            if ($line === '') {
                continue;
            }

            if (preg_match('/^(?:Câu|Cau|Question|Q|Bài|Bai)\s+\d+(?:\s*[:.\)]\s*|\s+)(.*)$/iu', $line, $m)
                || preg_match('/^\d+\s*:\s*(\D.*)$/u', $line, $m)
                || preg_match('/^\d+\s*[\.\)]\s+([^\d\/].*)$/u', $line, $m)) {
                $hasExplicitQuestion = true;
                $flush();
                $current = $initQuestion(trim($m[1]), true);
                continue;
            }

            if (preg_match('/^(\*?)\s*([A-Fa-f])\s*(\*?)\s*[\.\):\-]\s*(.*)$/u', $line, $m)) {
                if ($current === null) {
                    continue;
                }
                $letter = strtoupper($m[2]);
                $optText = trim($m[4]);
                $isStarred = ($m[1] === '*' || $m[3] === '*');
                if (str_starts_with($optText, '*')) {
                    $isStarred = true;
                    $optText = trim(substr($optText, 1));
                }
                $current['phuong_an'][$letter] = $optText;
                if ($isStarred && $current['dap_an_dung'] === null) {
                    $current['dap_an_dung'] = $letter;
                }
                continue;
            }

            if (preg_match('/^(?:\[)?(?:Đáp án|Dap an|ĐA|DA|Answer|Ans|Key)\s*(?:đúng|dung)?\s*[:\-]?\s*([A-Fa-f])(?:\])?$/iu', $line, $m)) {
                if ($current !== null) {
                    $current['dap_an_dung'] = strtoupper($m[1]);
                }
                continue;
            }

            if (preg_match('/^(?:Giải thích|Giai thich|Explanation|Gợi ý|Goi y)\s*[:\-]\s*(.+)$/iu', $line, $m)) {
                if ($current !== null) {
                    $current['giai_thich'] = trim($m[1]);
                }
                continue;
            }

            if (preg_match('/^Điểm\s*[:\-]\s*(\d+(?:[.,]\d+)?)$/iu', $line, $m)) {
                if ($current !== null) {
                    $current['diem'] = max(0.25, (float) str_replace(',', '.', $m[1]));
                }
                continue;
            }

            if ($current === null) {
                $current = $initQuestion($line, false);
            } elseif (empty($current['phuong_an'])) {
                $current['noi_dung'] .= "\n" . $line;
            } else {
                $keys = array_keys($current['phuong_an']);
                $lastKey = end($keys);
                if ($lastKey !== false) {
                    $current['phuong_an'][$lastKey] = trim($current['phuong_an'][$lastKey] . ' ' . $line);
                }
            }
        }

        // Nếu toàn bộ file không có đánh số câu nào (chỉ 1 đoạn tự luận thuần) thì vẫn giữ đoạn đó
        if (! $hasExplicitQuestion && $current !== null) {
            $current['_explicit'] = true;
        }
        $flush();

        return $questions;
    }
}

