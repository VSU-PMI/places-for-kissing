import type { Film } from '../api/types';

// В catalog нет изображений, поэтому постер набран шрифтом. Цвет зависит от id, чтобы был стабильным.
const TONES = ['#7a2148', '#5b2a6e', '#8c3a2b', '#2f4a63', '#4b5a2b', '#6b2f3e'];

function toneFor(id: string): string {
  let hash = 0;
  for (const ch of id) hash = (hash * 31 + ch.charCodeAt(0)) >>> 0;
  return TONES[hash % TONES.length];
}

export function Poster({ film, large = false }: { film: Pick<Film, 'id' | 'title' | 'ageRating'>; large?: boolean }) {
  return (
    <div className={`poster${large ? ' poster-large' : ''}`} style={{ background: toneFor(film.id) }} aria-hidden="true">
      <span className="poster-title">{film.title}</span>
      <span className="poster-age">{film.ageRating}</span>
    </div>
  );
}
