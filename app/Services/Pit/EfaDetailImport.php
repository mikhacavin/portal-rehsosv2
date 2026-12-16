<?php

namespace App\Services\Pit;

use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use ZipArchive;

class EfaDetailImport
{
    private const MONTHS = ['januari', 'februari', 'maret', 'april', 'mei', 'juni',
        'juli', 'agustus', 'september', 'oktober', 'november', 'desember'];

    private const LEVELS = [
        ['B', 'D', 'program', 'programName'], ['B', 'I', 'activity', 'activityName'],
        ['C', 'G', 'kro', 'kroName'], ['C', 'K', 'ro', 'roName'], ['E', 'J', 'component', 'componentName'],
        ['F', 'L', 'subcomponent', 'subcomponentName'], ['H', 'M', 'account', 'accountName'],
    ];

    private const METRICS = [
        'paguReference' => 'Q', 'lock' => 'S', 'previous' => 'W', 'current' => 'X',
        'cumulative' => 'Z', 'reportedBalance' => 'AE',
    ];

    public function parse(UploadedFile $file, string $code): array
    {
        if (! class_exists(ZipArchive::class)) {
            $this->fail('Server memerlukan ekstensi PHP ZipArchive untuk membaca XLSX.');
        }
        $archive = new ZipArchive;
        if ($archive->open($file->getPathname(), ZipArchive::RDONLY) !== true) {
            $this->fail('File bukan workbook XLSX yang dapat dibaca.');
        }
        try {
            $sheet = $this->xml($archive, 'xl/worksheets/sheet1.xml');
            $strings = $archive->locateName('xl/sharedStrings.xml') !== false ? $this->xml($archive, 'xl/sharedStrings.xml') : null;
        } finally {
            $archive->close();
        }
        $shared = [];
        if ($strings) {
            foreach ($strings->children() as $value) {
                $shared[] = $this->richText($value);
            }
        }

        $headers = [];
        $path = [];
        $rows = [];
        $total = null;
        $sums = array_fill_keys(array_keys(self::METRICS), 0);
        foreach ($sheet->sheetData->row as $row) {
            $index = (int) $row['r'];
            $cells = $this->values($row, $shared);
            if ($index <= 8) {
                $headers[$index] = $cells;

                continue;
            }
            if (strtoupper($cells['A'] ?? '') === 'JUMLAH SELURUHNYA') {
                if ($total !== null) {
                    $this->fail('Workbook memuat lebih dari satu total laporan.');
                }
                $total = $this->metrics($cells, $index, true);

                continue;
            }
            foreach (self::LEVELS as $level => [$codeColumn, $nameColumn, $field, $nameField]) {
                if (! isset($cells[$nameColumn], $cells[$codeColumn], $cells['Q'])) {
                    continue;
                }
                $path = array_slice($path, 0, $level);
                $pattern = $level === 6 ? '/\A[0-9]{6}\z/' : '/\A[A-Za-z0-9]+(?:\.[A-Za-z0-9]+)?\z/';
                if (count($path) !== $level || ! preg_match($pattern, $cells[$codeColumn])) {
                    $this->fail("Struktur kode hierarki eFA tidak dikenali pada baris {$index}.");
                }
                $path[$level] = [$field => $cells[$codeColumn], $nameField => $cells[$nameColumn]];
                if ($level !== 6) {
                    break;
                }
                $dimensions = array_merge(...$path);
                $id = hash('sha256', json_encode(array_map(fn (array $entry): string => reset($entry), $path), JSON_THROW_ON_ERROR));
                if (isset($rows[$id]) || count($rows) >= 20000) {
                    $this->fail("Akun eFA berulang pada hierarki yang sama atau jumlah akun melebihi batas pada baris {$index}.");
                }
                $amounts = $this->metrics($cells, $index);
                if ($amounts['cumulative'] !== $amounts['previous'] + $amounts['current']) {
                    $this->fail("Realisasi kumulatif eFA tidak cocok pada baris akun {$index}.");
                }
                foreach ($amounts as $amount => $value) {
                    $sums[$amount] += $value;
                }
                $rows[$id] = [
                    'id' => $id, 'key' => 'efa16:'.$id, ...$dimensions,
                    'type' => substr($dimensions['account'], 0, 2), ...$amounts, 'grain' => 'account',
                ];
                break;
            }
        }

        $title = $headers[1]['A'] ?? '';
        $period = $headers[3]['A'] ?? '';
        if (! preg_match('/\ALAPORAN KETERSEDIAAN DANA DETAIL TA (\d{4})\z/i', $title, $titleMatch)
            || ! preg_match('/\APeriode\s+([A-Za-z]+)\s+(\d{4})\z/i', $period, $periodMatch)
            || $periodMatch[2] !== $titleMatch[1]
            || ! str_starts_with(strtolower($headers[6]['A'] ?? ''), 'satuan kerja')
            || strtolower($headers[7]['R'] ?? '') !== 'pagu revisi'
            || strtolower($headers[7]['T'] ?? '') !== 'lock pagu') {
            $this->fail('Header Laporan eFA Detail 16 Segmen tidak dikenali.');
        }
        if (($headers[6]['O'] ?? '') !== $code) {
            $this->fail('Kode satker pada header eFA berbeda dari satker tujuan.');
        }
        $month = array_search(strtolower($periodMatch[1]), self::MONTHS, true);
        $year = (int) $titleMatch[1];
        if ($month === false || $year < 2000 || $year > 2100 || ! $rows || $total === null || $sums !== $total) {
            $this->fail('Periode eFA tidak valid atau jumlah baris akun berbeda dari total laporan.');
        }

        return [
            'year' => $year, 'date' => CarbonImmutable::create($year, $month + 1, 1)->endOfMonth()->toDateString(),
            'rows' => array_values($rows), 'count' => count($rows), 'archive' => null,
            'warnings' => ['Subtotal dan baris item dikecualikan. Seluruh metrik baris akun cocok dengan total laporan.'],
        ];
    }

    private function xml(ZipArchive $archive, string $name): SimpleXMLElement
    {
        $limit = 16000000;
        $stat = $archive->statName($name);
        if (! $stat || $stat['size'] > $limit) {
            $this->fail('Bagian workbook XLSX hilang atau melebihi batas ukuran.');
        }
        $data = $archive->getFromName($name, $limit);
        if ($data === false || str_contains($data, "\0") || preg_match('/<!\s*(?:DOCTYPE|ENTITY)/i', $data)) {
            $this->fail('Workbook tidak dapat dibaca atau struktur XML tidak didukung.');
        }
        $xml = simplexml_load_string($data, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($xml === false) {
            $this->fail('Struktur XML workbook tidak valid.');
        }

        return $xml;
    }

    private function values(SimpleXMLElement $row, array $shared): array
    {
        $values = [];
        foreach ($row->c as $cell) {
            $column = preg_replace('/[0-9]+$/', '', (string) $cell['r']);
            $value = match ((string) $cell['t']) {
                's' => $shared[(int) $cell->v] ?? '',
                'inlineStr' => $this->richText($cell->is),
                default => (string) $cell->v,
            };
            if ($column !== '' && trim($value) !== '') {
                $values[$column] = trim($value);
            }
        }

        return $values;
    }

    private function richText(SimpleXMLElement $node): string
    {
        $node->registerXPathNamespace('xlsx', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        return implode('', array_map(fn (SimpleXMLElement $text): string => (string) $text, $node->xpath('.//xlsx:t') ?: []));
    }

    private function metrics(array $cells, int $row, bool $total = false): array
    {
        $amounts = [];
        foreach (self::METRICS as $metric => $column) {
            $column = $total ? (['Z' => 'Y', 'AE' => 'AD'][$column] ?? $column) : $column;
            $amounts[$metric] = $this->rupiah($cells[$column] ?? '', $row);
        }

        return $amounts;
    }

    private function rupiah(string $value, int $row): int
    {
        if (! preg_match('/\A(-?)(\d{1,16})(?:\.(\d{1,16}))?(?:E([+-]?\d{1,2}))?\z/i', $value, $parts)) {
            $this->fail("Nominal eFA pada baris {$row} tidak dikenali.");
        }
        $fraction = $parts[3] ?? '';
        $scale = (int) ($parts[4] ?? 0) - strlen($fraction);
        $digits = $parts[2].$fraction;
        if ($scale < 0) {
            $tail = str_pad(substr($digits, $scale), -$scale, '0', STR_PAD_LEFT);
            if (trim($tail, '0') !== '') {
                $this->fail("Nominal eFA pada baris {$row} harus berupa rupiah bulat.");
            }
            $digits = substr($digits, 0, max(0, strlen($digits) + $scale));
        } else {
            $digits .= str_repeat('0', $scale);
        }
        $result = (int) ($parts[1].$digits);
        if (abs($result) > 9007199254740991) {
            $this->fail("Nominal eFA pada baris {$row} melebihi batas.");
        }

        return $result;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['source' => $message]);
    }
}
