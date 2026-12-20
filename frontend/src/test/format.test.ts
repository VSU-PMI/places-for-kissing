import { formatDuration, formatMoney, plural, rublesToKopecks } from '../lib/format';

describe('format', () => {
  it('переводит копейки в рубли', () => {
    expect(formatMoney(45000).replace(/\s/g, ' ')).toBe('450 ₽');
    expect(formatMoney(45050).replace(/\s/g, ' ')).toBe('450,5 ₽');
  });

  it('переводит рубли в копейки без ошибок округления', () => {
    expect(rublesToKopecks(450)).toBe(45000);
    expect(rublesToKopecks(19.99)).toBe(1999);
  });

  it('форматирует длительность', () => {
    expect(formatDuration(111)).toBe('1 ч 51 мин');
    expect(formatDuration(120)).toBe('2 ч');
    expect(formatDuration(45)).toBe('45 мин');
  });

  it('склоняет существительные', () => {
    const forms = ['место', 'места', 'мест'] as const;
    expect(plural(1, ...forms)).toBe('место');
    expect(plural(2, ...forms)).toBe('места');
    expect(plural(5, ...forms)).toBe('мест');
    expect(plural(11, ...forms)).toBe('мест');
    expect(plural(21, ...forms)).toBe('место');
  });
});
