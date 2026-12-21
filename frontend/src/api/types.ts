// Типы повторяют contracts/catalog.yaml, contracts/sales.yaml и contracts/scheduling.yaml.

export type FilmStatus = 'in_rotation' | 'withdrawn';
export const AGE_RATINGS = ['0+', '6+', '12+', '16+', '18+'] as const;
export type AgeRating = (typeof AGE_RATINGS)[number];

export interface Genre {
  id: string;
  name: string;
}
export interface Person {
  id: string;
  name: string;
}
export interface Film {
  id: string;
  title: string;
  durationMinutes: number;
  description: string;
  ageRating: AgeRating;
  genres: Genre[];
  directors: Person[];
  actors: Person[];
  status: FilmStatus;
}
export interface FilmInput {
  title: string;
  durationMinutes: number;
  description: string;
  ageRating: AgeRating;
  genreIds: string[];
  directorIds: string[];
  actorIds: string[];
}
export interface FilmFilter {
  status?: FilmStatus;
  genreId?: string;
  personId?: string;
}

export interface Seat {
  row: number;
  number: number;
}
export type SeatStatus = 'free' | 'held' | 'sold';
export interface SeatState extends Seat {
  status: SeatStatus;
}
export interface SessionSeats {
  sessionId: string;
  startsAt: string;
  /** Копейки. */
  price: number;
  items: SeatState[];
}
export type BookingStatus = 'held' | 'paid' | 'cancelled' | 'expired';
export interface Ticket extends Seat {
  id: string;
  price: number;
}
export interface Booking {
  id: string;
  code: string;
  sessionId: string;
  status: BookingStatus;
  expiresAt: string | null;
  totalPrice: number;
  tickets: Ticket[];
  createdAt: string;
}

export type Role = 'viewer' | 'cashier' | 'admin';
/** Пользователь из ответа auth (User в contracts/auth.yaml): id совпадает с sub токена. */
export interface Actor {
  id: string;
  role: Role;
}

// scheduling пока не реализован. Форма данных предположительная, см. README фронтенда.
export type HallStatus = 'active' | 'retired';
export interface Hall {
  id: string;
  name: string;
  status: HallStatus;
  /** Число мест в каждом ряду: [8, 10, 12] — три ряда. */
  rows: number[];
}
export interface HallInput {
  name: string;
  rows: number[];
}
export interface CinemaSession {
  id: string;
  filmId: string;
  hallId: string;
  /** ISO 8601, UTC. */
  startsAt: string;
  /** Копейки. */
  price: number;
}
export interface SessionInput {
  filmId: string;
  hallId: string;
  startsAt: string;
  price: number;
}
