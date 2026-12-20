import { Link } from 'react-router-dom';
import { salesApi } from '../api/sales';
import type { Booking } from '../api/types';
import { useAuth } from '../auth/AuthContext';
import { Empty, Loading, PageHead, StatusBadge } from '../components/ui';
import { formatDateTime, formatMoney, plural } from '../lib/format';
import { listMyBookingIds } from '../lib/myBookings';
import { useAsync } from '../lib/useAsync';

export function MyBookings() {
  const { actor } = useAuth();
  const bookings = useAsync<Booking[]>(async (signal) => {
    const results = await Promise.allSettled(listMyBookingIds(actor.id).map((id) => salesApi.getBooking(actor, id, signal)));
    return results.flatMap((r) => (r.status === 'fulfilled' ? [r.value] : []));
  }, [actor.id, actor.role]);

  return (
    <>
      <PageHead title="Мои брони" />
      {bookings.loading && !bookings.data && <Loading />}
      {bookings.data?.length === 0 && (
        <Empty title="Броней пока нет">
          Выберите фильм в <Link to="/">афише</Link> и забронируйте места. Список хранится в этом браузере.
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
