/* Alta de pasajero ocasional durante un viaje en curso. */
(function (window, document) {
    'use strict';

    var form = document.getElementById('formPasajeroTemporal');
    if (!form) return;
    var confirmando = false;
    var enviando = false;

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (confirmando || enviando) return;
        if (!form.reportValidity()) return;

        confirmando = true;
        window.SGETModal.confirmar({
            titulo: 'Registrar pasajero',
            cuerpo: '¿Confirmas que deseas agregar este pasajero al viaje y registrar su pago?',
            textoOk: 'Registrar pasajero',
            onCancel: function () { confirmando = false; }
        }).then(function (confirmado) {
            confirmando = false;
            if (!confirmado || enviando) return;

            enviando = true;
            var boton = form.querySelector('button[type="submit"]');
            var textoOriginal = boton ? boton.innerHTML : '';
            if (boton) {
                boton.disabled = true;
                boton.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Registrando…';
            }

            var cuerpo = new FormData(form);
            cuerpo.append('modulo', 'reserva');
            cuerpo.append('accion', 'pasajeroEnRuta');

            fetch('../api/index.php', {
                method: 'POST',
                body: cuerpo,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(function (respuesta) {
                    return respuesta.json().catch(function () {
                        return { status: 'error', mensaje: 'El servidor devolvió una respuesta inválida.' };
                    });
                })
                .then(function (resultado) {
                    if (window.SGETModal) {
                        window.SGETModal.toast(resultado.mensaje || 'No se pudo registrar al pasajero.',
                            resultado.status === 'ok' ? 'exito' : 'error');
                    }
                    if (resultado.status === 'ok') {
                        window.SGETModal && window.SGETModal.cerrar('modalPasajeroTemporal');
                        window.setTimeout(function () { window.location.reload(); }, 400);
                    }
                })
                .catch(function () {
                    window.SGETModal && window.SGETModal.toast('No se pudo conectar con el servidor.', 'error');
                })
                .finally(function () {
                    enviando = false;
                    if (boton) {
                        boton.disabled = false;
                        boton.innerHTML = textoOriginal;
                    }
                });
        });
    });
})(window, document);
