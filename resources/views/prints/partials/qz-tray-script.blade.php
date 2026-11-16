{{-- Cetak langsung ke printer lewat QZ Tray. Halaman print tidak memuat Vite/Alpine, jadi skrip ini mandiri.
     Dokumen dikirim sebagai teks RAW (ESC/P) ke dot-matrix LX-310, sama seperti Alisan_Code: printer memakai
     font bawaannya sendiri sehingga huruf tidak mengecil dan layout tidak rusak seperti mode HTML QZ.
     Teks disusun otomatis dari layout halaman (kolom flex, tabel, garis) menjadi baris lebar tetap. --}}
<script src="{{ asset('qz-tray.js') }}"></script>
<script>
// Tanda tangan digital: QZ Tray mempercayai situs ini (tanpa dialog "Untrusted website") bila sertifikatnya
// dipasang sebagai override.crt di PC. Bila sertifikat belum dibuat di server, cetak tetap jalan tanpa tanda tangan.
if (window.qz) {
    const qzCsrf = @json(csrf_token());
    let qzSigned = null;

    qz.security.setCertificatePromise((resolve) => {
        fetch(@json(route('qz.certificate')), { credentials: 'same-origin', cache: 'no-store' })
            .then((r) => (r.ok ? r.text() : ''))
            .catch(() => '')
            .then((cert) => { qzSigned = !!cert; resolve(cert || undefined); });
    });

    qz.security.setSignatureAlgorithm('SHA512');
    qz.security.setSignaturePromise((toSign) => (resolve, reject) => {
        if (qzSigned === false) return resolve();
        fetch(@json(route('qz.sign')), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'text/plain', 'X-CSRF-TOKEN': qzCsrf },
            body: JSON.stringify({ request: toSign }),
        })
            .then((r) => (r.ok ? r.text() : Promise.reject(new Error('Gagal tanda tangan QZ (HTTP ' + r.status + ')'))))
            .then(resolve, reject);
    });
}

const QZ_RAW_SKIP = '.toolbar, .no-print, .noprint, .tearline, .qz-preview, button, script, style, noscript';
const QZ_RAW_COLS = { 10: 78, 12: 94, 17: 134 };

function qzAscii(s) {
    return String(s)
        .normalize('NFD').replace(/[̀-ͯ]/g, '')
        .replace(/[‘’]/g, "'").replace(/[“”]/g, '"').replace(/[–—]/g, '-')
        .replace(/[ \t]/g, ' ')
        .replace(/[^\x20-\x7e\n]/g, '?');
}

function qzCollapse(s) {
    return qzAscii(s).replace(/ +/g, ' ').trim();
}

function qzWrap(text, w) {
    const out = [];
    let line = '';
    for (let word of qzCollapse(text).split(' ').filter(Boolean)) {
        while (word.length > w) {
            if (line) { out.push(line); line = ''; }
            out.push(word.slice(0, w));
            word = word.slice(w);
        }
        if (!word) continue;
        if (!line) line = word;
        else if (line.length + 1 + word.length <= w) line += ' ' + word;
        else { out.push(line); line = word; }
    }
    if (line) out.push(line);
    return out;
}

function qzAlign(s, w, align) {
    s = s.slice(0, w);
    const space = w - s.length;
    if (align === 'right' || align === 'end') return ' '.repeat(space) + s;
    if (align === 'center') {
        const left = Math.floor(space / 2);
        return ' '.repeat(left) + s + ' '.repeat(space - left);
    }
    return s + ' '.repeat(space);
}

function qzIsDash(line) {
    return /^-+$/.test(line.trim());
}

function qzPushDash(lines, w) {
    if (!lines.length || !qzIsDash(lines[lines.length - 1])) lines.push('-'.repeat(w));
}

function qzHasBorder(cs, side) {
    return cs['border' + side + 'Style'] !== 'none' && parseFloat(cs['border' + side + 'Width']) > 0;
}

function qzSkipped(el) {
    return el.matches(QZ_RAW_SKIP) || getComputedStyle(el).display === 'none';
}

class QzTextLayout {
    constructor(root, cols) {
        const cs = getComputedStyle(root);
        const inner = root.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
        this.root = root;
        this.cols = cols;
        // Konversi px layar -> jumlah kolom karakter, proporsional terhadap lebar dokumen.
        // Jendela yang sangat sempit (mis. popup kecil) dianggap selebar kertas agar tidak salah skala.
        this.scale = cols / Math.max(600, inner);
    }

    // Lebar alami konten: dihitung tanpa perataan/space-between yang mengisi seluruh lebar.
    measure(node, w) {
        const prev = this.measuring;
        this.measuring = true;
        try {
            // Garis pemisah selalu selebar ruang yang tersedia, jadi tidak ikut menentukan lebar.
            return Math.max(0, ...this.node(node, w).filter((l) => !qzIsDash(l)).map((l) => l.length));
        } finally {
            this.measuring = prev;
        }
    }

    toCols(px) {
        return Math.round((parseFloat(px) || 0) * this.scale);
    }

    render() {
        return this.flow(this.root, this.cols);
    }

    node(node, w) {
        if (node.nodeType === Node.TEXT_NODE) return qzWrap(node.textContent, w);
        return this.block(node, w);
    }

    block(el, w) {
        const cs = getComputedStyle(el);
        const lines = [];
        const empty = qzCollapse(el.innerText || '') === '';

        if (parseFloat(cs.marginTop) >= 10) lines.push('');

        if (empty) {
            // Elemen kosong bergaris = garis tanda tangan / pemisah.
            if (qzHasBorder(cs, 'Top') || qzHasBorder(cs, 'Bottom')) {
                if (parseFloat(cs.marginTop) >= 20) lines.push('', '');
                qzPushDash(lines, w);
            }
            return lines;
        }

        if (qzHasBorder(cs, 'Top')) qzPushDash(lines, w);

        let body;
        if (cs.display === 'table') body = this.table(el, w);
        else if (cs.display.includes('flex') && !cs.flexDirection.startsWith('column')) body = this.flexRow(el, w);
        else body = this.flow(el, w);
        for (const line of body) {
            if (qzIsDash(line) && lines.length && qzIsDash(lines[lines.length - 1])) continue;
            lines.push(line);
        }

        if (qzHasBorder(cs, 'Bottom')) qzPushDash(lines, w);
        return lines;
    }

    isBlockish(el) {
        const d = getComputedStyle(el).display;
        return !d.startsWith('inline');
    }

    flow(el, w) {
        const cs = getComputedStyle(el);
        const align = this.measuring ? 'left' : cs.textAlign;
        const spaced = parseFloat(cs.letterSpacing) >= 4;
        const lines = [];
        let buffer = '';

        const flush = () => {
            for (let part of buffer.split('\n')) {
                part = qzCollapse(part);
                if (!part) continue;
                if (spaced && part.length * 2 - 1 <= w) part = part.split('').join(' ');
                for (const line of qzWrap(part, w)) lines.push(qzAlign(line, w, align).trimEnd());
            }
            buffer = '';
        };

        for (const child of el.childNodes) {
            if (child.nodeType === Node.TEXT_NODE) {
                const text = child.textContent;
                buffer += cs.textTransform === 'uppercase' ? text.toUpperCase() : text;
                continue;
            }
            if (child.nodeType !== Node.ELEMENT_NODE || qzSkipped(child)) continue;
            if (child.tagName === 'BR') { buffer += '\n'; continue; }
            if (this.isBlockish(child)) {
                flush();
                lines.push(...this.block(child, w));
            } else {
                buffer += ' ' + child.innerText + ' ';
            }
        }
        flush();
        return lines;
    }

    flexRow(el, w) {
        const cs = getComputedStyle(el);
        const items = [...el.childNodes].filter((n) =>
            n.nodeType === Node.ELEMENT_NODE ? !qzSkipped(n) : n.nodeType === Node.TEXT_NODE && qzCollapse(n.textContent)
        );
        if (!items.length) return [];

        const gap = Math.max(cs.justifyContent === 'space-between' ? 2 : 1, this.toCols(cs.columnGap));
        const gaps = gap * (items.length - 1);
        const info = items.map((item) => {
            const ics = item.nodeType === Node.ELEMENT_NODE ? getComputedStyle(item) : null;
            const fixed = ics && ics.flexGrow === '0' && ics.flexShrink === '0';
            let natural = this.measure(item, w);
            if (fixed) natural = Math.min(w, Math.max(natural, this.toCols(item.getBoundingClientRect().width)));
            else if (ics) natural = Math.max(natural, Math.min(w, this.toCols(ics.minWidth)));
            return { item, natural, fixed, grow: ics ? parseFloat(ics.flexGrow) || 0 : 0 };
        });

        let widths = info.map((i) => i.natural);
        const avail = Math.max(items.length, w - gaps);
        if (widths.reduce((a, b) => a + b, 0) > avail) {
            // Bagi rata: item kecil tetap utuh, sisanya dibagi ke item besar (dibungkus ke baris berikut).
            widths = new Array(info.length).fill(0);
            let left = avail;
            const order = info.map((_, i) => i).sort((a, b) => info[a].natural - info[b].natural);
            order.forEach((idx, n) => {
                const share = Math.floor(left / (order.length - n));
                widths[idx] = Math.max(1, Math.min(info[idx].natural, share));
                left -= widths[idx];
            });
        }

        let extra = avail - widths.reduce((a, b) => a + b, 0);
        const growers = info.map((i, idx) => (i.grow > 0 ? idx : -1)).filter((i) => i >= 0);
        if (extra > 0 && growers.length) {
            growers.forEach((idx, n) => {
                const add = Math.floor(extra / (growers.length - n));
                widths[idx] += add;
                extra -= add;
            });
        }

        const columns = info.map((i, idx) => this.node(i.item, widths[idx]).map((l) => qzAlign(l, widths[idx], 'left')));
        const height = Math.max(...columns.map((c) => c.length));
        // Kolom yang diakhiri garis (tanda tangan) diratakan bawah supaya garisnya sejajar.
        columns.forEach((col, idx) => {
            if (col.length && col.length < height && qzIsDash(col[col.length - 1])) {
                col.splice(col.length - 1, 0, ...new Array(height - col.length).fill(' '.repeat(widths[idx])));
            }
        });
        const between = new Array(items.length - 1).fill(gap);
        let lead = 0;
        if (extra > 0 && !this.measuring) {
            if (cs.justifyContent === 'space-between' && items.length > 1) {
                between.forEach((_, i) => { between[i] += Math.floor(extra / between.length) + (i < extra % between.length ? 1 : 0); });
            } else if (cs.justifyContent === 'center') {
                lead = Math.floor(extra / 2);
            } else if (['flex-end', 'end', 'right'].includes(cs.justifyContent)) {
                lead = extra;
            }
        }

        const lines = [];
        for (let r = 0; r < height; r++) {
            let line = ' '.repeat(lead);
            columns.forEach((col, idx) => {
                line += col[r] ?? ' '.repeat(widths[idx]);
                if (idx < between.length) line += ' '.repeat(between[idx]);
            });
            lines.push(line.trimEnd());
        }
        return lines;
    }

    cellText(cell) {
        return (cell.innerText || '').split('\n').map((part) =>
            // "N A M A   B A R A N G" -> "NAMA BARANG" supaya kolom tidak boros.
            qzAscii(part).split(/ {2,}/).map((word) =>
                word.split(' ').every((t) => t.length <= 1) ? word.replace(/ /g, '') : word
            ).join(' ')
        ).map(qzCollapse).filter(Boolean);
    }

    table(table, w) {
        const rows = [...table.rows].filter((row) => !qzSkipped(row));
        const grid = rows.map((row) => [...row.cells].filter((c) => !qzSkipped(c)).map((cell) => ({
            text: this.cellText(cell),
            span: cell.colSpan || 1,
            align: getComputedStyle(cell).textAlign,
        })));
        const nCols = Math.max(1, ...grid.map((cells) => cells.reduce((a, c) => a + c.span, 0)));

        const natural = new Array(nCols).fill(1);
        const leftAligned = new Array(nCols).fill(false);
        grid.forEach((cells) => {
            let col = 0;
            cells.forEach((cell) => {
                if (cell.span === 1) {
                    natural[col] = Math.max(natural[col], ...cell.text.map((t) => t.length));
                    if (cell.align === 'left' || cell.align === 'start') leftAligned[col] = true;
                }
                col += cell.span;
            });
        });

        const total = (sep) => natural.reduce((a, b) => a + b, 0) + sep * (nCols - 1);
        const sep = total(2) <= w ? 2 : 1;
        const widths = [...natural];
        while (widths.reduce((a, b) => a + b, 0) + sep * (nCols - 1) > w) {
            const max = Math.max(...widths);
            if (max <= 4) break;
            widths[widths.indexOf(max)]--;
        }
        const parent = table.parentElement;
        const used = widths.reduce((a, b) => a + b, 0) + sep * (nCols - 1);
        if (used < w && !this.measuring && parent && table.offsetWidth >= parent.clientWidth * 0.9) {
            // Tabel selebar halaman: sisa ruang diberikan ke kolom teks terlebar (biasanya nama barang).
            let target = -1;
            widths.forEach((width, i) => { if (leftAligned[i] && (target < 0 || width > widths[target])) target = i; });
            widths[target < 0 ? nCols - 1 : target] += w - used;
        }
        const tableWidth = Math.min(w, widths.reduce((a, b) => a + b, 0) + sep * (nCols - 1));

        const lines = [];
        rows.forEach((row, r) => {
            const first = row.cells[0];
            const ccs = first ? getComputedStyle(first) : null;
            const boxed = ccs && qzHasBorder(ccs, 'Left');
            const isHead = row.parentElement.tagName === 'THEAD' || (first && first.tagName === 'TH');
            const isFoot = row.parentElement.tagName === 'TFOOT';
            const cells = grid[r];

            if (ccs && (boxed ? r === 0 || isFoot : qzHasBorder(ccs, 'Top'))) qzPushDash(lines, tableWidth);

            // Baris kosong pengisi (filler) dilewati: tinggi lembar sudah diatur lewat form feed,
            // yang dipertahankan hanya garis border-nya (mis. baris .sep).
            if (cells.some((c) => c.text.length)) {
                let col = 0;
                const blocks = cells.map((cell) => {
                    const width = widths.slice(col, col + cell.span).reduce((a, b) => a + b, 0) + sep * (cell.span - 1);
                    col += cell.span;
                    const wrapped = cell.text.flatMap((t) => qzWrap(t, width));
                    return { width, lines: wrapped.map((l) => qzAlign(l, width, cell.align)) };
                });
                const height = Math.max(1, ...blocks.map((b) => b.lines.length));
                for (let i = 0; i < height; i++) {
                    lines.push(blocks.map((b) => b.lines[i] ?? ' '.repeat(b.width)).join(' '.repeat(sep)).trimEnd());
                }
            }

            const last = r === rows.length - 1;
            if (ccs && (boxed ? isHead || last : qzHasBorder(ccs, 'Bottom'))) qzPushDash(lines, tableWidth);
        });
        return lines;
    }
}

function buildQZText(options = {}) {
    const { cpi = 10, width = null } = options;
    const root = document.querySelector('.sheet, .receipt') || document.body;
    const cols = width || QZ_RAW_COLS[cpi] || QZ_RAW_COLS[10];
    const lines = new QzTextLayout(root, cols).render();
    while (lines.length && lines[0] === '') lines.shift();
    while (lines.length && lines[lines.length - 1] === '') lines.pop();
    return lines.join('\n');
}

function previewQZText(options = {}) {
    document.querySelector('.qz-preview')?.remove();
    const overlay = document.createElement('div');
    overlay.className = 'qz-preview';
    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(15,23,42,.6);z-index:9999;overflow:auto;padding:24px';
    overlay.innerHTML = '<div style="max-width:max-content;margin:0 auto;background:#fff;padding:12px 16px;border-radius:6px">'
        + '<div style="text-align:right;margin-bottom:8px"><button type="button">Tutup preview</button></div>'
        + '<pre style="margin:0;font:14px/1.25 \'Courier New\',monospace;white-space:pre;border:1px dashed #94a3b8;padding:8px"></pre></div>';
    overlay.querySelector('pre').textContent = buildQZText(options);
    overlay.querySelector('button').onclick = () => overlay.remove();
    document.body.appendChild(overlay);
}

const QZ_DOT_MATRIX = /LX-?310/i;
const QZ_THERMAL = /thermal|receipt|POS|TM-|XP-|RP-?\d|58\s?mm|80\s?mm/i;

async function findQZPrinter(printerName, escpos) {
    if (printerName) return printerName;
    const printers = await qz.printers.find().catch(() => []);
    if (escpos) {
        // Struk thermal: cari printer thermal, jangan pernah ke dot-matrix LX-310.
        const thermal = printers.find((p) => QZ_THERMAL.test(p) && !QZ_DOT_MATRIX.test(p));
        if (thermal) return thermal;
        const fallback = await qz.printers.getDefault().catch(() => null);
        if (fallback && !QZ_DOT_MATRIX.test(fallback)) return fallback;
        throw new Error('Printer thermal tidak ditemukan. Pasang printer struk (nama mengandung POS / Thermal / Receipt) atau jadikan printer default.');
    }
    const lx = printers.find((p) => QZ_DOT_MATRIX.test(p));
    if (lx) return lx;
    let printer = await qz.printers.getDefault().catch(() => null);
    if (!printer) {
        const printers = await qz.printers.find();
        if (!printers.length) throw new Error('Tidak ada printer yang tersedia');
        printer = printers[0];
    }
    return printer;
}

/**
 * Opsi:
 *  cpi        10 (default, 78 kolom) | 12 (94 kolom) | 17 (134 kolom, huruf rapat) — khusus ESC/P.
 *  pageLines  tinggi 1 lembar continuous form dalam baris 1/6" (14cm = 33 baris).
 *  escpos     true untuk printer struk thermal (ESC/POS) — pakai bersama `width` (mis. 42 untuk 80mm).
 */
async function printWithQZTray(options = {}) {
    const { copies = 1, closeAfter = true, cpi = 10, pageLines = 33, escpos = false, printerName = null } = options;

    try {
        if (!window.qz) {
            throw new Error('Library QZ Tray tidak ter-load. Refresh halaman lalu coba lagi.');
        }

        if (!qz.websocket.isActive()) {
            await qz.websocket.connect();
        }

        const printer = await findQZPrinter(printerName, escpos);
        const text = buildQZText(options).replace(/\n/g, '\r\n') + '\r\n';
        const ESC = '\x1B';
        let payload;
        if (escpos) {
            // Init, teks, feed lalu potong kertas.
            payload = ESC + '@' + text + '\r\n\r\n\r\n\r\n' + '\x1D' + 'V' + '\x42' + '\x00';
        } else {
            // Init, spasi baris 1/6", panjang halaman = 1 lembar (posisi sekarang = awal form),
            // pitch huruf, teks, lalu form feed ke awal lembar berikutnya.
            const pitch = cpi === 17 ? ESC + 'P' + '\x0F' : cpi === 12 ? ESC + 'M' : ESC + 'P';
            payload = ESC + '@' + ESC + '2' + ESC + 'C' + String.fromCharCode(pageLines) + pitch + text + '\x0C';
        }

        const config = qz.configs.create(printer, { copies, encoding: 'CP437', altPrinting: true });
        await qz.print(config, [{ type: 'raw', format: 'command', flavor: 'plain', data: payload }]);

        if (closeAfter) window.close();
    } catch (error) {
        console.error('QZ Tray error:', error);
        alert('Gagal cetak dengan QZ Tray:\n\n' + (error.message || error) + '\n\nKlik OK untuk cetak via browser...');
        window.print();
    }
}

// Tombol "Preview Teks" di samping tombol QZ: tampilkan teks persis seperti yang dikirim ke printer.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('button[onclick*="printWithQZTray"]').forEach((btn) => {
        const preview = btn.cloneNode(false);
        preview.removeAttribute('class');
        preview.className = btn.className.replace(/\bprimary\b/, '').trim();
        preview.setAttribute('onclick', btn.getAttribute('onclick').replace('printWithQZTray', 'previewQZText'));
        preview.textContent = 'Preview Teks';
        btn.after(preview);
    });
});
</script>
