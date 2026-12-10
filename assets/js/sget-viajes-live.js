(function (window, document) {
    'use strict';
    var vista = document.querySelector('[data-sget-viajes-live]');
    if (!vista) return;
    var firma = vista.getAttribute('data-firma-viajes') || '';
    var esperandoRecarga = false;
    var consultando = false;
    function hayEdicionAbierta() {
        return document.body.classList.contains('sget-modal-abierto') || !!document.querySelector('#panel-reserva:not(.hidden), [data-sget-modal-abierto="1"], .sget-modal-wrap[data-abierto="1"], .sget-drawer-wrap[data-abierto="1"]');
    }
    function revisar() {
        if (consultando || document.hidden) return;
        var token = window.SGETModal && window.SGETModal.__token ? window.SGETModal.__token : ((document.querySelector('input[name="_token"]') || {}).value || '');
        if (!token) return;
        consultando = true;
        var datos = new FormData();
        datos.append('_token', token);
        datos.append('modulo', 'viaje');
        datos.append('accion', 'sincronizarVista');
        fetch('../api/index.php', { method: 'POST', body: datos, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { if (!r.ok) throw new Error('sync'); return r.json(); })
            .then(function (r) {
                var nueva = r && r.datos && r.datos.firma;
                if (!nueva || r.status !== 'ok') return;
                if (nueva !== firma) { firma = nueva; vista.setAttribute('data-firma-viajes', firma); esperandoRecarga = true; }
                if (esperandoRecarga && !hayEdicionAbierta()) window.location.reload();
            }).catch(function () {}).finally(function () { consultando = false; });
    }
    window.setInterval(revisar, 5000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) revisar(); });
})(window, document);
