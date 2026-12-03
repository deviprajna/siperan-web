/**
 * Kalender ketersediaan ruangan (FullCalendar) untuk halaman calendar.index.
 *
 * File ini HANYA menampilkan data dan mengisi input tanggal/jam pilihan.
 * Cek bentrok, H-2, dan durasi maksimal divalidasi di server.
 *
 * Sumber data: route calendar.events (CalendarController@events), dipanggil dengan ?start=&end=
 * dan room_id bila ruangan dipilih. Bentuk tiap event dari server:
 *   { id, title, start, end, allDay?, extendedProps: { type: 'class'|'booking'|'blocked',
 *     status, status_label, room_code, room_name, organization? } }
 * Kalau endpoint gagal, tampilkan pesan error. Kalender kosong tidak boleh dianggap "tersedia".
 */
import { Calendar } from '@fullcalendar/core';
import idLocale from '@fullcalendar/core/locales/id';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import listPlugin from '@fullcalendar/list';
import timeGridPlugin from '@fullcalendar/timegrid';

// Warna + teks, senada dengan <x-ui.room-status-badge>.
const EVENT_TYPES = {
    jadwal: { label: 'Terisi Jadwal', background: '#ffe4e6', border: '#f43f5e', text: '#9f1239' },
    dipesan: { label: 'Sudah Dipesan', background: '#fef3c7', border: '#f59e0b', text: '#78350f' },
    blokir: { label: 'Tidak Tersedia', background: '#e2e8f0', border: '#64748b', text: '#334155' },
};
// extendedProps.type dari CalendarController → kunci tampilan di atas
const SERVER_TYPES = { class: 'jadwal', booking: 'dipesan', blocked: 'blokir' };

const UNKNOWN_TYPE = { label: 'Status tidak diketahui', background: '#ffffff', border: '#94a3b8', text: '#475569' };

const typeOf = (key) => (Object.hasOwn(EVENT_TYPES, key) ? EVENT_TYPES[key] : UNKNOWN_TYPE);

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
        throw new Error('Format JSON kalender tidak sesuai (harus berupa array)');
    }

    return events;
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
    // Pemilih waktu hanya ada bila ruangan dipilih dan pengguna boleh mengajukan.
    const dateInput = find('[name="booking_date"]');
    const startInput = find('[name="start_time"]');
    const endInput = find('[name="end_time"]');

    const eventsUrl = root.dataset.eventsUrl;
    const showRoom = root.dataset.showRoom === '1'; // tanpa ruangan terpilih: tampilkan nama ruangan di event
    const desktop = window.matchMedia('(min-width: 768px)');

    /** Isi event selalu memuat teks status, jadi warna bukan satu-satunya penanda. */
    const renderEvent = ({ event, timeText }) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'siperan-event';

        const add = (className, text) => {
            if (!text) return;
            const line = document.createElement('span');
            line.className = className;
            line.textContent = text; // textContent: aman dari HTML di data
            wrapper.append(line);
        };

        add('siperan-event__status', typeOf(event.extendedProps.kind).label);
        add('siperan-event__time', timeText);
        add('siperan-event__title', showRoom && event.extendedProps.room_name
            ? `${event.extendedProps.room_name}: ${event.title}`
            : event.title);

        return { domNodes: [wrapper] };
    };

    const fillPicker = (date, start = null, end = null) => {
        if (!dateInput) return;
        dateInput.value = toDateInput(date);

        // Klik pada tampilan Bulan hanya memilih tanggal; jam yang sudah diisi dibiarkan.
        if (start) {
            startInput.value = toTimeInput(start);
            endInput.value = end ? toTimeInput(end) : '';
        }

        const time = [startInput.value, endInput.value].filter(Boolean).join('–').replaceAll(':', '.');
        pickStatus.textContent = `Dipilih: ${formatDate(date)}${time ? `, ${time}` : ''}.`
            + (startInput.value && endInput.value ? '' : ' Lengkapi jam di kotak "Pilihan Anda".');
    };

    const calendar = new Calendar(find('[data-calendar]'), {
        plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
        locale: idLocale,
        timeZone: 'local',
        initialDate: dateInput?.value || undefined,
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

        // Rentang tampilan = jam operasional dari config/siperan.php; validasi jam tetap di server.
        slotMinTime: `${root.dataset.open || '07:00'}:00`,
        slotMaxTime: `${root.dataset.close || '17:00'}:00`,
        slotLabelFormat: TIME_FORMAT,
        eventTimeFormat: TIME_FORMAT,
        eventDisplay: 'block',

        events: (info) => fetchEvents(eventsUrl, info),
        eventDataTransform: (event) => {
            const kind = SERVER_TYPES[event.extendedProps?.type] ?? 'lainnya';
            const style = typeOf(kind);

            return {
                ...event,
                extendedProps: { ...(event.extendedProps ?? {}), kind },
                backgroundColor: style.background,
                borderColor: style.border,
                textColor: style.text,
            };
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

        // Klik/ketuk = tanggal + jam mulai; seret = rentang jam dalam satu hari. Tidak ada cek bentrok di sini.
        selectable: Boolean(dateInput),
        selectMirror: true,
        selectMinDistance: 5,
        selectLongPressDelay: 350,
        unselectCancel: '[data-calendar-picker]',
        selectAllow: ({ start, end }) => toDateInput(start) === toDateInput(new Date(end.getTime() - 1)),
        dateClick: ({ date, allDay }) => fillPicker(date, allDay ? null : date),
        select: ({ start, end, allDay }) => fillPicker(start, allDay ? null : start, allDay ? null : end),

        eventClick: ({ event, jsEvent }) => {
            jsEvent.preventDefault();
            const props = event.extendedProps;
            find('[data-detail-status]').textContent = typeOf(props.kind).label
                + (props.status_label ? ` · ${props.status_label}` : '');
            find('[data-detail-title]').textContent = event.title;
            find('[data-detail-time]').textContent = describeEventTime(event);
            find('[data-detail-note]').textContent = [
                props.room_name ? `${props.room_name}${props.room_code ? ` (${props.room_code})` : ''}` : (props.kind === 'blokir' ? 'Semua ruangan' : ''),
                props.organization,
            ].filter(Boolean).join(' · ');
            detailBox.hidden = false;
        },
    });

    loadingBox.hidden = true;
    calendar.render();

    find('[data-calendar-retry]').addEventListener('click', () => calendar.refetchEvents());
    find('[data-detail-close]').addEventListener('click', () => {
        detailBox.hidden = true;
    });

    if (dateInput) {
        dateInput.addEventListener('change', () => {
            // Lewati tahun yang belum selesai diketik (mis. 0002).
            if (dateInput.value >= '2000') calendar.gotoDate(dateInput.value);
        });

        // Sorotan dan ringkasan lama tidak berlaku lagi kalau input diubah manual.
        [dateInput, startInput, endInput].forEach((input) => input.addEventListener('input', () => {
            calendar.unselect();
            pickStatus.textContent = '';
        }));
    }

    return calendar;
}
