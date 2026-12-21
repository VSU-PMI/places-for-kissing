import { useState, type FormEvent } from 'react';
import { catalogApi } from '../../api/catalog';
import { schedulingApi } from '../../api/scheduling';
import type { CinemaSession } from '../../api/types';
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

  const [editingId, setEditingId] = useState<string>();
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
  const [saved, setSaved] = useState<string>();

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
    setSaved(undefined);
    if (!chosenFilm) return;

    const startsAt = new Date(startsLocal).toISOString();
    // С самим собой переносимый сеанс не пересекается.
    const others = sessions.filter((s) => s.id !== editingId);
    const clash = findOverlap({ hallId, startsAt, durationMinutes: chosenFilm.durationMinutes }, others, filmsById, config.cleaningMinutes);
    if (clash) {
      const other = filmsById.get(clash.filmId);
      setProblem(`В этом зале в это время идёт «${other?.title ?? 'другой сеанс'}» (начало ${formatDateTime(clash.startsAt)}). Выберите другое время или зал.`);
      return;
    }
    try {
      const input = { filmId, hallId, startsAt, price: rublesToKopecks(priceRub) };
      if (editingId) await schedulingApi.updateSession(editingId, input);
      else await schedulingApi.createSession(input);
      setSaved(editingId ? 'Сеанс изменён.' : 'Сеанс добавлен.');
      setEditingId(undefined);
      data.reload();
    } catch (error) {
      setProblem(errorText(error));
    }
  };

  const edit = (session: CinemaSession) => {
    setProblem(undefined);
    setSaved(undefined);
    setEditingId(session.id);
    // Снятого с проката фильма и закрытого зала в списках нет: их нужно выбрать заново.
    setFilmId(inRotation.some((f) => f.id === session.filmId) ? session.filmId : '');
    setHallId(activeHalls.some((h) => h.id === session.hallId) ? session.hallId : '');
    setStartsLocal(toLocalInputValue(new Date(session.startsAt)));
    setPriceRub(session.price / 100);
    window.scrollTo({ top: 0 });
  };

  const cancel = async (session: CinemaSession) => {
    const title = filmsById.get(session.filmId)?.title ?? 'Фильм';
    if (!window.confirm(`Отменить сеанс «${title}», ${formatDateTime(session.startsAt)}?`)) return;
    setProblem(undefined);
    setSaved(undefined);
    try {
      await schedulingApi.cancelSession(session.id);
      setSaved('Сеанс отменён.');
      if (session.id === editingId) setEditingId(undefined);
      data.reload();
    } catch (error) {
      setProblem(errorText(error));
    }
  };

  return (
    <section>
      <form className="panel form" onSubmit={submit}>
        <h2>{editingId ? 'Изменить сеанс' : 'Новый сеанс'}</h2>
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
            <input type="number" min={1} step="any" value={priceRub} onChange={(e) => setPriceRub(Number(e.target.value))} required />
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
        {saved && <p className="notice notice-ok">{saved}</p>}
        <div className="actions">
          <button type="submit" className="btn btn-primary" disabled={!filmId || !hallId}>
            {editingId ? 'Сохранить' : 'Добавить сеанс'}
          </button>
          {editingId && (
            <button type="button" className="btn" onClick={() => setEditingId(undefined)}>
              Не менять
            </button>
          )}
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
            <span>{formatMoney(s.price)}</span>
            {new Date(s.startsAt).getTime() > Date.now() && (
              <>
                <button type="button" className="btn btn-small" onClick={() => edit(s)}>
                  Изменить
                </button>
                <button type="button" className="btn btn-small" onClick={() => void cancel(s)}>
                  Отменить
                </button>
              </>
            )}
          </li>
        ))}
      </ul>
    </section>
  );
}
