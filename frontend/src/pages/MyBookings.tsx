import { Link } from 'react-router-dom';
import { salesApi } from '../api/sales';
import type { Booking } from '../api/types';
import { useActor } from '../auth/AuthContext';
import { Empty, ErrorBox, Loading, PageHead, StatusBadge } from '../components/ui';
import { formatDateTime, formatMoney, plural } from '../lib/format';
import { useAsync } from '../lib/useAsync';

/** Брони зрителя из sales: список хранится на сервере и одинаков на любом устройстве. */
export function MyBookings() {
  const actor = useActor();
  const bookings = useAsync<Booking[]>((signal) => salesApi.listMyBookings(signal), [actor.id]);

  return (
    <>
      <PageHead title="Мои брони" />
      {bookings.loading && !bookings.data && <Loading />}
      {bookings.error != null && <ErrorBox error={bookings.error} onRetry={bookings.reload} />}
      {bookings.data?.length === 0 && (
        <Empty title="Броней пока нет">
          Выберите фильм в <Link to="/">афише</Link> и забронируйте места.
        </Empty>
      )}
      <ul className="booking-list">
        {bookings.data?.map((b) => (
          <li key={b.id}>
            <Link to={`/bookings/${b.id}`} className="booking-row">
              <span className="code">{b.code}</span>
              <span>
                {b.tickets.length} {plural(b.tickets.length, 'место', 'места', 'мест')} · {formatMoney(b.totalPrice)}
                <span className="muted"> · создана {formatDateTime(b.createdAt)}</span>
              </span>
              <StatusBadge status={b.status} />
            </Link>
          </li>
        ))}
      </ul>
    </>
  );
}
