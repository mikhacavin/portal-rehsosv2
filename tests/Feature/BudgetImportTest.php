<?php

namespace Tests\Feature;

use App\Models\BudgetImportBatch;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BudgetImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    public function test_uploads_use_the_authenticated_satker_and_reject_a_forged_id_or_code(): void
    {
        $mulya = $this->account('satker', '690564');
        $paramita = $this->account('satker', '690583');
        $store = route('pit.budget-imports.store');

        $this->actingAs($mulya)->get(route('pit.budget-imports.index'))
            ->assertOk()->assertSee('690564')->assertDontSee('name="work_unit_id"', false);
        $this->post($store, [...$this->allocation('690564'), 'work_unit_id' => $paramita->work_unit_id])->assertForbidden();
        $this->postJson($store, $this->allocation('690583'))->assertUnprocessable()->assertJsonValidationErrors('source');
        $this->postJson($store, $this->allocation(''))->assertUnprocessable()->assertJsonValidationErrors('source');
        $mixed = $this->allocation('690564');
        $csv = $mixed['source']->get();
        $mixed['source'] = UploadedFile::fake()->createWithContent(
            'mixed.csv', $csv.str_replace('690564,001,', '690583,002,', explode("\n", $csv)[1])."\n",
        );
        $this->postJson($store, $mixed)->assertUnprocessable()->assertJsonValidationErrors('source');
        $this->assertDatabaseCount('budget_import_batches', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->post($store, $this->allocation('690564'))->assertRedirect();
        $first = BudgetImportBatch::sole();
        $this->assertSame($mulya->work_unit_id, $first->work_unit_id);
        $this->assertSame($mulya->id, $first->created_by);
        Storage::disk('local')->assertExists($first->storage_path);
        $this->assertStringStartsWith("budget-imports/{$mulya->work_unit_id}/2026/", $first->storage_path);
        $this->get(route('pit.budget-imports.show', $first))->assertOk()->assertSee('Bahan layanan');
        $this->postJson($store, $this->allocation('690564'))->assertUnprocessable()->assertJsonValidationErrors('source');
        $this->assertCount(1, Storage::disk('local')->allFiles());

        $this->actingAs($paramita)->get(route('pit.budget-imports.show', $first))->assertNotFound();
        $this->post(route('pit.budget-imports.transition', $first), ['action' => 'submitted'])->assertNotFound();
        $this->get(route('pit.budget-imports.index'))->assertOk()->assertDontSee('allocation-690564.csv');
        $this->post($store, $this->allocation('690583'))->assertRedirect();
        $this->assertDatabaseHas('budget_import_batches', ['work_unit_id' => $paramita->work_unit_id, 'work_unit_code' => '690583']);
        $this->assertDatabaseCount('budget_import_batches', 2);
        $this->assertDatabaseCount('budget_import_rows', 2);
    }

    public function test_only_reviewers_can_publish_submitted_batches_and_only_publications_reach_the_dashboard(): void
    {
        $satker = $this->account('satker', '690564');
        $admin = $this->account('admin_pp', '690558');
        $pusat = $this->account('pusat', '690558');
        $store = route('pit.budget-imports.store');

        $this->actingAs($satker)->post($store, $this->allocation('690564'))->assertRedirect();
        $batch = BudgetImportBatch::sole();
        $transition = route('pit.budget-imports.transition', $batch);
        $dashboard = route('pit.target-anggaran', ['ta' => 2026]);

        $this->actingAs($pusat)->get($dashboard)->assertOk()->assertDontSee('Bahan layanan');
        $this->get(route('pit.budget-imports.index'))->assertForbidden();

        $this->actingAs($admin)->postJson($transition, ['action' => 'published'])->assertUnprocessable()->assertJsonValidationErrors('action');
        $this->actingAs($satker)->post($transition, ['action' => 'submitted'])->assertRedirect();
        $this->post($transition, ['action' => 'published'])->assertForbidden();

        $this->actingAs($admin)->post($transition, ['action' => 'published', 'feedback' => 'Sudah diperiksa.'])->assertRedirect();
        $this->assertDatabaseHas('budget_import_batches', ['id' => $batch->id, 'status' => 'published']);
        $this->assertDatabaseHas('budget_import_events', ['budget_import_batch_id' => $batch->id, 'user_id' => $admin->id,
            'action' => 'published', 'feedback' => 'Sudah diperiksa.']);
        $this->assertDatabaseCount('budget_import_events', 3);
        $this->actingAs($pusat)->get($dashboard)->assertOk()->assertSee('Bahan layanan')->assertSee('Data Terbit');
    }

    public function test_admin_uploads_use_active_master_destinations_and_a_rejected_snapshot_can_be_reuploaded(): void
    {
        $target = $this->account('satker', '690583');
        $admin = $this->account('admin_pp', '690558');
        $store = route('pit.budget-imports.store');
        $this->actingAs($admin)->postJson($store, [...$this->allocation('690564'), 'work_unit_id' => $target->work_unit_id])
            ->assertUnprocessable()->assertJsonValidationErrors('source');
        $this->post($store, [...$this->allocation('690583'), 'work_unit_id' => $target->work_unit_id])->assertRedirect();
        $first = BudgetImportBatch::sole();
        $transition = route('pit.budget-imports.transition', $first);
        $this->assertSame($target->work_unit_id, $first->work_unit_id);
        $this->assertSame($admin->id, $first->created_by);
        $this->post($transition, ['action' => 'submitted'])->assertRedirect();
        $this->post($transition, ['action' => 'rejected', 'feedback' => 'Periksa data.'])->assertRedirect();
        $this->actingAs($target)->get(route('pit.budget-imports.show', $first))->assertOk()->assertSee('Periksa data.');
        $this->post($store, $this->allocation('690583'))->assertRedirect();
        $this->assertDatabaseCount('budget_import_batches', 2);
    }

    public function test_financial_upload_only_links_to_a_published_allocation_from_the_same_satker(): void
    {
        $mulya = $this->account('satker', '690564');
        $paramita = $this->account('satker', '690583');
        $admin = $this->account('admin_pp', '690558');
        $store = route('pit.budget-imports.store');

        $this->actingAs($mulya)->post($store, $this->allocation('690564'))->assertRedirect();
        $batch = BudgetImportBatch::sole();
        $this->post(route('pit.budget-imports.transition', $batch), ['action' => 'submitted'])->assertRedirect();
        $this->actingAs($admin)->post(route('pit.budget-imports.transition', $batch), ['action' => 'published'])->assertRedirect();

        $fa = fn (string $code): array => [
            'year' => 2026, 'kind' => 'fa', 'basis' => 'SP2D', 'effective_date' => '2026-01-31',
            'source' => UploadedFile::fake()->createWithContent('fa.json', json_encode([[
                'satker_code' => $code, 'id' => '001', 'paguReference' => 1000,
                'previous' => 80, 'current' => -10, 'lock' => 0,
            ]], JSON_THROW_ON_ERROR)),
        ];
        $this->actingAs($paramita)->postJson($store, $fa('690583'))->assertUnprocessable()->assertJsonValidationErrors('source');
        $this->actingAs($mulya)->post($store, $fa('690564'))->assertRedirect();
        $this->assertDatabaseHas('budget_import_batches', ['kind' => 'fa', 'allocation_batch_id' => $batch->id, 'work_unit_id' => $mulya->work_unit_id]);

        $this->actingAs($admin)->deleteJson(route('pit.budget-imports.destroy', $batch), ['confirm_deletion' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('confirm_deletion');
        $this->assertSame('published', $batch->refresh()->status);
        $this->actingAs($mulya);

        $role = $mulya->role;
        $role->permissions()->detach(Permission::where('key', 'budgets.import')->value('id'));
        $this->get(route('pit.budget-imports.index'))->assertForbidden();
        $this->post($store, $fa('690564'))->assertForbidden();
    }

    public function test_native_efa_reads_report_identity_and_persists_only_reconciled_account_rows(): void
    {
        $account = $this->account('satker', '690564');
        $other = $this->account('satker', '690583');
        $this->actingAs($other)->postJson(route('pit.budget-imports.inspect'), [
            'format' => 'efa', 'source' => $this->efaWorkbook(),
        ])->assertUnprocessable()->assertJsonValidationErrors('source');
        $this->actingAs($account)->postJson(route('pit.budget-imports.inspect'), [
            'format' => 'efa', 'source' => $this->efaWorkbook(),
        ])->assertOk()->assertJsonPath('year', 2026)->assertJsonPath('date', '2026-11-30')->assertJsonPath('count', 1);
        $this->assertDatabaseCount('budget_import_batches', 0);

        $this->postJson(route('pit.budget-imports.store'), [
            'format' => 'efa', 'source' => $this->efaWorkbook(999),
        ])->assertUnprocessable()->assertJsonValidationErrors('source');
        $this->post(route('pit.budget-imports.store'), [
            'format' => 'efa', 'source' => $this->efaWorkbook(),
        ])->assertRedirect();
        $batch = BudgetImportBatch::sole();
        $this->assertSame('fa16', $batch->kind);
        $this->assertSame('2026-11-30', $batch->effective_date->toDateString());
        $this->assertSame($account->work_unit_id, $batch->work_unit_id);
        $this->assertDatabaseCount('budget_import_rows', 1);

        $detail = route('pit.budget-imports.show', $batch);
        $status = route('pit.budget-imports.transition', $batch);
        $realization = route('pit.target-anggaran', [
            'ta' => 2026, 'tab' => 'budget', 'satker' => '690564', 'fa' => 11, 'basis' => 'FA Detail', 'cutoff' => 1,
        ]);
        $this->get($detail)->assertOk()->assertDontSee('Lihat realisasi');
        $this->post($status, ['action' => 'submitted'])->assertRedirect();
        $this->actingAs($this->account('admin_pp', '690558'))->post($status, ['action' => 'published'])->assertRedirect();
        $this->get($detail)->assertOk()->assertSee('Lihat realisasi')->assertSee($realization);
        $this->get($realization)->assertOk()->assertViewHas('financialYears', [2026])
            ->assertViewHas('budgetDatasets', fn (array $data): bool => $data['realizations'][0]['rows'][0]['cumulative'] === 80);
    }

    public function test_satker_can_remove_own_allocation_draft_and_upload_replacement(): void
    {
        $owner = $this->account('satker', '690564');
        $colleague = $this->account('satker', '690564');
        $other = $this->account('satker', '690583');
        $store = route('pit.budget-imports.store');
        $this->actingAs($owner)->post($store, $this->allocation('690564'))->assertRedirect();
        $batch = BudgetImportBatch::sole();
        $destroy = route('pit.budget-imports.destroy', $batch);
        $detail = route('pit.budget-imports.show', $batch);
        $confirmation = ['confirm_deletion' => '1'];

        $this->actingAs($other)->delete($destroy, $confirmation)->assertNotFound();
        $this->actingAs($colleague)->delete($destroy, $confirmation)->assertForbidden();
        $this->actingAs($owner)->get($detail)->assertOk()->assertSee('Hapus permanen');
        $this->deleteJson($destroy)->assertUnprocessable()->assertJsonValidationErrors('confirm_deletion');
        $this->delete($destroy, $confirmation)->assertRedirect(route('pit.budget-imports.index'));
        $this->get($detail)->assertNotFound();
        $this->assertDatabaseMissing('budget_import_batches', ['id' => $batch->id]);
        $this->assertDatabaseMissing('budget_import_rows', ['budget_import_batch_id' => $batch->id]);
        $this->assertDatabaseMissing('budget_import_events', ['budget_import_batch_id' => $batch->id]);
        Storage::disk('local')->assertMissing($batch->storage_path);
        $this->post($store, $this->allocation('690564'))->assertRedirect();
        $this->assertDatabaseCount('budget_import_batches', 1);
    }

    public function test_only_reviewer_can_remove_published_efa_and_dashboard_stops_using_it(): void
    {
        $owner = $this->account('satker', '690564');
        $admin = $this->account('admin_pp', '690558');
        $this->actingAs($owner)->post(route('pit.budget-imports.store'), [
            'format' => 'efa', 'source' => $this->efaWorkbook(),
        ])->assertRedirect();
        $batch = BudgetImportBatch::sole();
        $transition = route('pit.budget-imports.transition', $batch);
        $destroy = route('pit.budget-imports.destroy', $batch);
        $confirmation = ['confirm_deletion' => '1'];
        $dashboard = route('pit.target-anggaran', ['ta' => 2026]);
        $this->post($transition, ['action' => 'submitted'])->assertRedirect();
        $this->delete($destroy, $confirmation)->assertForbidden();
        $this->actingAs($admin)->post($transition, ['action' => 'published'])->assertRedirect();
        $this->get($dashboard)->assertOk()->assertViewHas('financialYears', [2026]);
        $this->actingAs($owner)->delete($destroy, $confirmation)->assertForbidden();
        $this->actingAs($admin)->delete($destroy, $confirmation)->assertRedirect();
        $this->get($dashboard)->assertOk()->assertViewHas('financialYears', []);
        $this->assertDatabaseMissing('budget_import_batches', ['id' => $batch->id]);
        Storage::disk('local')->assertMissing($batch->storage_path);
        $this->actingAs($owner)->post(route('pit.budget-imports.store'), [
            'format' => 'efa', 'source' => $this->efaWorkbook(),
        ])->assertRedirect();
    }

    private function efaWorkbook(int $totalBudget = 1000): UploadedFile
    {
        $table = [
            1 => ['A' => 'LAPORAN KETERSEDIAAN DANA DETAIL TA 2026'],
            3 => ['A' => 'Periode November 2026'],
            6 => ['A' => 'Satuan Kerja :', 'O' => '690564'],
            7 => ['R' => 'Pagu Revisi', 'T' => 'Lock Pagu'],
            9 => ['A' => 'JUMLAH SELURUHNYA', 'Q' => $totalBudget, 'S' => 0, 'W' => 100, 'X' => -20, 'Y' => 80, 'AD' => 920],
            10 => ['B' => 'WA', 'D' => 'Program', 'Q' => 1000],
            11 => ['B' => 'WA.0012', 'I' => 'Kegiatan', 'Q' => 1000],
            12 => ['C' => 'EBA', 'G' => 'KRO', 'Q' => 1000],
            13 => ['C' => 'EBA.001', 'K' => 'RO', 'Q' => 1000],
            14 => ['E' => '001', 'J' => 'Komponen', 'Q' => 1000],
            15 => ['F' => '001.A', 'L' => 'Subkomponen', 'Q' => 1000],
            16 => ['H' => '521211', 'M' => 'Akun', 'Q' => '1.0E3', 'S' => 0, 'W' => 100, 'X' => -20, 'Z' => 80, 'AE' => 920],
            17 => ['N' => 'Item laporan', 'Q' => 1000, 'S' => 0, 'W' => 100, 'X' => -20, 'Z' => 80, 'AE' => 920],
        ];
        $xml = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ($table as $index => $row) {
            $xml .= '<row r="'.$index.'">';
            foreach ($row as $column => $value) {
                $xml .= '<c r="'.$column.$index.'" t="inlineStr"><is><t>'.$value.'</t></is></c>';
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData></worksheet>';

        $path = tempnam(sys_get_temp_dir(), 'efa-fixture-');
        $archive = new \ZipArchive;
        $archive->open($path, \ZipArchive::OVERWRITE);
        $archive->addFromString('xl/worksheets/sheet1.xml', $xml);
        $archive->close();
        $file = UploadedFile::fake()->createWithContent('efa-test.xlsx', file_get_contents($path));
        unlink($path);

        return $file;
    }

    private function allocation(string $satker): array
    {
        $contents = "satker_code,id,program,programName,activity,activityName,kro,kroName,ro,roName,component,componentName,subcomponent,account,accountName,item,fund,pagu,blokir,lock\n";
        $contents .= "{$satker},001,WA,Manajemen,01,Layanan,EBA,Dukungan,001,Perkantoran,01,Operasional,A,521211,Bahan,Bahan layanan,RM,1000,80,0\n";

        return [
            'year' => 2026, 'kind' => 'allocation', 'effective_date' => '2026-01-01', 'label' => 'DIPA awal',
            'source' => UploadedFile::fake()->createWithContent("allocation-{$satker}.csv", $contents),
        ];
    }

    private function account(string $role, string $code): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $role)->value('id'),
            'work_unit_id' => WorkUnit::where('code', $code)->value('id'),
            'is_active' => true,
        ]);
    }
}
