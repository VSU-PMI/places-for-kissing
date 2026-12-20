import { config } from '../config';
import { request } from '../lib/http';
import type { Booking, Seat, SessionSeats } from './types';

const call = <T>(path: string, options?: Parameters<typeof request>[2]) =>
  request<T>(config.salesUrl, path, options);

/** contracts/sales.yaml. Пользователя и роль sales берёт из токена, который добавляет request(). */
export const salesApi = {
  /** Схема мест доступна без входа. */
  listSeats: (sessionId: string, signal?: AbortSignal) =>
    call<SessionSeats>(`/api/v1/sessions/${sessionId}/seats`, { signal }),

  /** Зритель бронирует места. */
  createBooking: (sessionId: string, seats: Seat[]) =>
    call<Booking>('/api/v1/bookings', { method: 'POST', body: { sessionId, seats } }),

  /** Кассир продаёт места сразу, без брони. */
  sellSeats: (sessionId: string, seats: Seat[]) =>
    call<Booking>('/api/v1/sales', { method: 'POST', body: { sessionId, seats } }),

  /** Все брони вошедшего зрителя, новые сверху. */
  listMyBookings: (signal?: AbortSignal) =>
    call<{ items: Booking[] }>('/api/v1/bookings', { signal }).then((r) => r.items),

  /** Кассир ищет бронь по коду, который назвал зритель. */
  findBookings: (code: string) =>
    call<{ items: Booking[] }>('/api/v1/bookings', { query: { code } }).then((r) => r.items),

  /** Зритель видит только свои брони, кассир любые. */
  getBooking: (id: string, signal?: AbortSignal) => call<Booking>(`/api/v1/bookings/${id}`, { signal }),
  payBooking: (id: string) => call<Booking>(`/api/v1/bookings/${id}/payment`, { method: 'POST' }),
  cancelBooking: (id: string) => call<void>(`/api/v1/bookings/${id}`, { method: 'DELETE' }),
};
