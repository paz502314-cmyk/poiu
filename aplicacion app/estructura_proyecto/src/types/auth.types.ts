export interface Usuario {
  id_usu: number;
  nom_usu: string;
  num_doc_usu: string;
  corre_usu: string;
  id_rol_usu: number; // 1 = Admin, 2 = Conductor, 3 = Pasajero
  estado: number; // 1 = Activo, 0 = Inactivo
}

export interface SesionTokens {
  accessToken: string;
  refreshToken: string;
  expiraEn: string;
}

export interface EstadoSesion {
  estaAutenticado: boolean;
  usuario: Usuario | null;
  cargando: boolean;
}
