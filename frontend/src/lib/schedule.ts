import type { CinemaSession, Film } from '../api/types';

const MINUTE = 60_000;

/** Конец сеанса: начало + длительность фильма + время на уборку зала. */
export function sessionEnd(startsAt: string, durationMinutes: number, cleaningMinutes: number): number {
  return new Date(startsAt).getTime() + (durationMinutes + cleaningMinutes) * MINUTE;
}

/**
 * Ищет сеанс в том же зале, который пересекается с новым по времени.
 * Правило из п. 3 ТЗ: в одном зале сеансы не пересекаются. Сервер проверяет его сам,
 * здесь проверка нужна, чтобы подсказать администратору до отправки формы.
 */
export function findOverlap(
  candidate: { hallId: string; startsAt: string; durationMinutes: number },
  existing: CinemaSession[],
  filmsById: Map<string, Film>,
  cleaningMinutes: number,
): CinemaSession | undefined {
  const start = new Date(candidate.startsAt).getTime();
  const end = sessionEnd(candidate.startsAt, candidate.durationMinutes, cleaningMinutes);

  return existing.find((session) => {
    if (session.hallId !== candidate.hallId) return false;
    const film = filmsById.get(session.filmId);
    if (!film) return false;
    const otherStart = new Date(session.startsAt).getTime();
    const otherEnd = sessionEnd(session.startsAt, film.durationMinutes, cleaningMinutes);
    return start < otherEnd && otherStart < end;
  });
}

/** «8, 10, 12» → [8, 10, 12]. Пределы — из HallInput в contracts/scheduling.yaml. Бросает ошибку с понятным текстом. */
export function parseRows(text: string): number[] {
  const parts = text
    .split(/[,\s;]+/)
    .map((p) => p.trim())
    .filter(Boolean);
  if (parts.length === 0) throw new Error('Укажите число мест хотя бы в одном ряду.');
  if (parts.length > 30) throw new Error('В зале не больше 30 рядов.');
  return parts.map((part) => {
    const n = Number(part);
    if (!Number.isInteger(n) || n < 1 || n > 50) {
      throw new Error(`«${part}» не подходит: в ряду от 1 до 50 мест.`);
    }
    return n;
  });
}

export function hallCapacity(rows: number[]): number {
  return rows.reduce((sum, n) => sum + n, 0);
}
