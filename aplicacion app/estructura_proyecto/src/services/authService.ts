import { secureStorage } from '../utils/storage';
import { Usuario } from '../types/auth.types';
import { apiFetch } from '../config/env';

const ACCESS_TOKEN_KEY  = 'sget_access_token';
const REFRESH_TOKEN_KEY = 'sget_refresh_token';
const USER_KEY          = 'sget_user_info';
const DEVICE_ID_KEY     = 'sget_device_id';

/** Genera un UUID v4 simple sin dependencias externas */
function generarUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0;
    const v = c === 'x' ? r : (r & 0x3) | 0x8;
    return v.toString(16);
  });
}

/** Obtiene o crea el device_id persistente de este dispositivo */
async function getOrCreateDeviceId(): Promise<string> {
  let id = await secureStorage.getItem(DEVICE_ID_KEY);
  if (!id) {
    id = generarUUID();
    await secureStorage.setItem(DEVICE_ID_KEY, id);
  }
  return id;
}

function mapBackendUser(raw: Record<string, unknown>): Usuario {
  return {
    id_usu: Number(raw.id_usu ?? 0),
    nom_usu: String(raw.nom_usu ?? raw.nombre ?? ''),
    num_doc_usu: String(raw.num_doc_usu ?? raw.documento ?? ''),
    corre_usu: String(raw.corre_usu ?? raw.correo ?? ''),
    id_rol_usu: Number(raw.id_rol_usu ?? raw.rol_id ?? 0),
    estado: raw.estado !== undefined ? Number(raw.estado) : 1,
  };
}

export interface LoginResult {
  success: boolean;
  usuario?: Usuario;
  error?: string;
  intentosRestantes?: number;
  bloqueado?: boolean;
  bloqueadoSegundos?: number;
  sesionActivaOtroDispositivo?: boolean;
}

export const authService = {
  /**
   * Consulta en el backend si el identificador tiene un bloqueo activo.
   */
  async getLoginStatus(identificador: string): Promise<{
    intentosRestantes: number;
    bloqueado: boolean;
    bloqueadoSegundos: number;
  }> {
    try {
      const qs = new URLSearchParams({ identificador: identificador.trim() }).toString();
      const res = await apiFetch(`/auth/login-status?${qs}`, {
        headers: { Accept: 'application/json' },
      });
      const data = await res.json().catch(() => null);
      const payload = data?.datos ?? data?.data ?? {};
      return {
        intentosRestantes: Number(payload.intentos_restantes ?? 3),
        bloqueado: Boolean(payload.bloqueado),
        bloqueadoSegundos: Number(payload.bloqueado_segundos ?? 0),
      };
    } catch {
      return { intentosRestantes: 3, bloqueado: false, bloqueadoSegundos: 0 };
    }
  },

  /**
   * Inicio de sesión real conectado a POST /api/mobile/v1/auth/login.
   * Valida credenciales contra la BD real `sget`.
   * Permite exclusivamente Administrador (rol 1) y Conductor (rol 2).
   */
  async login(identificador: string, pass: string): Promise<LoginResult> {
    if (!identificador.trim() || !pass.trim()) {
      return { success: false, error: 'Por favor ingresa usuario y contraseña' };
    }

    try {
      const deviceId = await getOrCreateDeviceId();

      const response = await apiFetch(`/auth/login`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({
          identificador: identificador.trim(),
          password: pass.trim(),
          device_id: deviceId,
          dispositivo: 'SGET Móvil Android',
        }),
      });

      const data = await response.json().catch(() => null);

      if (!response.ok || !data?.success) {
        const extra = data?.errors ?? data?.errores ?? {};
        // Error 409 = sesión activa en otro dispositivo
        if (response.status === 409 || extra?.sesion_activa) {
          await this.clearLocalSession();
          return {
            success: false,
            error: data?.message || data?.mensaje || 'Ya existe una sesión activa en otro dispositivo.',
            sesionActivaOtroDispositivo: true,
          };
        }
        const errorMsg =
          data?.message ||
          data?.mensaje ||
          data?.error ||
          (response.status === 503
            ? 'Servicio de autenticación no disponible temporalmente. La persistencia de sesiones no está habilitada en el servidor.'
            : response.status === 403
            ? 'Acceso denegado. Rol no autorizado.'
            : 'Contraseña o credenciales incorrectas.');
        await this.clearLocalSession();
        return {
          success: false,
          error: errorMsg,
          intentosRestantes:
            extra?.intentos_restantes !== undefined
              ? Number(extra.intentos_restantes)
              : undefined,
          bloqueado:
            extra?.bloqueado !== undefined
              ? Boolean(extra.bloqueado)
              : response.status === 429,
          bloqueadoSegundos:
            extra?.bloqueado_segundos !== undefined
              ? Number(extra.bloqueado_segundos)
              : undefined,
        };
      }

      const payload = data.datos ?? data.data ?? data;
      const tokenObj = payload?.token ?? data.tokens ?? {};
      const accessToken = tokenObj.access_token ?? tokenObj.accessToken;
      const refreshToken = tokenObj.refresh_token ?? tokenObj.refreshToken;
      const rawUser = payload?.usuario ?? data.usuario;
      const usuario = rawUser ? mapBackendUser(rawUser) : undefined;

      // Guardar tokens y usuario en SecureStore
      if (accessToken) {
        await secureStorage.setItem(ACCESS_TOKEN_KEY, accessToken);
      }
      if (refreshToken) {
        await secureStorage.setItem(REFRESH_TOKEN_KEY, refreshToken);
      }
      if (usuario) {
        await secureStorage.setItem(USER_KEY, JSON.stringify(usuario));
      }

      return { success: true, usuario };
    } catch (e) {
      console.error('[authService] Error de red en login:', e);
      return {
        success: false,
        error: 'No se pudo conectar con el servidor SGET. Verifica tu conexión de red.',
      };
    }
  },

  /**
   * Cierre de sesión seguro:
   * 1. Solicita al backend la revocación del token y espera confirmación.
   * 2. Solo entonces limpia la sesión local; si falla la red, conserva la sesión
   *    para que el usuario pueda reintentar y el estado web no quede obsoleto.
   */
  async logout(): Promise<void> {
    const token = await secureStorage.getItem(ACCESS_TOKEN_KEY);
    if (!token) {
      await this.clearLocalSession();
      return;
    }

    const response = await apiFetch(`/auth/logout`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });
    const data = await response.json().catch(() => null);

    // No ocultar fallos: si el servidor no confirma la revocación, la app
    // conserva la sesión para que el usuario pueda reintentar y la web no
    // muestre un estado móvil que nunca se cerró en el backend.
    if (response.status === 401) {
      await this.clearLocalSession();
      return;
    }
    if (!response.ok || data?.success !== true) {
      throw new Error(data?.message || data?.mensaje || 'No se pudo sincronizar el cierre de sesión.');
    }

    await this.clearLocalSession();
  },

  /**
   * Restaura la sesión al iniciar la aplicación:
   * 1. Si no hay token en SecureStore -> Retorna null.
   * 2. Si el servidor responde 200 con usuario válido -> Actualiza y retorna el usuario.
   * 3. Si el servidor responde 401 o 403 (token inválido, expirado, revocado o rol revocado) ->
   *    Elimina INMEDIATAMENTE todos los tokens y datos de sesión local y retorna null.
   *    (Nunca mantiene al usuario autenticado solo por tener datos en SecureStore).
   * 4. Si ocurre un error de conexión (timeout / falla de red) ->
   *    Diferencia el error: NO elimina los tokens de SecureStore, pero NO autoriza el
   *    ingreso a pantallas privadas sin validación previa del servidor -> Retorna null.
   */
  async restoreSession(): Promise<Usuario | null> {
    const token = await secureStorage.getItem(ACCESS_TOKEN_KEY);
    if (!token) {
      await this.clearLocalSession();
      return null;
    }

    try {
      const res = await apiFetch(`/auth/me`, {
        method: 'GET',
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: 'application/json',
        },
      });

      // 1. Sesión confirmada por el servidor
      if (res.ok) {
        const data = await res.json().catch(() => null);
        const payload = data?.datos ?? data?.data ?? data;
        const rawUser = payload?.usuario ?? data?.usuario;
        if (data?.success && rawUser) {
          const usuario = mapBackendUser(rawUser);
          await secureStorage.setItem(USER_KEY, JSON.stringify(usuario));
          return usuario;
        }
      }

      // 2. Rechazo explícito del servidor (401 No autorizado / 403 Prohibido):
      // Token inválido, expirado, revocado o rol revocado en la base de datos.
      if (res.status === 401 || res.status === 403) {
        console.warn('[authService] Token rechazado por el servidor (401/403). Limpiando credenciales locales.');
        await this.clearLocalSession();
        return null;
      }

      // 3. Otro código de error del servidor (ej. 500): No permitir acceso no validado
      console.warn(`[authService] Respuesta inesperada del servidor (${res.status}).`);
      return null;
    } catch (e) {
      // 4. Error temporal de conexión (Servidor apagado, sin internet, timeout):
      // NO se eliminan los tokens de SecureStore para conservarlos, pero NO se concede
      // acceso a pantallas privadas sin una validación exitosa.
      console.warn('[authService] Falla de red al verificar sesión. Credenciales conservadas localmente:', e);
      return null;
    }
  },

  /**
   * Elimina de forma atómica y segura todas las claves de sesión en SecureStore.
   */
  async clearLocalSession(): Promise<void> {
    try {
      await secureStorage.deleteItem(ACCESS_TOKEN_KEY);
    } catch {}
    try {
      await secureStorage.deleteItem(REFRESH_TOKEN_KEY);
    } catch {}
    try {
      await secureStorage.deleteItem(USER_KEY);
    } catch {}
  },

  /**
   * Obtiene el usuario almacenado en la sesión activa (solo lectura).
   */
  async getStoredUser(): Promise<Usuario | null> {
    const data = await secureStorage.getItem(USER_KEY);
    if (!data) return null;
    try {
      return JSON.parse(data) as Usuario;
    } catch {
      return null;
    }
  },

  /**
   * Comprueba si existe un token de sesión en SecureStore.
   */
  async hasActiveSession(): Promise<boolean> {
    const token = await secureStorage.getItem(ACCESS_TOKEN_KEY);
    return Boolean(token);
  },

  /**
   * Obtiene el token de acceso actual para peticiones autenticadas.
   */
  async getAccessToken(): Promise<string | null> {
    return secureStorage.getItem(ACCESS_TOKEN_KEY);
  },

  /**
   * Obtiene el refresh token almacenado (sin renovación automática implementada).
   */
  async getRefreshToken(): Promise<string | null> {
    return secureStorage.getItem(REFRESH_TOKEN_KEY);
  },
};
