import { NavLink, Outlet } from 'react-router-dom';
import type { Role } from '../api/types';
import { ROLE_LABELS, useAuth } from '../auth/AuthContext';

const ROLES: Role[] = ['viewer', 'cashier', 'admin'];

export function Layout() {
  const { actor, setRole } = useAuth();

  return (
    <div className="shell">
      <header className="topbar">
        <NavLink to="/" className="brand">
          Места для поцелуев
        </NavLink>
        <nav className="nav" aria-label="Основная навигация">
          <NavLink to="/" end>
            Афиша
          </NavLink>
          {actor.role === 'viewer' && <NavLink to="/bookings">Мои брони</NavLink>}
          {actor.role === 'cashier' && <NavLink to="/cashier">Касса</NavLink>}
          {actor.role === 'admin' && <NavLink to="/admin">Управление</NavLink>}
        </nav>
        <div className="role-switch" role="radiogroup" aria-label="Роль">
          {ROLES.map((role) => (
            <button
              key={role}
              type="button"
              role="radio"
              aria-checked={actor.role === role}
              className={actor.role === role ? 'on' : ''}
              onClick={() => setRole(role)}
            >
              {ROLE_LABELS[role]}
            </button>
          ))}
        </div>
      </header>
      <main className="content">
        <Outlet />
      </main>
      <footer className="footer">
        Вход временный: роль выбирается переключателем, пока на бэкенде нет авторизации.
      </footer>
    </div>
  );
}
