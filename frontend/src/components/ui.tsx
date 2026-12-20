import type { ReactNode } from 'react';
import { Link } from 'react-router-dom';
import { errorText } from '../lib/errors';

export function Loading({ label = 'Загружаем…' }: { label?: string }) {
  return (
    <p className="muted" role="status">
      {label}
    </p>
  );
}

export function ErrorBox({ error, onRetry }: { error: unknown; onRetry?: () => void }) {
  return (
    <div className="notice notice-error" role="alert">
      <span>{errorText(error)}</span>
      {onRetry && (
        <button type="button" className="btn btn-small" onClick={onRetry}>
          Повторить
        </button>
      )}
    </div>
  );
}

export function Empty({ title, children }: { title: string; children?: ReactNode }) {
  return (
    <div className="empty">
      <p className="empty-title">{title}</p>
      {children && <p className="muted">{children}</p>}
    </div>
  );
}

export function PageHead({ title, children }: { title: string; children?: ReactNode }) {
  return (
    <header className="page-head">
      <h1>{title}</h1>
      {children}
    </header>
  );
}

export function BackLink({ to, children }: { to: string; children: ReactNode }) {
  return (
    <Link to={to} className="back-link">
      {children}
    </Link>
  );
}

export function StatusBadge({ status }: { status: 'held' | 'paid' | 'cancelled' | 'expired' }) {
  const labels = { held: 'Ждёт оплаты', paid: 'Оплачено', cancelled: 'Отменено', expired: 'Время вышло' };
  return <span className={`badge badge-${status}`}>{labels[status]}</span>;
}
