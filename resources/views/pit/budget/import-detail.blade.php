@extends('pit.layouts.app')

@section('content')
<div id="targetPage" class="ta-page stack">
    <div class="page-title">
        <div><h1>{{ $type }}</h1><p>{{ $batch->work_unit_code }} · {{ $batch->workUnit->short_name ?: $batch->workUnit->name }} · {{ $batch->effective_date->format('d/m/Y') }}</p></div>
        <div class="filter-actions">
            <a class="btn" href="{{ route('pit.budget-imports.index') }}">Riwayat impor</a>
            @if ($batch->status === 'published' && $batch->workUnit->is_active && in_array($batch->kind, ['fa', 'fa16'], true))
                <a class="btn primary" href="{{ route('pit.target-anggaran', [
                    'ta' => $batch->year, 'tab' => 'budget', 'satker' => $batch->work_unit_code,
                    'fa' => $batch->effective_date->month, 'basis' => $batch->basis, 'cutoff' => 1,
                ]) }}">Lihat realisasi</a>
            @endif
        </div>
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
    <section class="card">
        <div class="card-head"><div><h2>Batch #{{ $batch->id }}</h2><p>{{ $batch->filename }} · {{ number_format($batch->row_count, 0, ',', '.') }} baris · {{ $batch->creator->name }}</p></div><span class="badge">{{ $batch->statusLabel() }}</span></div>
        <div class="card-body stack">
            @if ($batch->label || $batch->reference || $batch->reason)
                <div>{{ $batch->label }} {{ $batch->reference }} {{ $batch->reason }}</div>
            @endif
            @foreach ($batch->warnings as $warning)
                <div class="notice warn">{{ $warning }}</div>
            @endforeach
            @if ($batch->status === 'draft')
                <form method="POST" action="{{ route('pit.budget-imports.transition', $batch) }}">
                    @csrf
                    <button type="submit" class="btn primary" name="action" value="submitted">Ajukan validasi</button>
                </form>
            @elseif ($batch->status === 'submitted' && $administrator)
                <form method="POST" action="{{ route('pit.budget-imports.transition', $batch) }}">
                    @csrf
                    <label>Catatan validasi<textarea rows="3" name="feedback" maxlength="1000" placeholder="Wajib jika perlu perbaikan">{{ old('feedback') }}</textarea></label>
                    <div class="dialog-actions">
                        <button type="submit" class="btn" name="action" value="rejected">Minta perbaikan</button>
                        <button type="submit" class="btn primary" name="action" value="published">Setujui dan publikasikan</button>
                    </div>
                </form>
            @endif
            @if ($canRemoveBatch)
                <details class="batch-removal" @if ($errors->has('confirm_deletion')) open @endif>
                    <summary>Hapus permanen</summary>
                    <form method="POST" action="{{ route('pit.budget-imports.destroy', $batch) }}">
                        @csrf
                        @method('DELETE')
                        <p class="muted">Batch #{{ $batch->id }}, baris impor, log batch, dan berkas sumber akan dihapus permanen.</p>
                        <label class="inline-check">
                            <input type="checkbox" name="confirm_deletion" value="1" required>
                            Saya mengonfirmasi penghapusan batch ini.
                        </label>
                        <div class="dialog-actions"><button class="btn danger" type="submit">Hapus batch</button></div>
                    </form>
                </details>
            @endif
        </div>
    </section>

    <section class="card">
        <div class="card-head"><h2>Baris tervalidasi</h2></div>
        @if ($rows->isNotEmpty())
            @php($fields = array_diff(array_keys(json_decode($rows->first()->payload, true)), ['key', 'roKey']))
            <div class="table-scroll">
                <table>
                    <thead><tr>@foreach ($fields as $field)<th>{{ $field }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php($payload = json_decode($row->payload, true))
                            <tr>@foreach ($fields as $field)<td>{{ $payload[$field] ?? '—' }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($rows->hasPages())
                <div class="table-foot">{{ $rows->links() }}</div>
            @endif
        @endif
    </section>

    <section class="card">
        <div class="card-head"><h2>Jejak validasi</h2></div>
        <div class="table-scroll"><table>
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Status</th><th>Catatan</th></tr></thead>
            <tbody>
                @foreach ($events as $event)
                    <tr><td>{{ $event->created_at }}</td><td>{{ $event->name }}</td><td>{{ $batch::STATUS_LABELS[$event->action] }}</td><td>{{ $event->feedback ?? '—' }}</td></tr>
                @endforeach
            </tbody>
        </table></div>
    </section>
</div>
@endsection
