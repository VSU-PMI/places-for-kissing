/// <reference types="vitest/config" />
import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// В разработке браузер ходит на один адрес, а Vite проксирует запросы в сервисы.
// Так не нужен CORS на бэкенде. Адреса сервисов можно переопределить переменными окружения.
const catalog = process.env.CATALOG_PROXY ?? 'http://localhost:8001';
const sales = process.env.SALES_PROXY ?? 'http://localhost:8003';
const scheduling = process.env.SCHEDULING_PROXY ?? 'http://localhost:8002';

const proxy = (target: string, prefix: string) => ({
  target,
  changeOrigin: true,
  rewrite: (path: string) => path.replace(new RegExp(`^${prefix}`), ''),
});

export default defineConfig({
  plugins: [react()],
  server: {
    port: 3000,
    proxy: {
      '/catalog-api': proxy(catalog, '/catalog-api'),
      '/sales-api': proxy(sales, '/sales-api'),
      '/scheduling-api': proxy(scheduling, '/scheduling-api'),
    },
  },
  test: {
    environment: 'jsdom',
    globals: true,
    setupFiles: ['./src/test/setup.ts'],
  },
});
