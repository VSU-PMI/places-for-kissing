# Scheduling

Сервис залов и расписания кинотеатра. Реализован на PHP 8.4 / Symfony 7 / Doctrine ORM и использует отдельную PostgreSQL.

## Локальный запуск

Сервис запускается вместе с остальными; ключи JWT и все шаги описаны в разделе «Локальный запуск» корневого `README.md`. Локальные настройки переопределяются в `.env.local`, он не хранится в Git.

Из корня репозитория:

```bash
docker compose -f deploy/local/docker-compose.yml up -d --build
docker compose -f deploy/local/docker-compose.yml exec scheduling-php php bin/console doctrine:migrations:migrate --no-interaction
```

API: `http://localhost:8002`; проверка доступности: `GET /health`.

## API

OpenAPI-контракт находится в `contracts/scheduling.yaml`.

- `GET /api/v1/halls` — список залов.
- `GET /api/v1/halls/{hallId}` — зал.
- `POST /api/v1/halls` — создать зал: `{"name":"Зал №1","rows":[8,10,12]}`.
- `PUT /api/v1/halls/{hallId}/status` — вывести зал из эксплуатации: `{"status":"retired"}`.
- `GET /api/v1/sessions` — список сеансов.
- `GET /api/v1/sessions/{sessionId}` — сеанс.
- `POST /api/v1/sessions` — создать сеанс: `{"filmId":"UUID","hallId":"UUID","startsAt":"2026-12-21T18:00:00Z","price":45000}`.
- `PUT /api/v1/sessions/{sessionId}` — изменить сеанс, тело как при создании.
- `DELETE /api/v1/sessions/{sessionId}` — отменить сеанс.

Цена передаётся в копейках. Время начала — ISO 8601 с часовым поясом; ответы возвращаются в UTC.

## Правила

- Схема зала задаётся при создании и не меняется. Зал не удаляется, а переводится в `retired`.
- Для нового сеанса зал должен существовать и иметь статус `active`.
- Изменить или отменить можно только сеанс, который ещё не начался и на который нет действующих броней и проданных билетов. Занятость мест проверяется запросом `GET /api/v1/sessions/{sessionId}/occupied-seats` к `sales`; если `sales` не отвечает, сеанс не меняется (503 `SALES_UNAVAILABLE`).
- Отменённый сеанс удаляется, запись о нём остаётся в журнале аудита.
- Фильм проверяется запросом `GET /api/v1/films/{filmId}` к `catalog`; фильм должен иметь статус `in_rotation`.
- Время окончания для проверки пересечений рассчитывается как начало + длительность фильма из catalog + `CLEANING_MINUTES` (по умолчанию 15).
- Проверка пересечений выполняется в транзакции с блокировкой строки зала `FOR UPDATE`. Поэтому одновременные создания и переносы сеансов в одном зале не обходят проверку друг друга.
- У каждого сервиса своя база; Scheduling не читает таблицы catalog.

## Потребители

`sales` берёт отсюда сеанс и схему зала. Если Scheduling не отвечает, `sales` возвращает 503 `SCHEDULING_UNAVAILABLE`. Фронт показывает залы и сеансы и управляет ими с экранов администратора. `contracts/scheduling.yaml` меняется только по согласованию с `sales` и фронтом.
