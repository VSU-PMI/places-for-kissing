import { useState, type FormEvent } from 'react';
import { Link } from 'react-router-dom';
import { catalogApi } from '../../api/catalog';
import { AGE_RATINGS, type AgeRating, type Film, type FilmInput, type Genre, type Person } from '../../api/types';
import { Empty, ErrorBox, Loading } from '../../components/ui';
import { errorText } from '../../lib/errors';
import { formatDuration } from '../../lib/format';
import { useAsync } from '../../lib/useAsync';

const EMPTY: FilmInput = {
  title: '',
  durationMinutes: 90,
  description: '',
  ageRating: '12+',
  genreIds: [],
  directorIds: [],
  actorIds: [],
};

const toInput = (film: Film): FilmInput => ({
  title: film.title,
  durationMinutes: film.durationMinutes,
  description: film.description,
  ageRating: film.ageRating,
  genreIds: film.genres.map((g) => g.id),
  directorIds: film.directors.map((p) => p.id),
  actorIds: film.actors.map((p) => p.id),
});

export function Films() {
  const films = useAsync((signal) => catalogApi.listFilms({}, signal), []);
  const genres = useAsync((signal) => catalogApi.listGenres(signal), []);
  const people = useAsync((signal) => catalogApi.listPeople(signal), []);
  const [editing, setEditing] = useState<{ id?: string; input: FilmInput }>();
  const [problem, setProblem] = useState<string>();

  const toggleStatus = async (film: Film) => {
    setProblem(undefined);
    try {
      await catalogApi.changeFilmStatus(film.id, film.status === 'in_rotation' ? 'withdrawn' : 'in_rotation');
      films.reload();
    } catch (error) {
      setProblem(errorText(error));
    }
  };

  return (
    <section>
      {!editing && (
        <button type="button" className="btn btn-primary" onClick={() => setEditing({ input: EMPTY })}>
          Добавить фильм
        </button>
      )}
      {editing && (
        <FilmForm
          key={editing.id ?? 'new'}
          initial={editing.input}
          filmId={editing.id}
          genres={genres.data ?? []}
          people={people.data ?? []}
          onDone={() => {
            setEditing(undefined);
            films.reload();
          }}
          onCancel={() => setEditing(undefined)}
        />
      )}

      {problem && <p className="notice notice-error">{problem}</p>}
      {films.loading && !films.data && <Loading />}
      {films.error != null && <ErrorBox error={films.error} onRetry={films.reload} />}
      {films.data?.length === 0 && <Empty title="Фильмов пока нет">Добавьте первый фильм. Жанры и людей можно завести заранее в соседних разделах.</Empty>}

      <ul className="table-list">
        {films.data?.map((film) => (
          <li key={film.id} className="table-row">
            <div className="grow">
              <Link to={`/films/${film.id}`}>
                <strong>{film.title}</strong>
              </Link>
              <div className="muted">
                {formatDuration(film.durationMinutes)} · {film.ageRating}
                {film.genres.length > 0 && ` · ${film.genres.map((g) => g.name).join(', ')}`}
              </div>
            </div>
            <span className={`badge ${film.status === 'in_rotation' ? 'badge-paid' : 'badge-cancelled'}`}>
              {film.status === 'in_rotation' ? 'В прокате' : 'Снят с проката'}
            </span>
            <button type="button" className="btn btn-small" onClick={() => setEditing({ id: film.id, input: toInput(film) })}>
              Изменить
            </button>
            <button type="button" className="btn btn-small" onClick={() => void toggleStatus(film)}>
              {film.status === 'in_rotation' ? 'Снять с проката' : 'Вернуть в прокат'}
            </button>
          </li>
        ))}
      </ul>
    </section>
  );
}

interface FormProps {
  initial: FilmInput;
  filmId?: string;
  genres: Genre[];
  people: Person[];
  onDone: () => void;
  onCancel: () => void;
}

function FilmForm({ initial, filmId, genres, people, onDone, onCancel }: FormProps) {
  const [form, setForm] = useState<FilmInput>(initial);
  const [problem, setProblem] = useState<string>();
  const [saving, setSaving] = useState(false);
  const set = <K extends keyof FilmInput>(key: K, value: FilmInput[K]) => setForm((f) => ({ ...f, [key]: value }));

  const submit = async (event: FormEvent) => {
    event.preventDefault();
    setSaving(true);
    setProblem(undefined);
    try {
      if (filmId) await catalogApi.updateFilm(filmId, form);
      else await catalogApi.createFilm(form);
      onDone();
    } catch (error) {
      setProblem(errorText(error));
    } finally {
      setSaving(false);
    }
  };

  return (
    <form className="panel form" onSubmit={submit}>
      <h2>{filmId ? 'Изменить фильм' : 'Новый фильм'}</h2>

      <label className="field">
        <span>Название</span>
        <input value={form.title} maxLength={255} required onChange={(e) => set('title', e.target.value)} />
      </label>
      <div className="field-row">
        <label className="field">
          <span>Длительность, минут</span>
          <input
            type="number"
            min={1}
            max={600}
            required
            value={form.durationMinutes}
            onChange={(e) => set('durationMinutes', Number(e.target.value))}
          />
        </label>
        <label className="field">
          <span>Возраст</span>
          <select value={form.ageRating} onChange={(e) => set('ageRating', e.target.value as AgeRating)}>
            {AGE_RATINGS.map((rating) => (
              <option key={rating}>{rating}</option>
            ))}
          </select>
        </label>
      </div>
      <label className="field">
        <span>Описание</span>
        <textarea rows={4} maxLength={10000} value={form.description} onChange={(e) => set('description', e.target.value)} />
      </label>

      <fieldset className="field">
        <legend>Жанры</legend>
        {genres.length === 0 && <p className="muted">В справочнике нет жанров. Добавьте их в разделе «Жанры».</p>}
        <div className="chips">
          {genres.map((genre) => {
            const on = form.genreIds.includes(genre.id);
            return (
              <button
                key={genre.id}
                type="button"
                className={`chip${on ? ' on' : ''}`}
                aria-pressed={on}
                onClick={() => set('genreIds', on ? form.genreIds.filter((id) => id !== genre.id) : [...form.genreIds, genre.id])}
              >
                {genre.name}
              </button>
            );
          })}
        </div>
      </fieldset>

      <PeoplePicker label="Режиссёры" people={people} value={form.directorIds} max={10} onChange={(v) => set('directorIds', v)} />
      <PeoplePicker label="Актёры (в порядке титров)" people={people} value={form.actorIds} max={50} onChange={(v) => set('actorIds', v)} />

      {problem && (
        <p className="notice notice-error" role="alert">
          {problem}
        </p>
      )}
      <div className="actions">
        <button type="submit" className="btn btn-primary" disabled={saving}>
          {saving ? 'Сохраняем…' : 'Сохранить'}
        </button>
        <button type="button" className="btn" onClick={onCancel}>
          Отмена
        </button>
      </div>
    </form>
  );
}

function PeoplePicker({
  label,
  people,
  value,
  max,
  onChange,
}: {
  label: string;
  people: Person[];
  value: string[];
  max: number;
  onChange: (ids: string[]) => void;
}) {
  const byId = new Map(people.map((p) => [p.id, p]));
  const available = people.filter((p) => !value.includes(p.id));
  const move = (index: number, delta: number) => {
    const next = [...value];
    [next[index], next[index + delta]] = [next[index + delta], next[index]];
    onChange(next);
  };

  return (
    <fieldset className="field">
      <legend>{label}</legend>
      <ol className="picked">
        {value.map((id, index) => (
          <li key={id}>
            <span className="grow">{byId.get(id)?.name ?? id}</span>
            <button type="button" className="btn btn-small" disabled={index === 0} aria-label="Выше" onClick={() => move(index, -1)}>
              ↑
            </button>
            <button type="button" className="btn btn-small" disabled={index === value.length - 1} aria-label="Ниже" onClick={() => move(index, 1)}>
              ↓
            </button>
            <button type="button" className="btn btn-small" aria-label={`Убрать: ${byId.get(id)?.name ?? ''}`} onClick={() => onChange(value.filter((v) => v !== id))}>
              Убрать
            </button>
          </li>
        ))}
      </ol>
      <select
        aria-label={`Добавить: ${label}`}
        value=""
        disabled={value.length >= max || available.length === 0}
        onChange={(e) => e.target.value && onChange([...value, e.target.value])}
      >
        <option value="">{available.length === 0 ? 'Все люди из справочника выбраны' : 'Добавить из справочника…'}</option>
        {available.map((p) => (
          <option key={p.id} value={p.id}>
            {p.name}
          </option>
        ))}
      </select>
    </fieldset>
  );
}
