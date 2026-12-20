import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import type { Seat, SeatState } from '../api/types';
import { SeatMap } from '../components/SeatMap';

const seats: SeatState[] = [
  { row: 1, number: 1, status: 'free' },
  { row: 1, number: 2, status: 'sold' },
  { row: 1, number: 3, status: 'held' },
  { row: 2, number: 1, status: 'free' },
  { row: 2, number: 2, status: 'free' },
];

function Harness({ max }: { max?: number }) {
  const [selected, setSelected] = useState<Seat[]>([]);
  return (
    <SeatMap
      seats={seats}
      selected={selected}
      maxSelected={max}
      onToggle={(s) =>
        setSelected((cur) =>
          cur.some((c) => c.row === s.row && c.number === s.number)
            ? cur.filter((c) => !(c.row === s.row && c.number === s.number))
            : [...cur, s],
        )
      }
    />
  );
}

describe('SeatMap', () => {
  it('позволяет выбрать и снять свободное место', async () => {
    render(<Harness />);
    const seat = screen.getByRole('button', { name: /Ряд 1, место 1, свободно/ });
    await userEvent.click(seat);
    expect(screen.getByRole('button', { name: /Ряд 1, место 1, выбрано/ })).toHaveAttribute('aria-pressed', 'true');
    await userEvent.click(screen.getByRole('button', { name: /Ряд 1, место 1, выбрано/ }));
    expect(screen.getByRole('button', { name: /Ряд 1, место 1, свободно/ })).toBeInTheDocument();
  });

  it('не даёт выбрать проданные и забронированные места', () => {
    render(<Harness />);
    expect(screen.getByRole('button', { name: /место 2, продано/ })).toBeDisabled();
    expect(screen.getByRole('button', { name: /место 3, забронировано/ })).toBeDisabled();
  });

  it('ограничивает число выбранных мест', async () => {
    render(<Harness max={1} />);
    await userEvent.click(screen.getByRole('button', { name: /Ряд 1, место 1, свободно/ }));
    expect(screen.getByRole('button', { name: /Ряд 2, место 1, свободно/ })).toBeDisabled();
  });

  it('показывает ряды разной длины', () => {
    render(<Harness />);
    expect(screen.getAllByRole('button')).toHaveLength(5);
  });
});
