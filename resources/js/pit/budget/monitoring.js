import { allOrNull, endMonth, reconcile, sum } from "./model.js";

export function workUnitMonitoring(data, result, year, referenceDates, maxAge) {
    return data.workUnits.flatMap((unit) => {
        const coverage = result.coverage.filter((entry) => entry.unit.ownerCode === unit.code);
        if (!coverage.length) return [];
        const ids = new Set(coverage.map((entry) => entry.unit.id));
        const rows = result.rows.filter((row) => ids.has(row.unit));
        const datasets = [["allocation", "allocation"], ["fa", "fa"], ["output", "outputs"]].map(([kind, key]) => {
            const snapshots = coverage.map((entry) => entry[key]).filter(Boolean);
            const dates = [...new Set(snapshots.map((snapshot) => snapshot.date))].sort();
            const batch = data.batches.filter((entry) => entry.year === year && ids.has(entry.unit) && entry.kind === kind)
                .sort((a, b) => b.date.localeCompare(a.date))[0];
            const age = (Date.parse(referenceDates[kind]) - Date.parse(dates[0])) / 86400000;
            const review = ["Draft", "Menunggu Validasi", "Perlu Perbaikan"].includes(batch?.status) ? batch.status : null;
            const published = snapshots.length === coverage.length;
            const stale = key !== "allocation" && age > maxAge;
            const status = review ?? (!snapshots.length ? "Belum Upload" : !published ? "Terbit Sebagian" : stale ? "Perlu Pembaruan" : "Dipublikasikan");
            return { snapshots, dates, status, published, stale: published && stale, batch };
        });
        const accountRows = result.accountReports.filter((row) => ids.has(row.unit));
        const reported = datasets[1].published && accountRows.length > 0;
        return [{
            ...unit,
            datasets,
            rows,
            initial: datasets[0].published ? allOrNull(rows.filter((row) => row.initial != null), "initial") : null,
            pagu: datasets[0].published ? allOrNull(rows.filter((row) => row.pagu != null), "pagu") : null,
            blocked: datasets[0].published ? allOrNull(rows.filter((row) => row.pagu != null), "blokir") : null,
            real: reported ? allOrNull(accountRows, "cumulative") :
                datasets[1].published ? allOrNull(rows.filter((row) => row.pagu != null || row.real != null), "real") : null,
            faPagu: reported ? allOrNull(accountRows, "paguReference") : null,
            faBalance: reported ? allOrNull(accountRows, "reportedBalance") : null,
            completeness: datasets.filter((source) => source.published).length,
            updated: datasets.flatMap((source) => source.dates).sort().at(-1)
        }];
    });
}

export function executiveTotals(units) {
    const aggregate = (rows, field) => rows.length ? sum(rows, field) : null;
    const budget = units.filter((unit) => unit.pagu != null && unit.initial != null);
    const financial = units.filter((unit) => unit.real != null);
    const applicable = (unit) => unit.faPagu ?? unit.pagu;
    const comparable = financial.filter((unit) => applicable(unit) != null);
    const gross = (unit) => unit.faBalance ?? (applicable(unit) - unit.real);
    const initial = aggregate(budget, "initial"), pagu = aggregate(budget, "pagu");
    return {
        initial,
        pagu,
        change: initial == null || pagu == null ? null : pagu - initial,
        blocked: aggregate(budget, "blocked"),
        real: aggregate(financial, "real"),
        applicablePagu: aggregate(comparable.map((unit) => ({ pagu: applicable(unit) })), "pagu"),
        applicableReal: aggregate(comparable, "real"),
        gross: aggregate(comparable.map((unit) => ({ gross: gross(unit) })), "gross"),
        coverage: [budget.length, financial.length, comparable.length]
    };
}

export function monthlyTrend(data, year, scope, basis, type, end) {
    return Array.from({ length: end }, (_, index) => {
        const financial = endMonth(year, index + 1);
        const result = reconcile(data, year, scope, financial, basis, type, { financial, exactFinancial: true });
        const included = result.coverage.filter((unit) => unit.fa).map((unit) => unit.unit.id).sort();
        const rows = result.rows.filter((row) => included.includes(row.unit) && (row.pagu != null || row.real != null));
        const reports = result.accountReports;
        return { financial, included, real: reports.length ? allOrNull(reports, "cumulative") : allOrNull(rows, "real") };
    }).map((point, index, points) => {
        const previous = points[index - 1];
        return { ...point, movement: previous?.real != null && point.real != null &&
            previous.included.join(",") === point.included.join(",") ? point.real - previous.real : null };
    });
}
