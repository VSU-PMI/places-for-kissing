import { useState, type FormEvent } from 'react';
import { catalogApi } from '../../api/catalog';
import { Empty, ErrorBox, Loading } from '../../components/ui';
import { errorText } from '../../lib/errors';
import { useAsync } from '../../lib/useAsync';

interface Entry {
  id: string;
  name: string;
}

interface Props {
  singular: string;
  placeholder: string;
  maxLength: number;
  list: (signal: AbortSignal) => Promise<Entry[]>;
  create: (name: string) => Promise<Entry>;
  rename: (id: string, name: string) => Promise<Entry>;
  remove: (id: string) => Promise<void>;
  emptyText: string;
}

/** Общий экран для справочников: жанры и люди устроены одинаково (id и имя). */
function Dictionary({ singular, placeholder, maxLength, list, create, rename, remove, emptyText }: Props) {
  const items = useAsync(list, []);
  const [name, setName] = useState('');
  const [editing, setEditing] = useState<{ id: string; name: string }>();
  const [problem, setProblem] = useState<string>();

  const run = async (action: () => Promise<unknown>, after?: () => void) => {
    setProblem(undefined);
    try {
      await action();
      after?.();
      items.reload();
    } catch (error) {
      setProblem(errorText(error));
    }
  };

  const add = (event: FormEvent) => {
    event.preventDefault();
    void run(() => create(name.trim()), () => setName(''));
  };

  return (
    <section>
      <form onSubmit={add} className="inline-form">
        <label className="field">
          <span>Новый {singular}</span>
          <input value={name} onChange={(e) => setName(e.target.value)} placeholder={placeholder} maxLength={maxLength} required />
        </label>
        <button type="submit" className="btn btn-primary" disabled={name.trim() === ''}>
          Добавить
        </button>
      </form>

      {problem && (
        <p className="notice notice-error" role="alert">
          {problem}
        </p>
      )}
      {items.loading && !items.data && <Loading />}
      {items.error != null && <ErrorBox error={items.error} onRetry={items.reload} />}
      {items.data?.length === 0 && <Empty title={emptyText} />}

      <ul className="table-list">
        {items.data?.map((item) => (
          <li key={item.id} className="table-row">
            {editing?.id === item.id ? (
              <form
                className="inline-form grow"
                onSubmit={(e) => {
                  e.preventDefault();
                  void run(() => rename(item.id, editing.name.trim()), () => setEditing(undefined));
                }}
              >
                <input
                  aria-label={`Новое название: ${item.name}`}
                  value={editing.name}
                  maxLength={maxLength}
                  autoFocus
                  onChange={(e) => setEditing({ id: item.id, name: e.target.value })}
                />
                <button type="submit" className="btn btn-small btn-primary" disabled={editing.name.trim() === ''}>
                  Сохранить
                </button>
                <button type="button" className="btn btn-small" onClick={() => setEditing(undefined)}>
                  Отмена
                </button>
              </form>
            ) : (
              <>
                <span className="grow">{item.name}</span>
                <button type="button" className="btn btn-small" onClick={() => setEditing({ id: item.id, name: item.name })}>
                  Изменить
                </button>
                <button type="button" className="btn btn-small btn-danger-quiet" onClick={() => void run(() => remove(item.id))}>
                  Удалить
                </button>
              </>
            )}
          </li>
        ))}
      </ul>
      <p className="muted">Удалить можно только то, что не указано ни в одном фильме.</p>
    </section>
  );
}

export function Genres() {
  return (
    <Dictionary
      singular="жанр"
      placeholder="Например, драма"
      maxLength={100}
      list={(signal) => catalogApi.listGenres(signal)}
      create={catalogApi.createGenre}
      rename={catalogApi.renameGenre}
      remove={catalogApi.deleteGenre}
      emptyText="Жанров пока нет"
    />
  );
}

export function People() {
  return (
    <Dictionary
      singular="человек"
      placeholder="Имя и фамилия"
      maxLength={255}
      list={(signal) => catalogApi.listPeople(signal)}
      create={catalogApi.createPerson}
      rename={catalogApi.updatePerson}
      remove={catalogApi.deletePerson}
      emptyText="Режиссёров и актёров пока нет"
    />
  );
}
