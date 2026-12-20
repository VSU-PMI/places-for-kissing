import { createContext, useCallback, useContext, useMemo, useState, type ReactNode } from 'react';
import type { Actor, Role } from '../api/types';
import { newId, readJson, writeJson } from '../lib/storage';

/**
 * Временный вход. Бэкенд пока не имеет настоящей авторизации: sales принимает заголовки
 * X-User-Id и X-User-Role (только в окружениях dev и test). Поэтому роль выбирается переключателем
 * в шапке, а идентификатор пользователя создаётся один раз и хранится в браузере.
 * Когда появится вход, заменить нужно только этот файл и lib/http.ts.
 */
interface AuthState {
  actor: Actor;
  setRole: (role: Role) => void;
}

const ROLE_KEY = 'pfk.role';
const USER_KEY = 'pfk.userId';

function loadUserId(): string {
  const existing = readJson<string | null>(USER_KEY, null);
  if (existing) return existing;
  const id = newId();
  writeJson(USER_KEY, id);
  return id;
}

const AuthContext = createContext<AuthState | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [role, setRoleState] = useState<Role>(() => readJson<Role>(ROLE_KEY, 'viewer'));
  const [userId] = useState(loadUserId);

  const setRole = useCallback((next: Role) => {
    writeJson(ROLE_KEY, next);
    setRoleState(next);
  }, []);

  const value = useMemo(() => ({ actor: { id: userId, role }, setRole }), [userId, role, setRole]);
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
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
