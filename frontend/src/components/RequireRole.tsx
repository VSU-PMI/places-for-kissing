import type { ReactNode } from 'react';
import { Navigate } from 'react-router-dom';
import type { Role } from '../api/types';
import { ROLE_LABELS, useAuth } from '../auth/AuthContext';
import { Empty } from './ui';

export function RequireRole({ role, children }: { role?: Role; children: ReactNode }) {
  const { actor } = useAuth();
  if (!actor) return <Navigate to="/login" replace />;
  if (!role || actor.role === role) return <>{children}</>;
  return <Empty title={`Раздел для роли «${ROLE_LABELS[role]}»`} />;
}
