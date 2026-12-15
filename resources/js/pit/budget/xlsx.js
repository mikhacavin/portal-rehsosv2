/* Minimal first-sheet XLSX reader: Open XML values only, local browser, no macros/formula execution.
Uses native raw deflate for ZIP members; strict bounds. */
import { matrixToRows } from "./model.js";
const crcTable = Uint32Array.from({ length: 256 }, (_, value) => {
    for (let i = 0; i < 8; i++) value = value & 1 ? 0xedb88320 ^ (value >>> 1) : value >>> 1;
    return value;
});

function checksum(bytes) {
    let crc = 0xffffffff;
    for (const byte of bytes) crc = crcTable[(crc ^ byte) & 0xff] ^ (crc >>> 8);
    return (crc ^ 0xffffffff) >>> 0;
}

export async function readXlsx(file) {
    if (file.size > 15 * 1024 * 1024) throw Error("Ukuran XLSX melebihi 15 MB.");
    const b = new Uint8Array(await file.arrayBuffer()), v = new DataView(b.buffer), u16 = (o) => v.getUint16(o, true), u32 = (o) => v.getUint32(o, true), dec = new TextDecoder();
    let e = -1;
    for (let i = b.length - 22; i >= Math.max(0, b.length - 65557); i--) {
        if (u32(i) === 0x6054b50 && i + 22 + u16(i + 20) === b.length) {
            e = i;
            break;
        }
    }
    if (e < 0) throw Error("Bukan XLSX ZIP yang valid.");
    let n = u16(e + 10), pos = u32(e + 16);
    if (n > 2500) throw Error("ZIP terlalu banyak entri.");
    if (u16(e + 4) !== 0 || u16(e + 6) !== 0 || u16(e + 8) !== n || pos + u32(e + 12) !== e)
        throw Error("Direktori ZIP tidak valid.");
    const map = new Map();
    let total = 0;
    for (let i = 0; i < n; i++) {
        if (pos + 46 > b.length || u32(pos) !== 33639248) throw Error("Direktori ZIP tidak valid.");
        const method = u16(pos + 10), flag = u16(pos + 8), size = u32(pos + 20), out = u32(pos + 24), nameLen = u16(pos + 28), extra = u16(pos + 30), comment = u16(pos + 32), offset = u32(pos + 42), name = dec.decode(b.slice(pos + 46, pos + 46 + nameLen));
        if (pos + 46 + nameLen + extra + comment > e || map.has(name)) throw Error("Direktori ZIP rusak atau berisi entri duplikat.");
        total += out;
        if (total > 80 * 1024 * 1024 || out > 30 * 1024 * 1024 || flag & 1) throw Error("Paket terlampau besar atau terenkripsi.");
        map.set(name, {
            method,
            size,
            out,
            offset,
            crc: u32(pos + 16)
        });
        pos += 46 + nameLen + extra + comment;
    }
    async function get(name) {
        const z = map.get(name);
        if (!z) return null;
        const o = z.offset;
        if (o + 30 > b.length || u32(o) !== 67324752) throw Error("Header lokal ZIP salah.");
        const start = o + 30 + u16(o + 26) + u16(o + 28);
        if (start + z.size > b.length) throw Error("ZIP rusak.");
        const data = b.slice(start, start + z.size);
        let raw;
        if (z.method === 0) raw = data;
        else if (z.method === 8) {
            const reader = new Blob([data]).stream().pipeThrough(new DecompressionStream("deflate-raw")).getReader();
            const chunks = [];
            let bytes = 0;
            while (true) {
                const { done, value } = await reader.read();
                if (done) break;
                bytes += value.byteLength;
                if (bytes > z.out || bytes > 30 * 1024 * 1024) {
                    await reader.cancel();
                    throw Error("Dekompresi melampaui ukuran.");
                }
                chunks.push(value);
            }
            raw = new Uint8Array(await new Blob(chunks).arrayBuffer());
        } else throw Error("Metode kompresi tidak didukung.");
        if (raw.length !== z.out || checksum(raw) !== z.crc) throw Error("Ukuran atau checksum entri tidak sesuai.");
        return dec.decode(raw);
    }
    const xml = (s) => {
        if (!s || /<!DOCTYPE|<!ENTITY/i.test(s)) throw Error("XML tidak valid.");
        const d = new DOMParser().parseFromString(s, "application/xml");
        if (d.querySelector("parsererror")) throw Error("XML rusak.");
        return d;
    };
    const by = (x, name) => Array.from(x.getElementsByTagNameNS("*", name));
    const wb = xml(await get("xl/workbook.xml")), rel = xml(await get("xl/_rels/workbook.xml.rels")), first = by(wb, "sheet")[0];
    if (!first) throw Error("Tidak ada worksheet.");
    const rid = first.getAttributeNS("http://schemas.openxmlformats.org/officeDocument/2006/relationships", "id") || first.getAttribute("r:id");
    let target = by(rel, "Relationship").find((x) => x.getAttribute("Id") === rid)?.getAttribute("Target");
    if (!target || target.includes("..") || target.includes(":")) throw Error("Worksheet tidak valid.");
    target = target.startsWith("/") ? target.slice(1) : "xl/" + target;
    const st = await get("xl/sharedStrings.xml"), strings = st ? by(xml(st), "si").map((si) => by(si, "t").map((t) => t.textContent).join("")) : [], sheet = xml(await get(target)), rows = [];
    const col = (s) => {
        let i = 0;
        for (const c of s) i = i * 26 + c.charCodeAt(0) - 64;
        return i - 1;
    };
    for (const row of by(sheet, "row")) {
        const cells = [];
        for (const cell of by(row, "c")) {
            const address = cell.getAttribute("r") || "", m = address.match(/^([A-Z]+)\d+$/);
            if (!m) continue;
            const ix = col(m[1]);
            if (ix >= 200) throw Error("Kolom XLSX terlalu banyak.");
            if (cells[ix] !== undefined) throw Error("Alamat sel XLSX duplikat.");
            const t = cell.getAttribute("t"), val = by(cell, "v")[0]?.textContent ?? "";
            cells[ix] = t === "s" ? strings[Number(val)] ?? "" : t === "inlineStr" ? by(cell, "t").map((x) => x.textContent).join("") : val;
        }
        if (cells.some((s) => String(s ?? "").trim())) rows.push(Array.from({ length: cells.length }, (_, i) => cells[i] ?? ""));
        if (rows.length > 20001) throw Error("Maksimal 20.000 baris data.");
    }
    return matrixToRows(rows);
}
