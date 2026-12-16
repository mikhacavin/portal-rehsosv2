export function bindBudgetImport() {
    const form = document.querySelector("[data-budget-upload]");
    if (!form) return;

    const { source, work_unit_id: unit, effective_date: date, year, kind, label } = form.elements;
    const nativeActions = form.querySelector("[data-native-actions]");
    const result = form.querySelector("[data-file-result]");
    const inspect = form.querySelector("[data-inspect-file]");
    const submit = form.querySelector("[type=submit]");
    const field = (selector, visible) => {
        for (const container of form.querySelectorAll(selector)) {
            container.hidden = !visible;
            for (const control of container.querySelectorAll("input, select")) control.disabled = !visible;
        }
    };
    const format = () => form.elements.format.value;
    let inspection;

    function refresh() {
        const selected = format();
        const native = selected !== "template";
        const allocation = selected === "sakti" || (!native && kind.value === "allocation");
        nativeActions.hidden = !native;
        field("[data-template-field], [data-year-field], [data-template-links]", !native);
        field("[data-date-field]", selected !== "efa");
        field("[data-allocation-field]", allocation);
        field("[data-basis-field]", !native && kind.value === "fa");
        year.required = !native;
        date.required = selected !== "efa";
        label.required = allocation;
        form.querySelector("[data-date-label]").textContent = allocation ? "Tanggal berlaku versi" : "Tanggal akhir bulan laporan";
        form.querySelector("#budget-file-help").textContent = {
            sakti: "Maksimal 5 MB. Arsip gabungan diproses oleh Admin PP untuk satu satker tujuan.",
            efa: "Maksimal 5 MB. Tahun, periode, dan kode satker dibaca dari laporan.",
            template: "Maksimal 5 MB. Isi kolom satker_code pada setiap baris.",
        }[selected];
        source.accept = { sakti: ".rar,.s25,.s26,.s27,.s28,.s29,.s30,.s31", efa: ".xlsx", template: ".csv,.json" }[selected];
        inspect.disabled = !source.files.length || (unit && !unit.value);
        submit.disabled = native && !inspection;
    }

    function message(text, kind = "") {
        const notice = document.createElement("p");
        notice.className = "notice" + (kind ? " " + kind : "");
        notice.textContent = text;
        result.replaceChildren(notice);
    }

    function reset() {
        inspection?.abort();
        inspection = null;
        result.replaceChildren();
        refresh();
    }

    form.addEventListener("change", (event) => {
        if (event.target.name === "format") source.value = "";
        if (["format", "source", "work_unit_id", "kind"].includes(event.target.name)) reset();
    });

    inspect.addEventListener("click", async () => {
        inspection?.abort();
        const request = new AbortController();
        inspection = request;
        inspect.disabled = true;
        submit.disabled = true;
        message("Memeriksa struktur dan identitas berkas…");
        try {
            const body = new FormData(form);
            const response = await fetch(form.dataset.inspect, { method: "POST", body, signal: request.signal, headers: { Accept: "application/json" } });
            const data = await response.json();
            if (inspection !== request) return;
            if (!response.ok) throw new Error(Object.values(data.errors ?? {}).flat()[0] || "Berkas belum dapat diperiksa.");
            const period = data.date ? " · Periode " + data.date.split("-").reverse().join("/") : "";
            const notice = "Satker " + data.code + " · TA " + data.year + period + " · " +
                data.count.toLocaleString("id-ID") + " baris. " + data.warnings.join(" ");
            message(notice);
            submit.disabled = false;
        } catch (error) {
            if (inspection !== request || error.name === "AbortError") return;
            inspection = null;
            message(error.message, "error");
            submit.disabled = true;
        } finally {
            if (inspection === request || inspection === null) inspect.disabled = !source.files.length || (unit && !unit.value);
        }
    });
    refresh();
}
