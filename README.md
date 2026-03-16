# DaData PHP Test Task

Рефакторинг исходного "нерабочего" кода в минимальное, но поддерживаемое PHP-приложение с:
- рабочим HTTP API;
- изолированным клиентом DaData;
- валидацией и нормальной обработкой ошибок;
- тестами (unit + integration);
- запуском в Docker на PHP 8.4.

## Требования

- Docker + Docker Compose
- (опционально) локальный PHP 8.4 и Composer для запуска без Docker

## Конфигурация

1. Скопируйте `.env.example` в `.env`:
   ```bash
   cp .env.example .env
   ```
2. Укажите реальный `DADATA_API_KEY` в `.env`.

Параметры:
- `APP_API_KEY` — внутренний ключ для авторизации входящих запросов (`Authorization: Bearer <key>`).
- `DADATA_API_KEY` — токен DaData API.
- `DADATA_API_BASE_URL` — базовый URL API.
- `DADATA_TIMEOUT` — timeout HTTP-запросов в секундах.
- `APP_DEBUG` — включает debug-логи (`true/false`).

## Запуск в Docker (рекомендуется)

Поднять сервис:
```bash
docker compose up --build app
```

API будет доступно на `http://localhost:8080`.

Остановить:
```bash
docker compose down
```

## Debugging

Для отладки выставьте в `.env`:
```env
APP_DEBUG=true
```

Логи выводятся в stderr контейнера и не ломают JSON API-ответ:
```bash
docker compose logs -f app
```

Пример debug-сообщений:
- входящий request (method/uri);
- разобранный payload;
- тип ошибки (validation/not-found/upstream/unhandled).

## Запуск тестов

В Docker:
```bash
docker compose run --rm test
```

Статический анализ (PHPStan, level 6):
```bash
docker compose run --rm test composer analyse
```

Локально (если установлен Composer):
```bash
composer install
composer test
composer analyse
```

## API

`GET /health` — публичный endpoint для health-check:
```json
{
  "data": { "status": "ok" },
  "error": null
}
```

Остальные endpoint'ы принимают `POST` и возвращают JSON формата:
```json
{
  "data": {},
  "error": null
}
```

Ограничения безопасности API:
- при заполненном `APP_API_KEY` обязателен заголовок `Authorization: Bearer <APP_API_KEY>`, иначе `401 Unauthorized`;
- для всех `POST` обязателен `Content-Type: application/json`, иначе `415 Content-Type must be application/json`;
- размер тела запроса ограничен 64KB.

При ошибке:
```json
{
  "data": null,
  "error": "Error message"
}
```

### 1) Поиск компании по ИНН

`POST /inn`

Пример:
```bash
curl -X POST http://localhost:8080/inn \
  -H "Authorization: Bearer <APP_API_KEY>" \
  -H "Content-Type: application/json" \
  -d '{"inn":"7707083893"}'
```

### 2) Поиск банка по БИК

`POST /bank`

Пример:
```bash
curl -X POST http://localhost:8080/bank \
  -H "Authorization: Bearer <APP_API_KEY>" \
  -H "Content-Type: application/json" \
  -d '{"bic":"044525225"}'
```

### 3) Поиск страны

`POST /country`

Пример:
```bash
curl -X POST http://localhost:8080/country \
  -H "Authorization: Bearer <APP_API_KEY>" \
  -H "Content-Type: application/json" \
  -d '{"query":"рос"}'
```

### 4) Поиск адреса

`POST /address`

Пример:
```bash
curl -X POST http://localhost:8080/address \
  -H "Authorization: Bearer <APP_API_KEY>" \
  -H "Content-Type: application/json" \
  -d '{"query":"Москва Тверская 1"}'
```

## Структура проекта

- `public/index.php` — точка входа, роутинг и HTTP-ответы.
- `src/DadataController.php` — thin-controller.
- `src/Service/DadataService.php` — валидация и сервисный слой.
- `src/Infrastructure/DadataClient.php` — работа с DaData API.
- `src/Infrastructure/CurlHttpClient.php` — HTTP транспорт.
- `tests/` — unit и integration тесты.