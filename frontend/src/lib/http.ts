import { dropSession, readSession } from '../auth/session';

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    public readonly code: string,
    message: string,
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
  body?: unknown;
  query?: Record<string, string | undefined>;
  signal?: AbortSignal;
}

/**
 * Запрос к сервису. Ошибки бэкенда приходят как {"error": "КОД", "message": "..."},
 * их превращаем в ApiError. Сетевые сбои получают код NETWORK_ERROR.
 *
 * Токен auth уходит в каждый запрос, если пользователь вошёл: какие операции открыты, а какие требуют
 * роли, решает сам сервис (см. security в contracts/*.yaml). Открытые операции токен не читают.
 */
export async function request<T>(base: string, path: string, options: RequestOptions = {}): Promise<T> {
  const { method = 'GET', body, query, signal } = options;

  let url = `${base}${path}`;
  const params = new URLSearchParams();
  for (const [key, value] of Object.entries(query ?? {})) {
    if (value !== undefined && value !== '') params.set(key, value);
  }
  if ([...params].length > 0) url += `?${params}`;

  const headers: Record<string, string> = { Accept: 'application/json' };
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  const session = readSession();
  if (session) headers.Authorization = `Bearer ${session.token}`;

  let response: Response;
  try {
    response = await fetch(url, {
      method,
      headers,
      body: body === undefined ? undefined : JSON.stringify(body),
      signal,
    });
  } catch (error) {
    if (error instanceof DOMException && error.name === 'AbortError') throw error;
    throw new ApiError(0, 'NETWORK_ERROR', 'Network request failed');
  }

  if (response.status === 204) return undefined as T;

  const text = await response.text();
  let data: unknown = undefined;
  if (text !== '') {
    try {
      data = JSON.parse(text);
    } catch {
      data = undefined;
    }
  }

  if (!response.ok) {
    const payload = data as { error?: string; message?: string } | undefined;
    const error = new ApiError(
      response.status,
      payload?.error ?? `HTTP_${response.status}`,
      payload?.message ?? response.statusText,
    );
    // Токен был, но сервис его не принял: вход больше недействителен. Неверный пароль (INVALID_CREDENTIALS) сюда не относится.
    if (session && error.code === 'UNAUTHORIZED') dropSession();
    throw error;
  }
  return data as T;
}
