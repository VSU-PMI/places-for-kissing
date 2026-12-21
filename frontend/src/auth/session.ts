import type { Actor } from '../api/types';

/** Ответ POST /api/v1/auth/login из contracts/auth.yaml. */
export interface Session {
  token: string;
  expiresAt: string;
  user: Actor & { login: string };
}

const KEY = 'pfk.session';
const DROPPED = 'pfk:session-dropped';

export function readSession(): Session | null {
  try {
    const session = JSON.parse(sessionStorage.getItem(KEY) ?? 'null') as Session | null;
    return session && Date.parse(session.expiresAt) > Date.now() ? session : null;
  } catch {
    return null;
  }
}

export function storeSession(session: Session | null): void {
  if (session) sessionStorage.setItem(KEY, JSON.stringify(session));
  else sessionStorage.removeItem(KEY);
}

/** Сервис отклонил токен раньше срока (например, сменился ключ auth): забываем вход и сообщаем экранам. */
export function dropSession(): void {
  storeSession(null);
  window.dispatchEvent(new Event(DROPPED));
}

export function onSessionDropped(listener: () => void): () => void {
  window.addEventListener(DROPPED, listener);
  return () => window.removeEventListener(DROPPED, listener);
}
