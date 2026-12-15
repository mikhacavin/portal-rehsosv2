import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { allOrNull, createFixture, csv, parseCSV, publish, reconcile, stableLineKey, validateImport } from '../../resources/js/pit/budget/model.js';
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
