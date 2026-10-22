<?php
/**
 * Regresión de permisos individuales y herencia.
 * Ejecutar: php pruebas/permisos_individuales.php
 * Crea cuentas temporales, valida en procesos PHP nuevos y las elimina al final.
 */
declare(strict_types=1);
session_save_path(__DIR__);
require_once dirname(__DIR__).'/core/bootstrap.php';

$casos=[
 [Config::ROL_ADMIN,'gestionar_asignaciones','asignaciones'],
 [Config::ROL_CONDUCTOR,'gestionar_propio_viaje','gestionar_propio_viaje'],
 [Config::ROL_PASAJERO,'hacer_reserva','hacer_reserva'],
];
$creados=[];$sid=session_id();
$accesoEnProceso=static function(int $usuario,int $rol,string $permiso):string{
 $bootstrap=var_export(dirname(__DIR__).'/core/bootstrap.php',true);
 $code='require '.$bootstrap.'; $_SESSION=["id_usu"=>'.$usuario.',"documento"=>"TEST","rol"=>'.$rol.',"ultimo_acceso"=>time()]; Auth::requerirAcceso('.var_export($permiso,true).'); echo "ACCESS_OK";';
 $pipes=[];$proc=proc_open([PHP_BINARY,'-r',$code],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
 if(!is_resource($proc))throw new RuntimeException('No se pudo iniciar el proceso de verificación.');
 fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);proc_close($proc);
 return (string)$out.(string)$err;
};
try{
 $pares=[];
 foreach($casos as [$rol,$nombrePermiso,$recurso]){
  $ids=[];
  for($i=0;$i<3;$i++){
   $doc='T'.bin2hex(random_bytes(8));
   $ids[]=Database::insert('INSERT INTO usuario(tip_doc_usu,num_doc_usu,nom_usu,corre_usu,id_rol_usu,pass_usu,estado,est_con_usu) VALUES(?,?,?,?,?,?,1,?)',
    ['CC',$doc,'Prueba permisos '.$rol.' '.$i,$doc.'@test.invalid',$rol,password_hash(bin2hex(random_bytes(12)),PASSWORD_DEFAULT),$rol===Config::ROL_CONDUCTOR?1:null]);
   $creados[]=$ids[$i];
  }
  $p=Database::one('SELECT id_permiso FROM permisos WHERE nombre_permiso=? LIMIT 1',[$nombrePermiso]);
  if(!$p)throw new RuntimeException("No existe el permiso de prueba {$nombrePermiso}");
  $pares[]=[$rol,$recurso,(int)$p['id_permiso'],$ids[0],$ids[1],$ids[2]];
 }

 foreach($pares as [$rol,$nombre,$idPermiso,$usuarioA,$usuarioB]){
  $base=(int)Database::scalar('SELECT COUNT(*) FROM rol_permiso WHERE id_rol=? AND id_permiso=?',[$rol,$idPermiso]);
  Database::query('INSERT INTO usuario_permisos(id_usu,id_permiso,permitido) VALUES(?,?,0) ON DUPLICATE KEY UPDATE permitido=0',[$usuarioA,$idPermiso]);
  Database::query('INSERT INTO usuario_permisos(id_usu,id_permiso,permitido) VALUES(?,?,1) ON DUPLICATE KEY UPDATE permitido=1',[$usuarioB,$idPermiso]);
  $_SESSION=['id_usu'=>$usuarioA,'documento'=>'TEST','rol'=>$rol];
  if(Auth::tieneAcceso($nombre))throw new RuntimeException("FALLA rol {$rol}: no aplicó la denegación individual a A");
  $_SESSION=['id_usu'=>$usuarioB,'documento'=>'TEST','rol'=>$rol];
  if(!Auth::tieneAcceso($nombre))throw new RuntimeException("FALLA rol {$rol}: el cambio de A afectó a B");
  if((int)Database::scalar('SELECT COUNT(*) FROM rol_permiso WHERE id_rol=? AND id_permiso=?',[$rol,$idPermiso])!==$base)throw new RuntimeException("FALLA rol {$rol}: cambió la configuración global del rol");
  if((int)Database::scalar('SELECT permitido FROM usuario_permisos WHERE id_usu=? AND id_permiso=?',[$usuarioA,$idPermiso])!==0)throw new RuntimeException("FALLA rol {$rol}: la decisión individual no persistió");
  $respuesta=$accesoEnProceso($usuarioA,$rol,$nombre);
  if(str_contains($respuesta,'ACCESS_OK')||!str_contains($respuesta,'Acceso Restringido'))throw new RuntimeException("FALLA rol {$rol}: el guard de página no denegó acceso directo");
  echo "OK rol {$rol}: A/B aislados, valor persistido, rol base intacto y acceso directo denegado.\n";
 }

 [$rol,$nombre,$idPermiso,,$usuarioB,$usuarioC]=$pares[2];
 Database::query('DELETE FROM usuario_permisos WHERE id_usu=? AND id_permiso=?',[$usuarioC,$idPermiso]);
 $_SESSION=['id_usu'=>$usuarioC,'documento'=>'TEST','rol'=>$rol];
 if(!Auth::tieneAcceso($nombre))throw new RuntimeException('FALLA: el usuario sin decisión individual no heredó el permiso base.');
 if(!str_contains($accesoEnProceso($usuarioC,$rol,$nombre),'ACCESS_OK'))throw new RuntimeException('FALLA: el permiso heredado no permitió el acceso directo.');
 echo "OK herencia: sin configuración individual se usa el rol, incluso en un proceso nuevo.\n";
}finally{
 if($creados){$marks=implode(',',array_fill(0,count($creados),'?'));Database::query("DELETE FROM usuario WHERE id_usu IN ({$marks})",$creados);}
 $_SESSION=[];
 if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
 $archivo=__DIR__.'/sess_'.$sid;if(is_file($archivo))@unlink($archivo);
}
