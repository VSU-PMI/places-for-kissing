import { config } from '../config';
import { request } from '../lib/http';
import type { CinemaSession, Hall, HallInput, SessionInput } from './types';

const call = <T>(path: string, options?: Parameters<typeof request>[2]) =>
  request<T>(config.schedulingUrl, path, options);

/** Залы и сеансы, contracts/scheduling.yaml. Чтение открыто, изменения требуют роли admin. */
export const schedulingApi = {
  listHalls: () => call<{ items: Hall[] }>('/api/v1/halls').then((r) => r.items),
  getHall: (id: string) => call<Hall>(`/api/v1/halls/${id}`),
  createHall: (input: HallInput) => call<Hall>('/api/v1/halls', { method: 'POST', body: input }),
  /** Залы не удаляются, их выводят из работы. */
  retireHall: (id: string) => call<Hall>(`/api/v1/halls/${id}/status`, { method: 'PUT', body: { status: 'retired' } }),

  /** Сеансы по времени начала. */
  listSessions: () => call<{ items: CinemaSession[] }>('/api/v1/sessions').then((r) => r.items),
  getSession: (id: string) => call<CinemaSession>(`/api/v1/sessions/${id}`),
  /** Сервер сам проверяет пересечение с другими сеансами зала (409 SESSION_ALREADY_OVERLAPS). */
  createSession: (input: SessionInput) => call<CinemaSession>('/api/v1/sessions', { method: 'POST', body: input }),
  /** Изменить и отменить можно только будущий сеанс без броней и билетов (409 SESSION_HAS_BOOKINGS). */
  updateSession: (id: string, input: SessionInput) => call<CinemaSession>(`/api/v1/sessions/${id}`, { method: 'PUT', body: input }),
  cancelSession: (id: string) => call<void>(`/api/v1/sessions/${id}`, { method: 'DELETE' }),
};
