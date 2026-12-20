export type SchedulingMode = 'mock' | 'api';

const fromWindow = window.__APP_CONFIG__?.schedulingMode;

export const config = {
  // Сервисы доступны по префиксам: в разработке их проксирует Vite, в контейнере — nginx.
  catalogUrl: '/catalog-api',
  authUrl: '/auth-api',
  salesUrl: '/sales-api',
  schedulingUrl: '/scheduling-api',
  schedulingMode: (fromWindow === 'api' ? 'api' : 'mock') as SchedulingMode,
  /** Время на уборку зала между сеансами. В README бэкенда значение ещё не определено. */
  cleaningMinutes: 15,
  /** Как часто обновлять схему мест, чтобы видеть брони других зрителей. */
  seatsRefreshMs: 15_000,
};
