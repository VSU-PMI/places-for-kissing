import type { Booking } from '../api/types';
import { formatMoney } from '../lib/format';

/** Билеты брони в виде корешков с кодом. Действительны только после оплаты. */
export function BookingTickets({ booking }: { booking: Booking }) {
  const valid = booking.status === 'paid';
  return (
    <div className={`stubs${valid ? '' : ' stubs-void'}`}>
      {booking.tickets.map((ticket) => (
        <article className="stub" key={ticket.id} aria-label={`Билет: ряд ${ticket.row}, место ${ticket.number}`}>
          <div className="stub-main">
            <span className="stub-label">Ряд</span>
            <strong>{ticket.row}</strong>
            <span className="stub-label">Место</span>
            <strong>{ticket.number}</strong>
          </div>
          <div className="stub-side">
            <span className="stub-code">{booking.code}</span>
            <span>{formatMoney(ticket.price)}</span>
          </div>
        </article>
      ))}
    </div>
  );
}
