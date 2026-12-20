import { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { salesApi } from '../api/sales';
import type { Seat } from '../api/types';
import { useAuth } from '../auth/AuthContext';
import { SeatMap, seatKey } from '../components/SeatMap';
import { BackLink, ErrorBox, Loading } from '../components/ui';
import { config } from '../config';
import { errorText, isErrorCode } from '../lib/errors';
import { formatDateTime, formatDuration, formatMoney, plural } from '../lib/format';
import { rememberBooking } from '../lib/myBookings';
import { useAsync } from '../lib/useAsync';
import { useSessionInfo } from '../lib/useSessionInfo';

const MAX_SEATS = 10;

/** Выбор мест на сеанс. Зритель бронирует, кассир продаёт сразу. */
export function SessionPage() {
  const { sessionId = '' } = useParams();
  const { actor } = useAuth();
  const navigate = useNavigate();

  const seats = useAsync((signal) => salesApi.listSeats(sessionId, signal), [sessionId], config.seatsRefreshMs);
  const info = useSessionInfo(sessionId);

  const [selected, setSelected] = useState<Seat[]>([]);
  const [busy, setBusy] = useState(false);
  const [problem, setProblem] = useState<string>();

  if (seats.loading && !seats.data) return <Loading label="Загружаем схему зала…" />;
  if (seats.error != null && !seats.data) return <ErrorBox error={seats.error} onRetry={seats.reload} />;
  if (!seats.data) return null;

  const session = seats.data;
  const started = new Date(session.startsAt).getTime() <= Date.now();
  const isCashier = actor?.role === 'cashier';
  const canBuy = actor?.role === 'viewer' || isCashier;
  const total = selected.length * session.price;

  const toggle = (seat: Seat) => {
    setProblem(undefined);
    setSelected((current) =>
      current.some((s) => seatKey(s) === seatKey(seat))
        ? current.filter((s) => seatKey(s) !== seatKey(seat))
        : [...current, seat],
    );
  };

  const submit = async () => {
    if (!actor || !canBuy) return;
    setBusy(true);
    setProblem(undefined);
    try {
      const booking = isCashier
        ? await salesApi.sellSeats(actor, sessionId, selected)
        : await salesApi.createBooking(actor, sessionId, selected);
      rememberBooking(actor.id, booking.id);
      navigate(`/bookings/${booking.id}`);
    } catch (error) {
      setProblem(errorText(error));
      if (isErrorCode(error, 'SEAT_ALREADY_TAKEN')) {
        // Кто-то успел раньше: обновляем схему и снимаем выбор с занятых мест.
        setSelected([]);
        seats.reload();
      }
    } finally {
      setBusy(false);
    }
  };

  return (
    <>
      <BackLink to={isCashier ? '/cashier' : info.data?.film ? `/films/${info.data.film.id}` : '/'}>Назад</BackLink>
      <div className="session-head">
        <div>
          <h1>{info.data?.film?.title ?? 'Сеанс'}</h1>
          <p className="muted">
            {formatDateTime(session.startsAt)}
            {info.data?.hall && ` · ${info.data.hall.name}`}
            {info.data?.film && ` · ${formatDuration(info.data.film.durationMinutes)}`}
          </p>
        </div>
        <p className="price-tag">
          {formatMoney(session.price)}
          <span className="muted"> за место</span>
        </p>
      </div>

      {started && <p className="notice notice-error">Сеанс уже начался, купить билеты нельзя.</p>}
      {seats.error != null && <ErrorBox error={seats.error} />}

      <SeatMap seats={session.items} selected={selected} onToggle={toggle} disabled={started || !canBuy} maxSelected={MAX_SEATS} />

      {!actor && <p className="notice"><Link to="/login">Войдите</Link>, чтобы забронировать места.</p>}
      {actor && !canBuy && <p className="notice">Администратор может смотреть схему, но не продаёт билеты.</p>}

      {canBuy && (
        <div className="checkout" aria-live="polite">
          <div>
            {selected.length === 0 ? (
              <p className="muted">Выберите места на схеме. За один раз можно взять до {MAX_SEATS}.</p>
            ) : (
              <>
                <p>
                  {selected.length} {plural(selected.length, 'место', 'места', 'мест')}:{' '}
                  {selected
                    .slice()
                    .sort((a, b) => a.row - b.row || a.number - b.number)
                    .map((s) => `ряд ${s.row}, №${s.number}`)
                    .join('; ')}
                </p>
                <p className="checkout-total">{formatMoney(total)}</p>
              </>
            )}
            {problem && (
              <p className="notice notice-error" role="alert">
                {problem}
              </p>
            )}
          </div>
          <button type="button" className="btn btn-primary" disabled={selected.length === 0 || busy || started} onClick={submit}>
            {busy ? 'Отправляем…' : isCashier ? 'Продать билеты' : 'Забронировать'}
          </button>
        </div>
      )}
    </>
  );
}
