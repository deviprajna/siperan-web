import Alpine from 'alpinejs';
import focus from '@alpinejs/focus'; // x-trap untuk modal <x-ui.modal>
import slotPicker from './booking-picker';

// Alpine hanya untuk interaksi tampilan (menu, modal, tutup banner, bantuan input).
// Tidak ada logika bisnis atau cek bentrok di sini; semua divalidasi server.
window.Alpine = Alpine;
Alpine.plugin(focus);
Alpine.data('slotPicker', slotPicker); // pemilih tanggal & jam (dipakai bila server mengirim data slot)
Alpine.start();

// FullCalendar hanya dimuat di halaman yang punya kalender ruangan.
const calendarRoot = document.querySelector('[data-room-calendar]');

if (calendarRoot) {
    import('./calendar.js')
        .then(({ initRoomCalendar }) => initRoomCalendar(calendarRoot))
        .catch((error) => {
            console.error('Kalender gagal dimuat:', error);
            calendarRoot.querySelector('[data-calendar-loading]').hidden = true;
            calendarRoot.querySelector('[data-calendar-error]').hidden = false;
        });
}
