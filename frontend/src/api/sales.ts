import { config } from '../config';
import { request } from '../lib/http';
import type { Actor, Booking, Seat, SessionSeats } from './types';

const call = <T>(path: string, options?: Parameters<typeof request>[2]) =>
  request<T>(config.salesUrl, path, options);

export const salesApi = {
  /** Схема мест доступна без входа. */
  listSeats: (sessionId: string, signal?: AbortSignal) =>
    call<SessionSeats>(`/api/v1/sessions/${sessionId}/seats`, { signal }),

  /** Зритель бронирует места. */
  createBooking: (actor: Actor, sessionId: string, seats: Seat[]) =>
    call<Booking>('/api/v1/bookings', { method: 'POST', actor, body: { sessionId, seats } }),

  /** Кассир продаёт места сразу, без брони. */
  sellSeats: (actor: Actor, sessionId: string, seats: Seat[]) =>
    call<Booking>('/api/v1/sales', { method: 'POST', actor, body: { sessionId, seats } }),

  /** Кассир ищет бронь по коду, который назвал зритель. */
  findBookings: (actor: Actor, code: string) =>
    call<{ items: Booking[] }>('/api/v1/bookings', { actor, query: { code } }).then((r) => r.items),

  getBooking: (actor: Actor, id: string, signal?: AbortSignal) =>
    call<Booking>(`/api/v1/bookings/${id}`, { actor, signal }),
  payBooking: (actor: Actor, id: string) =>
    call<Booking>(`/api/v1/bookings/${id}/payment`, { method: 'POST', actor }),
  cancelBooking: (actor: Actor, id: string) => call<void>(`/api/v1/bookings/${id}`, { method: 'DELETE', actor }),
};
