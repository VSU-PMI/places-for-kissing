import { Link, useParams } from 'react-router-dom';
import { catalogApi } from '../api/catalog';
import { schedulingApi } from '../api/scheduling';
import { Poster } from '../components/Poster';
import { BackLink, Empty, ErrorBox, Loading } from '../components/ui';
import { formatDay, formatDuration, formatMoney, formatTime } from '../lib/format';
import { useAsync } from '../lib/useAsync';

export function FilmPage() {
  const { filmId = '' } = useParams();
  const film = useAsync((signal) => catalogApi.getFilm(filmId, signal), [filmId]);
  const sessions = useAsync(() => schedulingApi.listSessions(), [filmId]);

  if (film.loading && !film.data) return <Loading />;
  if (film.error != null) return <ErrorBox error={film.error} onRetry={film.reload} />;
  if (!film.data) return null;
  const f = film.data;

  const now = Date.now();
  const upcoming = (sessions.data ?? []).filter((s) => s.filmId === f.id && new Date(s.startsAt).getTime() > now);
  const byDay = new Map<string, typeof upcoming>();
  for (const session of upcoming) {
    const day = formatDay(session.startsAt);
    byDay.set(day, [...(byDay.get(day) ?? []), session]);
  }

  return (
    <>
      <BackLink to="/">К афише</BackLink>
      <div className="film-layout">
        <Poster film={f} large />
        <div>
          <h1>{f.title}</h1>
          <p className="muted">
            {formatDuration(f.durationMinutes)} · {f.ageRating}
            {f.genres.length > 0 && ` · ${f.genres.map((g) => g.name).join(', ')}`}
          </p>
          {f.status === 'withdrawn' && <p className="notice">Фильм снят с проката, новые сеансы не назначаются.</p>}
          {f.description && <p className="prose">{f.description}</p>}
          <dl className="credits">
            {f.directors.length > 0 && (
              <>
                <dt>{f.directors.length > 1 ? 'Режиссёры' : 'Режиссёр'}</dt>
                <dd>{f.directors.map((p) => p.name).join(', ')}</dd>
              </>
            )}
            {f.actors.length > 0 && (
              <>
                <dt>В ролях</dt>
                <dd>{f.actors.map((p) => p.name).join(', ')}</dd>
              </>
            )}
          </dl>
        </div>
      </div>

      <section aria-labelledby="sessions-title">
        <h2 id="sessions-title">Сеансы</h2>
        {sessions.loading && !sessions.data && <Loading />}
        {sessions.error != null && <ErrorBox error={sessions.error} onRetry={sessions.reload} />}
        {sessions.data && upcoming.length === 0 && <Empty title="Ближайших сеансов нет">Загляните позже.</Empty>}
        {[...byDay.entries()].map(([day, items]) => (
          <div className="day" key={day}>
            <h3>{day}</h3>
            <ul className="session-list">
              {items.map((session) => (
                <li key={session.id}>
                  <Link to={`/sessions/${session.id}`} className="session-chip">
                    <strong>{formatTime(session.startsAt)}</strong>
                    <span>{formatMoney(session.price)}</span>
                  </Link>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </section>
    </>
  );
}
