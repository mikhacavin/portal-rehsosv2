<?php

namespace App\Http\Controllers\Pit;

use App\Http\Controllers\Controller;
use App\Models\BudgetImportBatch;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\Pit\BudgetImportNormalizer;
use App\Services\Pit\EfaDetailImport;
use App\Services\Pit\SaktiAdkImport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BudgetImportController extends Controller
{
    public function dashboard(Request $request): View
    {
        $workUnits = WorkUnit::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'short_name', 'name', 'type']);
        $publications = BudgetImportBatch::query()->where('status', 'published')->whereIn('work_unit_id', $workUnits->modelKeys());
        $years = (clone $publications)->distinct()->orderByDesc('year')->pluck('year')->map(fn ($year): int => (int) $year)->all();
        $financialYears = (clone $publications)->whereIn('kind', ['fa', 'fa16'])
            ->distinct()->orderByDesc('year')->pluck('year')->map(fn ($year): int => (int) $year)->all();
        $requestedYear = $request->integer('ta');
        $year = in_array($requestedYear, $years, true) ? $requestedYear : ($years[0] ?? now()->year);
        $simulation = $request->query('mode') === 'simulasi';
        $datasets = ['allocations' => [], 'realizations' => [], 'outputs' => [], 'plans' => [], 'pm' => [], 'batches' => []];

        if (! $simulation && $years) {
            $batches = $publications->where('year', $year)->orderBy('effective_date')->orderBy('id')->get();
            $byBatch = [];
            foreach (DB::table('budget_import_rows')->whereIn('budget_import_batch_id', $batches->modelKeys())->lazyById(1000) as $row) {
                $byBatch[$row->budget_import_batch_id][] = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR);
            }
            $versions = [];
            foreach ($batches as $batch) {
                $date = $batch->effective_date->toDateString();
                $dataset = [
                    'id' => (string) $batch->id, 'unit' => $batch->work_unit_code, 'year' => $batch->year,
                    'date' => $date, 'source' => BudgetImportNormalizer::TYPES[$batch->kind], 'status' => 'published',
                    'rows' => $byBatch[$batch->id] ?? [], 'publishedAt' => $batch->published_at->toIso8601String(),
                ];
                $collection = match ($batch->kind) {
                    'allocation' => 'allocations',
                    'fa', 'fa16' => 'realizations',
                    'output' => 'outputs',
                    'plan' => 'plans',
                };
                if ($batch->kind === 'allocation') {
                    $dataset['label'] = $batch->label;
                    $dataset['reason'] = $batch->reason;
                    $dataset['reference'] = $batch->reference;
                    $dataset['revisionNo'] = $versions[$batch->work_unit_id] ?? 0;
                    $versions[$batch->work_unit_id] = $dataset['revisionNo'] + 1;
                }
                if (in_array($batch->kind, ['fa', 'fa16'], true)) {
                    $dataset['basis'] = $batch->basis;
                    $dataset['grain'] = $batch->kind === 'fa16' ? 'account' : 'item';
                }
                if ($batch->kind === 'output') {
                    $dataset['targetVersion'] = $batches->find($batch->allocation_batch_id)?->label;
                }
                $datasets[$collection][] = $dataset;
            }
        }

        return view('pit.pages.target-anggaran', [
            'page' => 'performance',
            'pageTitle' => 'Target dan Anggaran',
            'workUnits' => $workUnits,
            'simulation' => $simulation,
            'publishedYear' => $year,
            'publishedYears' => $years ?: [$year],
            'financialYears' => $financialYears,
            'budgetDatasets' => $datasets,
        ]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $administrator = $this->canReview($user);
        $batches = $this->visibleBatches($user)->with('workUnit:id,code,name,short_name', 'creator:id,name')
            ->latest('id')->paginate(20);
        $units = $administrator ? WorkUnit::query()->where('is_active', true)->orderBy('code')->get() : collect([$user->workUnit]);

        return view('pit.budget.imports', [
            'page' => 'performance',
            'pageTitle' => 'Import Center',
            'batches' => $batches,
            'units' => $units,
            'types' => BudgetImportNormalizer::TYPES,
            'administrator' => $administrator,
            'templateTypes' => array_diff_key(BudgetImportNormalizer::TYPES, ['fa16' => true]),
        ]);
    }

    public function inspect(Request $request): JsonResponse
    {
        $data = $request->validate([
            'work_unit_id' => ['nullable', 'integer'],
            'format' => ['required', Rule::in(['sakti', 'efa'])],
            'source' => $this->sourceRules($request),
        ]);
        $unit = $this->targetUnit($request->user(), isset($data['work_unit_id']) ? (int) $data['work_unit_id'] : null);
        $result = $this->nativeSource($data['source'], $data['format'], $unit, $this->canReview($request->user()));

        return response()->json([
            'code' => $unit->code,
            'year' => $result['year'],
            'date' => $result['date'],
            'count' => $result['count'],
            'warnings' => $result['warnings'],
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, BudgetImportNormalizer $normalizer): RedirectResponse
    {
        $user = $request->user();
        $format = $request->input('format', 'template');
        $data = $request->validate([
            'work_unit_id' => ['nullable', 'integer'],
            'format' => ['sometimes', Rule::in(['template', 'sakti', 'efa'])],
            'kind' => [$format === 'template' ? 'required' : 'nullable', Rule::in(array_diff(array_keys(BudgetImportNormalizer::TYPES), ['fa16']))],
            'effective_date' => [$format === 'efa' ? 'nullable' : 'required', 'date_format:Y-m-d'],
            'year' => [$format === 'template' ? 'required' : 'nullable', 'integer', 'between:2000,2100'],
            'basis' => ['nullable', Rule::requiredIf($format === 'template' && $request->input('kind') === 'fa'), Rule::in(['SP2D', 'Akrual'])],
            'label' => ['nullable', Rule::requiredIf($format === 'sakti' || ($format === 'template' && $request->input('kind') === 'allocation')), 'string', 'max:120'],
            'reference' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:500'],
            'source' => $this->sourceRules($request),
        ]);
        $unit = $this->targetUnit($user, isset($data['work_unit_id']) ? (int) $data['work_unit_id'] : null);
        $file = $data['source'];
        $native = $format !== 'template' ? $this->nativeSource($file, $format, $unit, $this->canReview($user)) : null;
        $kind = match ($format) {
            'sakti' => 'allocation',
            'efa' => 'fa16',
            default => $data['kind'],
        };
        $year = $native['year'] ?? (int) $data['year'];
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $native['date'] ?? $data['effective_date']);
        if ($date->year !== $year || ($kind !== 'allocation' && ! $date->isLastOfMonth())) {
            throw ValidationException::withMessages(['effective_date' => 'Tanggal harus berada dalam tahun anggaran. Periode laporan harus menggunakan tanggal akhir bulan.']);
        }

        $basis = match ($kind) {
            'fa' => $data['basis'],
            'fa16' => 'FA Detail',
            default => '',
        };
        $allocation = null;
        if (in_array($kind, ['fa', 'output'], true)) {
            $allocation = BudgetImportBatch::query()->where('work_unit_id', $unit->id)->where('year', $year)
                ->where('kind', 'allocation')->where('status', 'published')
                ->whereDate('effective_date', '<=', $date->toDateString())->latest('effective_date')->first();
            if (! $allocation) {
                throw ValidationException::withMessages(['source' => 'Terbitkan terlebih dahulu alokasi untuk satker, tahun, dan periode ini.']);
            }
        }

        $result = $native ?? $normalizer->normalize($file, $kind, $unit->code, $year, $date->toDateString(), $basis, $allocation);
        $directory = "budget-imports/{$unit->id}/{$year}";
        $basename = mb_substr($file->getClientOriginalName(), 0, 255);
        if (isset($native['archive'])) {
            $checksum = hash('sha256', $native['archive']);
            $path = $directory.'/'.Str::uuid().'.rar';
            $path = Storage::disk('local')->put($path, $native['archive']) ? $path : false;
            $basename = "SAKTI-{$unit->code}-{$year}.rar";
        } else {
            $checksum = hash_file('sha256', $file->getPathname());
            $path = $file->store($directory, 'local');
        }
        if (! $path) {
            throw ValidationException::withMessages(['source' => 'Berkas sumber gagal disimpan.']);
        }

        try {
            $batch = DB::transaction(function () use ($data, $user, $unit, $kind, $year, $date, $basis, $basename, $path, $checksum, $allocation, $result): BudgetImportBatch {
                if ($allocation && ! BudgetImportBatch::query()->lockForUpdate()->find($allocation->id)?->isPublished()) {
                    throw ValidationException::withMessages(['source' => 'Alokasi acuan sudah dihapus dari data aktif. Periksa alokasi satker sebelum mengunggah ulang.']);
                }

                $batch = BudgetImportBatch::create([
                    'work_unit_id' => $unit->id,
                    'work_unit_code' => $unit->code,
                    'created_by' => $user->id,
                    'year' => $year,
                    'effective_date' => $date,
                    'kind' => $kind,
                    'basis' => $basis,
                    'label' => $data['label'] ?? null,
                    'reference' => $data['reference'] ?? null,
                    'reason' => $data['reason'] ?? null,
                    'status' => 'draft',
                    'filename' => $basename,
                    'storage_path' => $path,
                    'checksum' => $checksum,
                    'row_count' => count($result['rows']),
                    'warnings' => $result['warnings'],
                    'allocation_batch_id' => $allocation?->id,
                ]);
                foreach (array_chunk($result['rows'], 200) as $rows) {
                    DB::table('budget_import_rows')->insert(array_map(fn (array $row): array => [
                        'budget_import_batch_id' => $batch->id,
                        'source_key' => $row['id'],
                        'payload' => json_encode($row, JSON_THROW_ON_ERROR),
                    ], $rows));
                }
                $this->record($batch, $user, 'draft');

                return $batch;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['source' => 'Snapshot aktif untuk satker, periode, jenis, dan basis ini sudah tersedia.']);
            }
            throw $exception;
        }

        return to_route('pit.budget-imports.show', $batch)->with('budget_status', 'Berkas lolos validasi dan tersimpan sebagai draft.');
    }

    public function show(Request $request, int $batch): View
    {
        $user = $request->user();
        $entry = $this->visibleBatches($user)->with('workUnit', 'creator')->findOrFail($batch);
        $rows = DB::table('budget_import_rows')->where('budget_import_batch_id', $entry->id)->orderBy('id')->paginate(25);
        $events = DB::table('budget_import_events')->join('users', 'users.id', '=', 'budget_import_events.user_id')
            ->where('budget_import_batch_id', $entry->id)->orderBy('budget_import_events.id')->get([
                'budget_import_events.action', 'budget_import_events.feedback', 'budget_import_events.created_at', 'users.name',
            ]);

        return view('pit.budget.import-detail', [
            'page' => 'performance',
            'pageTitle' => 'Rincian Impor',
            'batch' => $entry,
            'rows' => $rows,
            'events' => $events,
            'type' => BudgetImportNormalizer::TYPES[$entry->kind],
            'administrator' => $this->canReview($user),
            'canRemoveBatch' => $this->canRemoveBatch($user, $entry),
        ]);
    }

    public function destroy(Request $request, int $batch): RedirectResponse
    {
        $user = $request->user();
        $request->validate(['confirm_deletion' => ['accepted']], [
            'confirm_deletion.accepted' => 'Centang konfirmasi penghapusan permanen.',
        ]);

        $path = DB::transaction(function () use ($batch, $user): string {
            $entry = $this->visibleBatches($user)
                ->whereHas('workUnit', fn (Builder $query): Builder => $query->where('is_active', true))
                ->lockForUpdate()->findOrFail($batch);
            abort_unless($this->canRemoveBatch($user, $entry), 403);

            if ($entry->kind === 'allocation') {
                $dependents = BudgetImportBatch::query()->where('allocation_batch_id', $entry->id);
                if ((clone $dependents)->whereNotIn('status', ['rejected', 'archived'])->exists()) {
                    throw ValidationException::withMessages([
                        'confirm_deletion' => 'DIPA ini masih menjadi acuan batch FA atau capaian output yang aktif.',
                    ]);
                }
                $dependents->whereIn('status', ['rejected', 'archived'])->update(['allocation_batch_id' => null]);
            }

            $path = $entry->storage_path;
            $entry->deleteOrFail();

            return $path;
        });

        try {
            $fileRemoved = Storage::disk('local')->delete($path);
        } catch (Throwable $exception) {
            report($exception);
            $fileRemoved = false;
        }

        return to_route('pit.budget-imports.index')->with('budget_status', $fileRemoved
            ? 'Batch dan berkas sumber dihapus permanen.'
            : 'Batch dihapus dari database. Berkas sumber belum berhasil dihapus dari penyimpanan privat.');
    }

    public function transition(Request $request, int $batch): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'action' => ['required', Rule::in(['submitted', 'published', 'rejected'])],
            'feedback' => ['nullable', 'required_if:action,rejected', 'string', 'max:1000'],
        ]);
        $action = $data['action'];
        if ($action !== 'submitted') {
            abort_unless($this->canReview($user), 403);
        }

        DB::transaction(function () use ($batch, $user, $data, $action): void {
            $entry = $this->visibleBatches($user)->whereHas('workUnit', fn (Builder $query): Builder => $query->where('is_active', true))
                ->lockForUpdate()->findOrFail($batch);
            $expected = $action === 'submitted' ? 'draft' : 'submitted';
            if ($entry->status !== $expected) {
                throw ValidationException::withMessages(['action' => 'Status batch sudah berubah. Muat ulang rincian untuk melanjutkan.']);
            }
            $entry->update([
                'status' => $action,
                'active_slot' => $action === 'rejected' ? null : 1,
                'published_at' => $action === 'published' ? now() : null,
            ]);
            $this->record($entry, $user, $action, $data['feedback'] ?? null);
        });

        return to_route('pit.budget-imports.show', $batch)->with('budget_status', 'Status batch diperbarui.');
    }

    public function template(string $kind, BudgetImportNormalizer $normalizer): StreamedResponse
    {
        abort_unless($kind !== 'fa16' && array_key_exists($kind, BudgetImportNormalizer::TYPES), 404);

        return response()->streamDownload(function () use ($normalizer, $kind): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, $normalizer->headings($kind), ',', '"', '');
            fclose($output);
        }, "template-{$kind}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function sourceRules(Request $request): array
    {
        $format = $request->input('format');
        $file = $request->file('source');
        $extension = $file instanceof UploadedFile ? strtolower($file->getClientOriginalExtension()) : '';
        $allowed = match ($format) {
            'sakti' => preg_match('/\As[0-9]{2}\z/', $extension) ? $extension : 'rar',
            'efa' => 'xlsx',
            default => 'csv,json',
        };

        return ['required', 'file', 'max:5120', 'extensions:'.$allowed];
    }

    private function targetUnit(User $user, ?int $requested): WorkUnit
    {
        $administrator = $this->canReview($user);
        $ownUnit = (int) $user->work_unit_id;
        abort_if(! $administrator && $requested !== null && $requested !== $ownUnit, 403);
        if ($administrator && $requested === null) {
            throw ValidationException::withMessages(['work_unit_id' => 'Pilih satker tujuan.']);
        }

        return WorkUnit::query()->where('is_active', true)->findOrFail($administrator ? $requested : $ownUnit);
    }

    private function nativeSource(UploadedFile $file, string $format, WorkUnit $unit, bool $administrator): array
    {
        return match ($format) {
            'sakti' => app(SaktiAdkImport::class)->parse($file, $unit->code, $administrator),
            'efa' => app(EfaDetailImport::class)->parse($file, $unit->code),
        };
    }

    private function canRemoveBatch(User $user, BudgetImportBatch $batch): bool
    {
        if (! $batch->workUnit->is_active ||
            ! in_array($batch->kind, ['allocation', 'fa', 'fa16'], true)) {
            return false;
        }

        return $this->canReview($user) || (
            (int) $batch->created_by === (int) $user->id &&
            (int) $batch->work_unit_id === (int) $user->work_unit_id &&
            (in_array($batch->status, ['draft', 'rejected'], true) || ($batch->status === 'archived' && $batch->published_at === null))
        );
    }

    private function canReview(User $user): bool
    {
        return in_array($user->role->slug, ['admin_pp', 'super_admin'], true) &&
            Gate::forUser($user)->allows('pit.permission', ['budgets.update']);
    }

    /** @return Builder<BudgetImportBatch> */
    private function visibleBatches(User $user): Builder
    {
        return BudgetImportBatch::query()->when(! $this->canReview($user), fn (Builder $query): Builder => $query->where('work_unit_id', $user->work_unit_id));
    }

    private function record(BudgetImportBatch $batch, User $user, string $action, ?string $feedback = null): void
    {
        DB::table('budget_import_events')->insert([
            'budget_import_batch_id' => $batch->id, 'user_id' => $user->id, 'action' => $action,
            'feedback' => $feedback, 'created_at' => now(),
        ]);
    }
}
