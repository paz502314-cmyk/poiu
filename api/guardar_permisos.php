<?php
/** Guarda solo decisiones individuales de la cuenta seleccionada. */
declare(strict_types=1);
require_once dirname(__DIR__).'/core/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
$responder=static function(bool $ok,string $mensaje,int $codigo=200):void{http_response_code($codigo);echo json_encode(['status'=>$ok?'ok':'error','mensaje'=>$mensaje],JSON_UNESCAPED_UNICODE);exit;};
if($_SERVER['REQUEST_METHOD']!=='POST')$responder(false,'Método no permitido.',405);
Auth::requerirSesion();Auth::requerirAdmin();
if(!Auth::tieneAcceso('gestion_permisos'))$responder(false,'No tienes permiso para gestionar los permisos del sistema.',403);
$entrada=json_decode((string)file_get_contents('php://input'),true);if(!is_array($entrada))$entrada=$_POST;
if(!Auth::validarToken((string)($entrada['_token']??'')))$responder(false,'La sesión caducó. Recarga la página.',403);
$idUsuario=(int)($entrada['id_usu']??0);$usuario=Database::one('SELECT id_usu,id_rol_usu FROM usuario WHERE id_usu=?',[$idUsuario]);
if(!$usuario||!in_array((int)$usuario['id_rol_usu'],[Config::ROL_ADMIN,Config::ROL_CONDUCTOR,Config::ROL_PASAJERO],true))$responder(false,'El usuario indicado no existe o no tiene un rol válido.',422);
$idRol=(int)$usuario['id_rol_usu'];$seleccionados=$entrada['permisos']??[];
if(!is_array($seleccionados))$responder(false,'La lista de permisos no es válida.',422);
$seleccionados=array_values(array_unique(array_filter(array_map('intval',$seleccionados),static fn($id)=>$id>0)));
try{
 Database::begin();
 $catalogo=array_map('intval',array_column(Database::all(
  'SELECT p.id_permiso FROM permisos p LEFT JOIN rol_permiso rp ON rp.id_permiso=p.id_permiso AND rp.id_rol=? WHERE p.id_rol=? OR rp.id_permiso IS NOT NULL OR ?=?',
  [$idRol,$idRol,$idRol,Config::ROL_ADMIN]
 ),'id_permiso'));
 if(array_diff($seleccionados,$catalogo)){Database::rollback();$responder(false,'La selección contiene permisos que no están disponibles para el rol de este usuario.',403);}
 $activos=array_flip($seleccionados);
 if($idUsuario===Auth::id()){
  $criticos=Database::all("SELECT id_permiso,nombre_permiso FROM permisos WHERE nombre_permiso IN ('acceder_admin','gestionar_usuarios','gestionar_permisos','gestionar_permisos_mod') OR modulo='gestion_permisos'");
  foreach($criticos as $p){$pid=(int)$p['id_permiso'];if(in_array($pid,$catalogo,true)&&!isset($activos[$pid])){Database::rollback();$responder(false,'No puedes quitarte el acceso administrativo necesario para gestionar permisos.',403);}}
 }
 // Guardar una decisión explícita por cada permiso disponible del rol.
 // Los datos de otros usuarios y permisos ajenos al catálogo no se tocan.
 foreach($catalogo as $idPermiso){
  Database::query('INSERT INTO usuario_permisos (id_usu,id_permiso,permitido) VALUES (?,?,?) ON DUPLICATE KEY UPDATE permitido=VALUES(permitido)',
   [$idUsuario,$idPermiso,isset($activos[$idPermiso])?1:0]);
 }
 Database::commit();
}catch(Throwable $e){Database::rollback();error_log('[SGET][guardar_permisos_usuario] '.$e->getMessage());$responder(false,'No se pudieron guardar los permisos individuales.',500);}
Logger::registrar(Database::pdo(),'EDITAR_PERMISOS',sprintf('Permisos individuales del usuario #%d actualizados (%d activos) por %s.',$idUsuario,count($seleccionados),Auth::nombre()));
$responder(true,sprintf('Cambios guardados solo para el usuario #%d (%d permisos activos).',$idUsuario,count($seleccionados)));
