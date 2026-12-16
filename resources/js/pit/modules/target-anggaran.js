import { accountTotals, compareAccounts } from "../budget/account-comparison.js";
import * as B from "../budget/model.js";
import { executiveTotals, monthlyTrend, workUnitMonitoring } from "../budget/monitoring.js";
let renderPage;
export function bindTA() {
    const root = document.getElementById("targetPage");
    if (root?.querySelector("[data-budget-units]") && !renderPage) renderPage = createExplorer(root);
}
export function renderTA() {
    renderPage?.();
}
function createExplorer(root) {
    const $ = (id) => root.querySelector("#" + id);
    const canImport = root.dataset.import === "1", canDownload = root.dataset.download === "1";
    const simulation = root.dataset.simulation === "1";
    const central = root.dataset.central === "1";
    const home = root.dataset.homeUnit;
    const master = JSON.parse(root.querySelector("[data-budget-units]").textContent);
    const loadedYear = Number(root.dataset.year);
    const years = simulation ? [2026, 2025] : JSON.parse(root.querySelector("[data-budget-years]").textContent);
    const financialYears = JSON.parse(root.querySelector("[data-budget-financial-years]").textContent);
    const D = simulation ? B.createFixture(master, { portal: true }) :
        B.createPublished(master, JSON.parse(root.querySelector("[data-budget-snapshots]").textContent));
    const importLink = (label) => canImport ? '<a class="btn small" href="' + root.dataset.importUrl + '">' + label + '</a>' : "";
    const params = new URLSearchParams(location.search);
    const bases = [...new Set(D.realizations.map((entry) => entry.basis))];
    if (!bases.length || simulation) bases.push("SP2D", "Akrual");
    if (!simulation && D.allocations.length) bases.push("FA Detail");
    const basisOptions = [...new Set(bases)];
    const defaultBasis = D.realizations.some((entry) => entry.basis === "FA Detail") ||
        (!simulation && !D.realizations.length && D.allocations.length) ? "FA Detail" : basisOptions[0];
    const period = (key) => /^(?:[0-9]|1[0-2])$/.test(params.get(key) ?? "") ? Number(params.get(key)) : 0;
    const defaultScope = () => home ? [home] : [];
    const state = {
        tab: params.get("tab") || "overview",
        year: simulation && years.includes(Number(params.get("ta"))) ? Number(params.get("ta")) : simulation ? years[0] : loadedYear,
        type: params.get("jenis") || "all",
        satkers: params.has("satker") ? (params.get("satker") === "all" ? [] : params.get("satker").split(",")) : defaultScope(),
        month: period("fa"),
        outputMonth: period("output"),
        version: params.get("revisi") || "asof",
        aligned: params.get("selaras") === "1",
        exact: params.get("cutoff") === "1",
        monitorQuery: "",
        monitorPage: 1,
        monitorSort: "code",
        maxAge: 45,
        basis: basisOptions.includes(params.get("basis")) ? params.get("basis") : defaultBasis,
        view: "all",
        query: "",
        account: "all",
        dimensions: {},
        level: 0,
        expanded: new Map()
    };
    let toastTimer;
    const tabs = [
        ["overview", "Ikhtisar"],
        ["pm", "Capaian PM"],
        ["budget", "Realisasi Anggaran"],
        ["history", "Riwayat Pagu"],
        ["detail", "Budget Explorer"],
        ["output", "Capaian Output"],
        ["monitoring", "Monitoring Satker"],
        ["freshness", "Pembaruan Data"]
    ].filter(([id]) => !["monitoring", "freshness"].includes(id) || central);
    if (!tabs.some(([id]) => id === state.tab)) state.tab = "overview";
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
    const typeName = (type) => ({ pusat: "Pusat", sentra: "Sentra", sentra_terpadu: "Sentra Terpadu", sekretariat: "Sekretariat", direktorat: "Direktorat" })[type] ?? type;
    const allowedSatkers = () => D.workUnits.filter((unit) => state.type === "all" || unit.type === state.type);
    const scopedSatkers = () => allowedSatkers().filter((unit) => !state.satkers.length || state.satkers.includes(unit.code));
    const scopeIds = () => {
        const codes = new Set(scopedSatkers().map((unit) => unit.code));
        return D.units.filter((unit) => codes.has(unit.ownerCode)).map((unit) => unit.id);
    };
    const getCutoff = () => state.version === "asof" ? B.endMonth(state.year, 12) : state.version;
    const reportCutoff = (month) => {
        const date = B.endMonth(state.year, month || 12);
        return state.aligned && getCutoff() < date ? getCutoff() : date;
    };
    const getData = (cutoff = getCutoff()) => B.reconcile(D, state.year, scopeIds(), cutoff, state.basis, "all", {
        financial: reportCutoff(state.month), output: reportCutoff(state.outputMonth),
        exactFinancial: state.exact && !!state.month && !state.aligned,
        exactOutput: state.exact && !!state.outputMonth && !state.aligned
    });
    const unitName = (id) => D.units.find((u) => u.id === id)?.name || id;
    const scopeName = () => {
        const selected = scopedSatkers();
        if (selected.length === 1) return selected[0].short_name || selected[0].name;
        if (!state.satkers.length && state.type === "all") return "Seluruh satker aktif";
        return selected.length + " satker";
    };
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
    const metric = (label, value, sub = "", color = "", icon = "info", extra = "") => "<div class=\"metric\"><div class=\"label\">" + H(label) + I(icon) + "</div><div class=\"value " + color + "\">" + H(value) + "</div><small>" +
        H(sub) +
        "</small>" + extra + "</div>";
    const badge = (s, t = "") => "<span class=\"badge " + t + "\">" + H(s) + "</span>";
    const notice = (s, t = "") => "<div class=\"notice " + t + "\">" + I(t === "error" ? "alert" : "info") + "<span>" + H(s) + "</span></div>";
    const progress = (p) => "<div class=\"progress-inline\"><div class=\"progress\"><span style=\"width:" + Math.max(0, Math.min(100, p ?? 0)) +
        "%\"></span></div><span class=\"num\">" +
        pc(p) +
        "</span></div>";
    const options = (arr, v) => arr.map(([val, label]) => "<option value=\"" + H(val) + "\" " + (String(val) === String(v) ? "selected" : "") + ">" + H(label) + "</option>").join("");
    const empty = (msg = "Belum ada data untuk filter ini.") => "<div class=\"empty\">" + I("inbox") + H(msg) + "</div>";
    function allDates() {
        const ids = new Set(scopeIds());
        return [...new Set(D.allocations.filter((x) => x.year === state.year && ids.has(x.unit) && x.status === "published").map((x) => x.date))].sort().reverse();
    }
    function setFilters() {
        $("taYear").innerHTML = options(years.map((year) => [year, "TA " + year]), state.year);
        const types = new Set(D.workUnits.map((unit) => unit.type));
        if (!types.has(state.type)) state.type = "all";
        $("taType").innerHTML = options([["all", "Semua jenis"], ...[...types].map((type) => [type, typeName(type)])], state.type);
        const allowed = allowedSatkers();
        state.satkers = [...new Set(state.satkers)].filter((code) => allowed.some((unit) => unit.code === code));
        if (!central && state.satkers.length > 1) state.satkers = state.satkers.slice(0, 1);
        renderScopeOptions();
        $("taScopeSummary").textContent = scopeName();
        const periods = [[0, "Terbaru per satker"], ...B.months.map((label, index) => [index + 1, label])];
        $("taPeriod").innerHTML = options(periods, state.month);
        $("taOutputPeriod").innerHTML = options(periods, state.outputMonth);
        const dates = allDates();
        if (!dates.includes(state.version)) state.version = "asof";
        $("taVersion").innerHTML = options([["asof", "Terbaru per satker"], ...dates.map((date) => [date, fmtDate(date)])], state.version);
        $("taAligned").checked = state.aligned;
        $("taExact").checked = state.exact;
        $("taContext").textContent = scopeName() + " · TA " + state.year + " · " +
            (state.version === "asof" ? "DIPA terbaru" : "DIPA per " + fmtDate(state.version)) +
            " · FA " + (state.month ? B.months[state.month - 1] : "terbaru") +
            " · Output " + (state.outputMonth ? B.months[state.outputMonth - 1] : "terbaru");
        const url = new URL(location.href);
        for (const [key, value] of Object.entries({
            ta: state.year, jenis: state.type === "all" ? "" : state.type,
            satker: state.satkers.join(",") || "all", fa: state.month, output: state.outputMonth,
            revisi: state.version === "asof" ? "" : state.version, tab: state.tab,
            selaras: Number(state.aligned), cutoff: Number(state.exact), basis: state.basis === defaultBasis ? "" : state.basis
        })) {
            if (value) url.searchParams.set(key, value);
            else url.searchParams.delete(key);
        }
        history.replaceState(null, "", url);
    }
    function renderScopeOptions() {
        const query = $("taScopeSearch").value.trim().toLowerCase();
        const units = allowedSatkers().filter((unit) => (unit.code + " " + unit.name + " " + (unit.short_name || "")).toLowerCase().includes(query));
        return $("taScope").innerHTML = '<button type="button" class="btn small" data-act="clear-scope">Semua satker dalam jenis ini</button>' +
            (units.length ? units.map((unit) => '<label class="inline-check"><input type="' + (central ? "checkbox" : "radio") +
                '" name="budget-satker" value="' + H(unit.code) + '"' + (state.satkers.includes(unit.code) ? " checked" : "") +
                '> ' + H(unit.code + " · " + (unit.short_name || unit.name)) + '</label>').join("") : empty("Satker tidak ditemukan."));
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
            " · periode sumber mengikuti filter laporan.<button class=\"btn small\" data-act=\"latest\">Pakai DIPA terbaru</button></div>" : "";
        const map = {
            overview,
            pm: pmPage,
            budget: budgetPage,
            history: historyPage,
            detail: detailPage,
            output: outputPage,
            monitoring: (data) => monitoringPage(data, false),
            freshness: (data) => monitoringPage(data, true)
        };
        $("taPanel").setAttribute("aria-labelledby", "ta-tab-" + state.tab);
        $("taPanel").innerHTML = history + map[state.tab](d);
    }
    function summary(d) {
        const units = monitorData(d), totals = executiveTotals(units);
        const coverage = (index) => totals.coverage[index] + "/" + units.length + " satker";
        return '<div class="grid4">' +
            metric("Pagu awal", short(totals.initial), coverage(0), "", "file") +
            metric("Pagu revisi", short(totals.pagu), coverage(0), "", "chart") +
            metric("Blokir", short(totals.blocked), coverage(0), "purple", "shield") +
            metric("Realisasi", short(totals.real), coverage(1) + " · " + state.basis, "blue", "check") +
            '</div>';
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
    const monitorData = (data) => {
        const latestFixtureMonth = simulation && state.year === 2026 ? 11 :
            !simulation && state.year === new Date().getFullYear() ? new Date().getMonth() + 1 : 12;
        return workUnitMonitoring(D, data, state.year, {
            fa: reportCutoff(state.month || latestFixtureMonth),
            output: reportCutoff(state.outputMonth || latestFixtureMonth)
        }, state.maxAge);
    };
    function freshnessSummary(units) {
        const total = units.length;
        const count = (predicate) => units.filter(predicate).length + "/" + total;
        return '<div class="grid3">' +
            metric("ADK dipublikasikan", count((unit) => unit.datasets[0].published)) +
            metric("FA dipublikasikan", count((unit) => unit.datasets[1].published)) +
            metric("Output dipublikasikan", count((unit) => unit.datasets[2].published)) +
            metric("Data perlu pembaruan", count((unit) => unit.datasets.some((source) => source.stale))) +
            metric("Menunggu validasi", count((unit) => unit.datasets.some((source) => source.status === "Menunggu Validasi"))) +
            metric("Sumber belum lengkap", count((unit) => unit.completeness < 3)) + '</div>';
    }
    function overview(d) {
        const units = monitorData(d), totals = executiveTotals(units);
        const coverageText = (index) => totals.coverage[index] + "/" + units.length + " satker" +
            (totals.coverage[index] < units.length ? " · Cakupan parsial" : "");
        const dates = (index) => [...new Set(units.flatMap((unit) => unit.datasets[index].dates))].sort().map(fmtDate).join(", ") || "—";
        const outputs = new Map();
        for (const row of d.outputs) {
            const key = JSON.stringify([row.roKey ?? [row.ro, row.name], row.name, row.measure]);
            if (!outputs.has(key)) outputs.set(key, []);
            outputs.get(key).push(row);
        }
        return '<div class="stack">' +
            notice("FA " + dates(1) + " · Output " + dates(2) + " · Data efektif terakhir " +
                fmtDate(units.map((unit) => unit.updated).filter(Boolean).sort().at(-1))) +
            '<div class="grid4">' +
            metric("Pagu awal", short(totals.initial), coverageText(0), "", "file") +
            metric("Pagu terpilih", short(totals.pagu), coverageText(0), "", "chart") +
            metric("Perubahan pagu", short(totals.change), "Dari pagu awal", totals.change < 0 ? "red" : "", "clock") +
            metric("Realisasi " + state.basis, short(totals.real), coverageText(1), "blue", "check") +
            metric("Penyerapan", pc(pct(totals.applicableReal, totals.applicablePagu)), (state.basis === "FA Detail" ? "Pagu eFA · " : "") + coverageText(2), "blue", "check") +
            metric("Sisa anggaran bruto", short(totals.gross), (state.basis === "FA Detail" ? "Sisa sumber eFA · " : "") + coverageText(2), totals.gross < 0 ? "red" : "", "table") +
            metric("Anggaran terblokir", short(totals.blocked), coverageText(0), "purple", "shield") +
            metric("Sisa tidak terblokir", "—", "Menunggu rekonsiliasi blokir dengan realisasi", "", "shield") +
            '</div><div class="grid2">' + composition(units) + trendCard() + '</div>' +
            card("Target dan capaian output", "Dikelompokkan berdasarkan indikator dan satuan yang cocok.", "check",
                outputs.size ? table(["Output", "TVRO", "RVRO", "Capaian volume", "Cakupan"], [...outputs.values()].map((rows) => {
                    const target = B.allOrNull(rows, "target"), actual = B.allOrNull(rows, "actual");
                    const covered = new Set(rows.map((row) => D.units.find((unit) => unit.id === row.unit)?.ownerCode)).size;
                    return [H(rows[0].name + " · " + rows[0].measure), N(target), N(actual), pc(pct(actual, target)), covered + "/" + units.length + " satker"];
                })) : empty(), '<button class="btn small" data-tab="output">Lihat capaian output</button>') +
            freshnessSummary(units) +
            card("Versi efektif per satker", "Tanggal efektif DIPA dan laporan dalam cakupan filter.", "calendar",
                units.length ? table(["Satker", "Revisi", "FA", "Output"], units.map((unit) => [
                    H(unit.short_name || unit.name), effectiveRevision(unit), dateList(unit.datasets[1].dates), dateList(unit.datasets[2].dates)
                ])) : empty()) +
            '</div>';
    }
    const dateList = (dates) => dates.length ? H(dates.map(fmtDate).join(", ")) : "—";
    const effectiveRevision = (unit) => [...new Set(unit.datasets[0].snapshots.map((entry) => entry.label + " · " + fmtDate(entry.date)))].map(H).join("<br>") || "—";
    const table = (heads, rows) => '<div class="table-scroll"><table><thead><tr>' + heads.map((head) => '<th scope="col">' +
        H(head) + '</th>').join("") + '</tr></thead><tbody>' + rows.map((row) => '<tr>' + row.map((cell) => '<td>' +
        cell + '</td>').join("") + '</tr>').join("") + '</tbody></table></div>';

    function composition(units) {
        const groups = new Map();
        for (const unit of units.filter((item) => item.pagu != null)) {
            for (const row of unit.rows.filter((item) => item.pagu != null)) {
                const code = row.type || row.account?.slice(0, 2) || "Lainnya";
                if (!groups.has(code)) groups.set(code, []);
                groups.get(code).push(row);
            }
        }
        const total = B.allOrNull([...groups.values()].flat(), "pagu");
        const colors = ["#3e6e56", "#78a098", "#57788b", "#9b81a3", "#a3af86", "#c0d1c0"];
        let start = 0;
        const segments = [];
        const rows = [...groups].sort(([a], [b]) => a.localeCompare(b)).map(([code, lines], index) => {
            const color = colors[index % colors.length], pagu = B.allOrNull(lines, "pagu");
            const portion = pct(pagu, total) ?? 0;
            const comparable = lines.filter((row) => row.real != null);
            const real = B.allOrNull(comparable, "real"), remaining = B.allOrNull(comparable, "sisa");
            if (portion > 0) segments.push(color + " " + start + "% " + (start + portion) + "%");
            start += portion;
            return ['<button class="tree-btn positive" data-category="' + H(code) + '"><i style="background:' + color +
                '"></i>' + H(code + " · " + (typeNames[code] || "Lainnya")) + '</button>', short(pagu), short(real), short(remaining), pc(portion)];
        });
        return card("Komposisi belanja", "Realisasi dan sisa dihitung dari baris yang memiliki pasangan FA.", "chart",
            rows.length ? '<div class="composition">' + (segments.length ? '<div class="budget-donut" aria-hidden="true" style="--segments:' +
                segments.join(",") + '"></div>' : "") + table(["Jenis belanja", "Pagu", "FA", "Sisa", "% Pagu"], rows) + '</div>' : empty());
    }
    function trendCard() {
        const end = Number(reportCutoff(state.month).slice(5, 7));
        const points = monthlyTrend(D, state.year, scopeIds(), state.basis, "all", end)
            .filter((point) => point.financial <= reportCutoff(state.month));
        const max = Math.max(1, ...points.map((point) => point.real ?? 0));
        const xy = (point, index) => [18 + index * 264 / Math.max(1, end - 1), 104 - 88 * point.real / max];
        const path = points.map((point, index) => point.real == null ? "" :
            (index && points[index - 1].real != null && points[index - 1].included.join() === point.included.join() ? "L" : "M") + xy(point, index).join(" ")).join(" ");
        const plot = points.some((point) => point.real != null) ?
            '<svg class="budget-trend" viewBox="0 0 300 120" role="img" aria-label="Tren realisasi kumulatif"><path d="M18 104H282" class="axis"/><path d="' +
            path + '" class="trend-line"/>' + points.map((point, index) => point.real == null ? "" :
                '<circle cx="' + xy(point, index)[0] + '" cy="' + xy(point, index)[1] + '" r="2.5"><title>' +
                H(B.months[index] + " · " + short(point.real)) + '</title></circle>').join("") + '</svg>' : "";
        return card("Tren realisasi bulanan", "Pergerakan dihitung antar-snapshot kumulatif dengan cakupan unit yang sama.", "chart",
            plot + table(["Periode", "Kumulatif", "Pergerakan", "Unit data"], points.map((point, index) =>
                [H(B.months[index]), short(point.real), short(point.movement), N(point.included.length)])));
    }
    function filteredMonitoring(units) {
        const query = state.monitorQuery.trim().toLowerCase();
        const sorters = {
            code: (a, b) => a.code.localeCompare(b.code),
            pagu: (a, b) => (b.pagu ?? -Infinity) - (a.pagu ?? -Infinity),
            complete: (a, b) => a.completeness - b.completeness
        };
        return units.filter((unit) => [unit.code, unit.name, unit.short_name].join(" ").toLowerCase().includes(query))
            .sort((a, b) => sorters[state.monitorSort](a, b) || sorters.code(a, b));
    }
    function monitoringPage(d, freshness) {
        const all = monitorData(d), selected = filteredMonitoring(all);
        const size = 10, last = Math.max(1, Math.ceil(selected.length / size));
        state.monitorPage = Math.min(state.monitorPage, last);
        const controls = '<div class="tools"><input id="monitorQuery" type="search" aria-label="Cari satker" placeholder="Cari kode atau nama satker" value="' +
            H(state.monitorQuery) + '"><select id="monitorSort" aria-label="Urutkan satker">' +
            options([["code", "Kode satker"], ["pagu", "Pagu tertinggi"], ["complete", "Data paling tidak lengkap"]], state.monitorSort) +
            '</select>' + (freshness ? '<select id="maxAge" aria-label="Ambang pembaruan">' +
                options([30, 45, 60, 90].map((days) => [days, "Ambang " + days + " hari"]), state.maxAge) + '</select>' : "") + '</div>';
        const rows = selected.slice((state.monitorPage - 1) * size, state.monitorPage * size).map((unit) => {
            const link = '<button class="tree-btn positive" data-satker="' + H(unit.code) + '"><b>' + H(unit.short_name || unit.name) +
                '</b><small>' + H(unit.code + " · " + typeName(unit.type)) + '</small></button>';
            if (freshness) return [link, ...unit.datasets.map((source) => badge(source.status, source.status === "Dipublikasikan" ? "" : "neutral") +
                '<small>' + dateList(source.dates) + '</small>' +
                (source.batch ? '<small>' + H("Batch " + fmtDate(source.batch.date) + " · " + (source.batch.issues?.join(" · ") || source.batch.status)) + '</small>' : "")),
                unit.completeness + "/3"];
            return [link, N(unit.initial), N(unit.pagu), N(unit.real), pc(pct(unit.real, unit.faPagu ?? unit.pagu)),
                N(unit.faBalance ?? (unit.pagu == null || unit.real == null ? null : unit.pagu - unit.real)), N(unit.blocked), effectiveRevision(unit),
                dateList(unit.datasets[1].dates), dateList(unit.datasets[2].dates), unit.completeness + "/3", H(fmtDate(unit.updated))];
        });
        const footer = '<div class="table-foot"><span>' + selected.length + ' satker · Halaman ' + state.monitorPage + ' dari ' + last +
            '</span><div class="filter-actions"><button class="btn small" data-monitor-page="' + (state.monitorPage - 1) + '"' +
            (state.monitorPage === 1 ? ' disabled' : '') + '>Sebelumnya</button><button class="btn small" data-monitor-page="' + (state.monitorPage + 1) + '"' +
            (state.monitorPage === last ? ' disabled' : '') + '>Berikutnya</button></div></div>';
        return '<div class="stack">' + (freshness ? freshnessSummary(all) : "") +
            card(freshness ? "Monitoring pembaruan data" : "Pemantauan dan perbandingan satker",
                freshness ? "Kelengkapan dihitung dari ADK, FA, dan output. Umur laporan mengikuti periode masing-masing sumber." :
                    "Gunakan filter satker untuk membandingkan satuan kerja. Klik nama untuk membuka ikhtisar.", "users",
                controls + (rows.length ? table(freshness ? ["Satker", "ADK", "FA Detail", "Output", "Kelengkapan"] :
                    ["Satker", "Pagu awal", "Pagu terpilih", "Realisasi", "Serapan", "Sisa bruto", "Blokir", "Revisi", "Periode FA", "Periode output", "Kelengkapan", "Data efektif terakhir"], rows) :
                    empty("Tidak ada satker yang cocok.")) + footer) + '</div>';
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
            " unit kerja terpilih</span><span>Satker DIPA dari master PIT</span></div>");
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
    const basisButtons = () => '<div class="seg">' + basisOptions.map((basis) => '<button data-basis="' +
        H(basis) + '" class="' + (state.basis === basis ? "active" : "") + '">' + H(basis) + '</button>').join("") + '</div>';
    const accountProgress = (totals) => totals.paidShare == null ? "—" :
        progress(totals.paidShare) + '<small>Dari pagu ' + H(totals.paidShareBasis) + '</small>';
    function accountTreeRows(nodes) {
        return nodes.map((node) => {
            const accounts = node.rows;
            const atAccount = node.depth === dims.length - 2;
            const open = state.expanded.get("compare:" + node.id) ??
                (state.level >= 0 && (node.depth < 1 || (node.depth < 4 && node.depth < state.level) || (accounts.length <= 250 && !!state.query)));
            const totals = accountTotals(accounts);
            const canExpand = !atAccount || accounts.some((account) => account.items.length || account.reports.length);
            const period = atAccount ? [...new Set(accounts.flatMap((account) => account.reports.map((row) => row.date)))].map(fmtDate).join(", ") : "";
            const difference = totals.pagu != null && totals.paguReference != null && totals.matched === accounts.length ?
                totals.paguReference - totals.pagu : null;
            const sourceLabel = totals.matched === accounts.length ? "Jalur cocok" :
                totals.matched ? totals.matched + "/" + accounts.length + " jalur cocok" :
                    totals.allocated && totals.reported ? "Jalur perlu diperiksa" : totals.reported ? "eFA saja" : "ADK saja";
            const toggle = canExpand ? '<button class="tree-btn ' + (open ? "open" : "") + '" data-node="' +
                H("compare:" + node.id) + '" aria-label="' + H((open ? "Tutup " : "Buka ") + node.prefix + " " + node.code) +
                '" aria-expanded="' + Boolean(open) + '">' + I("chevron") + '</button>' : '<span class="account-tree-spacer"></span>';
            const source = atAccount ?
                '<div class="account-notes"><b>' + H(sourceLabel) + '</b>' + (period ? '<small>' + H(period) + '</small>' : "") +
                (difference ? '<small>Selisih pagu eFA − ADK ' + H(money(difference)) + '</small>' : "") + '</div>' :
                '<small>' + H(sourceLabel) + '</small>';
            const amount = (value) => '<td class="right num">' + N(value) + '</td>';
            const items = atAccount && open ? accounts.flatMap((account) => account.items).map((item) =>
                '<tr class="account-item"><td><div class="tree-cell" style="padding-left:112px">' + I("file") +
                '<div><small>Item ADK</small><span class="tree-name">' + H(item.item || item.id) + '</span></div></div></td>' +
                amount(item.pagu) + '<td class="right">—</td><td class="right">—</td><td>—</td><td class="right">—</td>' +
                '<td><small>Realisasi di tingkat akun</small></td></tr>').join("") : "";
            const report = atAccount && open && totals.reported ? '<tr class="account-source-detail"><td colspan="7"><div style="padding-left:112px">' +
                '<b>Menurut laporan eFA</b> · Lock ' + H(money(totals.lock)) +
                ' · Sisa sumber ' + H(money(totals.reportedBalance)) + '</div></td></tr>' : "";
            return '<tr class="group account-depth-' + node.depth + '"><td><div class="tree-cell" style="padding-left:' +
                node.depth * 14 + 'px">' + toggle + '<div><span class="tree-code">' + H(node.prefix + " " + node.code) +
                '</span><b class="tree-name">' + H(node.name) + '</b></div></div></td>' +
                amount(totals.pagu) + amount(totals.paguReference) + amount(totals.real) +
                '<td>' + accountProgress(totals) + '</td>' +
                amount(totals.balance) + '<td>' + source + '</td></tr>' +
                (atAccount ? report + items : open ? accountTreeRows(node.children()) : "");
        }).join("");
    }
    function matchingAccountRows(accounts) {
        const query = state.query.trim().toLowerCase();
        if (!query) return accounts;
        return accounts.filter((row) => [...dims.slice(0, -1).flatMap(([key, label]) => [row[key], row[label]]),
            ...row.items.map((item) => item.item)].some((value) => String(value ?? "").toLowerCase().includes(query)));
    }
    function accountReportPage(d) {
        const accounts = compareAccounts(d.rows, d.accountReports);
        const total = accountTotals(accounts);
        const rows = matchingAccountRows(accounts);
        const controls = '<div class="tools"><input id="query" type="search" aria-label="Cari struktur akun" placeholder="Cari kode, akun, atau item…" value="' +
            H(state.query) + '"><button class="btn small" data-act="account-collapse">Tutup semua</button>' +
            '<button class="btn small" data-act="account-expand">Buka sampai RO</button>' +
            '<span class="muted tiny">' + N(rows.length) + ' jalur akun</span></div>';
        const sources = total.allocated && total.reported ?
            total.matched + ' dari ' + accounts.length + ' jalur akun terpasangkan. Penyerapan memakai pagu eFA jika pasangan ADK belum lengkap. Sisa bruto ADK hanya tampil saat seluruh jalur cocok.' :
            total.reported ? 'Tersedia eFA pada TA ini. Penyerapan memakai pagu laporan eFA.' :
                'Tersedia alokasi ADK pada cakupan ini. Realisasi memerlukan eFA pada tahun yang sama.';
        return '<div class="stack account-comparison">' + financialYearNotice() +
            '<div class="grid4">' +
            metric("Pagu ADK", short(total.pagu), N(total.allocated) + " jalur akun") +
            metric("Pagu menurut eFA", short(total.paguReference), N(total.reported) + " jalur akun") +
            metric("Realisasi kumulatif", short(total.real), total.paidShare == null ? "Penyerapan belum tersedia" : "", "blue", "chart",
                total.paidShare == null ? "" : '<div class="metric-absorption">' + accountProgress(total) + '</div>') +
            metric("Sisa menurut eFA", short(total.reportedBalance), "Lock eFA " + short(total.lock)) + '</div>' +
            card("Struktur anggaran dan realisasi", "Telusuri satker, program, kegiatan, KRO, RO, komponen, subkomponen, akun, dan item ADK.", "table",
                controls + notice(sources) +
                (rows.length ? '<div class="table-scroll account-comparison-scroll"><table class="tree-table"><thead><tr>' +
                    '<th scope="col">Struktur anggaran</th><th scope="col" class="right">Pagu ADK</th><th scope="col" class="right">Pagu eFA</th>' +
                    '<th scope="col" class="right">Realisasi</th><th scope="col">Penyerapan</th><th scope="col" class="right">Sisa bruto ADK</th>' +
                    '<th scope="col">Cakupan</th></tr></thead><tbody>' + accountTreeRows(groupTree(rows)) + '</tbody></table></div>' :
                    empty(state.query.trim() ? "Tidak ada struktur yang cocok." : "Belum ada data terbit pada cakupan ini.")), basisButtons()) +
            '</div>';
    }
    function financialYearNotice() {
        const otherYear = financialYears.find((year) => year !== state.year);
        if (simulation || D.realizations.length || !otherYear) return "";
        const url = new URL(location.href);
        url.searchParams.set("ta", otherYear);
        for (const key of ["basis", "fa", "revisi", "selaras", "cutoff"]) url.searchParams.delete(key);
        return '<div class="notice">' + I("info") + '<div>Belum ada laporan realisasi terbit untuk TA ' + H(state.year) +
            '. <a class="positive strong" href="' + H(url.href) + '">Buka realisasi TA ' + H(otherYear) + '</a></div></div>';
    }
    function budgetPage(d) {
        if (state.basis === "FA Detail") return accountReportPage(d);
        const t = d.totals, types = [...new Set(d.rows.map((r) => r.type || r.account?.slice(0, 2) || "Lainnya"))];
        return "<div class=\"stack\">" + financialYearNotice() + "<div class=\"grid4\">" + metric("Pagu revisi", short(t.pagu), "Alokasi bruto", "", "chart") +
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
            "</tbody></table></div>", basisButtons(), "blue") +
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
        const dates = allDates(), t = d.totals;
        const items = dates.map((date) => ({
            date,
            cur: getData(date),
            a: D.allocations.filter((x) => x.year === state.year && x.date === date && scopeIds().includes(x.unit) && x.status === "published")
        }));
        return "<div class=\"stack\"><div class=\"grid4\">" + metric("Pagu awal", short(t.initial), "Baseline Januari", "", "file") +
            metric("Pagu revisi", short(t.pagu), "Snapshot terpilih", "", "chart") +
            metric("Perubahan bersih", short(t.change), "Terhadap DIPA awal", t.change < 0 ? "red" : "", "clock") +
            metric("Blokir", short(t.blokir), "Pada snapshot terpilih", "purple", "shield") +
            "</div>" +
            (dates.length > 1 ? card("Bandingkan snapshot", "Pilih dua tanggal dari cakupan satker yang sama.", "clock",
                '<div class="tools"><label>Versi awal<select id="revisionFrom">' + options(dates.map((date) => [date, fmtDate(date)]), dates[1]) +
                '</select></label><label>Versi pembanding<select id="revisionTo">' + options(dates.map((date) => [date, fmtDate(date)]), dates[0]) +
                '</select></label><button class="btn" data-act="compare-selected">Bandingkan</button></div>') : "") +
            card("Riwayat perubahan anggaran", "Pilih tanggal untuk melihat snapshot historis semua unit atau satu satker.", "clock", "<div class=\"timeline\">" +
            items.map((x, i) => {
            const prev = items[i + 1]?.cur.totals.pagu ?? null;
            const now = x.cur.totals.pagu;
            const diff = prev == null || now == null ? null : now - prev;
            const reason = scopeIds().length !== 1 ? x.a.length + " unit memperbarui versi" : x.a[0]?.reason;
            const references = x.a.map((ref) => revisionInfo(ref)).join("");
            return "<div class=\"revision " + (x.date === getCutoff() ? "active" : "") + "\"><i class=\"dot\"></i><div><h3>" +
                H(scopeIds().length !== 1 ? i === items.length - 1 ? "Versi pertama tercatat" : "Snapshot perubahan anggaran" : x.a[0]?.label || "Revisi") +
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
            "</div>", importLink("Impor versi")) +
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
                children: () => groupTree(rs, depth + 1, id)
            };
        });
    }
    const explorerDimensions = [
        ["program", "Program"], ["activity", "Kegiatan"], ["kro", "KRO"], ["ro", "RO"],
        ["component", "Komponen"], ["subcomponent", "Subkomponen"], ["account", "Akun"], ["fund", "Sumber dana"]
    ];
    function explorerFilters(d) {
        let rows = d.rows.filter((row) => state.account === "all" || row.type === state.account);
        const selectors = explorerDimensions.map(([field, label]) => {
            const codes = [...new Set(rows.map((row) => row[field]).filter(Boolean))].sort();
            const selected = state.dimensions[field];
            if (selected && !codes.includes(selected)) delete state.dimensions[field];
            if (state.dimensions[field]) rows = rows.filter((row) => row[field] === selected);
            return '<label>' + label + '<select data-dimension="' + field + '">' +
                options([["", "Semua"], ...codes.map((code) => [code, code])], state.dimensions[field]) + '</select></label>';
        });
        return { rows, selectors: selectors.join("") };
    }
    function filtered(d) {
        return explorerFilters(d).rows.filter((r) => (!state.query || [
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
            const v = (k) => B.allOrNull(node.rows, k), isLeaf = node.depth === dims.length - 1, open = state.expanded.get(node.id) ?? (node.depth < Math.min(state.level, node.rows.length <= 500 ? 9 : 4) || (!!state.query && node.rows.length <= 500));
            const allowChildren = !isLeaf;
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
                (allowChildren && open ? detailRows(node.children()) : "");
        }).join("");
    }
    function detailPage(d) {
        const rows = filtered(d), hierarchy = explorerFilters(d), cols = state.view === "allocation" ? [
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
        const nodes = groupTree(rows, scopeIds().length !== 1 ? 0 : 1);
        return "<div class=\"stack\">" + summary(d) + coverage(d) +
            card("Rincian anggaran dan realisasi", "Telusuri dari unit kerja hingga detail item. Klik panah untuk membuka hierarki.", "table", "<div class=\"tools\"><input id=\"query\" aria-label=\"Cari kode atau uraian\" placeholder=\"Cari kode, RO, akun atau uraian...\" value=\"" +
            H(state.query) +
            "\"><select id=\"account\" aria-label=\"Jenis belanja\">" +
            options([["all", "Semua jenis belanja"], ...[...new Set(d.rows.map((row) => row.type).filter(Boolean))].sort().map((code) => [code, code + " · " + (typeNames[code] || "Lainnya")])], state.account) +
            "</select><select id=\"level\" aria-label=\"Buka hingga tingkat\">" +
            options([
            [-1, "Tutup semua"],
            [0, "Ringkas"],
            [2, "Buka hingga kegiatan"],
            [4, "Buka hingga RO"],
            [7, "Buka hingga akun"],
            ...(rows.length <= 500 ? [[9, "Buka seluruh item"]] : [])
        ], state.level) +
            "</select><div class=\"seg push\"><button data-view=\"all\" class=\"" +
            (state.view === "all" ? "active" : "") +
            "\">Gabungan</button><button data-view=\"allocation\" class=\"" +
            (state.view === "allocation" ? "active" : "") +
            "\">Alokasi</button><button data-view=\"fa\" class=\"" +
            (state.view === "fa" ? "active" : "") +
            "\">FA Detail</button></div></div><details class=\"explorer-filters\" " + (Object.keys(state.dimensions).length ? "open" : "") +
            "><summary>Filter struktur dan sumber dana</summary><div>" + hierarchy.selectors + "</div></details>" +
            "<div class=\"table-scroll\"><table class=\"tree-table\"><thead><tr><th>Struktur anggaran</th>" +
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
            " item · nominal dalam rupiah</span><span>FA: " +
            H(state.basis) +
            "</span></div>", basisButtons()) +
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
            "</div><div class=\"table-foot\">Capaian tidak diakumulasikan lintas satuan berbeda. Pagu RO ditampilkan per RO, bukan dijumlahkan per indikator.</div>", importLink("Impor output")) +
            notice("Target, capaian output dan capaian PM berbeda. PM tidak boleh otomatis dianggap sama dengan jumlah layanan/produk tanpa definisi indikator.") +
            "</div>";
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
    function exportActive() {
        if (!canDownload) return;
        const d = getData();
        if (state.tab === "budget" && state.basis === "FA Detail") {
            const rows = matchingAccountRows(compareAccounts(d.rows, d.accountReports)).map((account) => {
                const totals = accountTotals([account]);
                return { ...account, period: account.reports.map((report) => report.date).join(", "),
                    balance: totals.balance, paidShare: totals.paidShare, paidShareBasis: totals.paidShareBasis, matched: account.matched ? "Ya" : "Tidak" };
            });
            if (!rows.length) return toast("Tidak ada data untuk diunduh.");
            const fields = ["unit", "period", "program", "activity", "kro", "ro", "component", "subcomponent",
                "account", "accountName", "pagu", "paguReference", "real", "paidShare", "paidShareBasis", "balance", "lock", "reportedBalance", "matched"];
            saveBlob(new Blob([B.csv(rows, fields)], { type: "text/csv;charset=utf-8" }), "PIT-perbandingan-akun-" + state.year + ".csv");
            return;
        }
        if (["monitoring", "freshness"].includes(state.tab)) {
            const rows = filteredMonitoring(monitorData(d)).map((unit) => ({
                kode: unit.code, satker: unit.name, jenis: unit.type, pagu_awal: unit.initial,
                pagu: unit.pagu, realisasi: unit.real, blokir: unit.blocked, sumber_terbit: unit.completeness,
                status_adk: unit.datasets[0].status, status_fa: unit.datasets[1].status, status_output: unit.datasets[2].status,
                tanggal_adk: unit.datasets[0].dates.join(", "), tanggal_fa: unit.datasets[1].dates.join(", "),
                periode_output: unit.datasets[2].dates.join(", ")
            }));
            if (!rows.length) return toast("Tidak ada data untuk diunduh.");
            saveBlob(new Blob([B.csv(rows, Object.keys(rows[0]))], { type: "text/csv;charset=utf-8" }),
                (simulation ? "PIT-Simulasi-" : "PIT-") + state.tab + "-" + state.year + ".csv");
            return;
        }
        const r = state.tab === "output" ? d.outputs : state.tab === "pm" ? d.pm : state.tab === "detail" ? filtered(d) : d.rows, keys = state.tab === "output" ? [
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
        if (a === b) return toast("Pilih dua tanggal yang berbeda.");
        const old = getData(b), cur = getData(a), union = new Map();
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
        state.level = scopeIds().length !== 1 ? 0 : 3;
        state.query = "";
    }
    function switchTab(key) {
        if (!tabs.some((t) => t[0] === key)) return;
        clearTimeout(typingTimer);
        state.tab = key;
        render();
    }
    for (const [id, control] of Object.entries({
        year: "taYear",
        type: "taType",
        outputMonth: "taOutputPeriod",
        month: "taPeriod",
        version: "taVersion"
    })) $(control).addEventListener("change", (e) => {
        const v = e.target.value;
        state[id] = ["year", "month", "outputMonth"].includes(id) ? Number(v) : v;
        if (id === "year" && !simulation) {
            const url = new URL(location.href);
            url.searchParams.set("ta", state.year);
            url.searchParams.delete("revisi");
            location.assign(url);
            return;
        }
        if (id === "year" || id === "type") {
            state.version = "asof";
            resetTree();
        }
        render();
    });
    $("taScopeSearch").addEventListener("input", renderScopeOptions);
    $("taScope").addEventListener("change", ({ target }) => {
        if (target.name !== "budget-satker") return;
        const code = target.value;
        state.satkers = central ? (target.checked ? [...state.satkers, code] : state.satkers.filter((item) => item !== code)) : [code];
        state.monitorPage = 1;
        resetTree();
        render();
        if (central) [...$("taScope").querySelectorAll("input")].find((input) => input.value === code)?.focus();
        else $("taScopePicker").open = false;
    });
    $("taAligned").addEventListener("change", ({ target }) => {
        state.aligned = target.checked;
        render();
    });
    $("taExact").addEventListener("change", ({ target }) => {
        state.exact = target.checked;
        render();
    });
    $("taReset").addEventListener("click", () => {
        Object.assign(state, { year: simulation ? years[0] : loadedYear, type: "all", satkers: defaultScope(), month: 0, outputMonth: 0,
            version: "asof", aligned: false, exact: false, basis: defaultBasis, account: "all", dimensions: {}, monitorPage: 1 });
        $("taScopeSearch").value = "";
        resetTree();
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
            state.satkers = [D.units.find((unit) => unit.id === ds.unit)?.ownerCode].filter(Boolean);
            state.type = "all";
            state.version = "asof";
            resetTree();
            switchTab("detail");
            return;
        }
        if (ds.basis) {
            state.basis = ds.basis;
            if (ds.basis === "FA Detail" && state.tab === "detail") {
                switchTab("budget");
                return;
            }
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
        if (ds.satker) {
            state.satkers = [ds.satker];
            state.type = "all";
            switchTab("overview");
            return;
        }
        if (ds.category) {
            state.account = ds.category;
            switchTab("detail");
            return;
        }
        if (ds.monitorPage) {
            state.monitorPage = Number(ds.monitorPage);
            render();
            return;
        }
        switch (ds.act) {
            case "clear-scope":
                state.satkers = [];
                state.monitorPage = 1;
                resetTree();
                render();
                $("taScopePicker").open = false;
                $("taScopeSummary").focus();
                break;
            case "compare-selected":
                compareDates($("revisionTo").value, $("revisionFrom").value);
                break;
            case "latest":
                state.version = "asof";
                render();
                break;
            case "account-collapse":
                state.expanded.clear();
                state.level = -1;
                render();
                root.querySelector('[data-act="account-collapse"]')?.focus();
                break;
            case "account-expand":
                state.expanded.clear();
                state.level = 4;
                render();
                root.querySelector('[data-act="account-expand"]')?.focus();
                break;
            case "close-modal":
                $("taModal").close();
                break;
        }
    });
    root.addEventListener("change", (e) => {
        if (e.target.dataset.dimension) {
            const field = e.target.dataset.dimension;
            if (e.target.value) state.dimensions[field] = e.target.value;
            else delete state.dimensions[field];
            const index = explorerDimensions.findIndex(([key]) => key === field);
            for (const [key] of explorerDimensions.slice(index + 1)) delete state.dimensions[key];
            render();
            root.querySelector('[data-dimension="' + field + '"]')?.focus();
        }
        if (e.target.id === "account") {
            state.account = e.target.value;
            render();
        }
        if (e.target.id === "monitorSort" || e.target.id === "maxAge") {
            state[e.target.id] = e.target.id === "maxAge" ? Number(e.target.value) : e.target.value;
            state.monitorPage = 1;
            render();
        }
        if (e.target.id === "level") {
            state.level = Number(e.target.value);
            state.expanded.clear();
            render();
        }
    });
    let typingTimer;
    root.addEventListener("input", (e) => {
        if (e.target.id === "monitorQuery") {
            const value = e.target.value;
            clearTimeout(typingTimer);
            typingTimer = setTimeout(() => {
                state.monitorQuery = value;
                state.monitorPage = 1;
                render();
                $("monitorQuery")?.focus();
                $("monitorQuery")?.setSelectionRange(value.length, value.length);
            }, 180);
        }
        if (e.target.id === "query") {
            const value = e.target.value;
            clearTimeout(typingTimer);
            typingTimer = setTimeout(() => {
                state.query = value;
                if (state.tab === "budget" && state.basis === "FA Detail" && state.level < 0) state.level = 0;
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
