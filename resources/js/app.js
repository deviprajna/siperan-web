

import Alpine from 'alpinejs';

window.Alpine = Alpine;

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
