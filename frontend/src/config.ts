export const config = {
  // Сервисы доступны по префиксам: в разработке их проксирует Vite, в контейнере — nginx.
  catalogUrl: '/catalog-api',
  authUrl: '/auth-api',
  salesUrl: '/sales-api',
  schedulingUrl: '/scheduling-api',
  /**
   * Время на уборку зала между сеансами, как CLEANING_MINUTES в scheduling (по умолчанию 15).
   * Нужно только для подсказки в форме сеанса: пересечения проверяет сервер.
   */
  cleaningMinutes: 15,
  /** Как часто обновлять схему мест, чтобы видеть брони других зрителей. */
  seatsRefreshMs: 15_000,
};
