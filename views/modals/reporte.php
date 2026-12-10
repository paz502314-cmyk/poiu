<?php
/**
 * views/modals/reporte.php
 * -----------------------------------------------------------------------------
 * REPORTAR UNA INCIDENCIA  (Pasajero)
 * -----------------------------------------------------------------------------
 * POR QUÉ EXISTE
 *   La acción `reporte.crear` estaba en la API desde hacía tiempo, pero el
 *   `case 'reporte'` empezaba con `Auth::requerirAdmin()`: el pasajero NUNCA
 *   podía llegar a ella. Es decir, el flujo
 *
 *       Pasajero → crea reporte → Administrador lo revisa
 *
 *   estaba cortado en el primer eslabón: el módulo de reportes del administrador
 *   no tenía ninguna entrada.
 *
 * CÓMO SE ABRE
 *   Con el motor común del sistema:
 *       <button data-sget-modal="modalReporte">Reportar</button>
 *
 *   Los viajes que puede reportar los pasa la página:
 *       $viajesParaReporte = [['id' => 1, 'etiqueta' => '…', 'estado' => '…', 'ya' => false], …]
 *
 * SEGURIDAD
 *   La lista de la interfaz es solo comodidad. El backend vuelve a comprobar,
 *   en `ReporteService::crear()`, que el viaje sea del pasajero y que la
 *   descripción tenga sentido. Enviar el POST a mano con otro `id_via` no sirve
 *   de nada.
 * -----------------------------------------------------------------------------
 */
$v = static fn($valor): string => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');

?>
<div class="sget-modal-wrap" id="modalReporte" data-sget-capa data-titulo="Reportar">
    <div class="sget-overlay"></div>

    <form class="sget-modal sget-modal--sm" data-sget-panel novalidate
          data-sget-cerrar-al-guardar="modalReporte"
          role="dialog" aria-modal="true" aria-labelledby="tituloModalReporte">

        <header class="sget-modal__head">
            <div>
                <h2 class="sget-modal__titulo" id="tituloModalReporte">
                    <span class="sget-modal__icono"
                          style="background:color-mix(in srgb,var(--sget-azul) 16%,transparent);color:var(--sget-azul)">
                        <i class="fas fa-comment-dots"></i>
                    </span>
                    <span>Reportar al conductor</span>
                </h2>
                <p class="sget-modal__sub">La administración revisa tu reporte y te avisa por el buzón.</p>
            </div>
            <button type="button" class="sget-modal__cerrar" data-sget-cerrar aria-label="Cerrar">
                <i class="fas fa-times"></i>
            </button>
        </header>

        <div class="sget-modal__body sget-scroll">
            <?= Auth::campoToken() ?>
            <input type="hidden" name="id_via" value="0">

            <div class="sget-field" data-campo="descripcion">
                    <label class="sget-label" for="rep_descripcion">
                        <i class="fas fa-pen"></i> ¿Por qué reportas al conductor? <span class="sget-label__req">*</span>
                    </label>
                    <textarea id="rep_descripcion" name="descripcion" class="sget-textarea" rows="5"
                              minlength="15" maxlength="500" required
                              placeholder="Explica qué ocurrió durante el viaje y por qué reportas al conductor…"></textarea>
                    <span class="sget-error"><i class="fas fa-circle-exclamation"></i><span></span></span>
                    <span class="sget-help">Mínimo 15 caracteres, máximo 500.</span>
            </div>
        </div>

        <footer class="sget-modal__foot">
            <button type="button" class="sget-btn sget-btn--neutro" data-sget-cerrar>Cancelar</button>
            <button type="submit" class="sget-btn sget-btn--primario">
                <i class="fas fa-paper-plane"></i> Enviar reporte
            </button>
        </footer>
    </form>
</div>

<script>
(function () {
    'use strict';
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar);
    else iniciar();

    function iniciar() {
        var modal = document.getElementById('modalReporte');
        if (!modal) return;
        var form = modal.querySelector('[data-sget-panel]');
        if (!form) return;
        var botonEnviar = form.querySelector('button[type="submit"]');

        document.addEventListener('sget:modal-abierto', function (ev) {
            if (!ev.detail || ev.detail.id !== 'modalReporte') return;
            var datos = ev.detail.abrir && ev.detail.abrir.datos;
            var selector = form.querySelector('[name="id_via"]');
            if (selector) selector.value = datos && datos.id_via ? String(datos.id_via) : '';
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            if (form.dataset.enviando === '1' || form.dataset.confirmando === '1') return;
            if (!form.checkValidity()) {
                if (typeof form.reportValidity === 'function') form.reportValidity();
                return;
            }

            var viaje = form.querySelector('[name="id_via"]');
            if (!viaje || parseInt(viaje.value || '0', 10) <= 0) {
                window.SGETModal.toast('No se pudo identificar el viaje que quieres reportar.', 'error');
                return;
            }

            form.dataset.confirmando = '1';
            window.SGETModal.confirmar({
                titulo: 'Enviar reporte',
                cuerpo: '¿Confirmas que deseas enviar este reporte?',
                textoOk: 'Enviar reporte',
                onCancel: function () { delete form.dataset.confirmando; }
            }).then(function () {
                delete form.dataset.confirmando;
                enviarReporte();
            });
        });

        function enviarReporte() {
            if (form.dataset.enviando === '1') return;
            form.dataset.enviando = '1';

            var cuerpo = new FormData(form);
            cuerpo.append('_token', window.SGETModal.__token);
            cuerpo.append('modulo', 'reporte');
            cuerpo.append('accion', 'crear');

            if (botonEnviar) { botonEnviar.disabled = true; botonEnviar.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Enviando…'; }

            fetch('../api/index.php', {
                method: 'POST',
                body: cuerpo,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    window.SGETModal.toast(j.mensaje || 'Reporte enviado.', j.status === 'ok' ? 'exito' : 'error');
                    if (j.status === 'ok') {
                        window.SGETModal.cerrar('modalReporte');
                        form.reset();
                        window.SGETModal.limpiarErrores(form);
                        setTimeout(function () { window.location.reload(); }, 650);
                    } else if (j.errores) {
                        window.SGETModal.errores(j.errores, form);
                    }
                })
                .catch(function () { window.SGETModal.toast('Error de comunicación con el servidor.', 'error'); })
                .finally(function () {
                    delete form.dataset.enviando;
                    if (botonEnviar) { botonEnviar.disabled = false; botonEnviar.innerHTML = '<i class="fas fa-paper-plane"></i> Enviar reporte'; }
                });
        }
    }
})();
</script>
