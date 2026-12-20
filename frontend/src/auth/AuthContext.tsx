import { createContext, useContext, useEffect, useState, type ReactNode } from 'react';
import type { Actor, Role } from '../api/types';
import { config } from '../config';
import { request } from '../lib/http';
import { onSessionDropped, readSession, storeSession, type Session } from './session';

interface AuthState {
  actor: Actor | null;
  signIn: (login: string, password: string, register: boolean) => Promise<void>;
  signOut: () => void;
}

const AuthContext = createContext<AuthState | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [session, setSession] = useState(readSession);

  // Сервис ответил UNAUTHORIZED на токен: request() уже стёр сессию, здесь обновляем экраны.
  useEffect(() => onSessionDropped(() => setSession(null)), []);

  useEffect(() => {
    if (!session) return;
    const timer = window.setTimeout(() => {
      storeSession(null);
      setSession(null);
    }, Math.max(0, Date.parse(session.expiresAt) - Date.now()));
    return () => window.clearTimeout(timer);
  }, [session]);

  async function signIn(login: string, password: string, register: boolean) {
    const options = { method: 'POST' as const, body: { login, password } };
    if (register) await request(config.authUrl, '/api/v1/auth/register', options);
    const next = await request<Session>(config.authUrl, '/api/v1/auth/login', options);
    storeSession(next);
    setSession(next);
  }

  function signOut() {
    storeSession(null);
    setSession(null);
  }

  return <AuthContext.Provider value={{ actor: session?.user ?? null, signIn, signOut }}>{children}</AuthContext.Provider>;
}

export function useActor(): Actor {
  const { actor } = useAuth();
  if (!actor) throw new Error('Для этой страницы требуется вход');
  return actor;
}

export function useAuth(): AuthState {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth нужно вызывать внутри AuthProvider');
  return ctx;
}

export const ROLE_LABELS: Record<Role, string> = {
  viewer: 'Зритель',
  cashier: 'Кассир',
  admin: 'Администратор',
};
