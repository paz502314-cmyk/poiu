/* Estado de la sesión compartida de SGET-CLI para el administrador. */
(function () {
    'use strict';

    var boton = document.querySelector('[data-sget-cli-session-toggle]');
    var panel = document.querySelector('[data-sget-cli-session-panel]');
    if (!boton || !panel) return;

    var mensaje = panel.querySelector('[data-sget-cli-session-message]');
    var punto = boton.querySelector('[data-sget-cli-session-dot]');
    var api = panel.getAttribute('data-api');
    var consultaEnCurso = false;

    function actualizar() {
        if (document.hidden || consultaEnCurso || !api) return;
        consultaEnCurso = true;

        fetch(api, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json' }
        })
            .then(function (respuesta) {
                if (!respuesta.ok) throw new Error('Estado no disponible');
                return respuesta.json();
            })
            .then(function (datos) {
                var activa = datos.cli_activa === true;
                var texto = activa
                    ? 'Hay una sesión iniciada en SGET-CLI.'
                    : 'No hay una sesión activa en SGET-CLI.';

                if (mensaje) mensaje.textContent = texto;
                if (punto) punto.style.background = activa ? '#10b981' : '#94a3b8';
                boton.style.color = activa ? '#059669' : '';
                boton.title = texto;
                boton.setAttribute('aria-label', texto);
            })
            .catch(function () {
                if (mensaje) mensaje.textContent = 'No se pudo consultar el estado de SGET-CLI.';
                if (punto) punto.style.background = '#f59e0b';
                boton.title = 'No se pudo consultar el estado de SGET-CLI';
            })
            .finally(function () {
                consultaEnCurso = false;
            });
    }

    boton.addEventListener('click', function () {
        var abrir = panel.hidden;
        panel.hidden = !abrir;
        boton.setAttribute('aria-expanded', abrir ? 'true' : 'false');
        if (abrir) actualizar();
    });

    document.addEventListener('click', function (evento) {
        if (!panel.hidden && !panel.contains(evento.target) && !boton.contains(evento.target)) {
            panel.hidden = true;
            boton.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('visibilitychange', actualizar);
    actualizar();
    window.setInterval(actualizar, 5000);
})();
