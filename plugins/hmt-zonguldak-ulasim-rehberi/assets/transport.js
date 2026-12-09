(function () {
    'use strict';

    const form = document.querySelector('#hmtz-bilet-form');
    if (!form) return;

    const from = form.querySelector('#hmtz-from');
    const to = form.querySelector('#hmtz-to');
    const date = form.querySelector('#hmtz-date');
    const status = form.querySelector('#hmtz-bilet-status');
    const partnerLink = form.querySelector('a[rel~="sponsored"]');
    if (!from || !to || !date || !status || !partnerLink) return;

    const english = form.closest('[lang]').lang.toLowerCase().startsWith('en');
    const messages = english ? {
        invalid: 'Please enter a departure point, destination and valid travel date.',
        same: 'The departure and destination must be different.',
        unsupported: 'Choose stops from the suggestions, or use the direct Bilet.com link below.',
        selected: 'Bilet.com search: ',
    } : {
        invalid: 'Lütfen kalkış, varış ve geçerli bir yolculuk tarihi girin.',
        same: 'Kalkış ve varış noktaları farklı olmalıdır.',
        unsupported: 'Önerilerden durak seçin veya aşağıdaki doğrudan Bilet.com bağlantısını kullanın.',
        selected: 'Bilet.com araması: ',
    };

    const stops = new Map([
        ['zonguldak', ['zonguldak', 'Zonguldak']],
        ['istanbul', ['istanbul', 'İstanbul']],
        ['ankara', ['ankara', 'Ankara']],
        ['karabük', ['karabuk', 'Karabük']],
        ['bartin', ['bartin', 'Bartın']],
        ['duzce', ['duzce', 'Düzce']],
        ['bolu', ['bolu', 'Bolu']],
        ['sakarya', ['sakarya', 'Sakarya (Adapazarı)']],
        ['kocaeli', ['kocaeli', 'Kocaeli (İzmit)']],
        ['bursa', ['bursa', 'Bursa']],
        ['izmir', ['izmir', 'İzmir']],
        ['antalya', ['antalya', 'Antalya']],
        ['caycuma', ['caycuma', 'Çaycuma']],
        ['karadeniz eregli', ['eregli-kdz', 'Ereğli, Zonguldak']],
    ]);
    const normalize = (value) => value.trim().toLocaleLowerCase('tr').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ı/g, 'i');
    const today = new Date();
    const minimum = new Date(today.getTime() - today.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    date.min = minimum;

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        const departure = normalize(from.value);
        const destination = normalize(to.value);

        if (departure.length < 2 || destination.length < 2 || !date.validity.valid || !date.value) {
            status.textContent = messages.invalid;
            return;
        }
        if (departure === destination) {
            status.textContent = messages.same;
            return;
        }
        const start = stops.get(departure);
        const end = stops.get(destination);
        if (!start || !end) {
            status.textContent = messages.unsupported;
            return;
        }

        const search = new URL(partnerLink.href);
        search.pathname = '/otobus-bileti/ara';
        search.searchParams.set('nereden', start[0]);
        search.searchParams.set('nereden_name', start[1]);
        search.searchParams.set('nereye', end[0]);
        search.searchParams.set('nereye_name', end[1]);
        search.searchParams.set('tarih', date.value.split('-').reverse().join('.'));
        status.textContent = messages.selected + from.value.trim() + ' → ' + to.value.trim() + ' · ' + date.value;
        window.open(search.href, '_blank', 'noopener,noreferrer');
    });
}());
