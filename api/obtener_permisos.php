<?php
/** Devuelve permisos base y decisión efectiva de una cuenta concreta. */
declare(strict_types=1);
require_once dirname(__DIR__).'/core/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
$responder=static function(bool $ok,string $mensaje,array $extra=[]):void{http_response_code($ok?200:403);echo json_encode(['status'=>$ok?'ok':'error','mensaje'=>$mensaje]+$extra,JSON_UNESCAPED_UNICODE);exit;};
Auth::requerirSesion();Auth::requerirAdmin();
if(!Auth::tieneAcceso('gestion_permisos'))$responder(false,'No tienes permiso para consultar los permisos del sistema.');
$idUsuario=(int)($_GET['id_usu']??0);
$usuario=Database::one('SELECT u.id_usu,u.nom_usu,u.id_rol_usu,r.nom_rol FROM usuario u INNER JOIN rol r ON r.id_rol=u.id_rol_usu WHERE u.id_usu=?',[$idUsuario]);
if(!$usuario||!in_array((int)$usuario['id_rol_usu'],[Config::ROL_ADMIN,Config::ROL_CONDUCTOR,Config::ROL_PASAJERO],true))$responder(false,'El usuario indicado no existe o no tiene un rol válido.');
$idRol=(int)$usuario['id_rol_usu'];
$filas=Database::all(
 'SELECT p.id_permiso,p.nombre_permiso,p.modulo,p.descripcion,
         up.permitido AS decision_usuario,rp.id_permiso AS permiso_rol
    FROM permisos p
    LEFT JOIN rol_permiso rp ON rp.id_permiso=p.id_permiso AND rp.id_rol=?
    LEFT JOIN usuario_permisos up ON up.id_permiso=p.id_permiso AND up.id_usu=?
   WHERE p.id_rol=? OR rp.id_permiso IS NOT NULL OR ?=?
   ORDER BY p.modulo,p.id_permiso',
 [$idRol,$idUsuario,$idRol,$idRol,Config::ROL_ADMIN]
);
$permisos=[];
foreach($filas as $f){$configurado=$f['decision_usuario']!==null;$activo=$configurado?(int)$f['decision_usuario']===1:$f['permiso_rol']!==null;$permisos[]=[
 'id_permiso'=>(int)$f['id_permiso'],'nombre_permiso'=>(string)$f['nombre_permiso'],'modulo'=>(string)$f['modulo'],
 'descripcion'=>(string)($f['descripcion']??''),'activo'=>$activo,'configurado'=>$configurado,'heredado'=>!$configurado
];}
$responder(true,'Permisos individuales del usuario.',[
 'usuario'=>['id_usu'=>(int)$usuario['id_usu'],'nombre'=>(string)$usuario['nom_usu'],'id_rol'=>(int)$usuario['id_rol_usu'],'rol'=>(string)$usuario['nom_rol']],
 'permisos'=>$permisos,'data'=>$permisos
]);
