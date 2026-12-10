/* Mantiene la auditoría actualizada sin recargar ni perder los filtros. */
(function () {
    'use strict';

    var consultando = false;
    var intervalo = 2000;
    var selectores = [
        '#sgetLogsLiveKpis',
        '#sgetLogsLiveChart',
        '#sgetLogsLiveResults'
    ];

    function sincronizar() {
        if (document.hidden || consultando) return;
        consultando = true;

        var url = new URL(window.location.href);
        url.searchParams.set('_sget_live_refresh', String(Date.now()));

        fetch(url.toString(), {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' }
        })
            .then(function (respuesta) {
                if (!respuesta.ok) throw new Error('No se pudo actualizar la auditoría');
                return respuesta.text();
            })
            .then(function (html) {
                var pagina = new DOMParser().parseFromString(html, 'text/html');
                selectores.forEach(function (selector) {
                    var actual = document.querySelector(selector);
                    var nuevo = pagina.querySelector(selector);
                    if (actual && nuevo && actual.innerHTML !== nuevo.innerHTML) {
                        actual.replaceWith(nuevo);
                    }
                });
            })
            .catch(function () {
                // La vista se conserva; la siguiente consulta vuelve a intentar.
            })
            .finally(function () {
                consultando = false;
            });
    }

    document.addEventListener('visibilitychange', sincronizar);
    window.setInterval(sincronizar, intervalo);
})();
