const DEFAULT_CANDIDATES = [
  process.env.EXPO_PUBLIC_API_URL,
  // Android emulator -> host PC. A physical phone must use the PC's LAN IP
  // through EXPO_PUBLIC_API_URL; old fixed LAN addresses become stale.
  'http://10.0.2.2/html/sget/api/mobile/v1',
  'http://localhost/html/sget/api/mobile/v1',
].filter((url): url is string => Boolean(url && url.trim()));

const CANDIDATE_URLS = Array.from(new Set(DEFAULT_CANDIDATES));

export const ENV = {
  // En desarrollo web o emulador local, usa localhost con la ruta real de XAMPP.
  // En dispositivo físico, pasar la IP LAN por variable de entorno EXPO_PUBLIC_API_URL.
  API_BASE_URL: CANDIDATE_URLS[0] || 'http://localhost/html/sget/api/mobile/v1',
  APP_NAME: 'SGET Móvil',
  APP_VERSION: '1.0.0',
  ENV: process.env.NODE_ENV || 'development',
} as const;

let activeBaseUrl: string | null = null;
let resolvingPromise: Promise<string> | null = null;

async function probeUrl(baseUrl: string, timeoutMs = 3000): Promise<string> {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  try {
    const res = await fetch(`${baseUrl}/public/stats`, {
      headers: { Accept: 'application/json' },
      signal: controller.signal,
    });
    if (res.ok) {
      return baseUrl;
    }
    throw new Error(`HTTP ${res.status}`);
  } finally {
    clearTimeout(timer);
  }
}

/**
 * Resuelve en paralelo la primera URL del backend SGET que responda correctamente.
 */
export async function resolveApiBaseUrl(): Promise<string> {
  if (activeBaseUrl) return activeBaseUrl;
  if (resolvingPromise) return resolvingPromise;

  resolvingPromise = new Promise<string>((resolve) => {
    let settled = false;
    let remaining = CANDIDATE_URLS.length;

    if (remaining === 0) {
      resolve(ENV.API_BASE_URL);
      return;
    }

    CANDIDATE_URLS.forEach((url) => {
      probeUrl(url)
        .then((okUrl) => {
          if (!settled) {
            settled = true;
            activeBaseUrl = okUrl;
            resolve(okUrl);
          }
        })
        .catch(() => {
          remaining -= 1;
          if (remaining === 0 && !settled) {
            settled = true;
            resolve(ENV.API_BASE_URL);
          }
        });
    });
  }).finally(() => {
    resolvingPromise = null;
  });

  return resolvingPromise;
}

/**
 * Ejecuta fetch contra la URL activa del backend; si hay error de red, reintenta
 * descubriendo automáticamente otra IP disponible.
 */
export async function apiFetch(path: string, init?: RequestInit): Promise<Response> {
  const baseUrl = await resolveApiBaseUrl();
  try {
    return await fetch(`${baseUrl}${path}`, init);
  } catch (err) {
    activeBaseUrl = null;
    const retryBase = await resolveApiBaseUrl();
    if (retryBase !== baseUrl) {
      return fetch(`${retryBase}${path}`, init);
    }
    throw err;
  }
}
