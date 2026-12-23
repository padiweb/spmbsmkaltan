/**
 * Validasi langsung saat mengisi formulir (form[data-live]).
 * Setiap kolom: data-rules="required|min:3|phone|date|handle|same:phone|file" + data-label="Nama kolom".
 * Pesan galat ditaruh di elemen [data-error-for="<name>"]. Aturan dicerminkan di server (tetap jadi penentu akhir).
 */
export function normalizePhone(raw) {
    let n = String(raw || '').replace(/\D+/g, '');
    if (!n) return null;
    if (n.startsWith('0')) n = '62' + n.slice(1);
    else if (n.startsWith('8')) n = '62' + n;
    if (!n.startsWith('62') || n.length < 10 || n.length > 15) return null;
    return n;
}

const fmtMB = (b) => (b / 1048576).toFixed(1).replace('.', ',') + ' MB';

const RULES = {
    required(el, v) {
        if (el.dataset.kind === 'radio') return el.querySelector('input:checked') ? '' : 'Pilih salah satu.';
        if (el.type === 'file') return el.files.length ? '' : 'Berkas wajib diunggah.';
        return String(v).trim() ? '' : 'Wajib diisi.';
    },
    min(el, v, n) { return !v.trim() || v.trim().length >= +n ? '' : `Terlalu pendek (minimal ${n} karakter).`; },
    max(el, v, n) { return v.length <= +n ? '' : `Terlalu panjang (maksimal ${n} karakter).`; },
    phone(el, v) {
        if (!v.trim()) return '';
        if (/[^\d\s+\-().]/.test(v)) return 'Nomor hanya boleh berisi angka.';
        return normalizePhone(v) ? '' : 'Nomor tidak valid. Contoh: 081234567890.';
    },
    phoneopt(el, v) {
        const t = v.trim();
        if (!t || /^[-–—]+$/.test(t)) return '';
        return RULES.phone(el, v);
    },
    same(el, v, other, form) {
        const o = form.querySelector(`[name="${other}"]`);
        if (!o || !v.trim()) return '';
        const a = normalizePhone(v), b = normalizePhone(o.value);
        return (a && a === b) || (!a && v === o.value) ? '' : 'Nomor tidak sama dengan yang di atas.';
    },
    date(el, v) {
        if (!v) return '';
        const d = new Date(v + 'T00:00:00');
        if (isNaN(d)) return 'Tanggal tidak valid.';
        if (d >= new Date(new Date().toDateString())) return 'Tanggal lahir tidak boleh hari ini atau masa depan.';
        if (d < new Date('1990-01-02')) return 'Tahun lahir tidak masuk akal. Periksa kembali.';
        return '';
    },
    handle(el, v) { return !v.trim() || /^@?[A-Za-z0-9._]+$/.test(v.trim()) ? '' : 'Username tidak valid. Hanya huruf, angka, titik, dan garis bawah.'; },
    file(el) {
        const f = el.files[0];
        if (!f) return '';
        const max = (+el.dataset.maxMb || 5) * 1048576;
        const exts = (el.dataset.ext || 'jpg,jpeg,png,webp').split(',');
        const ext = f.name.split('.').pop().toLowerCase();
        if (!exts.includes(ext)) return `Format .${ext} tidak didukung. Gunakan ${exts.map((e) => e.toUpperCase()).join(', ')}.`;
        if (f.size > max) return `Ukuran ${fmtMB(f.size)} melebihi batas ${fmtMB(max)}. Kecilkan ukurannya atau foto ulang dengan resolusi lebih rendah.`;
        if (f.size < 10 * 1024) return 'Berkas terlalu kecil, kemungkinan rusak. Pilih berkas lain.';
        return '';
    },
};

function check(el, form) {
    const value = el.dataset.kind === 'radio' ? '' : (el.value ?? '');
    for (const spec of (el.dataset.rules || '').split('|').filter(Boolean)) {
        const [name, arg] = spec.split(':');
        const msg = RULES[name]?.(el, value, arg, form);
        if (msg) return msg;
    }
    return '';
}

function show(form, el, msg) {
    const key = el.name || el.dataset.name;
    const out = form.querySelector(`[data-error-for="${key}"]`);
    if (out) { out.textContent = msg; out.hidden = !msg; }
    const target = el.dataset.kind === 'radio' || el.type === 'file' ? el.closest('[data-field]') || el : el;
    target.dataset.state = msg ? 'invalid' : (el.value || el.files?.length || el.querySelector?.('input:checked')) ? 'valid' : '';
    el.setAttribute('aria-invalid', msg ? 'true' : 'false');
}

function init(form) {
    const fields = () => [...form.querySelectorAll('[data-rules]')];
    const summary = form.querySelector('[data-summary]');
    const touched = new WeakSet();

    const run = (el) => { const m = check(el, form); show(form, el, m); return m; };

    fields().forEach((el) => {
        if (form.querySelector(`[data-error-for="${el.name || el.dataset.name}"]:not([hidden])`)) { touched.add(el); show(form, el, form.querySelector(`[data-error-for="${el.name || el.dataset.name}"]`).textContent.trim()); }
    });

    form.addEventListener('focusout', (e) => { const el = e.target.closest?.('[data-rules]'); if (el) { touched.add(el); run(el); } });
    form.addEventListener('change', (e) => { const el = e.target.closest?.('[data-rules]') || e.target.closest?.('[data-kind="radio"]'); if (el) { touched.add(el); run(el); } });
    form.addEventListener('input', (e) => {
        const el = e.target.closest?.('[data-rules]');
        if (!el) return;
        if (touched.has(el) || el.dataset.state === 'invalid') run(el);
        const hint = form.querySelector(`[data-phone-hint="${el.name}"]`);
        if (hint) { const n = normalizePhone(el.value); hint.textContent = n ? `Tersimpan sebagai +${n}` : ''; }
        // Konfirmasi nomor ikut dicek ulang saat nomor utama diubah.
        form.querySelectorAll(`[data-rules*="same:${el.name}"]`).forEach((c) => touched.has(c) && run(c));
    });

    form.addEventListener('submit', (e) => {
        const bad = fields().map((el) => ({ el, msg: run(el) })).filter((r) => r.msg);
        if (bad.length) {
            e.preventDefault();
            if (summary) {
                summary.hidden = false;
                summary.querySelector('[data-summary-count]').textContent = bad.length;
                summary.querySelector('ul').innerHTML = bad.map((r) => `<li><a href="#" data-goto="${r.el.name || r.el.dataset.name}">${r.el.dataset.label || r.el.name}: ${r.msg}</a></li>`).join('');
            }
            const first = bad[0].el;
            (first.closest('[data-field]') || first).scrollIntoView({ behavior: 'smooth', block: 'center' });
            (first.focus && first.type !== 'file' ? first : first.querySelector?.('input'))?.focus({ preventScroll: true });
            return;
        }
        summary && (summary.hidden = true);
        const btn = form.querySelector('[data-submit]');
        if (btn) { btn.disabled = true; btn.dataset.label = btn.textContent; btn.textContent = btn.dataset.busy || 'Mengirim…'; }
    });

    summary?.addEventListener('click', (e) => {
        const a = e.target.closest('[data-goto]');
        if (!a) return;
        e.preventDefault();
        const el = form.querySelector(`[name="${a.dataset.goto}"], [data-name="${a.dataset.goto}"]`);
        (el?.closest('[data-field]') || el)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el?.focus?.({ preventScroll: true });
    });
}

document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('form[data-live]').forEach(init));

/** Alpine: area unggah berkas (klik / seret-lepas), pratinjau & info berkas. */
export function dropzone() {
    return {
        file: null, preview: null, over: false,
        pick(input) {
            const f = input.files[0] || null;
            this.file = f;
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = f && f.type.startsWith('image/') ? URL.createObjectURL(f) : null;
        },
        drop(e, input) {
            this.over = false;
            if (!e.dataTransfer.files.length) return;
            input.files = e.dataTransfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        },
        // berkas dari kamera: salin ke input utama agar ikut terkirim & tervalidasi
        fromCamera(cam, input) {
            const f = cam.files[0];
            if (!f) return;
            const dt = new DataTransfer();
            dt.items.add(f);
            input.files = dt.files;
            cam.value = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
        },
        clear(input) {
            input.value = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
        },
        size() { return this.file ? (this.file.size / 1048576).toFixed(1).replace('.', ',') + ' MB' : ''; },
    };
}
