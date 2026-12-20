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
      const [film, halls] = await Promise.all([catalogApi.getFilm(session.filmId), schedulingApi.listHalls()]);
      return { film, hall: halls.find((h) => h.id === session.hallId), startsAt: session.startsAt };
    } catch {
      return {};
    }
  }, [sessionId]);
}
