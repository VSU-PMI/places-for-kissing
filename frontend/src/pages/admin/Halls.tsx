import { useMemo, useState, type FormEvent } from 'react';
import { schedulingApi } from '../../api/scheduling';
import { HallPreview } from '../../components/SeatMap';
import { Empty, ErrorBox, Loading } from '../../components/ui';
import { errorText } from '../../lib/errors';
import { plural } from '../../lib/format';
import { hallCapacity, parseRows } from '../../lib/schedule';
import { useAsync } from '../../lib/useAsync';

export function Halls() {
  const halls = useAsync(() => schedulingApi.listHalls(), []);
  const [name, setName] = useState('');
  const [rowsText, setRowsText] = useState('8, 10, 12');
  const [problem, setProblem] = useState<string>();

  const parsed = useMemo(() => {
    try {
      return { rows: parseRows(rowsText), error: undefined };
    } catch (error) {
      return { rows: [] as number[], error: (error as Error).message };
    }
  }, [rowsText]);

  const create = async (event: FormEvent) => {
    event.preventDefault();
    setProblem(undefined);
    try {
      await schedulingApi.createHall({ name: name.trim(), rows: parsed.rows });
      setName('');
      halls.reload();
    } catch (error) {
      setProblem(errorText(error));
    }
  };

  const retire = async (id: string) => {
    setProblem(undefined);
    try {
      await schedulingApi.retireHall(id);
      halls.reload();
    } catch (error) {
      setProblem(errorText(error));
    }
  };

  return (
    <section>
      <form className="panel form" onSubmit={create}>
        <h2>Новый зал</h2>
        <label className="field">
          <span>Название</span>
          <input value={name} onChange={(e) => setName(e.target.value)} maxLength={100} required placeholder="Например, Зал «Красный»" />
        </label>
        <label className="field">
          <span>Число мест в каждом ряду, по порядку</span>
          <input value={rowsText} onChange={(e) => setRowsText(e.target.value)} aria-describedby="rows-help" required />
          <small id="rows-help" className="muted">
            Через запятую: «8, 10, 12» — три ряда по 8, 10 и 12 мест. Ряды могут быть разной длины.
          </small>
        </label>
        {parsed.error ? <p className="notice notice-error">{parsed.error}</p> : <HallPreview rows={parsed.rows} />}
        <p className="muted">Схему нельзя изменить после создания. Для новой схемы создайте новый зал, а старый выведите из работы.</p>
        {problem && <p className="notice notice-error">{problem}</p>}
        <div className="actions">
          <button type="submit" className="btn btn-primary" disabled={!!parsed.error || name.trim() === ''}>
            Создать зал
          </button>
        </div>
      </form>

      {halls.loading && !halls.data && <Loading />}
      {halls.error != null && <ErrorBox error={halls.error} onRetry={halls.reload} />}
      {halls.data?.length === 0 && <Empty title="Залов пока нет" />}
      <ul className="table-list">
        {halls.data?.map((hall) => (
          <li key={hall.id} className="table-row">
            <div className="grow">
              <strong>{hall.name}</strong>
              <div className="muted">
                {hall.rows.length} {plural(hall.rows.length, 'ряд', 'ряда', 'рядов')}, {hallCapacity(hall.rows)}{' '}
                {plural(hallCapacity(hall.rows), 'место', 'места', 'мест')}: {hall.rows.join(', ')}
              </div>
            </div>
            <span className={`badge ${hall.status === 'active' ? 'badge-paid' : 'badge-cancelled'}`}>
              {hall.status === 'active' ? 'Работает' : 'Выведен из работы'}
            </span>
            {hall.status === 'active' && (
              <button type="button" className="btn btn-small" onClick={() => void retire(hall.id)}>
                Вывести из работы
              </button>
            )}
          </li>
        ))}
      </ul>
    </section>
  );
}
