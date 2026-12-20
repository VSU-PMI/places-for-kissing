import { config } from '../config';
import { ApiError, request } from '../lib/http';
import { readJson, writeJson, newId } from '../lib/storage';
import { catalogApi } from './catalog';
import type { CinemaSession, Hall, HallInput, SessionInput } from './types';

/**
 * Залы и сеансы. Сервис `scheduling` в репозитории пока не реализован (services/scheduling пуст),
 * поэтому есть два варианта с одинаковым интерфейсом:
 *
 *  - `api`  — запросы к будущему сервису. Адреса взяты из README бэкенда (/api/v1/halls, /api/v1/sessions),
 *             форма данных предположительная. Когда сервис появится, сверить с contracts/scheduling.yaml;
 *  - `mock` — данные лежат в localStorage браузера. Нужен, чтобы показать экраны и пройти весь путь зрителя.
 *
 * Вариант выбирается в public/config.js (schedulingMode), пересборка не нужна.
 */
export interface SchedulingApi {
  listHalls(): Promise<Hall[]>;
  createHall(input: HallInput): Promise<Hall>;
  /** Залы не удаляются, их выводят из работы. */
  retireHall(id: string): Promise<Hall>;
  listSessions(): Promise<CinemaSession[]>;
  getSession(id: string): Promise<CinemaSession>;
  createSession(input: SessionInput): Promise<CinemaSession>;
}

const call = <T>(path: string, options?: Parameters<typeof request>[2]) =>
  request<T>(config.schedulingUrl, path, options);

const httpScheduling: SchedulingApi = {
  listHalls: () => call<{ items: Hall[] }>('/api/v1/halls').then((r) => r.items),
  createHall: (input) => call<Hall>('/api/v1/halls', { method: 'POST', body: input }),
  retireHall: (id) => call<Hall>(`/api/v1/halls/${id}/status`, { method: 'PUT', body: { status: 'retired' } }),
  listSessions: () => call<{ items: CinemaSession[] }>('/api/v1/sessions').then((r) => r.items),
  getSession: (id) => call<CinemaSession>(`/api/v1/sessions/${id}`),
  createSession: (input) => call<CinemaSession>('/api/v1/sessions', { method: 'POST', body: input }),
};

// ---------------------------------------------------------------------------
// Мок

/** Сеансы-заглушки сервиса sales (StubSessionProvider). Только для них есть схема мест. */
export const STUB_UPCOMING_SESSION_ID = '01900000-0000-7000-8000-000000000001';
const DEMO_HALL_ID = '01900000-0000-7000-8000-0000000000a1';
const STORE_KEY = 'pfk.mock.scheduling';

interface Store {
  halls: Hall[];
  sessions: CinemaSession[];
  demoSessionReady: boolean;
}

function loadStore(): Store {
  const store = readJson<Store | null>(STORE_KEY, null);
  if (store) return store;
  return {
    halls: [{ id: DEMO_HALL_ID, name: 'Зал 1 (демо)', status: 'active', rows: [8, 10, 12] }],
    sessions: [],
    demoSessionReady: false,
  };
}

/** sales считает сеанс-заглушку «завтра в 18:00 UTC», поэтому время считаем так же. */
function tomorrowEvening(): string {
  const d = new Date();
  d.setUTCDate(d.getUTCDate() + 1);
  d.setUTCHours(18, 0, 0, 0);
  return d.toISOString();
}

function withDemoTime(session: CinemaSession): CinemaSession {
  return session.id === STUB_UPCOMING_SESSION_ID ? { ...session, startsAt: tomorrowEvening() } : session;
}

/** Привязывает сеанс-заглушку к первому фильму в прокате, чтобы демо работало с настоящим catalog. */
async function ensureDemoSession(store: Store): Promise<void> {
  if (store.demoSessionReady) return;
  try {
    const films = await catalogApi.listFilms({ status: 'in_rotation' });
    if (films.length === 0) return;
    store.sessions.push({
      id: STUB_UPCOMING_SESSION_ID,
      filmId: films[0].id,
      hallId: DEMO_HALL_ID,
      startsAt: tomorrowEvening(),
      price: 45000,
    });
    store.demoSessionReady = true;
    writeJson(STORE_KEY, store);
  } catch {
    // catalog недоступен: попробуем при следующем запросе.
  }
}

class MockScheduling implements SchedulingApi {
  async listHalls() {
    return loadStore().halls;
  }

  async createHall(input: HallInput) {
    const store = loadStore();
    const hall: Hall = { id: newId(), name: input.name, status: 'active', rows: input.rows };
    store.halls.push(hall);
    writeJson(STORE_KEY, store);
    return hall;
  }

  async retireHall(id: string) {
    const store = loadStore();
    const hall = store.halls.find((h) => h.id === id);
    if (!hall) throw new ApiError(404, 'HALL_NOT_FOUND', 'Hall not found');
    hall.status = 'retired';
    writeJson(STORE_KEY, store);
    return hall;
  }

  async listSessions() {
    const store = loadStore();
    await ensureDemoSession(store);
    return store.sessions.map(withDemoTime).sort((a, b) => a.startsAt.localeCompare(b.startsAt));
  }

  async getSession(id: string) {
    const sessions = await this.listSessions();
    const found = sessions.find((s) => s.id === id);
    if (!found) throw new ApiError(404, 'SESSION_NOT_FOUND', 'Session not found');
    return found;
  }

  async createSession(input: SessionInput) {
    const store = loadStore();
    const session: CinemaSession = { id: newId(), ...input };
    store.sessions.push(session);
    writeJson(STORE_KEY, store);
    return session;
  }
}

export const schedulingApi: SchedulingApi = config.schedulingMode === 'api' ? httpScheduling : new MockScheduling();
