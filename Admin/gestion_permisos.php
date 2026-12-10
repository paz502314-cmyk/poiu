<?php
/** Gestión individual de permisos, con usuarios agrupados por rol. */
declare(strict_types=1);
require_once __DIR__ . '/../core/bootstrap.php';
Auth::requerirSesion();
Auth::requerirAdmin();
Auth::requerirAcceso('gestion_permisos');

$roles = [
    0 => 'Todos',
    Config::ROL_ADMIN => 'Administradores',
    Config::ROL_CONDUCTOR => 'Conductores',
    Config::ROL_PASAJERO => 'Pasajeros',
];
$usuarios = Database::all(
    'SELECT u.id_usu,u.nom_usu,u.num_doc_usu,u.corre_usu,u.id_rol_usu,r.nom_rol
       FROM usuario u INNER JOIN rol r ON r.id_rol=u.id_rol_usu
      WHERE u.estado=? AND u.id_rol_usu IN (?,?,?)
      ORDER BY r.id_rol,u.nom_usu,u.id_usu',
    [Config::USU_ACTIVO, Config::ROL_ADMIN, Config::ROL_CONDUCTOR, Config::ROL_PASAJERO]
);
$conteos = [Config::ROL_ADMIN => 0, Config::ROL_CONDUCTOR => 0, Config::ROL_PASAJERO => 0];
foreach ($usuarios as $usuario) {
    $rolId = (int)$usuario['id_rol_usu'];
    if (isset($conteos[$rolId])) $conteos[$rolId]++;
}
$rolSeleccionado = (int)($_GET['rol'] ?? 0);
if (!isset($roles[$rolSeleccionado])) $rolSeleccionado = 0;
$usuariosVisibles = $rolSeleccionado === 0
    ? $usuarios
    : array_values(array_filter($usuarios, static fn($u) => (int)$u['id_rol_usu'] === $rolSeleccionado));
$tituloPagina = 'Gestión de Permisos';
include __DIR__ . '/../views/partials/head.php';
?>
<?php include __DIR__ . '/../includes/sidebar.php'; ?>
<div class="sget-shell">
 <?php include __DIR__ . '/../includes/header.php'; ?>
 <main class="sget-main">
  <header class="sget-page-head">
   <div><h1 class="sget-page-title"><i class="fas fa-user-shield"></i> Gestión de Permisos</h1>
    <p class="sget-page-sub">Configura los permisos de cada cuenta. Las excepciones individuales no modifican los permisos de otras personas ni la base de su rol.</p>
   </div>
  </header>
  <section class="sget-card" style="padding:1.15rem">
   <nav aria-label="Filtrar usuarios por rol" style="display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:1.1rem">
    <?php foreach ($roles as $idRol => $nombreRol): $cantidad = $idRol === 0 ? count($usuarios) : $conteos[$idRol]; ?>
     <a class="sget-btn <?= $rolSeleccionado === $idRol ? 'sget-btn--primario' : 'sget-btn--neutro' ?>"
        href="?rol=<?= (int)$idRol ?>" aria-current="<?= $rolSeleccionado === $idRol ? 'page' : 'false' ?>">
      <?= htmlspecialchars($nombreRol, ENT_QUOTES, 'UTF-8') ?> (<?= $cantidad ?>)
     </a>
    <?php endforeach; ?>
   </nav>
   <div style="overflow-x:auto">
    <table class="sget-table" style="width:100%">
     <thead><tr><th>Cuenta</th><th>Correo</th><th>Rol</th><th>Permisos</th></tr></thead>
     <tbody>
      <?php if (!$usuariosVisibles): ?>
       <tr><td colspan="4" class="sget-help" style="text-align:center;padding:1.5rem">No hay usuarios activos en este grupo.</td></tr>
      <?php else: foreach ($usuariosVisibles as $u): ?>
       <tr>
        <td><strong><?= htmlspecialchars((string)$u['nom_usu'], ENT_QUOTES, 'UTF-8') ?></strong><small style="display:block;color:var(--sget-text-muted,#718096)"><?= htmlspecialchars((string)$u['num_doc_usu'], ENT_QUOTES, 'UTF-8') ?></small></td>
        <td><?= htmlspecialchars((string)$u['corre_usu'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars((string)$u['nom_rol'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><button type="button" class="sget-btn sget-btn--primario" data-configurar-permisos
          data-id="<?= (int)$u['id_usu'] ?>"
          data-nombre="<?= htmlspecialchars((string)$u['nom_usu'], ENT_QUOTES, 'UTF-8') ?>"
          data-rol="<?= htmlspecialchars((string)$u['nom_rol'], ENT_QUOTES, 'UTF-8') ?>">
          <i class="fas fa-sliders"></i> Configurar
        </button></td>
       </tr>
      <?php endforeach; endif; ?>
     </tbody>
    </table>
   </div>
  </section>
 </main>
</div>

<div class="sget-modal-wrap" id="modalPermisosUsuario" data-sget-capa aria-hidden="true">
 <section class="sget-modal sget-modal--lg" data-sget-panel role="dialog" aria-modal="true" aria-labelledby="tituloModalPermisos">
  <header class="sget-modal__head">
   <div><h2 class="sget-modal__titulo" id="tituloModalPermisos"><span class="sget-modal__icono"><i class="fas fa-user-shield"></i></span>Configurar permisos</h2>
    <p class="sget-modal__sub"><strong id="modalNombreUsuario"></strong> · <span id="modalRolUsuario"></span></p>
   </div><button type="button" class="sget-modal__cerrar" id="cerrarModalPermisos" aria-label="Cerrar">×</button>
  </header>
  <div class="sget-modal__body sget-scroll">
   <p class="sget-help">Permisos disponibles para este rol. La selección se guarda únicamente para esta cuenta; puedes quitar permisos heredados del rol.</p>
   <div id="estadoPermisos" class="sget-help" role="status" aria-live="polite">Selecciona una cuenta.</div>
   <form id="formPermisosUsuario" data-sget-confirm="update"><div id="listaPermisosUsuario" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(245px,1fr));gap:.65rem;margin-top:.9rem"></div>
    <footer class="sget-modal__foot" style="padding-left:0;padding-right:0">
     <button type="button" class="sget-btn sget-btn--neutro" id="cancelarModalPermisos">Cancelar</button>
     <button class="sget-btn sget-btn--primario" type="submit" id="guardarPermisos" disabled><i class="fas fa-floppy-disk"></i> Guardar cambios</button>
    </footer>
   </form>
  </div>
 </section>
</div>
<script>
(function(){
 'use strict';
 const modal=document.getElementById('modalPermisosUsuario');
 const lista=document.getElementById('listaPermisosUsuario');
 const estado=document.getElementById('estadoPermisos');
 const form=document.getElementById('formPermisosUsuario');
 const guardar=document.getElementById('guardarPermisos');
 const token=<?= json_encode(Auth::token(), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
 const nombres={acceder_admin:'Dashboard',gestionar_usuarios:'Usuarios',gestionar_asignaciones:'Asignaciones',gestionar_viajes:'Viajes',gestionar_vehiculos:'Vehículos',gestionar_permisos_mod:'Permisos',ver_logs:'Logs de auditoría',ver_reportes_panel:'Reportes',ver_calificaciones:'Calificaciones',calificar_viaje:'Calificar viajes',gestionar_reservas:'Mis reservas',ver_buzon:'Buzón',ver_notificaciones:'Notificaciones',ver_manifiesto:'Manifiesto de sus viajes',gestionar_propio_viaje:'Viajes asignados',operar_viaje:'Operar viajes asignados',crear_ruta:'Crear rutas',editar_ruta:'Editar rutas',eliminar_ruta:'Eliminar rutas',suspender_ruta:'Suspender rutas',crear_viaje:'Crear viajes',cancelar_viaje:'Cancelar viajes',redirigir_viaje:'Redirigir viajes',hacer_reserva:'Realizar reservas',cancelar_reserva:'Cancelar reservas propias',registrar_vehiculo:'Registrar vehículos',asignar_conductor:'Asignar conductores',suspender_usuario:'Suspender usuarios',suspender_vehiculo:'Suspender vehículos',cancelar_viaje_admin:'Cancelar viajes administrativamente',gestionar_anuncios:'Gestionar anuncios',gestionar_comunicados:'Enviar comunicados',gestionar_reportes_pasajeros:'Gestionar reportes de pasajeros',crear_reporte:'Crear reportes'};
 let usuarioActual=null;
 function cerrar(){delete modal.dataset.abierto;modal.setAttribute('aria-hidden','true');lista.replaceChildren();usuarioActual=null;}
 function abrir(){modal.dataset.abierto='1';modal.setAttribute('aria-hidden','false');}
 document.getElementById('cerrarModalPermisos').addEventListener('click',cerrar);
 document.getElementById('cancelarModalPermisos').addEventListener('click',cerrar);
 modal.addEventListener('click',e=>{if(e.target===modal)cerrar();});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&modal.dataset.abierto==='1')cerrar();});
 async function cargar(id,nombre,rol){
  usuarioActual=String(id);document.getElementById('modalNombreUsuario').textContent=nombre;document.getElementById('modalRolUsuario').textContent=rol;
  lista.replaceChildren();estado.textContent='Cargando permisos…';guardar.disabled=true;abrir();
  try{
   const r=await fetch('../api/obtener_permisos.php?id_usu='+encodeURIComponent(id),{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}});
   const j=await r.json();if(!r.ok||j.status!=='ok')throw new Error(j.mensaje||'No se pudieron cargar los permisos.');
   if(!j.permisos.length){estado.textContent='Este rol no tiene permisos disponibles en el catálogo.';return;}
   j.permisos.forEach(p=>{
    const label=document.createElement('label');label.className='sget-card';label.style.cssText='padding:.8rem;display:flex;align-items:center;gap:.65rem;cursor:pointer';
    const cb=document.createElement('input');cb.type='checkbox';cb.name='permisos[]';cb.value=String(p.id_permiso);cb.checked=!!p.activo;
    const cuerpo=document.createElement('span');cuerpo.style.flex='1';
    const titulo=document.createElement('strong');titulo.textContent=nombres[p.nombre_permiso]||p.descripcion||p.nombre_permiso.replace(/_/g,' ');
    const meta=document.createElement('small');meta.style.cssText='display:block;color:var(--sget-text-muted,#718096)';
    const actualizar=()=>{meta.textContent=(p.configurado?'INDIVIDUAL':'HEREDADO DEL ROL')+' · '+(cb.checked?'ACTIVO':'DESACTIVADO');};
    actualizar();cb.addEventListener('change',()=>{p.configurado=true;actualizar();});cuerpo.append(titulo,meta);label.append(cb,cuerpo);lista.append(label);
   });
   estado.textContent='Los cambios se aplican únicamente a '+nombre+'.';guardar.disabled=false;
  }catch(e){estado.textContent=e.message;}
 }
 document.querySelectorAll('[data-configurar-permisos]').forEach(b=>b.addEventListener('click',()=>cargar(b.dataset.id,b.dataset.nombre,b.dataset.rol)));
 form.addEventListener('submit',async e=>{
  e.preventDefault();if(!usuarioActual)return;guardar.disabled=true;estado.textContent='Guardando cambios…';
  const body=new FormData();body.append('_token',token);body.append('id_usu',usuarioActual);
  lista.querySelectorAll('input[name="permisos[]"]:checked').forEach(cb=>body.append('permisos[]',cb.value));
  try{const r=await fetch('../api/guardar_permisos.php',{method:'POST',body,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}});const j=await r.json();if(!r.ok||j.status!=='ok')throw new Error(j.mensaje||'No se pudieron guardar los permisos.');estado.textContent=j.mensaje;guardar.disabled=false;}
  catch(e){estado.textContent=e.message;guardar.disabled=false;}
 });
})();
</script>
<?php include __DIR__ . '/../views/partials/foot.php'; ?>
