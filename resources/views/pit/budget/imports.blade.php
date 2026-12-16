@extends('pit.layouts.app')

@section('content')
<div id="targetPage" class="ta-page stack">
    <div class="page-title">
        <div><h1>Import Center</h1><p>Unggah data anggaran dan kinerja untuk satu satker setiap kali impor.</p></div>
        <a class="btn" href="{{ route('pit.target-anggaran') }}">Target dan Anggaran</a>
    </div>

    @if (session('budget_status'))
        <div class="notice" role="status">{{ session('budget_status') }}</div>
    @endif

    @if ($errors->any())
        <ul class="notice error" role="alert">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif

    <section class="card" aria-labelledby="budget-upload-title">
        <div class="card-head budget-upload-title"><div><h2 id="budget-upload-title">Unggah data</h2><p>Pilih sumber, periksa isi file, lalu simpan sebagai draft untuk ditinjau.</p></div></div>
        <form class="card-body budget-upload" method="POST" enctype="multipart/form-data"
              action="{{ route('pit.budget-imports.store') }}" data-budget-upload data-inspect="{{ route('pit.budget-imports.inspect') }}">
            @csrf
            <fieldset class="budget-source-group">
                <legend>Sumber data</legend>
                @foreach ([
                    'sakti' => ['ADK SAKTI', 'RAR atau paket tunggal .sNN'],
                    'efa' => ['eFA Detail 16 Segmen', 'Laporan XLSX asli'],
                    'template' => ['Template PIT', 'CSV atau JSON terstandar'],
                ] as $format => [$title, $description])
                    <label class="budget-source-tile">
                        <input type="radio" name="format" value="{{ $format }}" @checked(old('format', 'template') === $format) required>
                        <span><b>{{ $title }}</b><small>{{ $description }}</small></span>
                    </label>
                @endforeach
            </fieldset>

            <div class="budget-file-section">
                @if ($administrator)
                    <label>Satker tujuan
                        <select name="work_unit_id" required>
                            <option value="">Pilih satu satker</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}" @selected((string) old('work_unit_id') === (string) $unit->id)>{{ $unit->code }} · {{ $unit->short_name ?: $unit->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @else
                    <label>Satker akun
                        <input value="{{ $units->first()->code }} · {{ $units->first()->short_name ?: $units->first()->name }}" readonly>
                    </label>
                @endif
                <label class="budget-file-field">Berkas sumber<input type="file" name="source" required aria-describedby="budget-file-help">
                    <small id="budget-file-help">Maksimal 5 MB. Template PIT memerlukan <code>satker_code</code> pada tiap baris.</small>
                </label>
            </div>

            <div class="budget-file-actions" data-native-actions hidden>
                <button type="button" class="btn" data-inspect-file>Periksa file</button>
                <div data-file-result role="status" aria-live="polite"></div>
            </div>

            <div class="budget-import-fields" data-import-fields>
                <label data-template-field>Jenis data
                    <select name="kind">
                        @foreach ($templateTypes as $id => $type)
                            <option value="{{ $id }}" @selected(old('kind') === $id)>{{ $type }}</option>
                        @endforeach
                    </select>
                </label>
                <label data-year-field>Tahun anggaran<input type="number" name="year" min="2000" max="2100" value="{{ old('year', now()->year) }}"></label>
                <label data-date-field><span data-date-label>Tanggal efektif / akhir bulan</span><input type="date" name="effective_date" value="{{ old('effective_date') }}"></label>
                <label data-allocation-field>Nama versi anggaran<input name="label" maxlength="120" value="{{ old('label') }}" placeholder="Contoh RKA 2027 atau Revisi 01"></label>
                <label data-basis-field>Basis FA
                    <select name="basis">
                        <option value="SP2D" @selected(old('basis') === 'SP2D')>SP2D</option>
                        <option value="Akrual" @selected(old('basis') === 'Akrual')>Akrual</option>
                    </select>
                </label>
                <label data-allocation-field>Referensi dokumen (opsional)<input name="reference" maxlength="255" value="{{ old('reference') }}"></label>
                <label data-allocation-field>Catatan versi (opsional)<input name="reason" maxlength="500" value="{{ old('reason') }}"></label>
            </div>

            @can('pit.permission', ['budgets.download'])
                <div class="budget-templates" data-template-links>
                    <span>Unduh template CSV</span>
                    @foreach ($templateTypes as $id => $type)
                        <a class="btn small" href="{{ route('pit.budget-imports.template', $id) }}">{{ $type }}</a>
                    @endforeach
                </div>
            @endcan
            <div class="dialog-actions"><button class="btn primary" type="submit">Simpan draft</button></div>
        </form>
    </section>

    <section class="card">
        <div class="card-head"><div><h2>Riwayat impor</h2><p>{{ $administrator ? 'Seluruh satker dalam cakupan administrasi.' : 'Cakupan satker dari akun Anda.' }}</p></div></div>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Satker</th><th>Sumber</th><th>Periode</th><th>Baris</th><th>Pengunggah</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td>{{ $batch->work_unit_code }} · {{ $batch->workUnit->short_name ?: $batch->workUnit->name }}</td>
                            <td><a class="positive" href="{{ route('pit.budget-imports.show', $batch) }}"><b>{{ $types[$batch->kind] }}</b></a><small>{{ $batch->filename }}</small></td>
                            <td>{{ $batch->effective_date->format('d/m/Y') }}</td>
                            <td>{{ number_format($batch->row_count, 0, ',', '.') }}</td>
                            <td>{{ $batch->creator->name }}</td>
                            <td><span class="badge">{{ $batch->statusLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Belum ada impor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($batches->hasPages())
            <div class="table-foot">{{ $batches->links() }}</div>
        @endif
    </section>
</div>
@endsection
