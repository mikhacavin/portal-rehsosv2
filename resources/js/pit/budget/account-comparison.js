import { allOrNull } from "./model.js";

const dimensions = ["unit", "program", "activity", "kro", "ro", "component", "subcomponent", "account"];

function accountPath(row) {
    const codes = Object.fromEntries(dimensions.map((field) => [field, String(row[field] ?? "").trim().toUpperCase()]));
    for (const [field, parent] of [["activity", "program"], ["ro", "kro"], ["subcomponent", "component"]]) {
        const prefix = codes[parent] + ".";
        if (codes[parent] && codes[field].startsWith(prefix)) codes[field] = codes[field].slice(prefix.length);
    }
    return codes;
}

export function compareAccounts(allocations, reports) {
    const accounts = new Map();
    const append = (row, source) => {
        const path = accountPath(row);
        const complete = Object.values(path).every(Boolean);
        const key = JSON.stringify(complete ? path : [source, row.unit, row.key]);
        if (!accounts.has(key)) accounts.set(key, { key, path, items: [], reports: [] });
        accounts.get(key)[source].push(row);
    };
    for (const row of allocations) if (row.pagu != null) append(row, "items");
    for (const row of reports) append(row, "reports");

    return [...accounts.values()].map(({ key, path, items, reports }) => {
        const label = { ...items[0], ...reports[0] };
        return {
            ...label,
            ...path,
            key,
            items,
            reports,
            pagu: allOrNull(items, "pagu"),
            paguReference: allOrNull(reports, "paguReference"),
            real: allOrNull(reports, "cumulative"),
            lock: allOrNull(reports, "lock"),
            reportedBalance: allOrNull(reports, "reportedBalance"),
            matched: items.length > 0 && reports.length === 1 && Object.values(path).every(Boolean),
        };
    }).sort((a, b) => a.key.localeCompare(b.key));
}

export function accountTotals(accounts) {
    const allocated = accounts.filter((row) => row.items.length);
    const reported = accounts.filter((row) => row.reports.length);
    const matched = accounts.filter((row) => row.matched).length;
    const pagu = allOrNull(allocated, "pagu");
    const real = allOrNull(reported, "real");
    const paguReference = allOrNull(reported, "paguReference");
    const paired = matched > 0 && matched === accounts.length;
    const paidShareBasis = real == null ? null : paired && pagu > 0 ? "ADK" : paguReference > 0 ? "eFA" : null;
    const denominator = paidShareBasis === "ADK" ? pagu : paguReference;
    return {
        paidShare: paidShareBasis ? real / denominator * 100 : null,
        paidShareBasis,
        pagu,
        paguReference,
        real,
        balance: paired && pagu != null && real != null ? pagu - real : null,
        lock: allOrNull(reported, "lock"),
        reportedBalance: allOrNull(reported, "reportedBalance"),
        matched,
        allocated: allocated.length,
        reported: reported.length,
    };
}
