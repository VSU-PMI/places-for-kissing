# Кинотеатр «Места для поцелуев»

Система бронирования и продажи билетов на сеансы кинотеатра. Требования: [docs/TZ.md](docs/TZ.md).

Принятые решения записываем в соответствующий раздел и в журнал.

## Текущее состояние

Реализованы `catalog` (фильмы `/api/v1/films`, жанры `/api/v1/genres`, люди `/api/v1/people`), `sales` (брони и продажи) и `auth` (вход и роли `/api/v1/auth`, `/api/v1/users`). `scheduling` и фронтенд пока без кода. Оба сервиса можно запустить через Compose или Helm. GitHub Actions запускает тесты, публикует образы и проверяет установку в одноразовом kind-кластере.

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
| Брокер сообщений | RabbitMQ через Symfony Messenger | принято |
| Фронтенд | React | принято |
| Сборка и развёртывание | Docker, Kubernetes, Helm и GitHub Actions вместо GitLab CI (п. 9–10 ТЗ) | принято |
| Запуск PHP в контейнере | FrankenPHP; nginx в Compose работает как общий HTTP-прокси | принято |
| Стиль кода | PHP-CS-Fixer, набор правил `@Symfony` без Yoda-условий и с пробелами при склейке строк | принято |
| Инструменты фронтенда | TypeScript, сборщик и UI-библиотека не выбраны | обсуждение |
| Вход и роли | Сервис `auth`: JWT RS256 в заголовке `Authorization: Bearer`, роли `admin`, `cashier`, `viewer` | принято |
| Хранение еженедельных выгрузок (п.7 ТЗ) | MinIO или том k8s | обсуждение |
| Админка | EasyAdmin или экраны в React | обсуждение |
| Статический анализ | PHPStan | обсуждение |

## Структура репозитория

| Каталог | Назначение | Состояние |
|---|---|---|
| `docs/` | Документы проекта | ТЗ |
| `contracts/` | OpenAPI-контракты и место для описаний событий | `catalog.yaml`, `sales.yaml` |
| `services/` | Отдельный каталог на сервис | `catalog/` и `sales/` содержат код, Dockerfile и Helm-чарты; `scheduling/` пуст |
| `packages/` | Общий для сервисов PHP-код, подключается к сервисам как локальные composer-пакеты | пусто |
| `frontend/` | Веб-клиент на React | пусто |
| `deploy/` | Локальный запуск и инфраструктура | `local/`: Compose и nginx; `helm/postgresql/`: отдельный чарт PostgreSQL |
| `.github/workflows/` | CI/CD | `ci.yml` |

Git не хранит пустые каталоги. Держим в них `.gitkeep` и удаляем его, когда появляется содержимое.

## Структура сервиса

Код сервиса делится на три слоя. `Infrastructure` использует `Application` и `Domain`, `Application` использует `Domain`, а `Domain` не зависит от остальных слоёв.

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
| Администратор | Управляет залами, фильмами и сеансами |
| Кассир | Продаёт билеты |
| Зритель | Бронирует места через веб-клиент |

## Сервисы (обсуждение)

Делим систему по ограниченным контекстам (п. 8 ТЗ). У каждого сервиса своё Symfony-приложение и своя БД. Сервисы обмениваются данными через API или события, не обращаясь к чужим таблицам.

| Сервис | Назначение | Пункты ТЗ | Ответственный |
|---|---|---|---|
| `catalog` | Фильмы: название, длительность, описание, возрастное ограничение, жанры, режиссёры и актёры, статус проката. Справочники жанров и людей | 2 | zaldaria |
| `scheduling` | Залы со схемой мест (число мест в рядах различается) и сеансы: фильм, зал, время, цена. Запрет пересечения сеансов в одном зале | 1, 3 | не назначен |
| `sales` | Брони и продажа билетов. Запрет повторной продажи места | 4, 5 | J0ug |
| `auth` | Вход, саморегистрация зрителя и роли. Выдаёт и проверяет JWT | нет | не назначен |

Задачи, общие для всех сервисов:

| Задача | Пункт ТЗ | Содержание | Ответственный |
|---|---|---|---|
| Аудит | 6 | Автор, редактор, даты создания и изменения, журнал изменений. Общий модуль для всех сервисов | не назначен |
| Выгрузка и восстановление | 7 | Команды `app:export` и `app:restore` в каждом сервисе | не назначен |

### Взаимодействие сервисов

| Откуда | Куда | Способ | Назначение |
|---|---|---|---|
| `scheduling` | `catalog` | HTTP API | Проверка, что фильм в прокате, получение длительности фильма |
| `sales` | `scheduling` | HTTP API | Получение сеанса, его цены, зала и схемы мест |
| все | все | События RabbitMQ | Аудит, фоновые задачи (снятие просроченных броней) |

У каждого сервиса свой файл OpenAPI, у событий — отдельный документ. Изменения контрактов согласовываем с потребителями.

## Договорённости по API

| Тема | Договорённость | Статус |
|---|---|---|
| Формат | REST и JSON, адреса с префиксом `/api/v1/`, например `/api/v1/halls`, `/api/v1/sessions/{id}/seats` | принято |
| Идентификаторы | UUID, чтобы идентификаторы не конфликтовали при выгрузке и восстановлении | принято |
| Ошибки | Единый формат: `{"error": "SEAT_ALREADY_SOLD", "message": "Место уже продано"}` | принято |
| Авторизация | Заголовок `Authorization: Bearer <JWT>`, токен выдаёт `auth`, роль в клейме `role` | принято |
| Даты | ISO 8601 в UTC, например `2026-12-01T18:00:00Z` | обсуждение |
| Деньги | Целое число в копейках: `45000` означает 450 ₽ | обсуждение |

## Правила предметной области

От этих правил зависит структура таблиц.

| Тема | Правило | Статус |
|---|---|---|
| Снятие фильма и зала | Фильмы и залы не удаляются: фильм снимается с проката, зал выводится из работы. Новые сеансы на них не назначаются | принято |
| Схема зала | Задаётся при создании зала и не изменяется. Для новой схемы создаётся новый зал, старый выводится из работы | принято |
| Конец сеанса | Начало, плюс длительность фильма, плюс время на уборку зала. Время на уборку не определено | обсуждение |
| Временная бронь | Действует ограниченное время, затем место освобождается. Срок не определён, рассматривается 15 минут | обсуждение |
| Статусы места на сеансе | `free` (свободно), `held` (забронировано), `sold` (продано) | обсуждение |
| Оплата | Имитируется кнопкой «Оплатить», платёжная система не подключается | обсуждение |
| Возврат билетов и отмена сеансов | Не определено, в ТЗ отсутствует | обсуждение |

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
| Изменения вносятся через Pull Request с одобрением минимум одного участника | принято |
| Для слияния в `develop` обязательны проверки `Tests (catalog)`, `Tests (sales)` и `Tests (auth)` | принято |
| Порядок назначения ревьюеров | обсуждение |

### Критерии готовности задачи

| № | Условие |
|---|---|
| 1 | Код написан и покрыт тестами |
| 2 | Pull Request прошёл ревью и влит в `develop` |
| 3 | При изменении API обновлено его описание |
| 4 | Значимые решения внесены в журнал решений |

## Локальный запуск

Нужен Docker с Compose. Из корня репозитория:

Перед первым запуском создай пару ключей RS256 для `auth` в `deploy/local/jwt` (каталог не коммитится):

```bash
mkdir -p deploy/local/jwt
openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out deploy/local/jwt/private.pem
openssl rsa -in deploy/local/jwt/private.pem -pubout -out deploy/local/jwt/public.pem
```

```bash
docker compose -f deploy/local/docker-compose.yml up -d --build
docker compose -f deploy/local/docker-compose.yml exec catalog-php php bin/console doctrine:migrations:migrate -n
docker compose -f deploy/local/docker-compose.yml exec sales-php php bin/console doctrine:migrations:migrate -n
docker compose -f deploy/local/docker-compose.yml exec auth-php php bin/console doctrine:migrations:migrate -n
docker compose -f deploy/local/docker-compose.yml exec scheduling-php php bin/console doctrine:migrations:migrate -n
docker compose -f deploy/local/docker-compose.yml exec auth-php php bin/console app:create-admin admin
curl http://localhost:8001/health
curl http://localhost:8002/health
curl http://localhost:8003/health
curl http://localhost:8005/health
```

Команда `app:create-admin` заводит первого администратора: публичной регистрации для роли `admin` нет. Один nginx проксирует `8001` в `catalog`, `8002` в `scheduling`, `8003` в `sales` и `8005` в `auth`. Веб-клиент открывается на `http://localhost:8000`, его контейнер сам проксирует запросы к сервисам. У каждого сервиса свой PostgreSQL. Код и зависимости входят в образы; после правки кода нужна пересборка. Тестовые зависимости в эти образы не входят.

Остановить: `docker compose -f deploy/local/docker-compose.yml down`.

## Локальный Kubernetes

GitHub Actions проверяет развёртывание в одноразовом kind-кластере. Для CI не нужен локальный кластер. Ниже — ручная установка.

Выбери локальный контекст Kubernetes и создай namespace `places-for-kissing`. Создай секреты `catalog-env`, `sales-env`, `scheduling-env` и `auth-env` с ключами `POSTGRES_PASSWORD`, `APP_SECRET` и `DATABASE_URL`. В `auth-env` добавь ещё `JWT_PRIVATE_KEY` и `JWT_PUBLIC_KEY` — пару ключей RS256 в формате PEM (сгенерируй `openssl`, как для локального запуска), а в `catalog-env`, `sales-env` и `scheduling-env` — тот же `JWT_PUBLIC_KEY`: ими они проверяют токены `auth`. Адрес БД: `<сервис>-postgres:5432`. Имя базы и пользователя совпадают с именем сервиса. В `DATABASE_URL` укажи тот же пароль и `serverVersion=16`. Секреты не коммитим.

Для скачивания из GHCR создай в том же namespace `imagePullSecret` с доступом на чтение, например `ghcr`. Укажи в `IMAGE_TAG` полный SHA опубликованной сборки и из корня репозитория запусти:

```bash
for service in catalog sales auth; do
  helm upgrade --install "$service-postgres" deploy/helm/postgresql -n places-for-kissing \
    --set-string "database=$service" --set-string "existingSecret=$service-env" --wait
done

for service in catalog sales auth; do
  helm upgrade --install "$service" "services/$service/helm" -n places-for-kissing \
    --set-string "imageTag=${IMAGE_TAG:?Укажи SHA опубликованной сборки}" \
    --set 'imagePullSecrets[0].name=ghcr' --wait --wait-for-jobs
done
```

Тег обязателен. Если GHCR недоступен, собери образы локально и сделай их доступными локальным нодам (в OrbStack локальные Docker-образы уже видны Kubernetes):

```bash
docker build -t pfk-local/catalog:local services/catalog
docker build -t pfk-local/sales:local services/sales
docker build -t pfk-local/auth:local services/auth
for service in catalog sales auth; do
  helm upgrade --install "$service" "services/$service/helm" -n places-for-kissing \
    --set-string "imageRepository=pfk-local/$service" --set-string imageTag=local \
    --set imagePullPolicy=Never --wait --wait-for-jobs
done
```

Домен и Ingress не нужны. В отдельных терминалах запусти `kubectl -n places-for-kissing port-forward svc/catalog 8001:8080`, `kubectl -n places-for-kissing port-forward svc/sales 8003:8080` и `kubectl -n places-for-kissing port-forward svc/auth 8005:8080`. PostgreSQL наружу не открываем. Удаление релиза приложения не затрагивает базу; удаление релиза PostgreSQL или namespace может удалить том и данные.

### Еженедельная JSON-выгрузка

После установки приложений включи выгрузку повторным `helm upgrade` с `--reuse-values --set export.enabled=true` для нужного релиза (`catalog`, `sales`, `scheduling` или `auth`). На этом шаге не добавляй `--wait`: если класс хранения выделяет том при первом использовании, PVC останется `Pending` до первого задания. По умолчанию выгрузка идёт в воскресенье в 03:00 по Москве; настройки — `export.schedule`, `export.timeZone` и `export.storage`.

Выгрузка `auth` содержит логины, роли и хеши паролей. Храни её как секрет и ограничь доступ к PVC `auth-backups` и внешним копиям. JWT-ключи в JSON не входят: они хранятся отдельно. `app:restore` без `--replace` восстанавливает только в пустую таблицу пользователей.

Каждый CronJob запускает `app:export` в отдельном Pod и пишет JSON на свой PVC (`catalog-backups` или `sales-backups`). После успешной записи остаются четыре файла с самыми свежими датами (`export.retentionCount`). Если новая выгрузка не записалась, старые файлы не удаляются. На томе должно хватать места и на новую копию до очистки. Для ручного запуска, например: `kubectl -n places-for-kissing create job --from=cronjob/catalog-export catalog-export-manual`. Проверь статус Job и его логи. Восстановление — отдельная ручная команда `app:restore` с выбранным файлом. Удаление Helm-релиза может удалить и том выгрузок; перед удалением скопируй JSON за пределы кластера.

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

Каждое принятое решение занимает одну строку. Новые строки добавляются сверху.

| Дата | Решение |
|---|---|
| 20.12.2026 | В `scheduling` чтение (GET залов и сеансов) открыто, а изменения (создание зала, вывод зала из работы, создание сеанса) требуют токен `auth` с ролью `admin`. |
| 20.12.2026 | В `sales` вход переведён с временных заголовков `X-User-Id`/`X-User-Role` на токен `auth`: бронь, оплата и просмотр своих броней — роль `viewer`, продажа в кассе и поиск брони по коду — роль `cashier`. Список мест сеанса открыт. |
| 20.12.2026 | В `catalog` чтение (GET) открыто, изменения (создание, правка, смена статуса, удаление фильмов, жанров и людей) требуют токен `auth` с ролью `admin`. |
| 20.12.2026 | Вход реализует сервис `auth`: JWT на RS256, роли `admin`, `cashier`, `viewer`. Зритель регистрируется сам, админов и кассиров заводит админ, первый админ — командой `app:create-admin`. Access-токен без refresh. |
| 14.12.2026 | После публикации образов GitHub Actions проверяет развёртывание в одноразовом kind-кластере: устанавливает релизы, ждёт миграций, проверяет оба `/health` и удаляет кластер. |
| 13.12.2026 | Образы `catalog` и `sales` публикуются в GHCR с тегом по полному SHA коммита после успешных тестов на `develop`. На PR публикация не запускается. |
| 12.12.2026 | Helm-чарты `catalog` и `sales` хранятся рядом с кодом. PostgreSQL вынесен в `deploy/helm/postgresql` и устанавливается отдельным релизом для каждого приложения. |
| 11.12.2026 | CI/CD выполняется в GitHub Actions, без GitLab CI. Для слияния в `develop` обязательны один апрув и успешные проверки обоих сервисов. |
| 10.12.2026 | Локальный Compose хранится в `deploy/local/`. Один nginx проксирует запросы к обоим приложениям. |
| 09.12.2026 | У каждого микросервиса своя PostgreSQL и отдельный том данных. |
| 08.12.2026 | `catalog` и `sales` собираются в отдельные HTTP-образы на FrankenPHP с PHP 8.4. |
| 06.12.2026 | Фильм в `catalog`: возрастное ограничение, жанры, режиссёры и актёры. Жанры и люди ведутся справочниками, режиссёры и актёры — общий справочник людей |
| 06.12.2026 | Разделение сервисов: `catalog` — фильмы, `scheduling` — залы со схемой мест и сеансы |
| 06.12.2026 | Схема зала задаётся при создании и не изменяется, для новой схемы создаётся новый зал |
| 06.12.2026 | Фильмы и залы не удаляются: фильм снимается с проката, зал выводится из работы |
| 06.12.2026 | Договорённости по API: префикс `/api/v1/`, идентификаторы UUID, единый формат ошибок |
| 05.12.2026 | Стиль кода проверяется PHP-CS-Fixer: набор правил `@Symfony` без Yoda-условий и с пробелами при склейке строк |
| 05.12.2026 | Язык бэкенда: PHP 8.4 вместо PHP 8.3 |
| 05.12.2026 | Структура сервиса: слои `Domain`, `Application`, `Infrastructure`, зависимости направлены внутрь |
| 05.12.2026 | Структура репозитория: `docs/`, `contracts/`, `services/`, `packages/`, `frontend/`, `deploy/` |
| 30.11.2026 | Запуск PHP в контейнере: nginx и PHP-FPM |
| 30.11.2026 | Стек бэкенда: PHP 8.3, Symfony 7, Doctrine, PHPUnit. Инфраструктура: PostgreSQL, RabbitMQ. Фронтенд: React |
| 30.11.2026 | Keycloak не используется, альтернатива не выбрана |
| 30.11.2026 | Один репозиторий на весь проект, Gitflow |
