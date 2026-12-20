import { useState } from 'react';
import { useParams } from 'react-router-dom';
import { salesApi } from '../api/sales';
import { useAuth } from '../auth/AuthContext';
import { BookingTickets } from '../components/BookingTickets';
import { Countdown } from '../components/Countdown';
import { BackLink, ErrorBox, Loading, StatusBadge } from '../components/ui';
import { errorText, messageForCode } from '../lib/errors';
import { formatDateTime, formatMoney } from '../lib/format';
import { useAsync } from '../lib/useAsync';
import { useSessionInfo } from '../lib/useSessionInfo';

export function BookingPage() {
  const { bookingId = '' } = useParams();
  const { actor } = useAuth();
  const booking = useAsync((signal) => salesApi.getBooking(actor, bookingId, signal), [bookingId, actor.id, actor.role]);
  const info = useSessionInfo(booking.data?.sessionId ?? '');
  const [busy, setBusy] = useState(false);
  const [problem, setProblem] = useState<string>();
  const [confirmCancel, setConfirmCancel] = useState(false);

  if (booking.loading && !booking.data) return <Loading />;
  if (booking.error != null && !booking.data) return <ErrorBox error={booking.error} onRetry={booking.reload} />;
  if (!booking.data) return null;
  const b = booking.data;

  const act = async (action: () => Promise<unknown>) => {
    setBusy(true);
    setProblem(undefined);
    try {
      await action();
    } catch (error) {
      setProblem(errorText(error));
    } finally {
      setBusy(false);
      setConfirmCancel(false);
      booking.reload();
    }
  };

  const canPay = actor.role === 'viewer' || actor.role === 'cashier';

  return (
    <>
      <BackLink to={actor.role === 'cashier' ? '/cashier' : '/bookings'}>
        {actor.role === 'cashier' ? 'В кассу' : 'Мои брони'}
      </BackLink>
      <div className="session-head">
        <div>
          <h1>{info.data?.film?.title ?? 'Бронь'}</h1>
          <p className="muted">
            {info.data?.startsAt && `${formatDateTime(info.data.startsAt)}${info.data.hall ? ` · ${info.data.hall.name}` : ''}`}
          </p>
        </div>
        <StatusBadge status={b.status} />
      </div>

      <p className="code-line">
        Код брони <strong className="code">{b.code}</strong>
        <span className="muted"> — назовите его в кассе, если захотите оплатить там</span>
      </p>

      <BookingTickets booking={b} />

      <p className="checkout-total">{formatMoney(b.totalPrice)}</p>

      {b.status === 'held' && b.expiresAt && (
        <p className="notice" role="timer">
          Места закреплены за вами ещё <Countdown until={b.expiresAt} onExpire={booking.reload} />. Потом бронь снимется.
        </p>
      )}
      {b.status === 'paid' && <p className="notice notice-ok">Оплачено. Покажите код брони или билеты на входе.</p>}
      {b.status === 'expired' && <p className="notice notice-error">{messageForCode('BOOKING_EXPIRED')}</p>}
      {b.status === 'cancelled' && <p className="notice">Бронь отменена, места свободны.</p>}
      {problem && (
        <p className="notice notice-error" role="alert">
          {problem}
        </p>
      )}

      {b.status === 'held' && canPay && (
        <div className="actions">
          <button type="button" className="btn btn-primary" disabled={busy} onClick={() => act(() => salesApi.payBooking(actor, b.id))}>
            Оплатить {formatMoney(b.totalPrice)}
          </button>
          {!confirmCancel ? (
            <button type="button" className="btn" disabled={busy} onClick={() => setConfirmCancel(true)}>
              Отменить бронь
            </button>
          ) : (
            <>
              <button type="button" className="btn btn-danger" disabled={busy} onClick={() => act(() => salesApi.cancelBooking(actor, b.id))}>
                Да, отменить
              </button>
              <button type="button" className="btn" onClick={() => setConfirmCancel(false)}>
                Оставить
              </button>
            </>
          )}
        </div>
      )}
      {b.status === 'held' && <p className="muted">Оплата в этой версии имитируется: деньги не списываются.</p>}
    </>
  );
}
