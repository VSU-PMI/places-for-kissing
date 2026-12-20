import { useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { catalogApi } from '../api/catalog';
import { schedulingApi } from '../api/scheduling';
import type { CinemaSession } from '../api/types';
import { Poster } from '../components/Poster';
import { Empty, ErrorBox, Loading, PageHead } from '../components/ui';
import { formatDateTime, formatDuration } from '../lib/format';
import { useAsync } from '../lib/useAsync';

export function Afisha() {
  const films = useAsync((signal) => catalogApi.listFilms({ status: 'in_rotation' }, signal), []);
  const genres = useAsync((signal) => catalogApi.listGenres(signal), []);
  // Расписание необязательно для афиши: если оно недоступно, показываем фильмы без ближайших сеансов.
  const sessions = useAsync<CinemaSession[]>(() => schedulingApi.listSessions().catch(() => []), []);
  const [genreId, setGenreId] = useState('');

  const nextSession = useMemo(() => {
    const map = new Map<string, CinemaSession>();
    const now = Date.now();
    for (const session of sessions.data ?? []) {
      if (new Date(session.startsAt).getTime() < now) continue;
      const current = map.get(session.filmId);
      if (!current || session.startsAt < current.startsAt) map.set(session.filmId, session);
    }
    return map;
  }, [sessions.data]);

  const visible = (films.data ?? []).filter((film) => !genreId || film.genres.some((g) => g.id === genreId));

  return (
    <>
      <PageHead title="Сегодня в кино" />

      {(genres.data?.length ?? 0) > 0 && (
        <div className="chips" role="group" aria-label="Жанры">
          <button type="button" className={`chip${genreId === '' ? ' on' : ''}`} onClick={() => setGenreId('')}>
            Все жанры
          </button>
          {genres.data?.map((genre) => (
            <button
              key={genre.id}
              type="button"
              className={`chip${genreId === genre.id ? ' on' : ''}`}
              onClick={() => setGenreId(genre.id)}
            >
              {genre.name}
            </button>
          ))}
        </div>
      )}

      {films.loading && !films.data && <Loading />}
      {films.error != null && <ErrorBox error={films.error} onRetry={films.reload} />}
      {films.data && visible.length === 0 && (
        <Empty title="Фильмов пока нет">
          {genreId ? 'В этом жанре сейчас ничего не идёт. Выберите другой жанр.' : 'Администратор ещё не добавил фильмы в прокат.'}
        </Empty>
      )}

      <ul className="film-grid">
        {visible.map((film) => {
          const next = nextSession.get(film.id);
          return (
            <li key={film.id}>
              <Link to={`/films/${film.id}`} className="film-card">
                <Poster film={film} />
                <div className="film-card-body">
                  <h2>{film.title}</h2>
                  <p className="muted">
                    {film.genres.map((g) => g.name).join(', ') || 'Жанр не указан'} · {formatDuration(film.durationMinutes)}
                  </p>
                  <p className="film-next">{next ? `Ближайший сеанс: ${formatDateTime(next.startsAt)}` : 'Сеансов пока нет'}</p>
                </div>
              </Link>
            </li>
          );
        })}
      </ul>
    </>
  );
}
