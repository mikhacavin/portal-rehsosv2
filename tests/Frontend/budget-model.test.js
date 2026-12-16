import assert from 'node:assert/strict';
import { accountTotals, compareAccounts } from "../../resources/js/pit/budget/account-comparison.js";
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { allOrNull, createFixture, createPublished, csv, parseCSV, publish, reconcile, stableLineKey, sum, validateImport } from '../../resources/js/pit/budget/model.js';
import { executiveTotals, monthlyTrend, workUnitMonitoring } from '../../resources/js/pit/budget/monitoring.js';
import { readXlsx } from '../../resources/js/pit/budget/xlsx.js';

// Representative normalized template rows, independent of the local reference package.
const allocation = {
    id: '01', program: 'WA', programName: 'Manajemen', activity: '01', activityName: 'Layanan',
    kro: 'EBA', kroName: 'Dukungan', ro: '001', roName: 'Perkantoran', component: '01',
    componentName: 'Operasional', subcomponent: 'A', account: '521211', accountName: 'Bahan',
    item: 'Bahan operasional', fund: 'RM', pagu: 1000, blokir: 90, lock: 40,
};
const early = { year: 2027, unit: 'U01', date: '2027-01-01', label: 'DIPA awal' };
const monthly = { ...early, date: '2027-01-31', basis: 'SP2D' };
const fa = { id: '01', paguReference: 1000, previous: 80, current: -10, lock: 30 };

test('a read-only DIPA master links multiple organizations without duplicating their allocations', () => {
    const d = createFixture([{ code: '690558', short_name: 'Ditjen' }]);
    const centers = d.units.filter(u => u.ownerCode === '690558');
    assert.equal(centers.length, 4);
    const state = reconcile(d, 2026, 'all', '2026-11-30');
    assert.equal(state.totals.pagu, d.units.reduce((sum, unit) =>
        sum + reconcile(d, 2026, unit.id, '2026-11-30').totals.pagu, 0));
});

test('cutoff chooses each unit version independently and excludes future FA', () => {
    const d = createFixture();
    const data = reconcile(d, 2026, 'all', '2026-10-18');
    assert.equal(data.coverage[0].allocation.label, 'Revisi 01');
    assert.equal(data.coverage[1].allocation.label, 'DIPA awal');
    assert.ok(data.coverage.every(x => x.fa.date === '2026-09-30'));
    assert.ok(data.rows.some(x => x.mismatch));
    const missing = reconcile(d, 2026, 'all', '2026-10-18', 'Akrual');
    assert.equal(missing.totals.real, null);
});

test('publish joins FA at full COA grain, allows correction, and preserves sisa bruto', () => {
    const d = createFixture();
    publish(d, 'allocation', early, { rows: [allocation] }, 'al.csv');
    publish(d, 'fa', monthly, { rows: [fa] }, 'fa.csv');
    const current = reconcile(d, 2027, 'U01', '2027-01-31');
    assert.equal(current.totals.real, 70);
    assert.equal(current.totals.sisa, 930);
    assert.equal(reconcile(d, 2027, 'all', '2027-01-31').totals.real, null);
    publish(d, 'allocation', { ...early, date: '2027-02-02', label: 'Revisi' }, {
        rows: [{ ...allocation, fund: 'PNBP' }],
    }, 'revision.csv');
    const revised = reconcile(d, 2027, 'U01', '2027-02-02');
    assert.equal(revised.rows.length, 2);
    assert.equal(revised.rows.find(row => row.fund === 'PNBP').real, null);
    assert.equal(revised.coverage[0].unmatched, 1);
    assert.notEqual(stableLineKey('U01', 2027, allocation), stableLineKey('U02', 2027, allocation));
});

test('validation is non-mutating and duplicate publication cannot overwrite snapshots', () => {
    const d = createFixture();
    validateImport(d, 'allocation', early, [allocation], 'al.csv');
    assert.equal(d.batches.length, 0);
    publish(d, 'allocation', early, { rows: [allocation] }, 'al.csv');
    assert.throws(() => publish(d, 'allocation', early, { rows: [allocation] }, 'duplicate.csv'), /sudah ada/);
    assert.equal(d.batches.length, 1);
    assert.throws(() => validateImport(d, 'fa', { ...monthly, date: '2027-02-30' }, [fa]), /tanggal/);
    assert.throws(() => validateImport(d, 'fa', monthly, [{ ...fa, id: '99' }]), /tidak cocok/);
    assert.throws(() => validateImport(d, 'fa', monthly, [{ ...fa, cumulative: 123 }]), /Kumulatif/);
    assert.throws(() => validateImport(d, 'fa', monthly, [{ ...fa, year: 2026 }]), /metadata year/);
    assert.throws(() => validateImport(d, 'allocation', { ...early, date: '2027-01-02' },
        [{ ...allocation, pagu: Number.MAX_SAFE_INTEGER }, { ...allocation, id: '02' }]), /Total pagu/);
});

test('output targets link to RO without changing financial totals; RPD stays separate', () => {
    const d = createFixture();
    publish(d, 'allocation', early, { rows: [allocation] }, 'al.csv');
    publish(d, 'fa', monthly, { rows: [fa] }, 'fa.csv');
    publish(d, 'output', monthly, { rows: [{ id: 'X', ro: '001', name: 'Layanan', measure: 'bulan', target: 12, actual: 1 }] }, 'output.json');
    publish(d, 'plan', monthly, { rows: [{ id: 'all', name: 'RPD', planned: 72 }] }, 'plan.csv');
    assert.throws(() => validateImport(d, 'plan', { ...monthly, date: '2027-02-28' },
        [{ id:'all', name:'RPD', planned: 72 }, { id:'01', name:'Item', planned: 72 }]), /mencampur/);
    const result = reconcile(d, 2027, 'U01', '2027-01-31');
    assert.equal(result.outputs[0].pagu, 1000);
    assert.equal(result.outputs[0].targetVersion, 'DIPA awal');
    assert.equal(result.totals.real, 70);
    assert.equal(result.planned, 72);
    assert.deepEqual(result.pm, []);
});

test('CSV preserves quoted content and zeros, rejects malformed CSV, and escapes formulas', () => {
    assert.deepEqual(parseCSV('\ufeffid,item,pagu\r\n01,"Paket, A",100\r\n'),
        [{ id: '01', item: 'Paket, A', pagu: '100' }]);
    assert.throws(() => parseCSV('id,item\n1,"broken'), /Kutip/);
    assert.throws(() => parseCSV('id,id\n1,2'), /header/);
    assert.throws(() => parseCSV('id,item\n1,"valid"x'), /Kutip/);
    assert.equal(csv([{ value: ' \t=1+1' }, {value: -2}], ['value']), '\ufeff"value"\r\n"\' \t=1+1"\r\n"-2"');
    assert.equal(allOrNull([{pagu: 1}, {pagu: null}], 'pagu'), null);
});

test('XLSX reader rejects a non-Open XML archive without reading a worksheet', async () => {
    const file = new Blob([readFileSync(new URL('./budget-model.test.js', import.meta.url))]);
    await assert.rejects(readXlsx(file), /XLSX ZIP/);
});

test('XLSX reader rejects damaged worksheet ZIP data by checksum', async () => {
    const name = Buffer.from('xl/workbook.xml');
    const body = Buffer.from('<workbook/>');
    const local = Buffer.alloc(30);
    local.writeUInt32LE(0x04034b50);
    local.writeUInt32LE(body.length, 18);
    local.writeUInt32LE(body.length, 22);
    local.writeUInt16LE(name.length, 26);
    const central = Buffer.alloc(46);
    central.writeUInt32LE(0x02014b50);
    central.writeUInt32LE(body.length, 20);
    central.writeUInt32LE(body.length, 24);
    central.writeUInt16LE(name.length, 28);
    const end = Buffer.alloc(22);
    end.writeUInt32LE(0x06054b50);
    end.writeUInt16LE(1, 8);
    end.writeUInt16LE(1, 10);
    end.writeUInt32LE(central.length + name.length, 12);
    end.writeUInt32LE(local.length + name.length + body.length, 16);
    await assert.rejects(readXlsx(new Blob([local, name, body, central, name, end])), /checksum/);
});

test('budget selection and the two reporting cutoffs are independent', () => {
    const d = createFixture();
    const result = reconcile(d, 2026, ['U01', 'U08'], '2026-01-01', 'SP2D', 'all', {
        financial: '2026-05-31', output: '2026-08-31', exactFinancial: true,
    });
    assert.deepEqual(result.selected.map(unit => unit.id), ['U01', 'U08']);
    for (const entry of result.coverage) {
        assert.equal(entry.allocation.label, 'DIPA awal');
        assert.equal(entry.fa.date, '2026-05-31');
        assert.equal(entry.outputs.date, '2026-08-31');
    }
    assert.equal(reconcile(d, 2026, 'U01', '2026-12-31', 'SP2D', 'all', {
        financial: '2026-12-31', exactFinancial: true,
    }).totals.real, null);
});

test('portal monitoring uses the registered master and published contributors', () => {
    const master = [
        { id: 1, code: '690558', name: 'Ditjen', type: 'pusat' },
        { id: 2, code: '690564', name: 'Mulya Jaya', type: 'sentra' },
        { id: 3, code: '690583', name: 'Paramita', type: 'sentra' },
        { id: 4, code: '099999', name: 'New unit', type: 'sentra' },
        { id: 5, code: '690565', name: 'Efata', type: 'sentra' },
    ];
    const d = createFixture(master, { portal: true });
    const result = reconcile(d, 2026, 'all', '2026-11-30');
    const units = workUnitMonitoring(d, result, 2026, { fa: "2026-11-30", output: "2026-11-30" }, 45);
    const totals = executiveTotals(units);
    assert.equal(units.length, master.length);
    assert.equal(result.coverage.filter(entry => entry.unit.ownerCode === '690558').length, 4);
    assert.equal(units.find(unit => unit.code === '099999').real, null);
    assert.equal(units.find(unit => unit.code === '690565').pagu, 0);
    assert.equal(units.find(unit => unit.code === '690564').datasets[1].status, 'Perlu Pembaruan');
    assert.equal(units.find(unit => unit.code === '690583').datasets[1].status, 'Menunggu Validasi');
    assert.deepEqual(totals.coverage, [4, 3, 3]);
    assert.equal(totals.pagu, sum(result.rows.filter(row => row.pagu != null), 'pagu'));
    assert.equal(totals.real, units.reduce((total, unit) => total + (unit.real ?? 0), 0));
    assert.throws(() => validateImport(d, 'allocation', early, [{...allocation, satker_code: '099999'}], 'al.csv'), /kode satker/);
});

test('monthly movement requires consecutive reports with comparable contributors', () => {
    const d = createFixture([{ code: '690558' }, { code: '690564' }], { portal: true });
    const trend = monthlyTrend(d, 2026, 'all', 'SP2D', 'all', 9);
    assert.equal(trend[0].movement, null);
    assert.equal(trend[1].movement, trend[1].real - trend[0].real);
    assert.equal(trend[8].movement, null);
});

test('native eFA is reported at account grain without joining to budget items', () => {
    const master = [{ id: 1, code: '690558', name: 'Ditjen', type: 'pusat' }];
    const dataset = createPublished(master, {
        allocations: [], outputs: [], plans: [], pm: [], batches: [],
        realizations: [{ year: 2026, date: '2026-11-30', unit: '690558', status: 'published',
            basis: 'FA Detail', grain: 'account',
            rows: [{ id: 'a', key: 'efa16:a', account: '521211', paguReference: 1000, cumulative: 900, reportedBalance: 100 }],
        }],
    });
    const result = reconcile(dataset, 2026, 'all', '2026-12-31', 'FA Detail');
    assert.equal(result.rows.length, 0);
    assert.equal(result.accountReports.length, 1);
    assert.equal(result.coverage[0].unmatched, 0);
    const units = workUnitMonitoring(dataset, result, 2026, { fa: '2026-11-30', output: '2026-11-30' }, 45);
    assert.equal(executiveTotals(units).pagu, null);
    assert.equal(executiveTotals(units).applicablePagu, 1000);
    assert.equal(executiveTotals(units).gross, 100);
    assert.equal(monthlyTrend(dataset, 2026, 'all', 'FA Detail', 'all', 12)[10].real, 900);
});

test('account comparison aligns native hierarchy and sums several ADK items once', () => {
    const path = { unit: '690558', program: 'DQ', activity: '6277', kro: 'FAN', ro: 'ZZ1', component: '001',
        subcomponent: 'AA', account: '521211' };
    const report = { ...path, activity: 'DQ.6277', ro: 'FAN.ZZ1', subcomponent: '001.AA',
        cumulative: 65, paguReference: 120, reportedBalance: 55, lock: 10 };
    const accounts = compareAccounts([
        { ...path, key: 'a', pagu: 60 }, { ...path, key: 'b', pagu: 40 },
        { ...path, unit: '690559', key: 'foreign-unit', pagu: 90 },
        { ...path, component: '002', key: 'different-component', pagu: 80 },
    ], [report]);
    const matched = accounts.find((entry) => entry.matched);
    assert.equal(accounts.length, 3);
    assert.deepEqual(matched.items.map((row) => row.pagu), [60, 40]);
    assert.equal(accountTotals([matched]).paidShare, 65);
    assert.equal(accountTotals([matched]).paidShareBasis, "ADK");
    assert.equal(accountTotals([matched]).balance, 35);
    assert.equal(accountTotals([matched]).reportedBalance, 55);
    assert.equal(accountTotals(accounts).real, 65);
    assert.equal(accountTotals(accounts).balance, null);
    assert.equal(accountTotals(accounts).paidShare, 65 / 120 * 100);
    assert.equal(accountTotals(accounts).paidShareBasis, "eFA");
    assert.equal(accountTotals(compareAccounts([], [report])).paidShare, 65 / 120 * 100);
});

test('duplicate or incomplete eFA paths are never paired automatically', () => {
    const path = { unit: '690558', program: 'DQ', activity: '6277', kro: 'FAN', ro: 'ZZ1', component: '001',
        subcomponent: 'AA', account: '521211' };
    const row = { ...path, paguReference: 120, cumulative: 65, reportedBalance: 55, lock: 0 };
    const ambiguous = compareAccounts([{ ...path, pagu: 100 }], [row, { ...row, subcomponent: '001.AA' }]);
    assert.equal(ambiguous[0].matched, false);
    assert.equal(accountTotals(ambiguous).balance, null);
    assert.equal(accountTotals(ambiguous).paidShareBasis, "eFA");
    const incomplete = compareAccounts([{ ...path, ro: '', pagu: 100, key: 'adk' }], [{ ...row, ro: '', key: 'efa' }]);
    assert.equal(incomplete.length, 2);
    assert.ok(incomplete.every((group) => !group.matched));
});


test('absorption preserves a reported zero and leaves missing or zero pagu unavailable', () => {
    const efa = { unit: '690558', program: 'DQ', activity: '6277', kro: 'AAA', ro: '001', component: '001',
        subcomponent: 'A', account: '521211', key: 'efa', paguReference: 50, cumulative: 0 };
    assert.equal(accountTotals(compareAccounts([], [efa])).paidShare, 0);
    assert.equal(accountTotals(compareAccounts([], [{ ...efa, paguReference: 0 }])).paidShare, null);
    assert.equal(accountTotals(compareAccounts([], [{ ...efa, cumulative: null }])).paidShare, null);
    const adk = { ...efa, key: 'adk', pagu: 0 };
    assert.equal(accountTotals(compareAccounts([adk], [])).paidShare, null);
    assert.equal(accountTotals(compareAccounts([adk], [efa])).paidShareBasis, 'eFA');
});
