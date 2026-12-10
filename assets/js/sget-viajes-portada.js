(function (window, document) {
    'use strict';

    var seccion = document.querySelector('[data-sget-viajes-portada]');
    if (!seccion) return;

    var firma = seccion.getAttribute('data-firma-viajes') || '';
    var url = seccion.getAttribute('data-estado-url');
    var consultando = false;

    function revisarViajes() {
        if (consultando || document.visibilityState === 'hidden' || !url) return;
        consultando = true;

        fetch(url, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (respuesta) {
                if (!respuesta.ok) throw new Error('No se pudo consultar el listado');
                return respuesta.json();
            })
            .then(function (estado) {
                if (estado && estado.firma && estado.firma !== firma) {
                    window.location.reload();
                }
            })
            .catch(function () {})
            .finally(function () { consultando = false; });
    }

    window.setInterval(revisarViajes, 30000);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') revisarViajes();
    });
})(window, document);
