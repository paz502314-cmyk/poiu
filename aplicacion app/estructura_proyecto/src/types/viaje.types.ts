import { EstadoViaje } from '../constants/estados';

export interface Ruta {
  id_rut: number;
  nom_rut: string;
  ori_rut: string;
  des_rut: string;
  val_rut: number;
  duracion_min?: number;
}

export interface Conductor {
  id_usu: number;
  nom_usu: string;
  num_doc_usu: string;
}

export interface Vehiculo {
  id_veh: number;
  pla_veh: string;
  mode_veh?: string;
  cap_veh: number;
}

export interface Viaje {
  id_via: number;
  fec_via: string; // YYYY-MM-DD
  hor_sal_via: string; // HH:MM:SS
  hor_lleg_via?: string; // HH:MM:SS
  val_via: number;
  est_via: EstadoViaje;
  cup_tot: number;
  cup_dis: number;
  salio: number;
  ruta: Ruta;
  conductor: Conductor;
  vehiculo: Vehiculo;
  motivo_cancelacion?: string;
  anotacion_cancelacion?: string;
}

export interface MetricasFlota {
  programados: number;
  enCurso: number;
  suspendidos: number;
  finalizados: number;
  cancelados: number;
}
