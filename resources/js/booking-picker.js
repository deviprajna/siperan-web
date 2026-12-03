// Pemilih tanggal & jam untuk halaman ketersediaan ruangan (Part 4).
//
// BATAS TANGGUNG JAWAB: file ini hanya BANTUAN INPUT + tampilan.
//  - Tanggal < H-2 dan hari yang ditandai server ("blocked") dinonaktifkan agar tidak bisa dipilih.
//  - Jam dibatasi 07.00–17.00 dan durasi maksimal 4 jam (nilai dari server: rules).
//  - Status tiap slot ("ok", "type", "max_end") DIHITUNG SERVER. Di sini tidak ada pengecekan bentrok:
//    jam akhir dibatasi memakai `max_end` yang dikirim server. Validasi akhir tetap di server saat submit.
const toMin = (t) => Number(t.slice(0, 2)) * 60 + Number(t.slice(3, 5));
const fmt = (m) => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
const pad = (n) => String(n).padStart(2, '0');
const ymd = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;

const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

export default (cfg) => ({
    days: cfg.days,              // { 'YYYY-MM-DD': { events:[{start,end,type,label}], blocked:string|null, slots:{ 'HH:MM': {ok,type,max_end} } } }
    minDate: cfg.rules.min_date,
    open: toMin(cfg.rules.jam_buka),
    close: toMin(cfg.rules.jam_tutup),
    maxDur: cfg.rules.durasi_maks_jam * 60,
    step: cfg.rules.slot_menit || 30,
    canSubmit: cfg.canSubmit,
    selected: cfg.selected,
    start: cfg.start,
    end: cfg.end,
    viewY: Number(cfg.selected.slice(0, 4)),
    viewM: Number(cfg.selected.slice(5, 7)) - 1,

    init() {
        if (!this.startOptions().some((o) => o.t === this.start && o.ok)) this.resetTimes();
        else if (!this.endOptions().includes(this.end)) this.end = this.endOptions()[0] ?? '';
    },

    // ---------- kalender ----------
    get monthLabel() { return `${MONTHS[this.viewM]} ${this.viewY}`; },
    get weekdays() { return ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab']; },
    get cells() {
        const first = new Date(this.viewY, this.viewM, 1).getDay();
        const total = new Date(this.viewY, this.viewM + 1, 0).getDate();
        const out = [];
        for (let i = 0; i < first; i++) out.push(null);
        for (let d = 1; d <= total; d++) {
            const date = ymd(this.viewY, this.viewM, d);
            const info = this.days[date];
            const tooEarly = date < this.minDate;
            out.push({
                date, d,
                disabled: tooEarly || !info || !!info.blocked,
                reason: tooEarly ? 'Kurang dari H-2' : (info?.blocked ?? (info ? '' : 'Di luar jangkauan')),
                types: info ? [...new Set(info.events.map((e) => e.type))] : [],
                count: info ? info.events.length : 0,
            });
        }
        return out;
    },
    get canPrev() { return ymd(this.viewY, this.viewM, 1) > this.minDate.slice(0, 8) + '01'; },
    get canNext() { const n = new Date(this.viewY, this.viewM + 1, 1); return Object.keys(this.days).some((d) => d >= ymd(n.getFullYear(), n.getMonth(), 1)); },
    move(delta) { const n = new Date(this.viewY, this.viewM + delta, 1); this.viewY = n.getFullYear(); this.viewM = n.getMonth(); },
    pick(cell) {
        if (!cell || cell.disabled) return;
        this.selected = cell.date;
        this.resetTimes();
    },
    cellLabel(c) {
        const d = new Date(c.date + 'T00:00:00');
        const base = `${DAYS[d.getDay()]}, ${c.d} ${MONTHS[this.viewM]}`;
        if (c.disabled) return `${base}, tidak dapat dipilih: ${c.reason}`;
        return c.count ? `${base}, ${c.count} kegiatan` : `${base}, belum ada kegiatan`;
    },
    get selectedLabel() {
        const d = new Date(this.selected + 'T00:00:00');
        return `${DAYS[d.getDay()]}, ${d.getDate()} ${MONTHS[d.getMonth()]} ${d.getFullYear()}`;
    },

    // ---------- jam ----------
    get day() { return this.days[this.selected] ?? { events: [], slots: {} }; },
    get events() { return [...this.day.events].sort((a, b) => toMin(a.start) - toMin(b.start)); },
    startOptions() {
        const out = [];
        for (let m = this.open; m < this.close; m += this.step) {
            const t = fmt(m);
            const s = this.day.slots[t];
            out.push({ t, ok: !!s?.ok, type: s?.type ?? 'tidak_tersedia' });
        }
        return out;
    },
    endOptions() {
        const s = this.day.slots[this.start];
        if (!s?.ok) return [];
        const limit = Math.min(toMin(s.max_end), toMin(this.start) + this.maxDur, this.close);
        const out = [];
        for (let m = toMin(this.start) + this.step; m <= limit; m += this.step) out.push(fmt(m));
        return out;
    },
    resetTimes() {
        const first = this.startOptions().find((o) => o.ok);
        this.start = first ? first.t : '';
        const ends = this.endOptions();
        this.end = ends.length ? ends[Math.min(3, ends.length - 1)] : '';
    },
    onStart() {
        const ends = this.endOptions();
        if (!ends.includes(this.end)) this.end = ends[Math.min(3, ends.length - 1)] ?? '';
    },
    get hasFreeSlot() { return this.startOptions().some((o) => o.ok); },
    get duration() {
        if (!this.start || !this.end) return '';
        const m = toMin(this.end) - toMin(this.start);
        const h = Math.floor(m / 60), r = m % 60;
        return (h ? `${h} jam` : '') + (h && r ? ' ' : '') + (r ? `${r} menit` : '');
    },
    get ready() { return this.canSubmit && !!this.start && !!this.end; },

    // ---------- garis waktu ----------
    pct(t) { return ((toMin(t) - this.open) / (this.close - this.open)) * 100; },
    seg(e) { return `left:${this.pct(e.start)}%;width:${this.pct(e.end) - this.pct(e.start)}%`; },
    get selSeg() { return this.start && this.end ? `left:${this.pct(this.start)}%;width:${this.pct(this.end) - this.pct(this.start)}%` : 'display:none'; },
    get hours() { const a = []; for (let m = this.open; m <= this.close; m += 120) a.push({ t: fmt(m), left: ((m - this.open) / (this.close - this.open)) * 100 }); return a; },
    dot: (t) => (t ?? '').replace(':', '.'),
    typeText: (t) => ({ jadwal: 'Terisi Jadwal', dipesan: 'Sudah Dipesan', tidak_tersedia: 'Tidak Tersedia', tersedia: 'Tersedia' })[t] ?? t,
});
