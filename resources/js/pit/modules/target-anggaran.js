import * as B from "../budget/model.js";
import { readXlsx } from "../budget/xlsx.js";
let renderPage;
export function bindTA() {
    const root = document.getElementById("targetPage");
    if (root && !renderPage) renderPage = createExplorer(root);
}
export function renderTA() {
    renderPage?.();
}
function createExplorer(root) {
    const $ = (id) => root.querySelector("#" + id);
    const canImport = root.dataset.import === "1", canDownload = root.dataset.download === "1";
    const D = B.createFixture(JSON.parse(root.querySelector("[data-budget-units]").textContent));
    const state = {
        tab: "overview",
        year: 2026,
        type: "all",
        unit: "all",
        month: 11,
        version: "asof",
        basis: "SP2D",
        view: "all",
        query: "",
        account: "all",
        level: 0,
        expanded: new Map(),
        kind: "allocation",
        pending: null,
        importMeta: null
    };
    let toastTimer, selection = 0;
    const files = new Map(), tabs = [
        ["overview", "Ikhtisar"],
        ["pm", "Capaian PM"],
        ["budget", "Realisasi Anggaran"],
        ["history", "Riwayat Pagu"],
        ["detail", "Rincian Anggaran"],
        ["output", "Capaian Output"],
        ["import", "Data & Impor"]
    ].filter(([id]) => id !== "import" || canImport);
    const I = (n) => "<svg aria-hidden=\"true\"><use href=\"#i-" + n + "\"/></svg>";
    const H = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        "\"": "&quot;",
        "'": "&#39;"
    })[c]);
    const N = (n) => n === null || n === undefined ? "—" : Number(n).toLocaleString("id-ID");
    const money = (n) => n === null || n === undefined ? "—" : "Rp " + N(n);
    const short = (n) => n === null || n === undefined ? "—" : (n < 0 ? "−" : "") + "Rp " +
        (Math.abs(n) >= 1e12 ? (Math.abs(n) / 1e12).toLocaleString("id-ID", { maximumFractionDigits: 3 }) + " T" : Math.abs(n) >= 1e9 ? (Math.abs(n) / 1e9).toLocaleString("id-ID", { maximumFractionDigits: 2 }) + " M" : Math.abs(n) >= 1e6 ? (Math.abs(n) / 1e6).toLocaleString("id-ID", { maximumFractionDigits: 1 }) + " jt" : N(Math.abs(n)));
    const pct = (r, p) => r == null || p == null || p === 0 ? null : r / p * 100;
    const pc = (p) => p == null ? "—" : p.toLocaleString("id-ID", {
        maximumFractionDigits: 1,
        minimumFractionDigits: 1
    }) + "%";
    const fmtDate = (d) => d ? new Date(d + "T00:00:00Z").toLocaleDateString("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
        timeZone: "UTC"
    }) : "Belum tersedia";
    const getCutoff = () => state.version === "asof" ? B.endMonth(state.year, state.month) : state.version;
    const getData = () => B.reconcile(D, state.year, state.unit, getCutoff(), state.basis, state.type);
    const unitName = (id) => D.units.find((u) => u.id === id)?.name || id;
    const scopeName = () => state.unit === "all" ? state.type === "all" ? "Seluruh unit ilustrasi" : state.type : unitName(state.unit);
    const card = (title, sub, icon, body, extra = "", tone = "") => "<section class=\"card\"><div class=\"card-head\"><div class=\"title-icon\"><span class=\"tile-icon " + tone + "\">" + I(icon) +
        "</span><div><h2>" +
        H(title) +
        "</h2>" +
        (sub ? "<p>" + H(sub) + "</p>" : "") +
        "</div></div>" +
        extra +
        "</div>" +
        body +
        "</section>";
    const metric = (label, value, sub = "", color = "", icon = "info") => "<div class=\"metric\"><div class=\"label\">" + H(label) + I(icon) + "</div><div class=\"value " + color + "\">" + H(value) + "</div><small>" +
        H(sub) +
        "</small></div>";
    const badge = (s, t = "") => "<span class=\"badge " + t + "\">" + H(s) + "</span>";
    const notice = (s, t = "") => "<div class=\"notice " + t + "\">" + I(t === "error" ? "alert" : "info") + "<span>" + H(s) + "</span></div>";
    const progress = (p) => "<div class=\"progress-inline\"><div class=\"progress\"><span style=\"width:" + Math.max(0, Math.min(100, p ?? 0)) +
        "%\"></span></div><span class=\"num\">" +
        pc(p) +
        "</span></div>";
    const options = (arr, v) => arr.map(([val, label]) => "<option value=\"" + H(val) + "\" " + (String(val) === String(v) ? "selected" : "") + ">" + H(label) + "</option>").join("");
    const empty = (msg = "Belum ada data untuk filter ini.") => "<div class=\"empty\">" + I("inbox") + H(msg) + "</div>";
    const fmtVersions = (d) => d.coverage.filter((x) => x.allocation).length + "/" + d.selected.length + " unit";
    function allDates() {
        return [...new Set(D.allocations.filter((x) => x.year === state.year && (state.unit === "all" || x.unit === state.unit) && (state.type === "all" || D.units.find((u) => u.id === x.unit)?.type === state.type) && x.status === "published").map((x) => x.date))].sort().reverse();
    }
    function setFilters() {
        const years = new Set([...D.allocations, ...D.realizations, ...D.outputs, ...D.plans].map(batch => batch.year));
        $("taYear").innerHTML = options([...years].sort((a, b) => b - a).map(y => [y, "TA " + y]), state.year);
        $("taType").innerHTML = options([["all", "Semua jenis"], ...new Set(D.units.map((u) => u.type))].map((x) => Array.isArray(x) ? x : [x, x]), state.type);
        const allowed = D.units.filter((u) => state.type === "all" || u.type === state.type);
        if (state.unit !== "all" && !allowed.some((u) => u.id === state.unit)) state.unit = "all";
        $("taScope").innerHTML = options([["all", "Seluruh unit ilustrasi"], ...allowed.map((u) => [u.id, u.name])], state.unit);
        $("taPeriod").innerHTML = options(B.months.map((s, i) => [i + 1, s]), state.month);
        const dates = allDates().filter((x) => x <= B.endMonth(state.year, state.month));
        if (state.version !== "asof" && !dates.includes(state.version)) state.version = "asof";
        $("taVersion").innerHTML = options([["asof", "Versi berlaku pada periode"], ...dates.map((date) => [date, (state.unit === "all" ? "Snapshot " : D.allocations.find((a) => a.year === state.year && a.date === date && a.unit === state.unit)?.label + " · ") +
            fmtDate(date)])], state.version);
        $("taContext").textContent = scopeName() + " · TA " + state.year + " · Cutoff " + fmtDate(getCutoff()) + " · FA " + state.basis;
    }
    function render() {
        setFilters();
        const d = getData();
        $("taTabs").innerHTML = tabs.map(([key, label]) => "<button role=\"tab\" aria-selected=\"" + (state.tab === key) + "\" tabindex=\"" + (state.tab === key ? "0" : "-1") + "\" id=\"ta-tab-" + key +
            "\" aria-controls=\"taPanel\" data-tab=\"" +
            key +
            "\">" +
            label +
            "</button>").join("");
        const history = state.version !== "asof" ? "<div class=\"history-strip\">" + I("clock") + " Menampilkan snapshot historis per " + H(fmtDate(getCutoff())) +
            " · data setelah tanggal ini tidak dicampur.<button class=\"btn small\" data-act=\"latest\">Kembali ke periode</button></div>" : "";
        const map = {
            overview,
            pm: pmPage,
            budget: budgetPage,
            history: historyPage,
            detail: detailPage,
            output: outputPage,
            import: importPage
        };
        $("taPanel").setAttribute("aria-labelledby", "ta-tab-" + state.tab);
        $("taPanel").innerHTML = history + map[state.tab](d);
        if (state.tab === "import") bindImport();
    }
    function summary(d) {
        const t = d.totals;
        return "<div class=\"grid4\">" + metric("Pagu awal", short(t.initial), "DIPA awal tahun anggaran", "", "file") +
            metric("Pagu revisi", short(t.pagu), "Versi berlaku · " + fmtVersions(d), "", "chart") +
            metric("Blokir", short(t.blokir), "Data blokir alokasi (simulasi)", "purple", "shield") +
            metric("Realisasi", short(t.real), pc(pct(t.real, t.pagu)) + " dari pagu · " + state.basis, "blue", "check") +
            "</div>";
    }
    function coverage(d) {
        const a = d.coverage.filter((x) => x.allocation).length, f = d.coverage.filter((x) => x.fa).length, b = d.rows.filter((x) => x.mismatch).length, u = d.coverage.reduce((s, x) => s + x.unmatched, 0), missing = d.rows.filter((x) => x.real === null).length;
        const negative = d.rows.filter(row => row.sisa !== null && row.sisa < 0).length;
        const dates = [...new Set(d.coverage.map((x) => x.fa?.date).filter(Boolean))].sort();
        return notice("Cakupan sumber: alokasi " + a + "/" + d.selected.length + " unit · FA " + f + "/" + d.selected.length + " unit" +
            (dates.length ? " · periode FA " + dates.map(fmtDate).join(", ") : "") +
            "." +
            (missing ? " " + missing + " item belum punya realisasi; total terkait tidak ditampilkan." : "") +
            (b ? " " + b + " item memiliki pagu referensi FA berbeda." : "") +
            (u ? " " + u + " item FA belum terpetakan." : "") +
            (negative ? " " + negative + " item memiliki sisa bruto negatif." : ""), b || u || missing || negative ? "warn" : "");
    }
    function overview(d) {
        const t = d.totals;
        return "<div class=\"stack\">" + summary(d) + coverage(d) + "<div class=\"grid2\">" +
            card("Kondisi anggaran", "Alokasi, realisasi dan ruang sisa bruto", "chart", "<div class=\"card-body bar-section\">" +
            [
            ["Pagu revisi", t.pagu],
            ["Pagu setelah blokir (indikatif)", t.effective],
            ["Realisasi", t.real],
            ["Sisa anggaran bruto", t.sisa]
        ].map(([label, n]) => "<div><div class=\"bar-label\"><b>" + label + "</b><span>" + money(n) + "</span></div><div class=\"progress " +
            (label === "Realisasi" ? "blue" : "") +
            "\"><span style=\"width:" +
            Math.max(0, Math.min(100, pct(n, t.pagu) || 0)) +
            "%\"></span></div></div>").join("") +
            "<small>Sisa bruto = pagu revisi − realisasi. Bukan dana bebas; blokir, lock dan komitmen perlu diperiksa.</small></div>") +
            card("Rencana penarikan dana", "RPD kumulatif hingga cutoff", "calendar", "<div class=\"card-body bar-section\"><div class=\"bar-label\"><b>Rencana kumulatif</b><b>" + short(d.planned) +
            "</b></div><div class=\"progress\"><span style=\"width:" +
            Math.max(0, Math.min(100, pct(d.planned, t.pagu) || 0)) +
            "%\"></span></div><div class=\"bar-label\"><b>Realisasi kumulatif</b><b>" +
            short(t.real) +
            "</b></div><div class=\"progress blue\"><span style=\"width:" +
            Math.max(0, Math.min(100, pct(t.real, t.pagu) || 0)) +
            "%\"></span></div><div class=\"sum-row\"><span>Selisih terhadap rencana</span><b>" +
            short(t.real == null || d.planned == null ? null : t.real - d.planned) +
            "</b></div><button class=\"btn\" data-tab=\"output\">Lihat capaian output " +
            I("chevron") +
            "</button></div>", "", "blue") +
            "</div>" +
            unitTable(d) +
            "</div>";
    }
    function unitTable(d) {
        return card("Ringkasan per unit kerja", "Klik unit untuk menelusuri rincian alokasi dan realisasi", "users", ("<div class=\"table-scroll\"><table><thead><tr><th>Unit kerja</th><th>Jenis</th>" +
            "<th class=\"right\">Pagu revisi</th><th class=\"right\">Blokir</th><th class=\"right\">Realisasi</th>" +
            "<th class=\"right\">Sisa bruto</th><th>Capaian</th></tr></thead><tbody>") +
            d.selected.map((u) => {
            const rows = d.rows.filter((r) => r.unit === u.id), v = (k) => B.allOrNull(rows, k);
            return "<tr><td><button class=\"tree-btn positive\" style=\"display:block;text-align:left\" data-unit=\"" + H(u.id) + "\"><b>" + H(u.name) +
                "</b><small>" +
                H(u.id) +
                (u.ownerCode ? " · Satker DIPA " + H(u.ownerCode) + " · " + H(u.ownerName) : " · Satker DIPA belum terpetakan") +
                "</small></button></td><td>" +
                badge(u.type, "neutral") +
                "</td>" +
                [
                "pagu",
                "blokir",
                "real",
                "sisa"
            ].map((k) => "<td class=\"right num\">" + N(v(k)) + "</td>").join("") +
                "<td>" +
                progress(pct(v("real"), v("pagu"))) +
                "</td></tr>";
        }).join("") +
            "</tbody></table></div><div class=\"table-foot\"><span>" +
            d.selected.length +
            " unit kerja terpilih</span><span>Pagu ilustrasi · Satker DIPA dari master PIT</span></div>");
    }
    function pmPage(d) {
        const complete = d.pm.length === d.selected.length;
        const t = complete ? B.sum(d.pm, "target") : null, r = complete ? B.sum(d.pm, "actual") : null, s = complete ? B.sum(d.pm, "other") : null;
        return "<div class=\"stack\"><div class=\"grid3\">" + metric("Target PM", N(t), "Orang · data ilustrasi", "", "users") +
            metric("Capaian MyIntress (simulasi)", N(r), pc(pct(r, t)) + " dari target", "", "check") +
            metric("Sandingan SIKS-CC (simulasi)", N(s), "Selisih " + N(r == null || s == null ? null : r - s) + " orang", "blue", "table") +
            "</div>" +
            card("Sandingan capaian penerima manfaat", "Penerima manfaat tidak dijumlahkan ulang dari RO tanpa pemetaan indikator", "users", ("<div class=\"table-scroll\"><table><thead><tr><th>Unit kerja</th><th class=\"right\">Target</th>" +
            "<th class=\"right\">MyIntress</th><th class=\"right\">SIKS-CC</th><th class=\"right\">Selisih</th><th>Capaian</th>" +
            "</tr></thead><tbody>") +
            d.pm.map((x) => "<tr><td><b>" + H(unitName(x.unit)) + "</b></td><td class=\"right num\">" + N(x.target) + "</td><td class=\"right num\">" + N(x.actual) +
            "</td><td class=\"right num\">" +
            N(x.other) +
            "</td><td class=\"right num\">" +
            N(x.actual - x.other) +
            "</td><td>" +
            progress(pct(x.actual, x.target)) +
            "</td></tr>").join("") +
            "</tbody></table></div>") +
            "</div>";
    }
    const typeNames = {
        "51": "Belanja Pegawai",
        "52": "Belanja Barang",
        "53": "Belanja Modal",
        "57": "Belanja Bantuan Sosial"
    };
    function budgetPage(d) {
        const t = d.totals, types = [...new Set(d.rows.map((r) => r.type || r.account?.slice(0, 2) || "Lainnya"))];
        return "<div class=\"stack\"><div class=\"grid4\">" + metric("Pagu revisi", short(t.pagu), "Alokasi bruto", "", "chart") +
            metric("Realisasi", short(t.real), pc(pct(t.real, t.pagu)) + " penyerapan", "blue", "check") +
            metric("Sisa bruto", short(t.sisa), "Pagu revisi − realisasi", "", "table") +
            metric("Lock pagu", short(t.lock), "Dilaporkan sumber FA; bukan blokir", "purple", "shield") +
            "</div>" +
            coverage(d) +
            card("Realisasi menurut jenis belanja", "Sumber realisasi per periode: " + state.basis, "chart", ("<div class=\"table-scroll\"><table><thead><tr><th>Jenis belanja</th><th class=\"right\">Pagu revisi</th>" +
            "<th class=\"right\">Blokir</th><th class=\"right\">Periode lalu</th><th class=\"right\">Periode ini</th>" +
            "<th class=\"right\">Realisasi s.d.</th><th class=\"right\">Sisa bruto</th><th>Penyerapan</th></tr></thead><tbody>") +
            types.map((k) => {
            const rows = d.rows.filter((x) => (x.type || x.account?.slice(0, 2) || "Lainnya") === k), v = (x) => B.allOrNull(rows, x);
            return "<tr><td><b>" + H(k + " · " + (typeNames[k] || "Lainnya")) + "</b></td>" +
                [
                "pagu",
                "blokir",
                "previous",
                "current",
                "real",
                "sisa"
            ].map((x) => "<td class=\"right num\">" + short(v(x)) + "</td>").join("") +
                "<td>" +
                progress(pct(v("real"), v("pagu"))) +
                "</td></tr>";
        }).join("") +
            "</tbody></table></div>", "<div class=\"seg\"><button data-basis=\"SP2D\" class=\"" + (state.basis === "SP2D" ? "active" : "") +
            "\">SP2D</button><button data-basis=\"Akrual\" class=\"" +
            (state.basis === "Akrual" ? "active" : "") +
            "\">Akrual</button></div>", "blue") +
            unitTable(d) +
            "</div>";
    }
    function revisionInfo(ref) {
        const earlier = B.revisionsAt(D, ref.year, ref.unit, ref.date).filter((x) => x.id !== ref.id).at(-1);
        const difference = (key) => {
            const current = B.allOrNull(ref.rows, key), previous = B.allOrNull(earlier?.rows ?? [], key);
            return current === null || previous === null ? null : current - previous;
        };
        const block = difference("blokir"), lock = difference("lock"), net = difference("pagu");
        const events = [block > 0 ? "Perubahan blokir" : block < 0 ? "Buka blokir" : null, lock > 0 ? "Lock" : lock < 0 ? "Lepas lock" : null].filter(Boolean);
        return "<details class=\"revision-source\"><summary>" + H(unitName(ref.unit) + " · " + ref.label) + "</summary><p>" +
            H(ref.reason || "Tidak ada catatan") +
            "</p><small>" +
            H(ref.reference || ref.source) +
            " · " +
            H(fmtDate(ref.date)) +
            (net === null ? "" : " · Neto " + H(money(net))) +
            "</small>" +
            (events.length ? "<small>" + H(events.join(" · ")) + "</small>" : "") +
            "</details>";
    }
    function historyPage(d) {
        const dates = allDates().filter((x) => x <= B.endMonth(state.year, state.month)), t = d.totals;
        const items = dates.map((date) => ({
            date,
            cur: B.reconcile(D, state.year, state.unit, date, state.basis, state.type),
            a: D.allocations.filter((x) => x.year === state.year && x.date === date && (state.unit === "all" || x.unit === state.unit) && (state.type === "all" || D.units.find((u) => u.id === x.unit)?.type === state.type))
        }));
        return "<div class=\"stack\"><div class=\"grid4\">" + metric("Pagu awal", short(t.initial), "Baseline Januari", "", "file") +
            metric("Pagu revisi", short(t.pagu), "Snapshot terpilih", "", "chart") +
            metric("Perubahan bersih", short(t.change), "Terhadap DIPA awal", t.change < 0 ? "red" : "", "clock") +
            metric("Blokir", short(t.blokir), "Pada snapshot terpilih", "purple", "shield") +
            "</div>" +
            card("Riwayat perubahan anggaran", "Pilih tanggal untuk melihat snapshot historis semua unit atau satu satker.", "clock", "<div class=\"timeline\">" +
            items.map((x, i) => {
            const prev = items[i + 1]?.cur.totals.pagu ?? null;
            const now = x.cur.totals.pagu;
            const diff = prev == null || now == null ? null : now - prev;
            const reason = state.unit === "all" ? x.a.length + " unit memperbarui versi" : x.a[0]?.reason;
            const references = x.a.map((ref) => revisionInfo(ref)).join("");
            return "<div class=\"revision " + (x.date === getCutoff() ? "active" : "") + "\"><i class=\"dot\"></i><div><h3>" +
                H(state.unit === "all" ? i === items.length - 1 ? "DIPA awal" : "Snapshot perubahan anggaran" : x.a[0]?.label || "Revisi") +
                " " +
                (i === 0 ? badge("Terbaru", "") : badge("Riwayat", "neutral")) +
                "</h3><small>" +
                fmtDate(x.date) +
                "</small><div class=\"rev-money\">" +
                (prev != null ? H(short(prev)) + " " + I("chevron") + " " : "") +
                H(short(now)) +
                " " +
                (diff !== null ? badge((diff > 0 ? "+" : "") + short(diff), diff < 0 ? "blue" : "") : "") +
                "</div><div class=\"rowline muted tiny\">" +
                H(reason || "") +
                " · Blokir " +
                short(x.cur.totals.blokir) +
                " · Lock " +
                short(x.cur.totals.lock) +
                "</div>" +
                references +
                "</div><div class=\"rev-actions\"><button class=\"btn small\" data-history=\"" +
                H(x.date) +
                "\">Lihat data " +
                I("chevron") +
                "</button>" +
                (i < items.length - 1 ? "<button class=\"btn small\" data-compare=\"" + H(x.date) + "|" + H(items[i + 1].date) + "\">Bandingkan versi</button>" : "") +
                "</div></div>";
        }).join("") +
            "</div>", canImport ? "<button class=\"btn small\" data-kind=\"allocation\">" + I("upload") + " Impor versi</button>" : "") +
            notice("Riwayat menyimpan snapshot utuh, bukan menimpa data sebelumnya. Pada seluruh unit, snapshot berarti versi terakhir masing-masing unit yang berlaku pada tanggal tersebut.") +
            "</div>";
    }
    const dims = [
        [
            "unit",
            "unitName",
            "Unit"
        ],
        [
            "program",
            "programName",
            "Program"
        ],
        [
            "activity",
            "activityName",
            "Kegiatan"
        ],
        [
            "kro",
            "kroName",
            "KRO"
        ],
        [
            "ro",
            "roName",
            "RO"
        ],
        [
            "component",
            "componentName",
            "Komponen"
        ],
        [
            "subcomponent",
            "subcomponent",
            "Subkomponen"
        ],
        [
            "account",
            "accountName",
            "Akun"
        ],
        [
            "id",
            "item",
            "Detail item"
        ]
    ];
    function groupTree(rows, depth = 0, path = "") {
        if (depth >= dims.length) return [];
        const [key, label, prefix] = dims[depth], m = new Map();
        for (const r of rows) {
            const k = String((key === "id" ? r.key : r[key]) ?? "Tidak terpetakan");
            if (!m.has(k)) m.set(k, []);
            m.get(k).push(r);
        }
        return [...m].map(([code, rs]) => {
            const id = path + "/" + encodeURIComponent(code);
            return {
                id,
                code: key === "id" ? rs[0].id : code,
                name: rs[0][label] || rs[0][key] || "—",
                depth,
                prefix,
                rows: rs,
                children: groupTree(rs, depth + 1, id)
            };
        });
    }
    function filtered(d) {
        return d.rows.filter((r) => (state.account === "all" || r.type === state.account) && (!state.query || [
            "unitName",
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
            "id"
        ].some((k) => String(r[k] ?? "").toLowerCase().includes(state.query.toLowerCase()))));
    }
    function detailRows(nodes) {
        return nodes.map((node) => {
            const v = (k) => B.allOrNull(node.rows, k), isLeaf = node.depth === dims.length - 1, open = state.expanded.get(node.id) ?? (node.depth < state.level || !!state.query);
            const allowChildren = !isLeaf && node.children.length > 0;
            const cols = state.view === "allocation" ? [
                "initial",
                "pagu",
                "blokir"
            ] : state.view === "fa" ? [
                "pagu",
                "paguReference",
                "lock",
                "previous",
                "current",
                "real",
                "sisa"
            ] : [
                "initial",
                "pagu",
                "blokir",
                "lock",
                "real",
                "sisa"
            ];
            return "<tr class=\"" + (!isLeaf ? "group" : "") + "\"><td><div class=\"tree-cell\" style=\"padding-left:" + Math.min(node.depth, 8) * 14 + "px\">" +
                (allowChildren ? "<button aria-label=\"" + (open ? "Tutup " : "Buka ") + H(node.name) + "\" class=\"tree-btn " + (open ? "open" : "") + "\" data-node=\"" +
                H(node.id) +
                "\" aria-expanded=\"" +
                open +
                "\">" +
                I("chevron") +
                "</button>" : "<button aria-label=\"Detail item\" class=\"tree-btn\" data-item=\"" + H(node.rows[0].key) + "\">" + I("file") + "</button>") +
                "<div><span class=\"tree-code\">" +
                H(node.prefix + " " + node.code) +
                "</span><span class=\"tree-name " +
                (!isLeaf ? "strong" : "") +
                "\">" +
                H(node.name) +
                "</span></div></div></td>" +
                cols.map((k) => "<td class=\"right num\" title=\"" + H(money(v(k))) + "\">" + N(v(k)) + "</td>").join("") +
                (state.view === "allocation" ? "" : "<td>" + progress(pct(v("real"), v("pagu"))) + "</td>") +
                "</tr>" +
                (allowChildren && open ? detailRows(node.children) : "");
        }).join("");
    }
    function detailPage(d) {
        const rows = filtered(d), cols = state.view === "allocation" ? [
            "initial",
            "pagu",
            "blokir"
        ] : state.view === "fa" ? [
            "pagu",
            "paguReference",
            "lock",
            "previous",
            "current",
            "real",
            "sisa"
        ] : [
            "initial",
            "pagu",
            "blokir",
            "lock",
            "real",
            "sisa"
        ];
        const names = {
            initial: "Pagu awal",
            pagu: "Pagu revisi",
            paguReference: "Pagu referensi FA",
            blokir: "Blokir",
            lock: "Lock pagu",
            previous: "Periode lalu",
            current: "Periode ini",
            real: "Realisasi s.d.",
            sisa: "Sisa bruto"
        };
        const nodes = groupTree(rows, state.unit === "all" ? 0 : 1);
        return "<div class=\"stack\">" + summary(d) + coverage(d) +
            card("Rincian anggaran dan realisasi", "Telusuri dari unit kerja hingga detail item. Klik panah untuk membuka hierarki.", "table", "<div class=\"tools\"><input id=\"query\" aria-label=\"Cari kode atau uraian\" placeholder=\"Cari kode, RO, akun atau uraian...\" value=\"" +
            H(state.query) +
            "\"><select id=\"account\" aria-label=\"Jenis belanja\">" +
            options([["all", "Semua jenis belanja"], ...Object.entries(typeNames).map(([k, v]) => [k, k + " · " + v])], state.account) +
            "</select><select id=\"level\" aria-label=\"Buka hingga tingkat\">" +
            options([
            [-1, "Tutup semua"],
            [0, "Ringkas"],
            [2, "Buka hingga kegiatan"],
            [4, "Buka hingga RO"],
            [7, "Buka hingga akun"],
            [9, "Buka seluruh item"]
        ], state.level) +
            "</select><div class=\"seg push\"><button data-view=\"all\" class=\"" +
            (state.view === "all" ? "active" : "") +
            "\">Gabungan</button><button data-view=\"allocation\" class=\"" +
            (state.view === "allocation" ? "active" : "") +
            "\">Alokasi</button><button data-view=\"fa\" class=\"" +
            (state.view === "fa" ? "active" : "") +
            "\">FA Detail</button></div></div><div class=\"table-scroll\"><table class=\"tree-table\"><thead><tr><th>Struktur anggaran</th>" +
            cols.map((k) => "<th class=\"right\">" + names[k] + "</th>").join("") +
            (state.view === "allocation" ? "" : "<th>Serap</th>") +
            "</tr><tr><th>Total hasil filter</th>" +
            cols.map((k) => "<th class=\"right num\">" + N(B.allOrNull(rows, k)) + "</th>").join("") +
            (state.view === "allocation" ? "" : "<th>" + pc(pct(B.allOrNull(rows, "real"), B.allOrNull(rows, "pagu"))) + "</th>") +
            "</tr></thead><tbody id=\"treeRows\">" +
            detailRows(nodes) +
            "</tbody></table>" +
            (!rows.length ? empty("Tidak ada rincian yang cocok.") : "") +
            "</div><div class=\"table-foot\"><span>" +
            rows.length +
            " item · kode demo · nominal dalam rupiah</span><span>FA: " +
            H(state.basis) +
            "</span></div>", "<div class=\"seg\"><button data-basis=\"SP2D\" class=\"" + (state.basis === "SP2D" ? "active" : "") +
            "\">SP2D</button><button data-basis=\"Akrual\" class=\"" +
            (state.basis === "Akrual" ? "active" : "") +
            "\">Akrual</button></div>") +
            notice("Blokir dan lock pagu adalah indikator berbeda. Sisa bruto tidak dikurangi keduanya secara otomatis karena potensi tumpang tindih. Saat data tidak lengkap, nilai ditampilkan —.") +
            "</div>";
    }
    function outputPage(d) {
        const measures = new Set(d.outputs.map((x) => x.measure));
        return "<div class=\"stack\"><div class=\"grid3\">" + metric("Indikator tersedia", N(d.outputs.length), "Target dan capaian per indikator", "", "check") +
            metric("Cakupan laporan", d.coverage.filter((x) => x.outputs).length + " / " + d.selected.length, "Unit pada cutoff", "", "users") +
            metric("Satuan output", N(measures.size), "Capaian disajikan per indikator", "", "table") +
            "</div>" +
            card("Target dan capaian Rincian Output", "Target dan capaian dikelola sebagai data tersendiri dari realisasi keuangan.", "check", ("<div class=\"table-scroll\"><table><thead><tr><th>Unit / RO</th><th>Satuan</th><th class=\"right\">Target</th>" +
            "<th class=\"right\">Capaian</th><th>Kinerja output</th><th class=\"right\">Pagu RO</th>" +
            "<th class=\"right\">Realisasi RO</th><th>Periode / target</th></tr></thead><tbody>") +
            d.outputs.map((r) => {
            return "<tr><td><b>" + H(r.ro + " · " + r.name) + "</b><small>" + H(r.unitName) + "</small></td><td>" + H(r.measure) + "</td><td class=\"right num\">" +
                N(r.target) +
                "</td><td class=\"right num\">" +
                N(r.actual) +
                "</td><td>" +
                progress(pct(r.actual, r.target)) +
                "</td><td class=\"right num\">" +
                money(r.pagu) +
                "</td><td class=\"right num\">" +
                money(r.real) +
                "</td><td>" +
                fmtDate(r.date) +
                "<small>" +
                H(r.targetVersion ?? "Target laporan") +
                "</small>" +
                "</td></tr>";
        }).join("") +
            "</tbody></table>" +
            (!d.outputs.length ? empty() : "") +
            "</div><div class=\"table-foot\">Capaian tidak diakumulasikan lintas satuan berbeda. Pagu RO ditampilkan per RO, bukan dijumlahkan per indikator.</div>", canImport ? "<button class=\"btn small\" data-kind=\"output\">" + I("upload") + " Impor output</button>" : "") +
            notice("Target, capaian output dan capaian PM berbeda. PM tidak boleh otomatis dianggap sama dengan jumlah layanan/produk tanpa definisi indikator.") +
            "</div>";
    }
    const kinds = [
        [
            "allocation",
            "Alokasi / Kertas kerja",
            "CSV, XLSX, JSON terstandar",
            "table"
        ],
        [
            "fa",
            "FA Detail",
            "CSV, XLSX, JSON terstandar",
            "chart"
        ],
        [
            "output",
            "Target & capaian output",
            "CSV, XLSX, JSON terstandar",
            "check"
        ],
        [
            "plan",
            "Rencana penarikan dana",
            "CSV, XLSX, JSON terstandar",
            "calendar"
        ],
        [
            "adk",
            "ADK asli",
            "Unggah arsip · parser menunggu sampel",
            "folder"
        ],
        [
            "dipa",
            "DIPA / dokumen revisi",
            "PDF · arsip sumber",
            "file"
        ]
    ];
    function defaultMeta() {
        return {
            unit: state.unit === "all" ? D.units[0].id : state.unit,
            year: state.year,
            date: state.kind === "allocation" ? state.year + "-12-01" : B.endMonth(state.year, state.month),
            label: "Revisi 03",
            reason: "Impor demonstrasi",
            basis: "SP2D"
        };
    }
    function importPage(d) {
        const m = state.importMeta || defaultMeta();
        const kind = state.kind, isRaw = kind === "adk" || kind === "dipa";
        return "<div class=\"stack\"><div class=\"section-head\"><div><h2>Data dan Impor</h2><p>Unggah sumber, periksa hasil validasi, lalu simpan snapshot ke data prototipe.</p></div>" +
            (canDownload && !isRaw ? "<button class=\"btn\" data-act=\"template\">" + I("download") + " Unduh template CSV</button>" : "") +
            "</div>" +
            card("Pilih sumber data", "Satu jenis data, satu unit, satu tahun dan satu tanggal berlaku/periode.", "upload", "<div class=\"card-body\"><div class=\"upload-options\">" +
            kinds.map(([key, name, desc, icon]) => "<button class=\"upload-kind " + (kind === key ? "active" : "") + "\" data-kind=\"" + key + "\">" + I(icon) + "<div><b>" + H(name) +
            "</b><small>" +
            H(desc) +
            "</small></div></button>").join("") +
            "</div></div>") +
            "<div class=\"import-grid\">" +
            card("Unggah file", "Tidak ada unggahan ke server dalam demo ini.", "inbox", "<div class=\"card-body\"><div id=\"drop\" class=\"drop\">" + I("upload") + "<b>Tarik file atau pilih dari perangkat</b><small>" +
            H(isRaw ? "Berkas asli disimpan sementara sebagai arsip, tanpa ekstraksi angka." : "CSV / XLSX (sheet pertama) / JSON · header template PIT") +
            "</small><input type=\"file\" id=\"inputFile\" aria-label=\"Pilih file\" accept=\"" +
            (kind === "dipa" ? ".pdf" : kind === "adk" ? ".adk,.zip,.rar,.s25,.s26,.s27,.s24,.sakti,.bin" : ".csv,.xlsx,.json") +
            "\"></div><div id=\"preview\" class=\"preview\" aria-live=\"polite\"></div></div>") +
            card("Identitas data", "Metadata diperlukan untuk menjaga histori dan pemisahan sumber.", "form", "<div class=\"card-body\"><div class=\"form-grid\"><label class=\"wide\">Unit kerja<select id=\"impUnit\">" +
            options(D.units.map((u) => [u.id, u.name]), m.unit) +
            "</select></label><label>Tahun anggaran<select id=\"impYear\">" +
            options([
            2025,
            2026,
            2027
        ].map((y) => [y, y]), m.year) +
            "</select></label><label>" +
            H(kind === "allocation" || isRaw ? "Tanggal berlaku / dokumen" : "Periode akhir bulan") +
            "<input id=\"impDate\" type=\"date\" value=\"" +
            H(m.date) +
            "\"></label>" +
            (kind === "allocation" || isRaw ? "<label class=\"wide\">Nama dokumen / revisi<input id=\"impLabel\" value=\"" + H(m.label) +
            "\" maxlength=\"120\"></label><label class=\"wide\">Catatan perubahan<input id=\"impReason\" value=\"" +
            H(m.reason) +
            "\" maxlength=\"500\"></label>" : "") +
            (kind === "fa" ? "<label class=\"wide\">Basis laporan<select id=\"impBasis\">" + options([["SP2D", "SP2D"], ["Akrual", "Akrual"]], m.basis) + "</select></label>" : "") +
            "</div><div class=\"dialog-actions\">" +
            (canDownload && !isRaw ? "<button class=\"btn\" data-act=\"template\">" + I("download") + " Template</button>" : "") +
            "<button class=\"btn\" data-act=\"cancel-import\">Batal</button><button class=\"btn primary\" id=\"validateImport\" disabled>" +
            I("check") +
            " Validasi</button></div></div>") +
            "</div>" +
            card("Riwayat impor dan arsip", "Batch data yang ditambahkan dalam sesi prototipe ini.", "clock", "<div class=\"table-scroll\"><table><thead><tr><th>Nama file</th><th>Jenis</th><th>Unit</th><th>Tanggal</th><th>Baris</th><th>Status</th></tr></thead><tbody>" +
            D.batches.map((b) => "<tr><td>" + H(b.file) + "</td><td>" + H(kinds.find((k) => k[0] === b.kind)?.[1] || b.kind) + "</td><td>" + H(unitName(b.unit)) + "</td><td>" +
            fmtDate(b.date) +
            "</td><td>" +
            N(b.rows) +
            "</td><td>" +
            badge(b.status, b.kind === "adk" ? "purple" : "") +
            (canDownload && files.has(b.id) ? " <button class=\"btn small\" data-download-doc=\"" + H(b.id) + "\" aria-label=\"Unduh arsip\">" + I("download") + "</button>" : "") +
            "</td></tr>").join("") +
            "</tbody></table>" +
            (!D.batches.length ? empty("Belum ada berkas yang diimpor. Coba template atau sampel dari ZIP.") : "") +
            "</div><div class=\"table-foot\"><span>Prototipe in-memory; muat ulang halaman akan menghapus impor.</span>" +
            (canDownload ? "<button class=\"btn small\" data-act=\"json\">" + I("download") + " Ekspor data JSON</button>" : "") +
            "</div>") +
            notice("ADK asli belum didekode karena belum tersedia sampel resmi. Untuk angka alokasi, gunakan hasil ekspor kertas kerja atau Quick Report ADK yang dipetakan ke template; FA Detail juga perlu pemetaan kolom asli sebelum bisa diimpor langsung.", "warn") +
            "</div>";
    }
    function getMeta() {
        return {
            unit: $("impUnit").value,
            year: Number($("impYear").value),
            date: $("impDate").value,
            label: $("impLabel")?.value || "",
            reason: $("impReason")?.value || "",
            basis: $("impBasis")?.value || "SP2D"
        };
    }
    async function selectFile(f) {
        if (!canImport) return;
        const request = ++selection;
        state.pending = null;
        const preview = $("preview"), button = $("validateImport");
        button.disabled = true;
        if (!f) return;
        if (!f.size || f.size > 15 * 1024 * 1024) {
            preview.innerHTML = notice("File kosong atau lebih besar dari 15 MB.", "error");
            return;
        }
        const kind = state.kind;
        preview.innerHTML = notice("Membaca berkas...");
        try {
            let rows = null;
            const ext = f.name.split(".").pop().toLowerCase();
            if (kind === "dipa" && ext !== "pdf") throw Error("Pilih PDF DIPA.");
            if (kind === "adk" && !/^(adk|zip|rar|s\d{2}|sakti|bin)$/.test(ext)) throw Error("Pilih ADK atau arsip yang dikenali.");
            if (kind === "dipa") {
                const header = new TextDecoder().decode(await f.slice(0, 5).arrayBuffer());
                if (header !== "%PDF-") throw Error("Isi berkas bukan PDF valid.");
            }
            if (kind !== "adk" && kind !== "dipa") {
                if (ext === "csv") rows = B.parseCSV(await f.text());
                else if (ext === "json") {
                    const parsed = JSON.parse(await f.text());
                    rows = Array.isArray(parsed) ? parsed : parsed.rows;
                } else if (ext === "xlsx") rows = await readXlsx(f);
                else throw Error("Gunakan CSV, XLSX, atau JSON.");
                if (!Array.isArray(rows) || !rows.length || rows.length > 2e4) throw Error("Data tidak tersedia atau melebihi batas.");
            }
            if (request !== selection || state.tab !== "import" || state.kind !== kind || $("preview") !== preview) return;
            state.pending = {
                file: f,
                rows,
                kind,
                checked: null
            };
            preview.innerHTML = "<h3>" + H(f.name) + "</h3><small>" + Math.ceil(f.size / 1024) + " KB · " +
                (rows ? rows.length + " baris terbaca" : "Arsip sumber, tanpa ekstraksi angka") +
                "</small>" +
                (rows ? previewRows(rows) : "");
            button.disabled = false;
        } catch (e) {
            if (request === selection && $("preview") === preview) preview.innerHTML = notice(e.message, "error");
        }
    }
    function previewRows(rows) {
        const keys = Object.keys(rows[0] || {}).slice(0, 8);
        return "<div class=\"table-scroll\"><table><thead><tr>" + keys.map((k) => "<th>" + H(k) + "</th>").join("") + "</tr></thead><tbody>" +
            rows.slice(0, 5).map((r) => "<tr>" + keys.map((k) => "<td>" + H(r?.[k]) + "</td>").join("") + "</tr>").join("") +
            "</tbody></table></div><small>Pratinjau maksimal 5 baris, 8 kolom.</small>";
    }
    function bindImport() {
        const picker = $("inputFile"), drop = $("drop");
        picker.addEventListener("change", () => selectFile(picker.files[0]));
        drop.addEventListener("dragover", (e) => {
            e.preventDefault();
            drop.classList.add("drag");
        });
        drop.addEventListener("dragleave", () => drop.classList.remove("drag"));
        drop.addEventListener("drop", (e) => {
            e.preventDefault();
            drop.classList.remove("drag");
            selectFile(e.dataTransfer.files[0]);
        });
        $("validateImport").addEventListener("click", validateImp);
    }
    function validateImp() {
        const p = state.pending;
        if (!p || p.kind !== state.kind || !canImport) return;
        const m = getMeta();
        state.importMeta = m;
        try {
            const validated = B.validateImport(D, p.kind, m, p.rows, p.file.name);
            p.checked = {
                meta: m,
                validated
            };
            $("preview").innerHTML = "<h3>" + H(p.file.name) + "</h3>" +
                notice(validated ? validated.rows.length + " baris lolos validasi struktur." : "Berkas siap diarsipkan. Tidak digunakan sebagai sumber angka.") +
                (validated?.issues?.length ? notice(validated.issues.slice(0, 5).join(" · "), "warn") : "") +
                (validated ? previewRows(validated.rows) : "") +
                "<div class=\"dialog-actions\"><button class=\"btn primary\" data-act=\"commit-import\">" +
                (validated ? "Simpan snapshot demo" : "Simpan arsip demo") +
                "</button></div>";
        } catch (e) {
            p.checked = null;
            $("preview").innerHTML = notice(e.message, "error") + "<small>Perbaiki metadata atau gunakan template. Tidak ada data tersimpan.</small>";
        }
    }
    function commitImp() {
        const p = state.pending;
        if (!canImport || !p?.checked || p.kind !== state.kind) return;
        try {
            const m = getMeta();
            if (JSON.stringify(m) !== JSON.stringify(p.checked.meta)) throw Error("Metadata berubah. Validasi ulang terlebih dahulu.");
            if (p.rows) {
                B.publish(D, p.kind, m, p, p.file.name);
            } else {
                B.validateImport(D, p.kind, m, null, p.file.name);
                const id = "demo-" + (D.batches.length + 1);
                files.set(id, p.file);
                D.documents.push({
                    id,
                    ...m,
                    kind: p.kind,
                    file: p.file.name,
                    size: p.file.size,
                    status: p.kind === "adk" ? "pending_parser" : "archived"
                });
                D.batches.push({
                    id,
                    kind: p.kind,
                    unit: m.unit,
                    year: m.year,
                    date: m.date,
                    file: p.file.name,
                    rows: 0,
                    status: p.kind === "adk" ? "Perlu parser" : "Arsip demo"
                });
            }
            toast("Data tersimpan dalam sesi demo.");
            state.pending = null;
            state.importMeta = null;
            render();
        } catch (e) {
            $("preview").innerHTML = notice(e.message, "error");
        }
    }
    function toast(s) {
        $("taToast").textContent = s;
        $("taToast").classList.add("show");
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => $("taToast").classList.remove("show"), 3400);
    }
    function saveBlob(blob, name) {
        if (!canDownload) return;
        const url = URL.createObjectURL(blob), a = document.createElement("a");
        a.href = url;
        a.download = name;
        a.click();
        setTimeout(() => URL.revokeObjectURL(url), 2e3);
    }
    function template() {
        if (!canDownload || !B.schemas[state.kind]) return;
        const kind = state.kind;
        const list = D[{
            allocation: "allocations",
            fa: "realizations",
            output: "outputs",
            plan: "plans"
        }[kind]];
        if (!list.length) return;
        const s = list[0];
        const keys = [...new Set([...B.schemas[kind].required, ...B.schemas[kind].numeric])];
        saveBlob(new Blob([B.csv(s.rows, keys)], { type: "text/csv;charset=utf-8" }), "template-PIT-" + kind + ".csv");
        toast("Template demo siap diunduh.");
    }
    function exportJSON() {
        if (!canDownload) return;
        saveBlob(new Blob([JSON.stringify(D, null, 2)], { type: "application/json" }), "PIT-budget-demo.json");
    }
    function exportActive() {
        if (!canDownload) return;
        const d = getData(), r = state.tab === "output" ? d.outputs : state.tab === "pm" ? d.pm : state.tab === "detail" ? filtered(d) : d.rows, keys = state.tab === "output" ? [
            "unit",
            "unitName",
            "ro",
            "name",
            "measure",
            "target",
            "actual",
            "targetVersion",
            "pagu",
            "real",
            "date",
            "source"
        ] : state.tab === "pm" ? [
            "year",
            "unit",
            "date",
            "target",
            "actual",
            "other"
        ] : [
            "unit",
            "unitName",
            "program",
            "activity",
            "kro",
            "ro",
            "component",
            "subcomponent",
            "account",
            "id",
            "item",
            "fund",
            "initial",
            "pagu",
            "blokir",
            "lock",
            "previous",
            "current",
            "real",
            "sisa",
            "paguReference",
            "faDate",
            "faSource",
            "versionDate",
            "allocationSource"
        ];
        if (!r.length) {
            toast("Tidak ada data untuk diunduh.");
            return;
        }
        saveBlob(new Blob([B.csv(r, keys)], { type: "text/csv;charset=utf-8" }), "PIT-" + state.tab + "-" + state.year + "-" + getCutoff() + ".csv");
    }
    function modal(html) {
        $("taModalBody").innerHTML = html;
        $("taModalBody").querySelector("h2").id = "taModalTitle";
        $("taModal").showModal();
    }
    function compareDates(a, b) {
        const old = B.reconcile(D, state.year, state.unit, b, state.basis, state.type), cur = B.reconcile(D, state.year, state.unit, a, state.basis, state.type), union = new Map();
        for (const r of old.rows) union.set(r.key, {
            old: r,
            cur: null
        });
        for (const r of cur.rows) {
            const k = r.key;
            const z = union.get(k) || {
                old: null,
                cur: null
            };
            z.cur = r;
            union.set(k, z);
        }
        const changes = [...union.values()].filter((x) => x.old?.pagu !== x.cur?.pagu || x.old?.blokir !== x.cur?.blokir || x.old?.lock !== x.cur?.lock);
        modal("<div class=\"section-head\"><div><h2>Perbandingan snapshot</h2><p>" + fmtDate(b) + " → " + fmtDate(a) + " · " + H(scopeName()) +
            "</p></div><button class=\"icon-button\" data-act=\"close-modal\" aria-label=\"Tutup\">" +
            I("x") +
            "</button></div><div class=\"grid3 mb\" style=\"margin-top:15px\">" +
            metric("Pagu sebelumnya", short(old.totals.pagu)) +
            metric("Pagu terpilih", short(cur.totals.pagu)) +
            metric("Selisih", short(cur.totals.pagu == null || old.totals.pagu == null ? null : cur.totals.pagu - old.totals.pagu)) +
            ("</div><div class=\"table-scroll\" style=\"max-height:440px\"><table><thead><tr><th>Unit / Item</th>" +
            "<th class=\"right\">Pagu lama</th><th class=\"right\">Pagu baru</th><th class=\"right\">Delta</th>" +
            "<th>Blokir lama → baru</th><th>Lock lama → baru</th></tr></thead><tbody>") +
            changes.map((x) => {
            const r = x.cur || x.old;
            return "<tr><td><b>" + H(r.item) + "</b><small>" + H(r.unitName) + "</small></td><td class=\"right\">" + money(x.old?.pagu) +
                "</td><td class=\"right\">" +
                money(x.cur?.pagu) +
                "</td><td class=\"right\">" +
                money(x.cur?.pagu == null || x.old?.pagu == null ? null : x.cur.pagu - x.old.pagu) +
                "</td><td>" +
                money(x.old?.blokir) +
                " → " +
                money(x.cur?.blokir) +
                "</td><td>" +
                money(x.old?.lock) +
                " → " +
                money(x.cur?.lock) +
                "</td></tr>";
        }).join("") +
            "</tbody></table>" +
            (!changes.length ? empty("Tidak ada perubahan nilai.") : "") +
            "</div><div class=\"dialog-actions\"><button class=\"btn primary\" data-act=\"close-modal\">Tutup</button></div>");
    }
    function itemDialog(id) {
        const x = getData().rows.find((r) => r.key === id);
        if (!x) return;
        modal("<div class=\"section-head\"><div><h2>" + H(x.item || x.id) + "</h2><p>" + H(x.unitName) + " · " + H(x.account) + " · " + H(x.roName || x.ro) +
            "</p></div><button class=\"icon-button\" data-act=\"close-modal\" aria-label=\"Tutup\">" +
            I("x") +
            "</button></div><div class=\"details-list\" style=\"margin-top:17px\">" +
            [
            ["Program", x.programName],
            ["Kegiatan", x.activityName],
            ["KRO", x.kroName],
            ["RO", x.roName],
            ["Komponen", x.componentName],
            ["Subkomponen", x.subcomponent],
            ["Sumber dana", x.fund],
            ["Versi alokasi", x.version ? x.version + " · " + fmtDate(x.versionDate) : "—"],
            ["Sumber alokasi", x.allocationSource ?? "—"],
            ["Sumber FA", x.faSource ?? "—"],
            ["Periode FA", fmtDate(x.faDate)],
            ["Pagu referensi FA", money(x.paguReference)],
            ["Pagu awal", money(x.initial)],
            ["Pagu revisi", money(x.pagu)],
            ["Blokir", money(x.blokir)],
            ["Lock pagu", money(x.lock)],
            ["Realisasi periode lalu", money(x.previous)],
            ["Realisasi periode ini", money(x.current)],
            ["Realisasi kumulatif", money(x.real)],
            ["Penyerapan", pc(pct(x.real, x.pagu))],
            ["Sisa bruto", money(x.sisa)]
        ].map(([l, v]) => "<div><span class=\"muted\">" + H(l) + "</span><b>" + H(v) + "</b></div>").join("") +
            "</div><div class=\"dialog-actions\"><button class=\"btn primary\" data-act=\"close-modal\">Tutup</button></div>");
    }
    function resetTree() {
        state.expanded.clear();
        state.level = state.unit === "all" ? 0 : 3;
        state.query = "";
    }
    function switchTab(key) {
        if (!tabs.some((t) => t[0] === key)) return;
        clearTimeout(typingTimer);
        state.tab = key;
        state.pending = null;
        render();
    }
    for (const [id, control] of Object.entries({
        year: "taYear",
        type: "taType",
        unit: "taScope",
        month: "taPeriod",
        version: "taVersion"
    })) $(control).addEventListener("change", (e) => {
        const v = e.target.value;
        state[id] = id === "year" || id === "month" ? Number(v) : v;
        if (id !== "version") {
            state.version = "asof";
            resetTree();
        }
        state.pending = null;
        state.importMeta = null;
        render();
    });
    $("taDownload")?.addEventListener("click", exportActive);
    root.addEventListener("click", (e) => {
        const btn = e.target.closest("button");
        if (!btn) return;
        const ds = btn.dataset;
        if (ds.tab) {
            switchTab(ds.tab);
            if (btn.matches("[role=\"tab\"]")) root.querySelector("[aria-selected=\"true\"]")?.focus();
            return;
        }
        if (ds.unit) {
            state.unit = ds.unit;
            state.type = "all";
            state.version = "asof";
            resetTree();
            switchTab("detail");
            return;
        }
        if (ds.basis) {
            state.basis = ds.basis;
            render();
            return;
        }
        if (ds.view) {
            state.view = ds.view;
            render();
            return;
        }
        if (ds.node) {
            state.expanded.set(ds.node, btn.getAttribute("aria-expanded") !== "true");
            render();
            [...root.querySelectorAll("[data-node]")].find((b) => b.dataset.node === ds.node)?.focus();
            return;
        }
        if (ds.item) {
            itemDialog(ds.item);
            return;
        }
        if (ds.history) {
            state.version = ds.history;
            switchTab("detail");
            return;
        }
        if (ds.compare) {
            compareDates(...ds.compare.split("|"));
            return;
        }
        if (ds.kind && canImport && kinds.some(([key]) => key === ds.kind)) {
            state.kind = ds.kind;
            state.pending = null;
            state.importMeta = null;
            switchTab("import");
            return;
        }
        if (ds.downloadDoc && canDownload) {
            const f = files.get(ds.downloadDoc);
            if (f) saveBlob(f, f.name);
            return;
        }
        switch (ds.act) {
            case "latest":
                state.version = "asof";
                render();
                break;
            case "close-modal":
                $("taModal").close();
                break;
            case "template":
                template();
                break;
            case "json":
                exportJSON();
                break;
            case "commit-import":
                commitImp();
                break;
            case "cancel-import":
                state.pending = null;
                state.importMeta = null;
                render();
                break;
        }
    });
    root.addEventListener("change", (e) => {
        if (e.target.id === "account") {
            state.account = e.target.value;
            render();
        }
        if (e.target.id === "level") {
            state.level = Number(e.target.value);
            state.expanded.clear();
            render();
        }
        if (e.target.id.startsWith("imp") && state.pending?.checked) {
            state.pending.checked = null;
            $("preview").innerHTML = notice("Metadata berubah. Validasi ulang.", "warn");
        }
    });
    let typingTimer;
    root.addEventListener("input", (e) => {
        if (e.target.id === "query") {
            const value = e.target.value;
            clearTimeout(typingTimer);
            typingTimer = setTimeout(() => {
                state.query = value;
                render();
                const field = $("query");
                field?.focus();
                field?.setSelectionRange(value.length, value.length);
            }, 220);
        }
    });
    $("taTabs").addEventListener("keydown", (e) => {
        if (![
            "ArrowLeft",
            "ArrowRight",
            "Home",
            "End"
        ].includes(e.key)) return;
        e.preventDefault();
        let i = tabs.findIndex((x) => x[0] === state.tab);
        i = e.key === "Home" ? 0 : e.key === "End" ? tabs.length - 1 : (i + (e.key === "ArrowRight" ? 1 : -1) + tabs.length) % tabs.length;
        switchTab(tabs[i][0]);
        $("taTabs").querySelector("[aria-selected=\"true\"]").focus();
    });
    return render;
}
