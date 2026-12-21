import { catalogApi } from '../api/catalog';
import { schedulingApi } from '../api/scheduling';
import type { Film, Hall } from '../api/types';
import { useAsync } from './useAsync';

export interface SessionInfo {
  film?: Film;
  hall?: Hall;
  startsAt?: string;
}

/** Название фильма и зала для сеанса. Если расписание недоступно, возвращает пустой результат, экран продолжает работать. */
export function useSessionInfo(sessionId: string) {
  return useAsync<SessionInfo>(async () => {
    if (!sessionId) return {};
    try {
      const session = await schedulingApi.getSession(sessionId);
      const [film, hall] = await Promise.all([catalogApi.getFilm(session.filmId), schedulingApi.getHall(session.hallId)]);
      return { film, hall, startsAt: session.startsAt };
    } catch {
      return {};
    }
  }, [sessionId]);
}
