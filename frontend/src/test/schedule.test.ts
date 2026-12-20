import type { CinemaSession, Film } from '../api/types';
import { findOverlap, hallCapacity, parseRows } from '../lib/schedule';

const film = (id: string, durationMinutes: number): Film => ({
  id,
  title: id,
  durationMinutes,
  description: '',
  ageRating: '12+',
  genres: [],
  directors: [],
  actors: [],
  status: 'in_rotation',
});

const films = new Map([
  ['a', film('a', 100)],
  ['b', film('b', 60)],
]);

const existing: CinemaSession[] = [
  { id: 's1', filmId: 'a', hallId: 'hall1', startsAt: '2026-12-25T18:00:00.000Z', price: 40000 },
];

const candidate = (startsAt: string, hallId = 'hall1') => ({ hallId, startsAt, durationMinutes: 60 });

describe('findOverlap', () => {
  it('находит сеанс, который начинается во время другого', () => {
    expect(findOverlap(candidate('2026-12-25T19:00:00.000Z'), existing, films, 15)?.id).toBe('s1');
  });

  it('считает время уборки: до 19:55 зал занят (18:00 + 100 + 15 минут)', () => {
    expect(findOverlap(candidate('2026-12-25T19:50:00.000Z'), existing, films, 15)?.id).toBe('s1');
    expect(findOverlap(candidate('2026-12-25T19:55:00.000Z'), existing, films, 15)).toBeUndefined();
  });

  it('находит пересечение, когда новый сеанс заканчивается после начала существующего', () => {
    // 17:30 + 60 + 15 = 18:45 > 18:00
    expect(findOverlap(candidate('2026-12-25T17:30:00.000Z'), existing, films, 15)?.id).toBe('s1');
    expect(findOverlap(candidate('2026-12-25T16:45:00.000Z'), existing, films, 15)).toBeUndefined();
  });

  it('не мешает сеансам в другом зале', () => {
    expect(findOverlap(candidate('2026-12-25T18:30:00.000Z', 'hall2'), existing, films, 15)).toBeUndefined();
  });
});

describe('parseRows', () => {
  it('разбирает число мест по рядам', () => {
    expect(parseRows('8, 10, 12')).toEqual([8, 10, 12]);
    expect(parseRows('5 6;7')).toEqual([5, 6, 7]);
  });

  it('отклоняет пустой ввод и некорректные числа', () => {
    expect(() => parseRows('')).toThrow();
    expect(() => parseRows('8, x')).toThrow(/x/);
    expect(() => parseRows('0')).toThrow();
    expect(() => parseRows('51')).toThrow(/50/);
    expect(() => parseRows(Array(31).fill('8').join(','))).toThrow(/30/);
    expect(parseRows(Array(30).fill('50').join(','))).toHaveLength(30);
  });

  it('считает вместимость', () => {
    expect(hallCapacity([8, 10, 12])).toBe(30);
  });
});
