import { apiFetch } from '../config/env';
import { Viaje, MetricasFlota } from '../types/viaje.types';
import { ESTADOS_VIAJE, EstadoViaje } from '../constants/estados';
import { authService } from './authService';

export interface LandingStats {
  rutas_activas: number;
  viajes_publicados: number;
  fecha_consulta: string;
}

export interface ViajePublico {
  id_via: number;
  fec_via: string;
  hor_sal_via: string;
  hor_lleg_via?: string;
  val_via: number;
  est_via: string;
  cup_tot: number;
  cup_dis: number;
  ruta: {
    nom_rut: string;
    ori_rut: string;
    des_rut: string;
    duracion_min?: number;
  };
  vehiculo?: {
    pla_veh: string;
    mode_veh: string;
    cap_veh: number;
  } | null;
}

export interface CatalogoRuta {
  id_ruta: number;
  nombre: string;
  origen: string;
  destino: string;
  distancia_km: number;
  duracion_estimada: string;
  precio: number;
}

export interface CatalogoConductor {
  id_conductor: number;
  nombre: string;
  documento: string;
  telefono: string;
  correo: string;
  disponible?: boolean;
  estado?: string;
  motivo?: string;
}

export interface CatalogoVehiculo {
  id_vehiculo: number;
  placa: string;
  modelo: string;
  capacidad: number;
  estado: string;
  disponible?: boolean;
  motivo?: string;
}

export interface CrearViajePayload {
  id_ruta: number;
  id_conductor: number;
  id_vehiculo: number;
  fecha: string;
  hora_salida: string;
  hora_llegada?: string;
  precio: number;
}

function mapBackendViaje(item: any): Viaje {
  const duracionStr = String(item?.ruta?.duracion_estimada ?? '');
  const duracionMatch = duracionStr.match(/\d+/);
  return {
    id_via: Number(item?.id_viaje ?? item?.id ?? 0),
    fec_via: String(item?.fecha ?? ''),
    hor_sal_via: String(item?.hora_salida ?? ''),
    hor_lleg_via: item?.hora_llegada ? String(item.hora_llegada) : undefined,
    val_via: Number(item?.precio ?? 0),
    est_via: (item?.estado ?? ESTADOS_VIAJE.PROGRAMADO) as EstadoViaje,
    cup_tot: Number(item?.cupos_totales ?? 0),
    cup_dis: Number(item?.cupos_disponibles ?? 0),
    salio: item?.estado === ESTADOS_VIAJE.EN_CURSO || item?.estado === ESTADOS_VIAJE.FINALIZADO ? 1 : 0,
    ruta: {
      id_rut: Number(item?.ruta?.id_ruta ?? 0),
      nom_rut: String(item?.ruta?.nombre ?? 'Ruta'),
      ori_rut: String(item?.ruta?.origen ?? ''),
      des_rut: String(item?.ruta?.destino ?? ''),
      val_rut: Number(item?.precio ?? 0),
      duracion_min: duracionMatch ? Number(duracionMatch[0]) : undefined,
    },
    conductor: {
      id_usu: Number(item?.conductor?.id_conductor ?? 0),
      nom_usu: String(item?.conductor?.nombre ?? 'Sin asignar'),
      num_doc_usu: String(item?.conductor?.documento ?? ''),
    },
    vehiculo: {
      id_veh: Number(item?.vehiculo?.id_vehiculo ?? 0),
      pla_veh: String(item?.vehiculo?.placa ?? '---'),
      mode_veh: String(item?.vehiculo?.modelo ?? ''),
      cap_veh: Number(item?.vehiculo?.capacidad ?? item?.cupos_totales ?? 0),
    },
    motivo_cancelacion: item?.datos_cancelacion?.motivo || undefined,
    anotacion_cancelacion: item?.datos_cancelacion?.anotacion || undefined,
  };
}

export const apiService = {
  /**
   * Consulta las estadísticas públicas de la base de datos real SGET.
   */
  async getLandingStats(): Promise<LandingStats> {
    try {
      const res = await apiFetch(`/public/stats`, {
        headers: { Accept: 'application/json' },
      });
      if (!res.ok) {
        throw new Error(`HTTP error ${res.status}`);
      }
      const data = await res.json();
      if (data.success && data.datos) {
        return data.datos as LandingStats;
      }
      throw new Error(data.error || 'Respuesta inválida');
    } catch (e) {
      console.warn('[apiService] Error al obtener estadísticas públicas:', e);
      throw e;
    }
  },

  /**
   * Consulta los viajes disponibles publicados en la base de datos real SGET.
   * Excluye automáticamente viajes cancelados y finalizados.
   */
  async getLandingViajes(): Promise<ViajePublico[]> {
    try {
      const res = await apiFetch(`/public/viajes`, {
        headers: { Accept: 'application/json' },
      });
      if (!res.ok) {
        throw new Error(`HTTP error ${res.status}`);
      }
      const data = await res.json();
      if (data.success && Array.isArray(data.datos)) {
        return data.datos as ViajePublico[];
      }
      throw new Error(data.error || 'Respuesta inválida');
    } catch (e) {
      console.warn('[apiService] Error al obtener viajes públicos:', e);
      throw e;
    }
  },

  /**
   * Consulta el listado real de viajes desde MariaDB (GET /viajes, Admin).
   */
  async getViajes(porPagina = 50): Promise<Viaje[]> {
    const token = await authService.getAccessToken();
    if (!token) {
      throw new Error('Sesión no autenticada');
    }

    const res = await apiFetch(`/viajes?por_pagina=${porPagina}`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });

    const data = await res.json().catch(() => null);
    if (!res.ok || !data?.success) {
      throw new Error(data?.message || data?.mensaje || `HTTP error ${res.status}`);
    }

    const payload = data.datos ?? data.data ?? {};
    const lista = Array.isArray(payload.viajes)
      ? payload.viajes
      : Array.isArray(payload.registros)
      ? payload.registros
      : [];

    return lista.map(mapBackendViaje);
  },

  /**
   * Consulta el detalle de un viaje específico (GET /viajes/{id}, Admin).
   */
  async getViajeDetalle(id_via: number): Promise<Viaje> {
    const token = await authService.getAccessToken();
    if (!token) {
      throw new Error('Sesión no autenticada');
    }

    const res = await apiFetch(`/viajes/${id_via}`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });

    const data = await res.json().catch(() => null);
    if (!res.ok || !data?.success) {
      throw new Error(data?.message || data?.mensaje || `HTTP error ${res.status}`);
    }

    const payload = data.datos ?? data.data ?? data;
    return mapBackendViaje(payload);
  },

  /**
   * Consulta catálogos de rutas, conductores y vehículos para crear viajes (GET /viajes/catalogos, Admin).
   */
  async getCatalogosViajes(params?: {
    fecha?: string;
    hora_salida?: string;
    duracion_min?: number;
  }): Promise<{
    rutas: CatalogoRuta[];
    conductores: CatalogoConductor[];
    vehiculos: CatalogoVehiculo[];
  }> {
    const token = await authService.getAccessToken();
    if (!token) {
      throw new Error('Sesión no autenticada');
    }

    const query = new URLSearchParams();
    if (params?.fecha) query.set('fecha', params.fecha);
    if (params?.hora_salida) query.set('hora_salida', params.hora_salida);
    if (params?.duracion_min && params.duracion_min > 0) {
      query.set('duracion_min', String(params.duracion_min));
    }
    const qs = query.toString();
    const url = `/viajes/catalogos${qs ? `?${qs}` : ''}`;

    const res = await apiFetch(url, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });

    const data = await res.json().catch(() => null);
    if (!res.ok || !data?.success) {
      throw new Error(data?.message || data?.mensaje || `HTTP error ${res.status}`);
    }

    const payload = data.datos ?? data.data ?? {};
    return {
      rutas: Array.isArray(payload.rutas) ? payload.rutas : [],
      conductores: Array.isArray(payload.conductores) ? payload.conductores : [],
      vehiculos: Array.isArray(payload.vehiculos) ? payload.vehiculos : [],
    };
  },

  /**
   * Crea un nuevo viaje en MariaDB (POST /viajes, Admin).
   */
  async crearViaje(body: CrearViajePayload): Promise<Viaje> {
    const token = await authService.getAccessToken();
    if (!token) {
      throw new Error('Sesión no autenticada');
    }

    const res = await apiFetch(`/viajes`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify(body),
    });

    const data = await res.json().catch(() => null);
    if (!res.ok || !data?.success) {
      throw new Error(data?.message || data?.mensaje || `Error HTTP ${res.status}`);
    }

    const payload = data.datos ?? data.data ?? data;
    return mapBackendViaje(payload);
  },

  /**
   * Consulta los viajes asignados al conductor autenticado (GET /asignaciones, solo lectura).
   */
  async getMisAsignaciones(): Promise<Viaje[]> {
    const token = await authService.getAccessToken();
    if (!token) {
      throw new Error('Sesión no autenticada');
    }

    const res = await apiFetch(`/asignaciones?por_pagina=50`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });

    const data = await res.json().catch(() => null);
    if (!res.ok || !data?.success) {
      throw new Error(data?.message || data?.mensaje || `HTTP error ${res.status}`);
    }

    const payload = data.datos ?? data.data ?? {};
    const lista = Array.isArray(payload.asignaciones)
      ? payload.asignaciones
      : Array.isArray(payload.registros)
      ? payload.registros
      : [];

    return lista.map((asig: any) => mapBackendViaje(asig?.viaje ?? asig));
  },

  /**
   * Suspende un viaje programado o en curso (POST /viajes/{id}/suspender, Admin).
   */
  async suspenderViaje(id_via: number): Promise<{ viaje: Viaje; mensaje: string }> {
    const token = await authService.getAccessToken();
    if (!token) {
      throw new Error('Sesión no autenticada');
    }

    const res = await apiFetch(`/viajes/${id_via}/suspender`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });

    const data = await res.json().catch(() => null);
    if (!res.ok || !data?.success) {
      throw new Error(data?.message || data?.mensaje || `Error HTTP ${res.status}`);
    }

    const payload = data.datos ?? data.data ?? data;
    return {
      viaje: mapBackendViaje(payload),
      mensaje: data?.message || data?.mensaje || 'Viaje suspendido exitosamente',
    };
  },

  /**
   * Adelanta/despacha un viaje programado con motivo obligatorio (POST /viajes/{id}/despachar, Admin).
   */
  async despacharViaje(id_via: number, motivo: string): Promise<{ viaje: Viaje; mensaje: string }> {
    const token = await authService.getAccessToken();
    if (!token) {
      throw new Error('Sesión no autenticada');
    }

    const res = await apiFetch(`/viajes/${id_via}/despachar`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({ motivo }),
    });

    const data = await res.json().catch(() => null);
    if (!res.ok || !data?.success) {
      throw new Error(data?.message || data?.mensaje || `Error HTTP ${res.status}`);
    }

    const payload = data.datos ?? data.data ?? data;
    return {
      viaje: mapBackendViaje(payload),
      mensaje: data?.message || data?.mensaje || 'Viaje despachado exitosamente',
    };
  },

  /**
   * Reactiva un viaje suspendido (POST /viajes/{id}/reactivar, Admin).
   */
  async reactivarViaje(id_via: number): Promise<{ viaje: Viaje; mensaje: string }> {
    const token = await authService.getAccessToken();
    if (!token) throw new Error('Sesión no autenticada');

    const res = await apiFetch(`/viajes/${id_via}/reactivar`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });

    const data = await res.json().catch(() => null);
    if (!res.ok || !data?.success) {
      throw new Error(data?.message || data?.mensaje || `Error HTTP ${res.status}`);
    }

    const payload = data.datos ?? data.data ?? data;
    return {
      viaje: mapBackendViaje(payload),
      mensaje: data?.message || data?.mensaje || 'Viaje reactivado exitosamente',
    };
  },

  /**
   * Edita un viaje programado (PATCH /viajes/{id}, Admin).
   */
  async actualizarViaje(id_via: number, body: CrearViajePayload): Promise<Viaje> {
    const token = await authService.getAccessToken();
    if (!token) throw new Error('Sesión no autenticada');

    const res = await apiFetch(`/viajes/${id_via}`, {
      method: 'PATCH',
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify(body),
    });

    const data = await res.json().catch(() => null);
    if (!res.ok || !data?.success) {
      throw new Error(data?.message || data?.mensaje || `Error HTTP ${res.status}`);
    }

    return mapBackendViaje(data.datos ?? data.data ?? data);
  },

  /**
   * Cancela un viaje (DELETE /viajes/{id}, Admin).
   */
  async cancelarViaje(
    id_via: number,
    motivo: string,
    anotacion?: string
  ): Promise<{ viaje: Viaje | null; mensaje: string }> {
    const token = await authService.getAccessToken();
    if (!token) throw new Error('Sesión no autenticada');

    const res = await apiFetch(`/viajes/${id_via}`, {
      method: 'DELETE',
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({ motivo, anotacion: anotacion || motivo }),
    });

    const data = await res.json().catch(() => null);
    if (!res.ok || !data?.success) {
      throw new Error(data?.message || data?.mensaje || `Error HTTP ${res.status}`);
    }

    const payload = data.datos ?? data.data ?? null;
    return {
      viaje: payload ? mapBackendViaje(payload) : null,
      mensaje: data?.message || data?.mensaje || 'Viaje cancelado exitosamente',
    };
  },

  /**
   * Finaliza un viaje en curso indicando el motivo (POST /viajes/{id}/finalizar, Admin o Conductor).
   */
  async finalizarViaje(
    id_via: number,
    motivo: string
  ): Promise<{ viaje: Viaje | null; mensaje: string }> {
    const token = await authService.getAccessToken();
    if (!token) throw new Error('Sesión no autenticada');

    const res = await apiFetch(`/viajes/${id_via}/finalizar`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({ motivo }),
    });

    const data = await res.json().catch(() => null);
    if (!res.ok || !data?.success) {
      throw new Error(data?.message || data?.mensaje || `Error HTTP ${res.status}`);
    }

    const payload = data.datos ?? data.data ?? null;
    return {
      viaje: payload ? mapBackendViaje(payload) : null,
      mensaje: data?.message || data?.mensaje || 'Viaje finalizado exitosamente',
    };
  },

  calcularMetricas(viajes: Viaje[]): MetricasFlota {
    return {
      programados: viajes.filter((v) => v.est_via === ESTADOS_VIAJE.PROGRAMADO).length,
      enCurso: viajes.filter((v) => v.est_via === ESTADOS_VIAJE.EN_CURSO).length,
      suspendidos: viajes.filter((v) => v.est_via === ESTADOS_VIAJE.SUSPENDIDO).length,
      finalizados: viajes.filter((v) => v.est_via === ESTADOS_VIAJE.FINALIZADO).length,
      cancelados: viajes.filter((v) => v.est_via === ESTADOS_VIAJE.CANCELADO).length,
    };
  },
};
