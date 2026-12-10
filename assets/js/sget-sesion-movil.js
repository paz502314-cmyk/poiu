/* Estado de sesión móvil visible para Admin y Conductor. */
(function () {
    'use strict';

    var boton = document.querySelector('[data-sget-app-session-toggle]');
    var panel = document.querySelector('[data-sget-app-session-panel]');
    var mensaje = document.querySelector('[data-sget-app-session-message]');
    var punto = document.querySelector('[data-sget-app-session-dot]');
    if (!boton || !panel || !mensaje || !punto) return;

    var base = document.querySelector('[data-sget-noti-api]');
    var api = base ? base.getAttribute('data-sget-noti-api').replace(/\/api\/index\.php$/, '/api/mobile_session_status.php') : 'api/mobile_session_status.php';
    var consultaEnCurso = false;

    function actualizar() {
        if (document.hidden || consultaEnCurso) return;
        consultaEnCurso = true;
        fetch(api, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } })
            .then(function (respuesta) {
                if (!respuesta.ok) throw new Error('Estado no disponible');
                return respuesta.json();
            })
            .then(function (datos) {
                if (datos.status !== 'ok') throw new Error('Estado no disponible');
                var activa = datos.app_activa === true;
                var sesiones = Math.max(0, Number(datos.sesiones_activas) || 0);
                var texto = activa
                    ? 'Cuenta abierta en web y en la app móvil (' + sesiones + (sesiones === 1 ? ' sesión de app activa).' : ' sesiones de app activas).')
                    : 'La cuenta está en web; no hay una sesión activa en la app móvil.';
                mensaje.textContent = texto;
                punto.style.background = activa ? '#10b981' : '#94a3b8';
                boton.style.color = activa ? '#059669' : '';
                boton.title = activa ? 'Doble sesión activa: web y aplicación móvil' : 'Sin sesión activa en la aplicación móvil';
                boton.setAttribute('aria-label', texto);
            })
            .catch(function () {
                mensaje.textContent = 'No se pudo consultar el estado de la aplicación.';
                punto.style.background = '#f59e0b';
                boton.title = 'No se pudo consultar el estado de la aplicación móvil';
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
