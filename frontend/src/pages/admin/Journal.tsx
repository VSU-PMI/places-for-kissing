import { useState } from 'react';
import { AUDIT_TYPES, auditApi } from '../../api/audit';
import { Empty, ErrorBox, Loading } from '../../components/ui';
import { formatDateTime } from '../../lib/format';
import { useAsync } from '../../lib/useAsync';

const PAGE = 20;
const ACTIONS = { create: 'Создание', update: 'Изменение', delete: 'Удаление' };

const show = (value: unknown) => (value === null || value === undefined ? '—' : JSON.stringify(value));

export function Journal() {
  const [index, setIndex] = useState(0);
  const [offset, setOffset] = useState(0);
  const entries = useAsync((signal) => auditApi.journal(AUDIT_TYPES[index], offset, PAGE, signal), [index, offset]);

  return (
    <section>
      <div className="panel form">
        <label className="field">
          <span>Тип данных</span>
          <select
            value={index}
            onChange={(e) => {
              setIndex(Number(e.target.value));
              setOffset(0);
            }}
          >
            {AUDIT_TYPES.map((item, i) => (
              <option key={item.type} value={i}>
                {item.label}
              </option>
            ))}
          </select>
        </label>
      </div>

      {entries.loading && <Loading />}
      {entries.error != null && <ErrorBox error={entries.error} onRetry={entries.reload} />}
      {!entries.loading && entries.data?.length === 0 && <Empty title="Записей нет" />}
      {!entries.loading && (
        <ul className="table-list">
          {entries.data?.map((entry) => (
            <li key={entry.id} className="table-row">
              <div className="grow">
                <strong>
                  {ACTIONS[entry.action]}, {formatDateTime(entry.changedAt)}
                </strong>
                <div className="muted">Запись: {entry.entityId}</div>
                <div className="muted">Кто: {entry.actor === 'system' ? 'система' : entry.actor}</div>
                <details>
                  <summary>Что изменилось</summary>
                  {Object.entries(entry.changes).map(([field, change]) => (
                    <div key={field}>
                      {field}: {show(change.old)} → {show(change.new)}
                    </div>
                  ))}
                </details>
              </div>
            </li>
          ))}
        </ul>
      )}

      <div className="actions">
        <button type="button" className="btn btn-small" disabled={offset === 0} onClick={() => setOffset(offset - PAGE)}>
          Новее
        </button>
        <button type="button" className="btn btn-small" disabled={(entries.data?.length ?? 0) < PAGE} onClick={() => setOffset(offset + PAGE)}>
          Старее
        </button>
      </div>
    </section>
  );
}
