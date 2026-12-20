import { useState, type FormEvent } from 'react';
import { Link } from 'react-router-dom';
import { catalogApi } from '../../api/catalog';
import { schedulingApi } from '../../api/scheduling';
import { salesApi } from '../../api/sales';
import type { Booking } from '../../api/types';
import { useAuth } from '../../auth/AuthContext';
import { Empty, ErrorBox, Loading, PageHead, StatusBadge } from '../../components/ui';
import { errorText } from '../../lib/errors';
import { formatDateTime, formatMoney, plural } from '../../lib/format';
import { useAsync } from '../../lib/useAsync';

/** Касса: продажа мест на ближайшие сеансы и поиск брони по коду. */
export function Cashier() {
  const { actor } = useAuth();
  const [code, setCode] = useState('');
  const [found, setFound] = useState<Booking[]>();
  const [problem, setProblem] = useState<string>();

  const data = useAsync(async () => {
    const [sessions, films, halls] = await Promise.all([
      schedulingApi.listSessions(),
      catalogApi.listFilms(),
      schedulingApi.listHalls(),
    ]);
    return { sessions, films: new Map(films.map((f) => [f.id, f])), halls: new Map(halls.map((h) => [h.id, h])) };
  }, []);

  const search = async (event: FormEvent) => {
    event.preventDefault();
    setProblem(undefined);
    try {
      setFound(await salesApi.findBookings(actor, code.trim().toUpperCase()));
    } catch (error) {
      setFound(undefined);
      setProblem(errorText(error));
    }
  };

  const now = Date.now();
  const upcoming = (data.data?.sessions ?? []).filter((s) => new Date(s.startsAt).getTime() > now);

  return (
    <>
      <PageHead title="Касса" />

      <section aria-labelledby="find-title" className="panel">
        <h2 id="find-title">Бронь по коду</h2>
        <form onSubmit={search} className="inline-form">
          <label className="field">
            <span>Код, который назвал зритель</span>
            <input value={code} onChange={(e) => setCode(e.target.value)} placeholder="K7M2QX" maxLength={12} required autoComplete="off" />
          </label>
          <button type="submit" className="btn btn-primary">
            Найти
          </button>
        </form>
        {problem && <p className="notice notice-error">{problem}</p>}
        {found?.length === 0 && <p className="muted">Брони с таким кодом нет. Проверьте код.</p>}
        <ul className="booking-list">
          {found?.map((b) => (
            <li key={b.id}>
              <Link to={`/bookings/${b.id}`} className="booking-row">
                <span className="code">{b.code}</span>
                <span>
                  {b.tickets.length} {plural(b.tickets.length, 'место', 'места', 'мест')} · {formatMoney(b.totalPrice)}
                </span>
                <StatusBadge status={b.status} />
              </Link>
            </li>
          ))}
        </ul>
      </section>

      <section aria-labelledby="sell-title">
        <h2 id="sell-title">Продать билеты на сеанс</h2>
        {data.loading && !data.data && <Loading />}
        {data.error != null && <ErrorBox error={data.error} onRetry={data.reload} />}
        {data.data && upcoming.length === 0 && <Empty title="Ближайших сеансов нет">Сеансы регистрирует администратор.</Empty>}
        <ul className="booking-list">
          {upcoming.map((s) => (
            <li key={s.id}>
              <Link to={`/sessions/${s.id}`} className="booking-row">
                <strong>{data.data?.films.get(s.filmId)?.title ?? 'Фильм'}</strong>
                <span>
                  {formatDateTime(s.startsAt)} · {data.data?.halls.get(s.hallId)?.name ?? 'Зал'}
                </span>
                <span>{formatMoney(s.price)}</span>
              </Link>
            </li>
          ))}
        </ul>
      </section>
    </>
  );
}
