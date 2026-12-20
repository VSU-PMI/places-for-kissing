import type { ReactNode } from 'react';
import type { Role } from '../api/types';
import { ROLE_LABELS, useAuth } from '../auth/AuthContext';
import { Empty } from './ui';

export function RequireRole({ role, children }: { role: Role; children: ReactNode }) {
  const { actor, setRole } = useAuth();
  if (actor.role === role) return <>{children}</>;
  return (
    <Empty title={`Раздел для роли «${ROLE_LABELS[role]}»`}>
      <button type="button" className="btn btn-primary" onClick={() => setRole(role)}>
        Войти как {ROLE_LABELS[role].toLowerCase()}
      </button>
    </Empty>
  );
}
