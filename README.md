# Кинотеатр «Места для поцелуев»

Система бронирования и продажи билетов на сеансы кинотеатра. Требования: [docs/TZ.md](docs/TZ.md).

## Текущее состояние

В `develop` четыре бэкенда и React-клиент, всё запускается через Compose или Helm. GitHub Actions прогоняет тесты бэкендов, публикует их образы в GHCR и пробно ставит в kind. Тесты фронта и стиль кода CI не проверяет.

| Пункт ТЗ | Состояние |
|---|---|
| 1. Залы | Готово в `scheduling` |
| 2. Фильмы | Готово в `catalog` |
| 3. Сеансы | Готово в `scheduling`, сеансы в одном зале не пересекаются |
| 4. Касса | Готово в `sales`, одно место нельзя продать дважды |
| 5. Клиент | Готов React-клиент для зрителя, кассира и администратора |
| 6. Аудит | Готово в `catalog`, `scheduling`, `sales`: `GET /api/v1/audit/{тип}`, экран «Управление → Журнал» |
| 7. JSON-выгрузка | Готово во всех сервисах, тесты есть только в `catalog` и `sales` |
| 8. Сервисы | Четыре сервиса, у каждого своя база |
| 9. Helm | Чарты сервисов, фронта, PostgreSQL и мониторинга |
| 10. CI | GitHub Actions вместо GitLab: тесты на PR, после слияния — образы и пробная установка в kind. Стиль кода и PHPStan не проверяются |
| 11. Gitflow | Ведётся на GitHub |

## Команда

| Роль | Участник | Зона ответственности |
|---|---|---|
| DevOps | popipopka | Репозиторий, docker-compose, CI, Helm, k8s |
| Бэкенд 1 | zaldaria | Сервис `catalog` |
| Бэкенд 2 | J0ug | Сервис `sales` |
| Бэкенд 3 | IlyaF26 | Сервис не назначен |
| Фронтенд | brodyaga333 | Веб-клиент на React |

## Стек

| Часть | Технология | Статус |
|---|---|---|
| Язык бэкенда | PHP 8.4 | принято |
| Фреймворк | Symfony 7 | принято |
| Работа с БД | Doctrine ORM, Doctrine Migrations | принято |
| Тесты | PHPUnit | принято |
| База данных | PostgreSQL 16 | принято |
| Фронтенд | React, TypeScript, Vite | используется |
| Сборка и развёртывание | Docker, Kubernetes, Helm и GitHub Actions вместо GitLab CI (п. 9–10 ТЗ) | принято |
| Запуск PHP в контейнере | FrankenPHP; nginx в Compose работает как общий HTTP-прокси | принято |
| Стиль кода | PHP-CS-Fixer, набор правил `@Symfony` без Yoda-условий и с пробелами при склейке строк | принято |
| UI-библиотека | Нет, свои компоненты и стили | используется |
| Вход и роли | Сервис `auth`: JWT RS256 в заголовке `Authorization: Bearer`, роли `admin`, `cashier`, `viewer` | принято |
| Выгрузки (п. 7 ТЗ) | Отдельный PVC на сервис; MinIO не используется | используется |
| Админка | Экраны управления в React; EasyAdmin не подключён | используется |
| Логи и метрики | Alloy, Loki, Prometheus, Grafana | отдельный релиз или профиль Compose |
| Статический анализ | PHPStan | обсуждение |

## Структура репозитория

| Каталог | Назначение | Состояние |
|---|---|---|
| `docs/` | Документы проекта | ТЗ |
| `contracts/` | OpenAPI-контракты | `auth.yaml`, `catalog.yaml`, `sales.yaml`, `scheduling.yaml` |
| `services/` | Отдельный каталог на сервис | `auth/`, `catalog/`, `sales/`, `scheduling/`: код, Dockerfile и Helm-чарты |
| `packages/` | Общий для сервисов PHP-код, подключается к сервисам как локальные composer-пакеты | пусто |
| `frontend/` | React-клиент, Dockerfile и Helm-чарт | `src/`, `nginx/`, `helm/` |
| `deploy/` | Локальный запуск и инфраструктура | `local/`: Compose и nginx; `helm/postgresql/`: БД; `observability/` и `helm/observability/`: мониторинг |
| `.github/workflows/` | CI/CD | `ci.yml` |

Пустые каталоги отмечаем `.gitkeep`. Когда появляется содержимое, удаляем этот файл.

## Структура сервиса

`Infrastructure` использует `Application` и `Domain`, `Application` использует `Domain`. У `Domain` нет зависимостей от других слоёв.

| Каталог | Назначение |
|---|---|
| `src/Domain/` | Правила предметной области: сущности, их статусы, интерфейсы репозиториев. Не обращается к базе, HTTP и другим сервисам |
| `src/Application/` | Сценарии: команда и её обработчик на каждое действие пользователя |
| `src/Infrastructure/` | Связь с внешним миром: HTTP-контроллеры, работа с базой, консольные команды, обращения к другим сервисам |
| `tests/Unit/` | Тесты без базы и сети, повторяют дерево `src/` |
| `tests/Integration/` | Тесты с запуском приложения и базой, повторяют дерево `src/` |

В `Domain` выделяем каталог на сущность, в `Application` — на сценарий. Таблицы описываем атрибутами Doctrine в классах сущностей.

## Роли пользователей

| Роль | Действия |
|---|---|
| Администратор | Ведёт фильмы, залы и сеансы, заводит кассиров и администраторов |
| Кассир | Продаёт места, находит бронь по коду и принимает оплату |
| Зритель | Регистрируется, бронирует и оплачивает места, видит и отменяет свои брони |

## Сервисы

Делим систему по ограниченным контекстам (п. 8 ТЗ). У каждого сервиса своё Symfony-приложение и своя БД. Сервисы обмениваются данными только по HTTP API и не обращаются к чужим таблицам. Брокера сообщений нет.

| Сервис | Назначение | Пункты ТЗ | Ответственный |
|---|---|---|---|
| `catalog` | Фильмы (`/api/v1/films`): название, длительность, описание, возрастное ограничение, жанры, режиссёры и актёры, статус проката. Справочники `/api/v1/genres` и `/api/v1/people`; режиссёры и актёры в одном справочнике | 2 | zaldaria |
| `scheduling` | Залы (`/api/v1/halls`), в рядах может быть разное число мест. Сеансы (`/api/v1/sessions`): фильм, зал, время, цена; в одном зале не пересекаются | 1, 3 | не назначен |
| `sales` | Свободные и занятые места сеанса, брони (`/api/v1/bookings`), продажа в кассе (`/api/v1/sales`). Одно место нельзя продать дважды | 4, 5 | J0ug |
| `auth` | Вход и регистрация зрителей (`/api/v1/auth`), заведение пользователей администратором (`/api/v1/users`). Выдаёт JWT | нет | не назначен |

Задачи, общие для всех сервисов:

| Задача | Пункт ТЗ | Содержание | Ответственный |
|---|---|---|---|
| Аудит | 6 | Автор, редактор, даты создания и изменения, журнал изменений. Триггеры PostgreSQL в каждом сервисе. Готово | не назначен |
| Выгрузка и восстановление | 7 | `app:export` и `app:restore` работают в четырёх сервисах | не назначен |

### Взаимодействие сервисов

| Откуда | Куда | Способ | Назначение |
|---|---|---|---|
| `scheduling` | `catalog` | HTTP API | Проверка, что фильм в прокате, получение длительности фильма |
| `sales` | `scheduling` | HTTP API | Получение сеанса, его цены, зала и схемы мест |

У каждого сервиса свой файл OpenAPI. Изменения контрактов согласовываем с потребителями.

## Договорённости по API

| Тема | Договорённость | Статус |
|---|---|---|
| Формат | REST и JSON, адреса с префиксом `/api/v1/`, например `/api/v1/halls`, `/api/v1/sessions/{id}/seats` | принято |
| Идентификаторы | UUID, чтобы идентификаторы не конфликтовали при выгрузке и восстановлении | принято |
| Ошибки | Единый формат: `{"error": "SEAT_ALREADY_SOLD", "message": "Место уже продано"}` | принято |
| Авторизация | Заголовок `Authorization: Bearer <JWT>`, токен выдаёт `auth`, роль в клейме `role` | принято |
| Даты | ISO 8601 в UTC, например `2026-12-01T18:00:00Z` | используется |
| Деньги | Целое число в копейках: `45000` означает 450 ₽ | используется |

## Правила предметной области

| Тема | Правило | Статус |
|---|---|---|
| Снятие фильма и зала | Фильмы и залы не удаляются: фильм снимается с проката, зал выводится из работы. Новые сеансы на них не назначаются | принято |
| Схема зала | Задаётся при создании зала и не изменяется. Для новой схемы создаётся новый зал, старый выводится из работы | принято |
| Конец сеанса | Начало + длительность фильма + уборка. `scheduling` использует `CLEANING_MINUTES` (по умолчанию 15) | используется |
| Временная бронь | 15 минут, потом бронь истекает и места освобождаются. Отдельная фоновая задача для этого не нужна | используется |
| Статусы места на сеансе | `free` (свободно), `held` (забронировано), `sold` (продано) | используется |
| Оплата | Имитируется кнопкой «Оплатить», платёжной системы нет | используется |
| Отмена брони | Неоплаченную бронь можно отменить, места освобождаются. Оплаченную отменить нельзя | используется |
| Возврат билетов и отмена сеансов | Нет, в ТЗ не требуются | обсуждение |

## Работа с ветками

Разработка ведётся по Gitflow.

| Ветка | Назначение | Создаётся из | Вливается в |
|---|---|---|---|
| `main` | Стабильная версия для сдачи | нет | нет |
| `develop` | Текущая разработка, ветка по умолчанию | `main` | `main` через `release` |
| `feature/<описание>` | Одна задача | `develop` | `develop` |
| `release/<версия>` | Подготовка к сдаче, только исправления | `develop` | `main` и `develop` |
| `hotfix/<описание>` | Срочное исправление в `main` | `main` | `main` и `develop` |

### Правила

| Правило | Статус |
|---|---|
| Прямой push в `main` и `develop` запрещён | принято |
| Изменения вносятся через Pull Request | принято |
| Для слияния в `develop` ждём тесты четырёх сервисов; GitHub блокирует merge без `Tests (catalog)` и `Tests (sales)` | принято |

### Критерии готовности задачи

| № | Условие |
|---|---|
| 1 | Код написан и покрыт тестами |
| 2 | Pull Request влит в `develop` |
| 3 | При изменении API обновлено его описание |
| 4 | Значимые решения внесены в журнал решений |

## Локальный запуск

Нужен Docker с Compose. Перед первым запуском создай из корня репозитория ключи RS256 для `auth`. `deploy/local/jwt` не коммитим:

```bash
mkdir -p deploy/local/jwt
openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out deploy/local/jwt/private.pem
openssl rsa -in deploy/local/jwt/private.pem -pubout -out deploy/local/jwt/public.pem
```

```bash
docker compose -f deploy/local/docker-compose.yml up -d --build
for service in catalog sales auth scheduling; do
  docker compose -f deploy/local/docker-compose.yml exec "$service-php" php bin/console doctrine:migrations:migrate -n
done
docker compose -f deploy/local/docker-compose.yml exec auth-php php bin/console app:create-admin admin
curl http://localhost:8001/health
curl http://localhost:8002/health
curl http://localhost:8003/health
curl http://localhost:8005/health
```

`app:create-admin` заводит первого администратора; публичной регистрации админов нет. Фронт на `http://localhost:8000` сам проксирует запросы к API. Общий nginx даёт прямой доступ: `catalog` на `8001`, `scheduling` на `8002`, `sales` на `8003`, `auth` на `8005`. После правок пересобери образы: они включают код и рабочие зависимости, но не тестовые.

Остановить: `docker compose -f deploy/local/docker-compose.yml down`.

## Локальный Kubernetes

Выбери локальный контекст и создай namespace `places-for-kissing`. Для каждого бэкенда создай Secret `<сервис>-env` с `POSTGRES_PASSWORD`, `APP_SECRET` и `DATABASE_URL`. База и пользователь называются как сервис, адрес БД — `<сервис>-postgres:5432`. В `DATABASE_URL` укажи тот же пароль и `serverVersion=16`.

Один `JWT_PUBLIC_KEY` добавь во все четыре секрета, а `JWT_PRIVATE_KEY` — только в `auth-env`. Ключи RS256 в формате PEM генерируются командами из раздела про Compose. Секреты не коммитим.

Для скачивания из GHCR создай в том же namespace `imagePullSecret` с доступом на чтение, например `ghcr`. Укажи в `IMAGE_TAG` полный SHA опубликованной сборки и из корня репозитория запусти:

```bash
for service in catalog sales auth scheduling; do
  helm upgrade --install "$service-postgres" deploy/helm/postgresql -n places-for-kissing \
    --set-string "database=$service" --set-string "existingSecret=$service-env" --wait
done

for service in catalog sales auth scheduling; do
  helm upgrade --install "$service" "services/$service/helm" -n places-for-kissing \
    --set-string "imageTag=${IMAGE_TAG:?Укажи SHA опубликованной сборки}" \
    --set 'imagePullSecrets[0].name=ghcr' --wait --wait-for-jobs
done
```

Тег обязателен. Если GHCR недоступен, собери образы локально и сделай их доступными локальным нодам (в OrbStack локальные Docker-образы уже видны Kubernetes):

```bash
for service in catalog sales auth scheduling; do
  docker build -t "pfk-local/$service:local" "services/$service"
  helm upgrade --install "$service" "services/$service/helm" -n places-for-kissing \
    --set-string "imageRepository=pfk-local/$service" --set-string imageTag=local \
    --set imagePullPolicy=Never --wait --wait-for-jobs
done
```

Фронт CI не публикует. Для локального запуска собери его образ и установи чарт:

```bash
docker build -t pfk-local/frontend:local frontend
helm upgrade --install frontend frontend/helm -n places-for-kissing \
  --set-string imageRepository=pfk-local/frontend --set-string imageTag=local \
  --set imagePullPolicy=Never --wait
kubectl -n places-for-kissing port-forward svc/frontend 8000:8080
```

Домен и Ingress не нужны. Для прямого доступа к API используй `kubectl -n places-for-kissing port-forward svc/<сервис> <порт>:8080` с портами из раздела Compose. PostgreSQL наружу не открываем. Удаление приложения не затрагивает БД; удаление релиза PostgreSQL или namespace может удалить том с данными.

### Еженедельная JSON-выгрузка

После установки приложений включи выгрузку повторным `helm upgrade` с `--reuse-values --set export.enabled=true` для нужного релиза (`catalog`, `sales`, `scheduling` или `auth`). По умолчанию `export.enabled=false`. При включении не добавляй `--wait`: если класс хранения выделяет том при первом использовании, PVC останется `Pending` до первого задания. По умолчанию выгрузка идёт в воскресенье в 03:00 по Москве; настройки — `export.schedule`, `export.timeZone` и `export.storage`.

Выгрузка `auth` содержит логины, роли и хеши паролей. Храни её как секрет и ограничь доступ к PVC `auth-backups` и внешним копиям. JWT-ключи в JSON не входят: они хранятся отдельно. Во всех сервисах `app:restore` без `--replace` работает только с пустыми таблицами.

CronJob каждого сервиса запускает `app:export` в отдельном Pod и пишет JSON на PVC `<сервис>-backups`. После успешной записи остаются четыре файла с самыми свежими датами (`export.retentionCount`). Если новая выгрузка не записалась, старые файлы не удаляются. На томе должно хватать места и на новую копию до очистки. Для ручного запуска, например: `kubectl -n places-for-kissing create job --from=cronjob/catalog-export catalog-export-manual`. Проверь статус Job и его логи. Восстановление — отдельная ручная команда `app:restore` с выбранным файлом. Удаление Helm-релиза может удалить и том выгрузок; перед удалением скопируй JSON за пределы кластера.

## Логи и метрики

Сервисы пишут структурированные JSON-логи в stderr, nginx — в stdout. В Grafana открой дашборд `PFK Overview` или Explore. Для связи записей nginx и приложения возьми `X-Request-ID` из HTTP-ответа и выполни в Loki запрос `{service=~"frontend|nginx|sales"} | json | request_id="<ID>"`. У записей есть `duration_ms` и `error_code`. Экспорт и восстановление пишут итог в лог, но не публикуют метрики.

**Compose.** К обычной команде запуска добавь файл и профиль:

```sh
docker compose -f deploy/local/docker-compose.yml -f deploy/observability/compose.yaml --profile observability up -d --build
```

Grafana доступна на `http://localhost:3000` (порт переопределяется `PFK_GRAFANA_PORT`). Задай `PFK_GRAFANA_ADMIN_PASSWORD` при первом запуске; значение по умолчанию предназначено только для локального стенда. Alloy и Docker Exporter используют Docker socket, обращаться с которым нужно как с привилегированным доступом даже при монтировании `:ro`. При необходимости укажи `PFK_DOCKER_SOCKET` и GID сокета `PFK_DOCKER_SOCKET_GID`. Запускай этот профиль только в доверенном локальном окружении.

**Kubernetes.** В namespace с приложениями создай Secret `monitoring-grafana-admin` с ключом `admin-password`, затем установи отдельный релиз:

```sh
helm upgrade --install monitoring deploy/helm/observability -n places-for-kissing --wait
kubectl -n places-for-kissing port-forward svc/monitoring-grafana 3000:3000
```

Рестарты собирает kube-state-metrics. Для CPU и памяти в доверенном локальном кластере дополнительно включи `--set kubeletResourceMetrics=true`: этот режим выдаёт сборщику доступ `nodes/proxy`, по умолчанию он отключён. Без настройки `storage` данные мониторинга временные. В каждом окружении `/metrics` опрашивается внутри сети; публичные nginx-прокси его не отдают. Helm-конфигурация рассчитана на текущие релизы с одной репликой на сервис.

## Доска задач

Задачи ведутся в GitHub Projects (обсуждение).

## Журнал решений

Одна строка на фичу или архитектурное решение. Новые записи добавляем сверху, подробности правим в соответствующем разделе.

| Дата | Фича или решение |
|---|---|
| 21.12.2026 | Аудит пишут триггеры PostgreSQL: поля `created_by/at`, `updated_by/at` и таблица `audit_log` в каждом сервисе. Автор берётся из JWT, без пользователя это `system`. Журнал входит в JSON-выгрузку. |
| 21.12.2026 | «Мои брони» загружаются из `sales`, а не из браузера, поэтому видны с любого устройства. Кассир по-прежнему ищет бронь только по коду. |
| 20.12.2026 | Фронт работает только с настоящими сервисами: мок расписания убран. Токен `auth` уходит во все сервисы, а ответ 401 `UNAUTHORIZED` завершает вход. |
| 20.12.2026 | `sales` получает сеанс и схему зала из `scheduling` по HTTP. Если `scheduling` недоступен, `sales` отвечает 503 `SCHEDULING_UNAVAILABLE`. Тестовые сеансы остались только в тестах `sales`. |
| 20.12.2026 | Логи связываются по `X-Request-ID`. Alloy отправляет их в Loki, Prometheus собирает метрики, Grafana показывает оба источника. Стек мониторинга запускается отдельно от приложений. |
| 20.12.2026 | React-клиент с входом через `auth`, экранами зрителя, кассира и администратора запускается в Compose и Helm. |
| 20.12.2026 | `auth` выдаёт JWT RS256 без refresh. Зритель регистрируется сам, администраторов и кассиров создаёт администратор. Первый админ — `app:create-admin`. `catalog` и `scheduling` оставляют чтение открытым, а изменения разрешают роли `admin`. В `sales` JWT заменил `X-User-Id` и `X-User-Role`: зритель создаёт, читает и оплачивает свои брони, кассир продаёт и ищет брони по коду. Список мест открыт. Keycloak не используется. |
| 20.12.2026 | Отдельный `scheduling` хранит залы и сеансы, проверяет фильм через `catalog` и запрещает пересечения в одном зале. `sales` пока работает с тестовым расписанием. |
| 14–20.12.2026 | Четыре бэкенда поддерживают экспорт и восстановление JSON. В Helm еженедельная выгрузка включается отдельно и пишет на PVC сервиса. |
| 11–14.12.2026 | GitHub Actions заменяет GitLab CI. На PR идут тесты; после merge в `develop` образы бэкендов публикуются в GHCR с тегом по полному SHA. Kind проверяет миграции и `/health`, затем кластер удаляется. |
| 08–12.12.2026 | Бэкенды собираются в отдельные HTTP-образы на FrankenPHP с PHP 8.4. В Compose API доступны через nginx из `deploy/local/`. Чарты приложений лежат рядом с кодом. Каждый сервис использует свою PostgreSQL и том; в Kubernetes БД ставится отдельным релизом из `deploy/helm/postgresql`. |
| 06.12.2026 | Каталог хранит возрастное ограничение, жанры и участников фильма; режиссёры и актёры пользуются общим справочником. Схема зала неизменна. Фильмы и залы не удаляются, а выводятся из проката или эксплуатации. |
| 05–06.12.2026 | API использует `/api/v1/`, UUID и единый формат ошибок. Код Symfony делится на `Domain`, `Application`, `Infrastructure`; стиль проверяет PHP-CS-Fixer с правилами из раздела «Стек». |
| 30.11–05.12.2026 | Монорепозиторий по Gitflow. Стартовый стек: PHP 8.3, Symfony 7, Doctrine, PHPUnit, PostgreSQL, RabbitMQ и React; PHP обновили до 8.4, nginx с PHP-FPM заменили FrankenPHP. |
