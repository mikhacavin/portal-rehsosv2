<?php

namespace App\Services\Pit;

use App\Models\BudgetImportBatch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use JsonException;

class BudgetImportNormalizer
{
    public const TYPES = [
        'allocation' => 'Alokasi / Kertas kerja',
        'fa' => 'FA Detail (Template)',
        'fa16' => 'eFA Detail 16 Segmen',
        'output' => 'Target dan Capaian Output',
        'plan' => 'Rencana Penarikan Dana',
    ];

    private const TEXT = [
        'allocation' => ['id', 'program', 'programName', 'activity', 'activityName', 'kro', 'kroName', 'ro',
            'roName', 'component', 'componentName', 'subcomponent', 'account', 'accountName', 'item', 'fund'],
        'fa' => ['id'],
        'output' => ['id', 'ro', 'name', 'measure'],
        'plan' => ['id', 'name'],
    ];

    private const NUMBERS = [
        'allocation' => ['pagu', 'blokir', 'lock'],
        'fa' => ['paguReference', 'previous', 'current', 'lock'],
        'output' => ['target', 'actual', 'pcro'],
        'plan' => ['planned'],
    ];

    private const COA = ['program', 'activity', 'kro', 'ro', 'component', 'subcomponent', 'account', 'fund', 'id'];

    private const MAX_ROWS = 20000;

    private const MAX_NUMBER = 9007199254740991;

    public function headings(string $kind): array
    {
        return ['satker_code', ...self::TEXT[$kind], ...self::NUMBERS[$kind]];
    }

    /**
     * @return array{rows: array, warnings: list<string>}
     */
    public function normalize(UploadedFile $file, string $kind, string $code, int $year, string $date, string $basis, ?BudgetImportBatch $allocation): array
    {
        return $this->normalizeRows($this->read($file), $kind, $code, $year, $date, $basis, $allocation);
    }

    public function normalizeRows(array $rows, string $kind, string $code, int $year, string $date, string $basis = '', ?BudgetImportBatch $allocation = null): array
    {
        if (! $rows || count($rows) > self::MAX_ROWS) {
            $this->fail('File harus memuat antara 1 dan 20.000 baris data.');
        }

        $normalized = [];
        $warnings = [];
        $totals = [];
        $reference = $allocation ? DB::table('budget_import_rows')->where('budget_import_batch_id', $allocation->id)
            ->pluck('payload', 'source_key')->map(fn (string $payload): array => json_decode($payload, true, 512, JSON_THROW_ON_ERROR)) : collect();
        $outputs = [];
        foreach ($reference as $line) {
            $ro = json_encode([$line['program'], $line['activity'], $line['kro'], $line['ro']], JSON_THROW_ON_ERROR);
            $outputs[$line['ro']][$ro] = true;
        }

        foreach ($rows as $index => $source) {
            $number = $index + 1;
            if (! is_array($source) || array_is_list($source)) {
                $this->fail("Baris {$number} harus berisi kolom template.");
            }

            $metadata = ['satker_code' => $code, 'year' => $year, 'date' => $date];
            if ($kind === 'fa') {
                $metadata['basis'] = $basis;
            }
            $allowed = [...$this->headings($kind), ...array_keys($metadata)];
            if ($kind === 'fa') {
                $allowed[] = 'cumulative';
            }
            if (array_diff(array_keys($source), $allowed)) {
                $this->fail("Baris {$number} memuat kolom di luar template.");
            }
            foreach ($metadata as $field => $expected) {
                if ($field !== 'satker_code' && ! array_key_exists($field, $source)) {
                    continue;
                }
                $value = $source[$field] ?? null;
                if ((! is_string($value) && ! is_int($value)) || trim((string) $value) !== (string) $expected) {
                    $this->fail("Baris {$number}: {$field} wajib cocok dengan identitas impor.");
                }
            }

            $row = [];
            foreach (self::TEXT[$kind] as $field) {
                $value = $source[$field] ?? null;
                if (! is_string($value) || trim($value) === '' || ! mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > 500) {
                    $this->fail("Baris {$number}: {$field} harus berupa teks antara 1 dan 500 karakter.");
                }
                $row[$field] = trim($value);
            }
            if (! preg_match('/\A[A-Za-z0-9_.-]{1,80}\z/', $row['id']) || preg_match('/\A(?:sub[_-]?)?total\z/i', $row['id']) || isset($normalized[$row['id']])) {
                $this->fail("Baris {$number}: ID sumber tidak valid atau duplikat.");
            }

            foreach (self::NUMBERS[$kind] as $field) {
                $optional = match ($kind) {
                    'allocation' => $field === 'lock',
                    'output' => $field === 'pcro',
                    default => false,
                };
                $value = $source[$field] ?? null;
                $row[$field] = $optional && ($value === null || $value === '') ? null :
                    $this->number($value, $number, $field, $kind === 'fa' && $field === 'current');
            }

            if ($kind === 'allocation') {
                foreach (self::COA as $field) {
                    if (! preg_match('/\A[A-Za-z0-9_.-]{1,80}\z/', $row[$field])) {
                        $this->fail("Baris {$number}: kode {$field} tidak sesuai template.");
                    }
                }
                if (! preg_match('/\A\d{6}\z/', $row['account']) || $row['blokir'] > $row['pagu'] || $row['lock'] > $row['pagu']) {
                    $this->fail("Baris {$number}: akun, blokir, atau lock di luar batas.");
                }
                $row['type'] = substr($row['account'], 0, 2);
                $row['key'] = json_encode([$code, $year, ...array_map(fn (string $field): string => $row[$field], self::COA)], JSON_THROW_ON_ERROR);
            }

            if ($kind === 'fa') {
                $line = $reference[$row['id']] ?? null;
                if (! $line) {
                    $this->fail("Baris {$number}: ID belum tercatat dalam alokasi terbit satker pada periode ini.");
                }
                $row['key'] = $line['key'];
                $row['cumulative'] = $this->number($row['previous'] + $row['current'], $number, 'cumulative');
                if (isset($source['cumulative']) && $source['cumulative'] !== '' &&
                    $this->number($source['cumulative'], $number, 'cumulative') !== $row['cumulative']) {
                    $this->fail("Baris {$number}: kumulatif berbeda dari realisasi lalu dan realisasi periode ini.");
                }
                if ($line['pagu'] !== $row['paguReference'] && count($warnings) < 20) {
                    $warnings[] = "Baris {$number}: pagu FA berbeda dari alokasi.";
                }
            }

            if ($kind === 'output') {
                $keys = array_keys($outputs[$row['ro']] ?? []);
                if (count($keys) !== 1) {
                    $this->fail("Baris {$number}: RO belum tercatat atau ambigu untuk alokasi terbit satker.");
                }
                $row['roKey'] = $keys[0];
            }

            foreach (['pagu', 'blokir', 'lock', 'paguReference', 'previous', 'current', 'cumulative', 'planned'] as $field) {
                if (isset($row[$field])) {
                    $totals[$field] = $this->number(($totals[$field] ?? 0) + $row[$field], $number, 'total '.$field, $field === 'current');
                }
            }
            $normalized[$row['id']] = $row;
        }

        if ($kind === 'fa' && count($normalized) !== $reference->count()) {
            $warnings[] = 'FA belum mencakup seluruh item pada alokasi referensi.';
        }

        if ($kind === 'plan' && isset($normalized['all']) && count($normalized) > 1) {
            $this->fail('RPD memakai satu total atau baris rincian.');
        }

        return ['rows' => array_values($normalized), 'warnings' => $warnings];
    }

    private function read(UploadedFile $file): array
    {
        if (strtolower($file->getClientOriginalExtension()) === 'json') {
            try {
                $data = json_decode($file->get(), true, 32, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $this->fail('File JSON tidak dapat dibaca.');
            }
            $rows = is_array($data) ? ($data['rows'] ?? $data) : null;
        } else {
            $rows = $this->readCsv($file);
        }

        if (! is_array($rows) || ! array_is_list($rows) || count($rows) < 1 || count($rows) > self::MAX_ROWS) {
            $this->fail('File harus memuat antara 1 dan 20.000 baris data.');
        }

        return $rows;
    }

    private function readCsv(UploadedFile $file): array
    {
        $stream = fopen($file->getPathname(), 'rb');
        try {
            $first = fgets($stream);
            if ($first === false || ! mb_check_encoding($first, 'UTF-8')) {
                $this->fail('CSV harus memakai header dan encoding UTF-8.');
            }
            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
            $separator = str_contains($first, ';') && ! str_contains($first, ',') ? ';' : ',';
            $headings = array_map(fn (?string $heading): string => trim($heading ?? ''), str_getcsv($first, $separator, '"', ''));
            if (in_array('', $headings, true) || count(array_unique($headings)) !== count($headings)) {
                $this->fail('Header CSV kosong atau berulang.');
            }

            $rows = [];
            while (($values = fgetcsv($stream, null, $separator, '"', '')) !== false) {
                if ($values === [null]) {
                    continue;
                }
                if (count($values) !== count($headings) || count($rows) >= self::MAX_ROWS) {
                    $this->fail('Jumlah kolom pada baris '.(count($rows) + 1).' atau jumlah baris tidak sesuai batas template.');
                }
                $rows[] = array_combine($headings, $values);
            }

            return $rows;
        } finally {
            fclose($stream);
        }
    }

    private function number(mixed $value, int $row, string $field, bool $signed = false): int
    {
        if ((! is_string($value) && ! is_int($value)) || ! preg_match('/\A-?\d{1,16}\z/', (string) $value)
            || (int) $value > self::MAX_NUMBER || (int) $value < ($signed ? -self::MAX_NUMBER : 0)) {
            $this->fail("Baris {$row}: {$field} harus berupa bilangan bulat dalam batas template.");
        }

        return (int) $value;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['source' => $message]);
    }
}
