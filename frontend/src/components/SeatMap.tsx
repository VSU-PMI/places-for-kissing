import { useMemo } from 'react';
import type { Seat, SeatState } from '../api/types';

interface Props {
  seats: SeatState[];
  selected: Seat[];
  onToggle: (seat: Seat) => void;
  disabled?: boolean;
  maxSelected?: number;
}

export const seatKey = (s: Seat) => `${s.row}-${s.number}`;

/** Схема зала: ряды разной длины, как в ТЗ. Свободные места можно выбрать, остальные заблокированы. */
export function SeatMap({ seats, selected, onToggle, disabled = false, maxSelected = 10 }: Props) {
  const rows = useMemo(() => {
    const byRow = new Map<number, SeatState[]>();
    for (const seat of seats) {
      byRow.set(seat.row, [...(byRow.get(seat.row) ?? []), seat]);
    }
    return [...byRow.entries()].sort(([a], [b]) => a - b);
  }, [seats]);

  const selectedKeys = new Set(selected.map(seatKey));
  const limitReached = selected.length >= maxSelected;

  return (
    <div className="seatmap" role="group" aria-label="Схема зала">
      <div className="screen" aria-hidden="true">
        экран
      </div>
      <div className="rows">
        {rows.map(([row, rowSeats]) => (
          <div className="seat-row" key={row}>
            <span className="row-label" aria-hidden="true">
              {row}
            </span>
            <div className="seat-row-seats">
              {rowSeats
                .sort((a, b) => a.number - b.number)
                .map((seat) => {
                  const isSelected = selectedKeys.has(seatKey(seat));
                  const free = seat.status === 'free';
                  const blocked = disabled || (!free && !isSelected) || (!isSelected && limitReached);
                  const state = isSelected ? 'selected' : seat.status;
                  const stateText = isSelected
                    ? 'выбрано'
                    : seat.status === 'free'
                      ? 'свободно'
                      : seat.status === 'held'
                        ? 'забронировано'
                        : 'продано';
                  return (
                    <button
                      key={seat.number}
                      type="button"
                      className={`seat seat-${state}`}
                      disabled={blocked}
                      aria-pressed={isSelected}
                      aria-label={`Ряд ${seat.row}, место ${seat.number}, ${stateText}`}
                      onClick={() => onToggle({ row: seat.row, number: seat.number })}
                    >
                      {seat.number}
                    </button>
                  );
                })}
            </div>
            <span className="row-label" aria-hidden="true">
              {row}
            </span>
          </div>
        ))}
      </div>
      <ul className="legend">
        <li>
          <span className="seat seat-free legend-seat" aria-hidden="true" /> свободно
        </li>
        <li>
          <span className="seat seat-selected legend-seat" aria-hidden="true" /> ваш выбор
        </li>
        <li>
          <span className="seat seat-held legend-seat" aria-hidden="true" /> забронировано
        </li>
        <li>
          <span className="seat seat-sold legend-seat" aria-hidden="true" /> продано
        </li>
      </ul>
    </div>
  );
}

/** Схема зала без выбора: для предпросмотра при создании зала. */
export function HallPreview({ rows }: { rows: number[] }) {
  return (
    <div className="seatmap seatmap-preview" aria-label="Предпросмотр зала">
      <div className="screen" aria-hidden="true">
        экран
      </div>
      <div className="rows">
        {rows.map((count, index) => (
          <div className="seat-row" key={index}>
            <span className="row-label">{index + 1}</span>
            <div className="seat-row-seats">
              {Array.from({ length: count }, (_, i) => (
                <span key={i} className="seat seat-free seat-static" aria-hidden="true">
                  {i + 1}
                </span>
              ))}
            </div>
            <span className="row-label" />
          </div>
        ))}
      </div>
    </div>
  );
}
