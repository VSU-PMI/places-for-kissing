// Настройки времени выполнения. В контейнере файл отдаёт nginx (см. nginx/default.conf.template).
// schedulingMode: "mock" — залы и сеансы хранятся в браузере, "api" — запросы в сервис scheduling.
window.__APP_CONFIG__ = { schedulingMode: 'mock' };
