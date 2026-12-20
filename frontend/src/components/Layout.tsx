import { NavLink, Outlet } from 'react-router-dom';
import { ROLE_LABELS, useAuth } from '../auth/AuthContext';

export function Layout() {
  const { actor, signOut } = useAuth();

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
          {actor?.role === 'viewer' && <NavLink to="/bookings">Мои брони</NavLink>}
          {actor?.role === 'cashier' && <NavLink to="/cashier">Касса</NavLink>}
          {actor?.role === 'admin' && <NavLink to="/admin">Управление</NavLink>}
        </nav>
        {actor ? (
          <div className="role-switch">
            <span>{ROLE_LABELS[actor.role]}</span>
            <button type="button" className="btn" onClick={signOut}>Выйти</button>
          </div>
        ) : <NavLink to="/login">Войти</NavLink>}
      </header>
      <main className="content">
        <Outlet />
      </main>
    </div>
  );
}
