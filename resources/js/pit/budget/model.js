/* PIT budget prototype — pure data layer; amounts integer rupiah; no network/storage. */
const units = [
    [
        "U01",
        "Sekretariat Ditjen Rehabilitasi Sosial",
        "Sekretariat",
        118
    ],
    [
        "U02",
        "Direktorat Rehabilitasi Sosial Anak",
        "Direktorat",
        126
    ],
    [
        "U03",
        "Direktorat Rehabilitasi Sosial Penyandang Disabilitas",
        "Direktorat",
        148
    ],
    [
        "U04",
        "Direktorat Rehabilitasi Sosial Lanjut Usia",
        "Direktorat",
        99
    ],
    [
        "U05",
        "Sentra Terpadu Pangudi Luhur",
        "Sentra Terpadu",
        75
    ],
    [
        "U06",
        "Sentra Terpadu Inten Soeweno",
        "Sentra Terpadu",
        64
    ],
    [
        "U07",
        "Sentra Handayani",
        "Sentra",
        48
    ],
    [
        "U08",
        "Sentra Mulya Jaya",
        "Sentra",
        43
    ],
    [
        "U09",
        "Sentra Paramita",
        "Sentra",
        51
    ],
    [
        "U10",
        "Sentra Efata",
        "Sentra",
        38
    ]
].map(([id, name, type, m]) => ({
    id,
    name,
    type,
    scale: m
}));
const lines = [
    [
        "01",
        "51",
        "511111",
        "Belanja Gaji Pokok PNS",
        "01",
        "Dukungan manajemen",
        "001",
        "Layanan perkantoran",
        "01",
        "Gaji dan tunjangan",
        "A",
        "Gaji pokok",
        .22,
        "RM"
    ],
    [
        "02",
        "51",
        "512211",
        "Belanja Uang Lembur",
        "01",
        "Dukungan manajemen",
        "001",
        "Layanan perkantoran",
        "01",
        "Gaji dan tunjangan",
        "B",
        "Lembur",
        .05,
        "RM"
    ],
    [
        "03",
        "52",
        "521211",
        "Belanja Bahan",
        "01",
        "Dukungan manajemen",
        "001",
        "Layanan perkantoran",
        "02",
        "Operasional",
        "A",
        "Bahan operasional",
        .1,
        "RM"
    ],
    [
        "04",
        "52",
        "524111",
        "Belanja Perjalanan Dinas Biasa",
        "02",
        "Rehabilitasi sosial",
        "002",
        "Layanan ATENSI",
        "01",
        "Asesmen & pendampingan",
        "A",
        "Pendampingan lapangan",
        .08,
        "RM"
    ],
    [
        "05",
        "52",
        "522151",
        "Belanja Jasa Profesi",
        "02",
        "Rehabilitasi sosial",
        "002",
        "Layanan ATENSI",
        "01",
        "Asesmen & pendampingan",
        "B",
        "Jasa pendamping",
        .05,
        "RM"
    ],
    [
        "06",
        "53",
        "532111",
        "Belanja Modal Peralatan dan Mesin",
        "01",
        "Dukungan manajemen",
        "003",
        "Sarana prasarana",
        "01",
        "Pengadaan",
        "A",
        "Peralatan layanan",
        .15,
        "RM"
    ],
    [
        "07",
        "57",
        "571111",
        "Belanja Bantuan Sosial untuk Rehabilitasi Sosial",
        "02",
        "Rehabilitasi sosial",
        "002",
        "Layanan ATENSI",
        "02",
        "Penyaluran bantuan",
        "A",
        "Paket bantuan kebutuhan dasar",
        .25,
        "RM"
    ],
    [
        "08",
        "57",
        "571111",
        "Belanja Bantuan Sosial untuk Rehabilitasi Sosial",
        "02",
        "Rehabilitasi sosial",
        "002",
        "Layanan ATENSI",
        "02",
        "Penyaluran bantuan",
        "B",
        "Alat bantu dan dukungan aksesibilitas",
        .1,
        "RM"
    ]
].map(([id, type, account, accountName, activity, activityName, ro, roName, component, componentName, subcomponent, item, weight, fund]) => ({
    id,
    type,
    account,
    accountName,
    program: activity === "01" ? "WA" : "DQ",
    programName: activity === "01" ? "Dukungan manajemen" : "Rehabilitasi sosial",
    activity,
    activityName,
    kro: ro === "001" ? "EBA" : ro === "003" ? "EBB" : "QEA",
    kroName: ro === "001" ? "Layanan dukungan manajemen" : ro === "003" ? "Layanan sarana internal" : "Layanan bantuan masyarakat",
    ro,
    roName,
    component,
    componentName,
    subcomponent,
    item,
    weight,
    fund
}));
const months = [
    "Januari",
    "Februari",
    "Maret",
    "April",
    "Mei",
    "Juni",
    "Juli",
    "Agustus",
    "September",
    "Oktober",
    "November",
    "Desember"
];
const endMonth = (y, m) => new Date(Date.UTC(y, m, 0)).toISOString().slice(0, 10);
const revisions = [
    [
        "01-01",
        "DIPA awal",
        "Alokasi awal tahun anggaran",
        1,
        .04
    ],
    [
        "10-15",
        "Revisi 01",
        "Penyesuaian alokasi dan pemblokiran",
        .96,
        .07
    ],
    [
        "11-30",
        "Revisi 02",
        "Redistribusi alokasi dan pembukaan blokir",
        .98,
        .025
    ]
];
// The three directorates and secretariat are separate demo allocations under the same DIPA.
const owners = {
    U01: "690558",
    U02: "690558",
    U03: "690558",
    U04: "690558",
    U05: "690560",
    U06: "690559",
    U07: "690563",
    U08: "690564",
    U09: "690583",
    U10: "690565"
};
const coa = [
    "program",
    "activity",
    "kro",
    "ro",
    "component",
    "subcomponent",
    "account",
    "fund",
    "id"
];
const stableLineKey = (unit, year, row) => JSON.stringify([
    unit,
    year,
    ...coa.map((key) => row[key])
]);
const roKey = (row) => JSON.stringify([
    row.program,
    row.activity,
    row.kro,
    row.ro
]);
function createFixture(master = [], { portal = false } = {}) {
    const catalog = new Map(master.map((unit) => [String(unit.code), unit]));
    const mappedUnits = units.map((unit) => {
        const owner = catalog.get(owners[unit.id]);
        return {
            ...unit,
            ownerId: owner?.id ?? null,
            ownerCode: owner?.code ?? null,
            ownerName: owner?.short_name || owner?.name || null,
            name: owner && !["Sekretariat", "Direktorat"].includes(unit.type) ? owner.short_name || owner.name : unit.name
        };
    });
    const activeUnits = portal ? mappedUnits.filter((unit) => unit.ownerCode) : mappedUnits;
    const emptyUnits = portal ? master.filter((owner) => !activeUnits.some((unit) => unit.ownerCode === owner.code)) : [];
    const d = {
        schemaVersion: 1,
        workUnits: master,
        units: [...activeUnits, ...emptyUnits.map((owner) => ({
            id: String(owner.code),
            ownerId: owner.id,
            ownerCode: owner.code,
            ownerName: owner.short_name || owner.name,
            name: owner.short_name || owner.name,
            type: owner.type === "sentra_terpadu" ? "Sentra Terpadu" : owner.type === "sentra" ? "Sentra" : owner.type
        }))],
        allocations: [],
        realizations: [],
        outputs: [],
        plans: [],
        pm: [],
        batches: [],
        documents: []
    };
    for (const year of [2025, 2026]) for (const u of activeUnits) {
        const base = (portal && u.id === "U10" ? 0 : u.scale) * 1e9 * (year === 2025 ? .91 : 1);
        for (let j = 0; j < revisions.length; j++) {
            const [date, label, reason, factor, b] = revisions[j];
            const rows = lines.map((l, i) => {
                const pagu = Math.round(base * l.weight * factor / 1e3) * 1e3;
                const blokir = i === 6 ? Math.round(pagu * b / 1e3) * 1e3 : 0;
                const lock = i === 5 && j === 1 ? Math.round(pagu * .02 / 1e3) * 1e3 : 0;
                return {
                    ...l,
                    key: stableLineKey(u.id, year, l),
                    pagu,
                    blokir,
                    lock
                };
            });
            d.allocations.push({
                id: `${year}-${u.id}-r${j}`,
                year,
                unit: u.id,
                date: `${year}-${date === "10-15" && Number(u.id.slice(1)) % 2 === 0 ? "10-22" : date}`,
                label,
                reason,
                revisionNo: j,
                reference: `DEMO-DIPA/${year}/${u.id}/${j}`,
                status: "published",
                source: "Simulasi DIPA / ADK",
                rows
            });
        }
        for (let m = 1; m <= (year === 2025 ? 12 : portal && u.id === "U08" ? 8 : 11); m++) {
            const cutoff = endMonth(year, m), a = latest(d.allocations, year, u.id, cutoff);
            const rows = a.rows.map((r, i) => {
                const opening = latest(d.allocations, year, u.id, `${year}-01-01`).rows[i].pagu;
                const cum = (mm) => Math.round(opening * Math.max(0, mm) * (.064 + i % 3 * .006) / 1e3) * 1e3;
                return {
                    id: r.id,
                    key: r.key,
                    paguReference: r.pagu,
                    previous: cum(m - 1),
                    current: cum(m) - cum(m - 1),
                    lock: r.lock
                };
            });
            if (!(portal && year === 2026 && u.id === "U09")) d.realizations.push({
                id: `${year}-${u.id}-fa-${m}`,
                year,
                unit: u.id,
                date: cutoff,
                basis: "SP2D",
                source: "Simulasi FA Detail",
                rows
            });
            const target = Math.round(u.scale * 25);
            if (!(portal && year === 2026 && u.id === "U10")) d.outputs.push({
                targetVersion: a.label,
                id: `${year}-${u.id}-output-${m}`,
                year,
                unit: u.id,
                date: cutoff,
                source: "Simulasi laporan output",
                rows: [
                    {
                        id: "001",
                        ro: "001",
                        name: "Layanan perkantoran",
                        measure: "bulan",
                        target: 12,
                        actual: m
                    },
                    {
                        id: "002",
                        ro: "002",
                        name: "Layanan ATENSI",
                        measure: "orang",
                        target,
                        actual: Math.round(target * m * .088)
                    },
                    {
                        id: "003",
                        ro: "003",
                        name: "Sarana prasarana",
                        measure: "unit",
                        target: 20,
                        actual: Math.min(20, Math.floor(m * 1.65))
                    }
                ]
            });
            d.plans.push({
                id: `${year}-${u.id}-plan-${m}`,
                year,
                unit: u.id,
                date: cutoff,
                source: "Simulasi RPD",
                rows: [{
                    id: "all",
                    name: "Rencana penarikan dana",
                    planned: Math.round(base * m / 12 / 1e3) * 1e3
                }]
            });
            d.pm.push({
                year,
                unit: u.id,
                date: cutoff,
                target,
                actual: Math.round(target * m * .085),
                other: Math.round(target * m * .084)
            });
        }
    }
    if (portal) {
        for (const [unit, kind, status, feedback] of [
            ["U09", "fa", "Menunggu Validasi", "Pemeriksaan rekonsiliasi dijadwalkan."],
            ["U10", "output", "Perlu Perbaikan", "Satuan volume perlu dikonfirmasi."]
        ]) {
            if (activeUnits.some((row) => row.id === unit)) d.batches.push({
                id: "fixture-" + unit, unit, kind, year: 2026, date: "2026-11-30",
                file: "SIMULASI-" + kind + ".csv", rows: null, status, issues: [feedback]
            });
        }
    }
    return d;
}
function createPublished(master, datasets) {
    return {
        ...datasets,
        workUnits: master,
        units: master.map((unit) => ({
            id: unit.code,
            ownerId: unit.id,
            ownerCode: unit.code,
            ownerName: unit.short_name || unit.name,
            name: unit.short_name || unit.name,
            type: unit.type
        }))
    };
}

const byVersion = (a, b) => a.date.localeCompare(b.date) || (a.revisionNo ?? 0) - (b.revisionNo ?? 0);
const latest = (list, year, unit, cutoff, extra = () => true) => list.filter((x) => x.year === year && x.unit === unit && x.date <= cutoff && extra(x)).sort(byVersion).at(-1) ?? null;
const revisionsAt = (d, year, unit, cutoff) => d.allocations.filter((x) => x.year === year && x.unit === unit && x.date <= cutoff && x.status === "published").sort(byVersion);
const opening = (d, year, unit, cutoff) => revisionsAt(d, year, unit, cutoff)[0] ?? null;
const sum = (arr, key) => {
    let total = 0n;
    for (const row of arr) {
        if (!Number.isSafeInteger(row[key])) return null;
        total += BigInt(row[key]);
    }
    return total <= BigInt(Number.MAX_SAFE_INTEGER) && total >= BigInt(Number.MIN_SAFE_INTEGER) ? Number(total) : null;
};
const allOrNull = (rows, key) => rows.length && rows.every((x) => x[key] !== null && x[key] !== undefined) ? sum(rows, key) : null;
function reconcile(d, year, scope, cutoff, basis = "SP2D", type = "all", reporting = {}) {
    const { financial = cutoff, output = cutoff, exactFinancial = false, exactOutput = false } = reporting;
    const selected = d.units.filter((u) => (scope === "all" || scope === u.id || (Array.isArray(scope) && scope.includes(u.id))) && (type === "all" || type === u.type));
    const published = (snapshot) => snapshot.status === undefined || snapshot.status === "published";
    const rows = [], coverage = [], accountReports = [];
    for (const u of selected) {
        const a = latest(d.allocations, year, u.id, cutoff, (x) => x.status === "published");
        const initial = opening(d, year, u.id, cutoff);
        const f = latest(d.realizations, year, u.id, financial, (x) => published(x) && x.basis === basis && (!exactFinancial || x.date === financial));
        const o = latest(d.outputs, year, u.id, output, (x) => published(x) && (!exactOutput || x.date === output));
        const p = latest(d.plans, year, u.id, financial, published);
        const initialMap = new Map((initial?.rows || []).map((x) => [x.key, x]));
        const am = new Map((a?.rows || []).map((x) => [x.key, x]));
        const accountGrain = f?.grain === "account";
        const financialItems = accountGrain ? [] : (f?.rows || []);
        const fm = new Map(financialItems.map((x) => [x.key, x]));
        if (accountGrain) {
            for (const row of f.rows) accountReports.push({ ...row, unit: u.id, unitName: u.name, date: f.date });
        }
        const allIds = new Set([
            ...am.keys(),
            ...initialMap.keys(),
            ...fm.keys()
        ]);
        coverage.push({
            unit: u,
            allocation: a,
            initial,
            fa: f,
            outputs: o,
            plan: p,
            unmatched: financialItems.filter((x) => !am.has(x.key)).length
        });
        for (const id of allIds) {
            const ar = am.get(id), ir = initialMap.get(id), fr = fm.get(id), desc = ar || ir || fr;
            const pagu = ar?.pagu ?? null, blokir = ar?.blokir ?? null, real = fr?.cumulative ?? (fr ? fr.previous + fr.current : null);
            const lock = fr ? fr.lock : ar?.lock ?? null;
            rows.push({
                ...desc,
                key: id,
                id: desc.id,
                unit: u.id,
                unitName: u.name,
                initial: ir?.pagu ?? null,
                pagu,
                blokir,
                lock,
                real,
                previous: fr?.previous ?? null,
                current: fr?.current ?? null,
                sisa: pagu !== null && real !== null ? pagu - real : null,
                faDate: fr ? f.date : null,
                faSource: fr ? f.source : null,
                allocationSource: a?.source ?? null,
                paguReference: fr?.paguReference ?? null,
                version: a?.label ?? null,
                versionDate: a?.date ?? null,
                mismatch: !!(fr && ar && fr.paguReference !== undefined && fr.paguReference !== pagu),
                unmatched: !!(fr && !ar)
            });
        }
    }
    const totals = {};
    for (const key of [
        "initial",
        "pagu",
        "blokir",
        "lock",
        "real",
        "previous",
        "current",
        "sisa"
    ]) {
        // A row removed from the current version still belongs to the opening baseline.
        const relevant = key === "initial" ? rows.filter((x) => x.initial !== null) : ["pagu", "blokir"].includes(key) ? rows.filter((x) => x.pagu !== null) : rows.filter((x) => x.pagu !== null || x.real !== null);
        totals[key] = allOrNull(relevant, key);
    }
    if (coverage.some((x) => !x.allocation)) {
        for (const key of [
            "pagu",
            "blokir",
            "sisa",
            "lock"
        ]) totals[key] = null;
    }
    if (coverage.some((x) => !x.fa)) {
        for (const key of [
            "real",
            "previous",
            "current",
            "sisa"
        ]) totals[key] = null;
    }
    if (coverage.some((x) => !x.initial)) totals.initial = null;
    totals.effective = totals.pagu === null || totals.blokir === null ? null : totals.pagu - totals.blokir;
    totals.change = totals.pagu === null || totals.initial === null ? null : totals.pagu - totals.initial;
    const outputs = coverage.flatMap((x) => (x.outputs?.rows || []).map((r) => {
        const owned = rows.filter((line) => line.unit === x.unit.id && (r.roKey ? roKey(line) === r.roKey : line.ro === r.ro));
        const resolved = r.roKey || new Set(owned.map(roKey)).size === 1;
        return {
            ...r,
            unit: x.unit.id,
            unitName: x.unit.name,
            date: x.outputs.date,
            source: x.outputs.source,
            targetVersion: x.outputs.targetVersion ?? null,
            pagu: resolved ? allOrNull(owned.filter((line) => line.pagu !== null), "pagu") : null,
            real: resolved ? allOrNull(owned.filter((line) => line.pagu !== null || line.real !== null), "real") : null
        };
    }));
    const planned = coverage.length && coverage.every((x) => x.plan) ? allOrNull(coverage.flatMap((x) => x.plan.rows), "planned") : null;
    return {
        rows,
        coverage,
        accountReports,
        totals,
        selected,
        outputs,
        planned,
        pm: coverage.map((x) => latest(d.pm, year, x.unit.id, output, (snapshot) => !exactOutput || snapshot.date === output)).filter(Boolean)
    };
}
const schemas = {
    allocation: {
        required: [
            "id",
            "program",
            "programName",
            "activity",
            "activityName",
            "kro",
            "kroName",
            "ro",
            "roName",
            "component",
            "componentName",
            "subcomponent",
            "account",
            "accountName",
            "item",
            "fund",
            "pagu",
            "blokir"
        ],
        numeric: [
            "pagu",
            "blokir",
            "lock"
        ]
    },
    fa: {
        required: [
            "id",
            "paguReference",
            "previous",
            "current",
            "lock"
        ],
        numeric: [
            "paguReference",
            "previous",
            "current",
            "lock"
        ]
    },
    output: {
        required: [
            "id",
            "ro",
            "name",
            "measure",
            "target",
            "actual"
        ],
        numeric: ["target", "actual"]
    },
    plan: {
        required: [
            "id",
            "name",
            "planned"
        ],
        numeric: ["planned"]
    }
};
function parseCSV(text) {
    const raw = text.replace(/^\uFEFF/, "");
    const header = raw.split(/\r?\n/, 1)[0];
    const separator = header.includes(";") && !header.includes(",") ? ";" : ",";
    const records = [];
    let row = [], cell = "", quoted = false, closed = false;
    const flushCell = () => {
        row.push(cell);
        cell = "";
        closed = false;
    };
    const flushRow = () => {
        flushCell();
        if (row.some((value) => value.trim())) records.push(row);
        row = [];
        if (records.length > 20001) throw Error("Maksimal 20.000 baris data.");
    };
    for (let i = 0; i < raw.length; i++) {
        const c = raw[i];
        if (quoted) {
            if (c === "\"" && raw[i + 1] === "\"") {
                cell += "\"";
                i++;
            } else if (c === "\"") {
                quoted = false;
                closed = true;
            } else cell += c;
        } else if (c === separator) {
            flushCell();
        } else if (c === "\n" || c === "\r") {
            if (c === "\r" && raw[i + 1] === "\n") i++;
            flushRow();
        } else if (closed || c === "\"" && cell.length) {
            throw Error("Kutip CSV tidak valid.");
        } else if (c === "\"") {
            quoted = true;
        } else cell += c;
    }
    if (quoted) throw Error("Kutip CSV tidak lengkap.");
    flushRow();
    return matrixToRows(records);
}
function matrixToRows(records) {
    if (records.length < 2 || records.length > 20001) throw Error("Berkas harus berisi 1–20.000 baris data.");
    const [first, ...body] = records;
    const headers = first.map((x) => String(x ?? "").trim());
    if (headers.length > 200 || new Set(headers).size !== headers.length || headers.some((x) => !x)) throw Error("Jumlah atau nama header tidak valid.");
    return body.filter((row) => row.some((x) => String(x ?? "").trim())).map((row, i) => {
        if (row.length > headers.length) throw Error("Kolom berlebih pada baris " + (i + 2));
        return Object.fromEntries(headers.map((key, j) => [key, row[j] ?? ""]));
    });
}
const batchLists = {
    allocation: "allocations",
    fa: "realizations",
    output: "outputs",
    plan: "plans"
};
function normalize(kind, rows, d, meta) {
    const schema = schemas[kind];
    if (!schema || !Array.isArray(rows) || !rows.length || rows.length > 2e4) throw Error("Data kosong atau tidak sesuai (maks. 20.000 baris).");
    const ids = new Set(), issues = [];
    const allowed = new Set([
        ...schema.required,
        ...schema.numeric,
        "year",
        "unit",
        "satker_code",
        "date",
        ...kind === "fa" ? ["basis", "cumulative"] : []
    ]);
    const alloc = latest(d.allocations, meta.year, meta.unit, meta.date, (a) => a.status === "published");
    if ((kind === "fa" || kind === "output") && !alloc) throw Error("Impor alokasi yang berlaku terlebih dahulu.");
    const allocationIds = new Map((alloc?.rows ?? []).map((a) => [a.id, a]));
    const outputKeys = new Map();
    for (const line of alloc?.rows ?? []) {
        if (!outputKeys.has(line.ro)) outputKeys.set(line.ro, new Set());
        outputKeys.get(line.ro).add(roKey(line));
    }
    const normalized = rows.map((source, i) => {
        if (!source || typeof source !== "object" || Array.isArray(source)) throw Error("Baris " + (i + 1) + " bukan objek.");
        const r = {};
        if (Object.keys(source).some((key) => !allowed.has(key))) throw Error("Baris " + (i + 1) + ": header tidak cocok dengan template PIT.");
        for (const key of schema.required) {
            if (!Object.hasOwn(source, key) || source[key] === null || !String(source[key]).trim()) throw Error("Baris " + (i + 1) + ": kolom " + key + " wajib.");
            if (!schema.numeric.includes(key)) {
                if (typeof source[key] !== "string" || source[key].length > 500) throw Error("Baris " + (i + 1) + ": " + key + " harus teks yang valid.");
                r[key] = source[key].trim();
            }
        }
        for (const field of [
            "year",
            "unit",
            "date",
            "basis"
        ]) {
            if (!Object.hasOwn(source, field)) continue;
            if (String(source[field]) !== String(meta[field] ?? "")) throw Error("Baris " + (i + 1) + ": metadata " + field + " berbeda dari pilihan impor.");
        }
        if (Object.hasOwn(source, "satker_code") && String(source.satker_code) !== d.units.find((unit) => unit.id === meta.unit)?.ownerCode) {
            throw Error("Baris " + (i + 1) + ": kode satker berbeda dari tujuan impor.");
        }
        for (const key of schema.numeric) {
            const raw = source[key];
            if ((raw == null || String(raw).trim() === "") && !schema.required.includes(key)) {
                r[key] = null;
                continue;
            }
            if (!["number", "string"].includes(typeof raw) || !/^[-]?\d+$/.test(String(raw).trim())) throw Error("Baris " + (i + 1) + ": " + key + " harus angka bilangan bulat tanpa separator.");
            const n = Number(raw);
            if (!Number.isSafeInteger(n) || n < 0 && !(kind === "fa" && key === "current")) throw Error("Baris " + (i + 1) + ": " + key + " di luar batas rupiah/volume.");
            r[key] = n;
        }
        if (!/^[A-Za-z0-9_.-]{1,80}$/.test(r.id) || /^(sub[_-]?)?total$/i.test(r.id) || ids.has(r.id)) throw Error("ID tidak valid atau duplikat: " + r.id);
        ids.add(r.id);
        if (kind === "allocation") {
            if (coa.some((key) => !/^[-A-Za-z0-9_.]{1,80}$/.test(r[key])) || r.blokir > r.pagu || r.lock > r.pagu || !/^\d{6}$/.test(r.account)) throw Error("Kode COA, blokir, atau lock tidak valid pada " + r.id);
            r.type = r.account.slice(0, 2);
            r.key = stableLineKey(meta.unit, meta.year, r);
        }
        if (kind === "fa") {
            const match = allocationIds.get(r.id);
            if (!match) throw Error("Item FA tidak cocok dengan alokasi: " + r.id);
            r.key = match.key;
            r.cumulative = r.previous + r.current;
            if (!Number.isSafeInteger(r.cumulative) || r.cumulative < 0) throw Error("Realisasi kumulatif tidak valid: " + r.id);
            if (source.cumulative != null && String(source.cumulative).trim() !== "" && String(source.cumulative).trim() !== String(r.cumulative)) throw Error("Kumulatif FA berbeda dari periode lalu + kini: " + r.id);
            if (match.pagu !== r.paguReference) issues.push("Pagu sumber berbeda untuk " + r.id);
        }
        if (kind === "output") {
            const matches = outputKeys.get(r.ro);
            if (matches?.size !== 1) throw Error("RO tidak ditemukan atau ambigu: " + r.ro);
            [r.roKey] = matches;
            if (r.actual > r.target) issues.push("Capaian melebihi target: " + r.id + " (periksa, tidak dipotong).");
        }
        return r;
    });
    for (const key of [...schema.numeric, ...kind === "fa" ? ["cumulative"] : []]) {
        const present = normalized.filter((row) => row[key] !== null);
        if (present.length && sum(present, key) === null) throw Error("Total " + key + " melebihi batas angka aman.");
    }
    if (kind === "plan" && ids.has("all") && ids.size > 1) throw Error("Gunakan satu total RPD atau baris rincian, tanpa mencampur keduanya.");
    if (kind === "fa" && alloc.rows.some((r) => !ids.has(r.id))) issues.push("FA tidak mencakup seluruh item alokasi; nilai yang belum tersedia ditandai kosong.");
    return {
        rows: normalized,
        issues
    };
}
function validateImport(d, kind, meta, rows, filename) {
    if (!d.units.some((u) => u.id === meta.unit) || ![
        2025,
        2026,
        2027
    ].includes(meta.year) || !/^\d{4}-\d{2}-\d{2}$/.test(meta.date) || !meta.date.startsWith(meta.year + "-") || Number.isNaN(Date.parse(meta.date)) || new Date(meta.date).toISOString().slice(0, 10) !== meta.date) throw Error("Tahun, unit, atau tanggal tidak valid.");
    if (kind === "fa" && !["SP2D", "Akrual"].includes(meta.basis)) throw Error("Basis FA tidak dikenal.");
    if (kind === "allocation" && !String(meta.label || "").trim()) throw Error("Nama versi wajib.");
    const list = d[batchLists[kind]];
    if (!list && !["adk", "dipa"].includes(kind)) throw Error("Tipe tidak didukung.");
    if (list && kind !== "allocation" && meta.date !== endMonth(meta.year, Number(meta.date.slice(5, 7)))) throw Error("Periode laporan harus akhir bulan.");
    const duplicate = list ? list.some((x) => x.year === meta.year && x.unit === meta.unit && x.date === meta.date && (kind !== "fa" || x.basis === meta.basis)) : d.documents.some((x) => x.kind === kind && x.year === meta.year && x.unit === meta.unit && x.date === meta.date && x.file === filename);
    if (duplicate) throw Error("Snapshot atau arsip tersebut sudah ada. Data terdahulu tidak ditimpa.");
    return list ? normalize(kind, rows, d, meta) : null;
}
function publish(d, kind, meta, packet, filename) {
    const normalized = validateImport(d, kind, meta, packet.rows, filename);
    if (!normalized) throw Error("Dokumen mentah tidak dapat diterbitkan sebagai snapshot.");
    const id = "demo-" + (d.batches.length + 1);
    const entry = {
        ...meta,
        id,
        source: filename,
        rows: normalized.rows,
        ...kind === "allocation" ? {
            status: "published",
            reference: filename,
            revisionNo: revisionsAt(d, meta.year, meta.unit, meta.date).length
        } : kind === "output" ? { targetVersion: latest(d.allocations, meta.year, meta.unit, meta.date, (x) => x.status === "published")?.label } : {}
    };
    d[batchLists[kind]].push(entry);
    d.batches.push({
        id,
        kind,
        unit: meta.unit,
        year: meta.year,
        date: meta.date,
        file: filename,
        rows: entry.rows.length,
        status: "Tervalidasi (demo)",
        issues: normalized.issues
    });
    return entry;
}
function csv(rows, keys) {
    const encode = (value) => {
        const raw = String(value ?? "");
        const text = typeof value === "string" && /^(?:[\p{White_Space}\p{Cc}\p{Cf}]*[=+@-]|[\t\r\n])/u.test(raw) ? "'" + raw : raw;
        return "\"" + text.replaceAll("\"", "\"\"") + "\"";
    };
    return "﻿" + [keys.map(encode).join(","), ...rows.map((row) => keys.map((key) => encode(row[key])).join(","))].join("\r\n");
}
export { units, lines, months, endMonth, createFixture, createPublished, latest, sum, allOrNull, reconcile, schemas, parseCSV, matrixToRows, normalize, validateImport, publish, stableLineKey, revisionsAt, csv };
