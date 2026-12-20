/** Обёртки над localStorage: в приватном режиме или при переполнении он может бросать ошибки. */
export function readJson<T>(key: string, fallback: T): T {
  try {
    const raw = localStorage.getItem(key);
    return raw === null ? fallback : (JSON.parse(raw) as T);
  } catch {
    return fallback;
  }
}

export function writeJson(key: string, value: unknown): void {
  try {
    localStorage.setItem(key, JSON.stringify(value));
  } catch {
    // Хранилище недоступно, приложение работает без сохранения.
  }
}

export function newId(): string {
  return crypto.randomUUID();
}
