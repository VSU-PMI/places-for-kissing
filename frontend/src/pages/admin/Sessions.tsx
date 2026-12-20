import { useState, type FormEvent } from 'react';
import { catalogApi } from '../../api/catalog';
import { schedulingApi, STUB_UPCOMING_SESSION_ID } from '../../api/scheduling';
import { config } from '../../config';
import { Empty, ErrorBox, Loading } from '../../components/ui';
import { errorText } from '../../lib/errors';
import { formatDateTime, formatMoney, rublesToKopecks, toLocalInputValue } from '../../lib/format';
import { findOverlap } from '../../lib/schedule';
import { useAsync } from '../../lib/useAsync';

export function Sessions() {
  const data = useAsync(async () => {
    const [films, halls, sessions] = await Promise.all([
      catalogApi.listFilms(),
      schedulingApi.listHalls(),
      schedulingApi.listSessions(),
    ]);
    return { films, halls, sessions };
  }, []);

  const [filmId, setFilmId] = useState('');
  const [hallId, setHallId] = useState('');
  const [startsLocal, setStartsLocal] = useState(() => {
    const d = new Date();
    d.setDate(d.getDate() + 1);
    d.setHours(18, 0, 0, 0);
    return toLocalInputValue(d);
  });
  const [priceRub, setPriceRub] = useState(450);
  const [problem, setProblem] = useState<string>();
  const [saved, setSaved] = useState(false);

  if (data.loading && !data.data) return <Loading />;
  if (data.error != null && !data.data) return <ErrorBox error={data.error} onRetry={data.reload} />;
  if (!data.data) return null;

  const { films, halls, sessions } = data.data;
  const inRotation = films.filter((f) => f.status === 'in_rotation');
  const activeHalls = halls.filter((h) => h.status === 'active');
  const filmsById = new Map(films.map((f) => [f.id, f]));
  const hallsById = new Map(halls.map((h) => [h.id, h]));
  const chosenFilm = filmsById.get(filmId);

  const submit = async (event: FormEvent) => {
    event.preventDefault();
    setProblem(undefined);
    setSaved(false);
    if (!chosenFilm) return;

    const startsAt = new Date(startsLocal).toISOString();
    const clash = findOverlap({ hallId, startsAt, durationMinutes: chosenFilm.durationMinutes }, sessions, filmsById, config.cleaningMinutes);
    if (clash) {
      const other = filmsById.get(clash.filmId);
      setProblem(`В этом зале в это время идёт «${other?.title ?? 'другой сеанс'}» (начало ${formatDateTime(clash.startsAt)}). Выберите другое время или зал.`);
      return;
    }
    try {
      await schedulingApi.createSession({ filmId, hallId, startsAt, price: rublesToKopecks(priceRub) });
      setSaved(true);
      data.reload();
    } catch (error) {
      setProblem(errorText(error));
    }
  };

  return (
    <section>
      {config.schedulingMode === 'mock' && (
        <p className="notice">
          Сервис расписания ещё не готов, поэтому залы и сеансы хранятся только в этом браузере. Схема мест (и покупка) работает только для демо-сеанса:
          её отдаёт заглушка в sales.
        </p>
      )}

      <form className="panel form" onSubmit={submit}>
        <h2>Новый сеанс</h2>
        <div className="field-row">
          <label className="field">
            <span>Фильм</span>
            <select value={filmId} onChange={(e) => setFilmId(e.target.value)} required>
              <option value="">Выберите фильм</option>
              {inRotation.map((f) => (
                <option key={f.id} value={f.id}>
                  {f.title}
                </option>
              ))}
            </select>
          </label>
          <label className="field">
            <span>Зал</span>
            <select value={hallId} onChange={(e) => setHallId(e.target.value)} required>
              <option value="">Выберите зал</option>
              {activeHalls.map((h) => (
                <option key={h.id} value={h.id}>
                  {h.name}
                </option>
              ))}
            </select>
          </label>
        </div>
        <div className="field-row">
          <label className="field">
            <span>Начало</span>
            <input type="datetime-local" value={startsLocal} onChange={(e) => setStartsLocal(e.target.value)} required />
          </label>
          <label className="field">
            <span>Цена билета, ₽</span>
            <input type="number" min={0} step={10} value={priceRub} onChange={(e) => setPriceRub(Number(e.target.value))} required />
          </label>
        </div>
        <p className="muted">
          Зал считается занятым с начала сеанса на время фильма плюс {config.cleaningMinutes} минут на уборку. Пересекающиеся сеансы в одном зале не принимаются.
        </p>
        {problem && (
          <p className="notice notice-error" role="alert">
            {problem}
          </p>
        )}
        {saved && <p className="notice notice-ok">Сеанс добавлен.</p>}
        <div className="actions">
          <button type="submit" className="btn btn-primary" disabled={!filmId || !hallId}>
            Добавить сеанс
          </button>
        </div>
      </form>

      {sessions.length === 0 && <Empty title="Сеансов пока нет" />}
      <ul className="table-list">
        {sessions.map((s) => (
          <li key={s.id} className="table-row">
            <div className="grow">
              <strong>{filmsById.get(s.filmId)?.title ?? 'Фильм'}</strong>
              <div className="muted">
                {formatDateTime(s.startsAt)} · {hallsById.get(s.hallId)?.name ?? 'Зал'}
              </div>
            </div>
            {s.id === STUB_UPCOMING_SESSION_ID && <span className="badge badge-held">демо</span>}
            <span>{formatMoney(s.price)}</span>
          </li>
        ))}
      </ul>
    </section>
  );
}
