import { readJson, writeJson } from './storage';

/**
 * В sales нет запроса «все брони зрителя», есть только getBooking по id.
 * Поэтому идентификаторы своих броней запоминаем в браузере.
 */
const key = (userId: string) => `pfk.bookings.${userId}`;

export function listMyBookingIds(userId: string): string[] {
  return readJson<string[]>(key(userId), []);
}

export function rememberBooking(userId: string, bookingId: string): void {
  const ids = listMyBookingIds(userId).filter((id) => id !== bookingId);
  writeJson(key(userId), [bookingId, ...ids].slice(0, 50));
}
