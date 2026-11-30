/**
 * Kalender ketersediaan per ruangan (FullCalendar).
 *
 * File ini HANYA menampilkan data dan mengisi input tanggal/jam.
 * Cek bentrok, H-2, dan durasi maksimal divalidasi di server.
 *
 * Sumber data (diatur di calendar/index.blade.php):
 *  - data-events-url terisi → ambil JSON dari endpoint (?start=...&end=... dari FullCalendar).
 *  - data-events-url kosong → pakai DUMMY DATA dari <script data-calendar-dummy>.
 * Kalau endpoint gagal, tampilkan pesan error. Jangan diganti data dummy, karena
 * jadwal palsu atau kalender kosong bisa dikira ketersediaan yang sebenarnya.
 *
 * Kontrak JSON ada di komentar atas calendar/index.blade.php.
 */
import { Calendar } from '@fullcalendar/core';
import idLocale from '@fullcalendar/core/locales/id';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import listPlugin from '@fullcalendar/list';
import timeGridPlugin from '@fullcalendar/timegrid';

// Warna + teks, senada dengan <x-room-status-badge>.
const EVENT_TYPES = {
    jadwal: { label: 'Jadwal Pelajaran', background: '#ffe4e6', border: '#f43f5e', text: '#9f1239' },
    dipesan: { label: 'Sudah Dipesan', background: '#fef3c7', border: '#f59e0b', text: '#92400e' },
    blokir: { label: 'Tanggal Blokir', background: '#e2e8f0', border: '#64748b', text: '#334155' },
};

const UNKNOWN_TYPE = { label: 'Status Tidak Diketahui', background: '#ffffff', border: '#94a3b8', text: '#475569' };

const typeOf = (type) => (Object.hasOwn(EVENT_TYPES, type) ? EVENT_TYPES[type] : UNKNOWN_TYPE);

const TIME_FORMAT = { hour: '2-digit', minute: '2-digit', hour12: false };

const pad = (number) => String(number).padStart(2, '0');
const toDateInput = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const toTimeInput = (date) => `${pad(date.getHours())}:${pad(date.getMinutes())}`;

const formatDate = (date) =>
    date.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

async function fetchEvents(url, { startStr, endStr }) {
    const endpoint = new URL(url, window.location.href);
    endpoint.searchParams.set('start', startStr);
    endpoint.searchParams.set('end', endStr);

    const response = await fetch(endpoint, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        throw new Error(`Endpoint kalender membalas status ${response.status}`);
    }

    const payload = await response.json();
    const events = Array.isArray(payload) ? payload : payload?.data;

    if (!Array.isArray(events)) {
        throw new Error('Format JSON kalender tidak sesuai kontrak (harus berupa array)');
    }

    return events;
}

/** Isi event selalu memuat teks status, jadi warna bukan satu-satunya penanda. */
function renderEvent({ event, timeText }) {
    const wrapper = document.createElement('div');
    wrapper.className = 'siperan-event';

    const add = (className, text) => {
        if (!text) return;
        const line = document.createElement('span');
        line.className = className;
        line.textContent = text; // textContent: aman dari HTML di data
        wrapper.append(line);
    };

    add('siperan-event__status', typeOf(event.extendedProps.type).label);
    add('siperan-event__time', timeText);
    add('siperan-event__title', event.title);

    return { domNodes: [wrapper] };
}

function describeEventTime(event) {
    if (event.allDay) {
        // Di FullCalendar, `end` untuk event sehari penuh bersifat eksklusif.
        const lastDay = event.end ? new Date(event.end) : null;
        lastDay?.setDate(lastDay.getDate() - 1);

        return lastDay && lastDay > event.start
            ? `${formatDate(event.start)} – ${formatDate(lastDay)} (sehari penuh)`
            : `${formatDate(event.start)} (sehari penuh)`;
    }

    const time = (date) => toTimeInput(date).replace(':', '.');

    return `${formatDate(event.start)}, ${time(event.start)}${event.end ? `–${time(event.end)}` : ''}`;
}

export function initRoomCalendar(root) {
    const find = (selector) => root.querySelector(selector);
    const errorBox = find('[data-calendar-error]');
    const loadingBox = find('[data-calendar-loading]');
    const detailBox = find('[data-calendar-detail]');
    const pickStatus = find('[data-calendar-pick]');
    const dateInput = find('[name="date"]');
    const startInput = find('[name="start_time"]');
    const endInput = find('[name="end_time"]');

    const eventsUrl = root.dataset.eventsUrl;
    const dummyEvents = JSON.parse(find('[data-calendar-dummy]')?.textContent ?? '[]');
    const desktop = window.matchMedia('(min-width: 768px)');

    const fillPicker = (date, start = null, end = null) => {
        dateInput.value = toDateInput(date);

        // Klik pada tampilan Bulan hanya memilih tanggal; jam yang sudah diisi dibiarkan.
        if (start) {
            startInput.value = toTimeInput(start);
            endInput.value = end ? toTimeInput(end) : '';
        }

        const time = [startInput.value, endInput.value].filter(Boolean).join('–').replaceAll(':', '.');
        pickStatus.textContent = `Dipilih: ${formatDate(date)}${time ? `, ${time}` : ''}.`
            + (startInput.value && endInput.value ? '' : ' Lengkapi jamnya di bagian Pilih Tanggal & Waktu.');
    };

    const calendar = new Calendar(find('[data-calendar]'), {
        plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
        locale: idLocale,
        timeZone: 'local',
        initialDate: dateInput.value || undefined,
        initialView: desktop.matches ? 'timeGridWeek' : 'timeGridDay',
        headerToolbar: {
            start: 'prev,next today',
            center: 'title',
            end: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
        },
        buttonText: { today: 'Hari ini' },
        buttonHints: { prev: 'Sebelumnya', next: 'Berikutnya', today: 'Ke hari ini' },
        viewHint: 'Tampilan $0',
        noEventsText: 'Tidak ada jadwal, pemesanan, atau blokir pada periode ini',
        height: 'auto',
        nowIndicator: true,
        dayMaxEvents: 3,

        // Rentang tampilan = jam operasional; validasi jam tetap di server.
        slotMinTime: '07:00:00',
        slotMaxTime: '17:00:00',
        slotLabelFormat: TIME_FORMAT,
        eventTimeFormat: TIME_FORMAT,
        eventDisplay: 'block',

        events: eventsUrl ? (info) => fetchEvents(eventsUrl, info) : dummyEvents,
        eventDataTransform: (event) => {
            const style = typeOf(event.type);

            return { ...event, backgroundColor: style.background, borderColor: style.border, textColor: style.text };
        },
        eventContent: renderEvent,
        eventSourceSuccess: () => {
            errorBox.hidden = true;
        },
        eventSourceFailure: (error) => {
            console.error('Data kalender gagal dimuat:', error);
            errorBox.hidden = false;
        },
        loading: (isLoading) => {
            loadingBox.hidden = !isLoading;
        },

        // Klik/ketuk = tanggal + jam mulai; seret = rentang jam dalam satu hari.
        // Tidak ada cek bentrok di sini.
        selectable: true,
        selectMirror: true,
        selectMinDistance: 5,
        selectLongPressDelay: 350,
        unselectCancel: '[data-calendar-picker]',
        selectAllow: ({ start, end }) => toDateInput(start) === toDateInput(new Date(end.getTime() - 1)),
        dateClick: ({ date, allDay }) => fillPicker(date, allDay ? null : date),
        select: ({ start, end, allDay }) => fillPicker(start, allDay ? null : start, allDay ? null : end),

        eventClick: ({ event, jsEvent }) => {
            jsEvent.preventDefault();
            find('[data-detail-status]').textContent = typeOf(event.extendedProps.type).label;
            find('[data-detail-title]').textContent = event.title;
            find('[data-detail-time]').textContent = describeEventTime(event);
            find('[data-detail-note]').textContent = event.extendedProps.note ?? '';
            detailBox.hidden = false;
        },
    });

    loadingBox.hidden = true;
    calendar.render();

    find('[data-calendar-retry]').addEventListener('click', () => calendar.refetchEvents());
    find('[data-detail-close]').addEventListener('click', () => {
        detailBox.hidden = true;
    });

    dateInput.addEventListener('change', () => {
        // Lewati tahun yang belum selesai diketik (mis. 0002).
        if (dateInput.value >= '2000') calendar.gotoDate(dateInput.value);
    });

    // Sorotan dan ringkasan lama tidak berlaku lagi kalau input diubah manual.
    [dateInput, startInput, endInput].forEach((input) => input.addEventListener('input', () => {
        calendar.unselect();
        pickStatus.textContent = '';
    }));

    return calendar;
}
