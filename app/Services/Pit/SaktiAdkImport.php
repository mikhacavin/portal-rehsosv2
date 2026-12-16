<?php

namespace App\Services\Pit;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;

class SaktiAdkImport
{
    private const MAX_XML = 16000000;

    public function parse(UploadedFile $file, string $code, bool $administrator, string $date = ''): array
    {
        $path = $file->getPathname();
        $header = file_get_contents($path, false, null, 0, 8);
        if ($header === false || ! $this->rar($header)) {
            $this->fail('Berkas bukan arsip RAR SAKTI.');
        }
        $listing = $this->members($this->tar(['-tf', $path], 64000));
        $archive = null;
        $warnings = [];

        if (strtolower($file->getClientOriginalExtension()) === 'rar') {
            $units = [];
            foreach ($listing as $name) {
                if (! preg_match('/\Ad\d{2}_[0-9]{5}_[0-9]{2}_(\d{6})_[0-9]+\.s\d{2}\z/i', $name, $match) || isset($units[$match[1]])) {
                    $this->fail('Struktur paket satker SAKTI tidak dikenali atau kode satker berulang.');
                }
                $units[$match[1]] = $name;
            }
            if (! $administrator && count($units) !== 1) {
                $this->fail('Paket gabungan hanya untuk Admin PP. Gunakan satu paket .sNN milik satker akun.');
            }
            if (! isset($units[$code])) {
                $this->fail('Paket satker tujuan tidak ditemukan di dalam arsip.');
            }
            $archive = $this->tar(['-xOf', $path, $units[$code]], 6000000);
            if (! $this->rar($archive)) {
                $this->fail('Paket satker bukan arsip RAR SAKTI.');
            }
            $path = '-';
            $listing = $this->members($this->tar(['-tf', $path], 64000, $archive));
            if (count($units) > 1) {
                $warnings[] = 'Arsip gabungan diproses untuk satu satker tujuan. Paket satker lain tidak disimpan.';
            }
        }

        $items = $this->xml('d_item', $listing, $path, $archive, 'c_item');
        $outputs = $this->xml('d_soutput', $listing, $path, $archive, 'c_soutput');
        $components = $this->xml('d_kmpnen', $listing, $path, $archive, 'c_kmpnen');
        if (! count($items)) {
            $this->fail('ADK tidak memiliki tabel item anggaran.');
        }
        $year = (int) $items[0]->thang;
        if ($year < 2000 || $year > 2100) {
            $this->fail('Tahun anggaran di dalam ADK tidak dikenali.');
        }
        foreach ([$items, $outputs, $components] as $table) {
            foreach ($table as $record) {
                if (trim((string) $record->kdsatker) !== $code || (string) $record->thang !== (string) $year) {
                    $this->fail('Identitas satker atau tahun pada XML ADK berbeda dari tujuan impor.');
                }
            }
        }

        $names = [];
        foreach ($outputs as $record) {
            $names[$this->pathKey($record)] = trim((string) $record->ursoutput);
        }
        $componentNames = [];
        foreach ($components as $record) {
            $componentNames[$this->pathKey($record).'|'.trim((string) $record->kdkmpnen)] = trim((string) $record->urkmpnen);
        }

        $rows = [];
        foreach ($items as $record) {
            if (trim((string) $record->kdheader) !== '') {
                if ((float) $record->jumlah !== 0.0 || (float) $record->rphblokir !== 0.0) {
                    $this->fail('Baris judul ADK memuat nominal. Struktur ini perlu diperiksa.');
                }

                continue;
            }
            $part = fn (string $key): string => trim((string) $record->{$key});
            $context = $this->pathKey($record);
            $id = hash('sha256', implode('|', [
                $context, ...array_map($part, [
                    'kddept', 'kdunit', 'kdib', 'kdjendok', 'kddekon', 'kdlokasi', 'kdkabkota',
                    'kdkmpnen', 'kdskmpnen', 'kdakun', 'kdbeban', 'kdjnsban', 'kdkppn', 'kdctarik', 'register', 'noitem',
                ]),
            ]));
            $rows[] = [
                'satker_code' => $code, 'id' => $id,
                'program' => $part('kdprogram'), 'programName' => $part('kdprogram'),
                'activity' => $part('kdgiat'), 'activityName' => $part('kdgiat'),
                'kro' => $part('kdoutput'), 'kroName' => $part('kdoutput'),
                'ro' => $part('kdsoutput'), 'roName' => ($names[$context] ?? '') ?: $part('kdsoutput'),
                'component' => $part('kdkmpnen'), 'componentName' => ($componentNames[$context.'|'.$part('kdkmpnen')] ?? '') ?: $part('kdkmpnen'),
                'subcomponent' => $part('kdskmpnen'), 'account' => $part('kdakun'), 'accountName' => $part('kdakun'),
                'fund' => $part('kdbeban'), 'item' => $part('nmitem'),
                'pagu' => $part('jumlah'), 'blokir' => $part('rphblokir') ?: '0',
            ];
        }
        $normalized = app(BudgetImportNormalizer::class)->normalizeRows($rows, 'allocation', $code, $year, $date);
        $warnings[] = 'Pagu mengikuti nilai item ADK dan kode beban sumber. Tanggal berlaku serta nama versi diisi pengunggah.';

        return [
            'year' => $year, 'date' => null, 'rows' => $normalized['rows'], 'warnings' => $warnings,
            'archive' => $archive, 'count' => count($rows),
        ];
    }

    private function rar(string $header): bool
    {
        return str_starts_with($header, "Rar!\x1a\x07\x00") || str_starts_with($header, "Rar!\x1a\x07\x01\x00");
    }

    private function pathKey(SimpleXMLElement $record): string
    {
        return implode('|', array_map(fn (string $key): string => trim((string) $record->{$key}), ['kdprogram', 'kdgiat', 'kdoutput', 'kdsoutput']));
    }

    private function xml(string $prefix, array $listing, string $path, ?string $archive, string $element): array
    {
        $files = array_values(array_filter($listing, fn (string $name): bool => preg_match('/\A'.$prefix.'[0-9]+\.xml\z/i', $name) === 1));
        if (count($files) !== 1) {
            $this->fail('Tabel XML alokasi SAKTI tidak ditemukan atau berulang.');
        }
        $data = $this->tar(['-xOf', $path, $files[0]], self::MAX_XML, $archive);
        if (str_contains($data, "\0") || preg_match('/<!\s*(?:DOCTYPE|ENTITY)/i', $data)) {
            $this->fail('Tabel XML memuat deklarasi yang tidak didukung.');
        }
        $xml = simplexml_load_string($data, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($xml === false || $xml->getName() !== 'VFPData') {
            $this->fail('Isi tabel XML alokasi SAKTI tidak dikenali.');
        }

        return iterator_to_array($xml->{$element}, false);
    }

    private function members(string $listing): array
    {
        $members = preg_split('/\R/', trim($listing), -1, PREG_SPLIT_NO_EMPTY);
        if (! $members || count($members) > 250 || count($members) !== count(array_unique($members))) {
            $this->fail('Daftar anggota arsip kosong, terlalu besar, atau berulang.');
        }
        foreach ($members as $member) {
            if (! preg_match('/\A[A-Za-z0-9_][A-Za-z0-9_.-]{0,100}\z/', $member)) {
                $this->fail('Arsip memuat jalur atau nama anggota yang tidak didukung.');
            }
        }

        return $members;
    }

    private function tar(array $args, int $limit, ?string $input = null): string
    {
        $process = new Process(['bsdtar', ...$args], null, ['LC_ALL' => 'C'], $input, 15);
        $output = '';
        $size = 0;
        try {
            $process->run(function (string $type, string $bytes) use (&$output, &$size, $limit): void {
                $size += strlen($bytes);
                if ($size > $limit) {
                    $this->fail('Ukuran hasil pembacaan arsip melebihi batas.');
                }
                if ($type === Process::OUT) {
                    $output .= $bytes;
                }
            });
        } catch (ExceptionInterface) {
            $this->fail('Pembaca arsip SAKTI gagal dijalankan. Server memerlukan bsdtar dengan dukungan RAR.');
        } finally {
            if ($process->isRunning()) {
                $process->stop(0);
            }
        }
        if (! $process->isSuccessful() || $output === '') {
            $this->fail('Arsip SAKTI tidak dapat dibaca atau memerlukan kata sandi.');
        }

        return $output;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['source' => $message]);
    }
}
