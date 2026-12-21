import { NavLink, Outlet } from 'react-router-dom';
import { RequireRole } from '../../components/RequireRole';
import { PageHead } from '../../components/ui';

const TABS = [
  ['films', 'Фильмы'],
  ['sessions', 'Сеансы'],
  ['halls', 'Залы'],
  ['genres', 'Жанры'],
  ['people', 'Люди'],
  ['journal', 'Журнал'],
] as const;

export function AdminLayout() {
  return (
    <RequireRole role="admin">
      <PageHead title="Управление" />
      <nav className="tabs" aria-label="Разделы управления">
        {TABS.map(([path, label]) => (
          <NavLink key={path} to={`/admin/${path}`}>
            {label}
          </NavLink>
        ))}
      </nav>
      <Outlet />
    </RequireRole>
  );
}
