# Symfony: 2 формы (AJAX) + БД + тесты

## Важное про бизнес-логику

Форма обратной связи **не использует сессию** и не пытается угадать пользователя по “текущему вошедшему”.

- Автор сообщения определяется **только по введённому email**
- Если в БД есть зарегистрированный пользователь с таким email — в списке сообщений отображается **его имя**
- Если пользователя нет — отображается **введённый email**

Незарегистрированные пользователи тоже могут отправлять сообщения.

## Про Symfony Security

Пароль хешируется через `symfony/security-bundle`. Сущность `RegisteredUser` реализует `UserInterface` + `PasswordAuthenticatedUserInterface` (есть `getUserIdentifier()`, `getRoles()`, `eraseCredentials()` и поле `roles` в БД), чтобы её можно было использовать как Security-пользователя.

В этом проекте логин/аутентификация не реализованы (провайдер по умолчанию `users_in_memory`). Если понадобится реальный логин, нужно переключить provider на `entity` и настроить firewall.

## Общее

Одна страница `/forms` с двумя формами в две колонки:

- **Регистрация (левая колонка)**: имя, email, телефон, пароль, повтор пароля
  - Валидация: **JS + backend**
  - Отправка: **AJAX** (без перезагрузки)
  - После успешной отправки: новые данные (имя/email/телефон) добавляются в список под формой
- **Обратная связь (правая колонка)**: email, сообщение
  - Валидация: **JS + backend**
  - Отправка: **AJAX** (без перезагрузки)
  - После успешной отправки: сообщение добавляется в список под формой
  - В списке сообщений вместо email показывается **имя**, если:
    (раняя логика не актуальна - в текущей сессии есть зарегистрированный пользователь, или)
    - email сообщения найден среди зарегистрированных пользователей в БД

Данные хранятся в БД (SQLite).

## Требования

- PHP >= 8.4
- Composer

## Установка

```bash
composer install
```

## База данных

По умолчанию используется SQLite:

- dev: `var/app.db` (см. `DATABASE_URL` в `.env`)
- test: `var/app_test.db` (см. `.env.test`)

Миграции:

```bash
php bin/console doctrine:migrations:migrate -n
```

## Запуск проекта (dev)

Простой встроенный сервер PHP:

```bash
php -S 127.0.0.1:8000 -t public
```

Открыть страницу:

- `http://127.0.0.1:8000/forms`

## Эндпоинты

### `GET /forms`

Рендерит страницу с двумя формами и списками последних записей.

### `POST /api/register`

Поля:

- `name`
- `email`
- `phone`
- `password`
- `passwordRepeat`
- `_token` (CSRF)

Ответы:

- **200**: `{ ok: true, user: { id, name, email, phone } }`
- **422**: `{ ok: false, errors: { field: [messages...] } }`
- **419**: `{ ok: false, message: "CSRF token is invalid" }`

### `POST /api/feedback`

Поля:

- `email`
- `message`
- `_token` (CSRF)

Ответы:

- **200**: `{ ok: true, feedback: { id, author, message, createdAt } }`
- **422**: `{ ok: false, errors: { field: [messages...] } }`
- **419**: `{ ok: false, message: "CSRF token is invalid" }`

## Где что лежит

- **Страница/эндпоинты**: `src/Controller/FormsController.php`
- **Шаблон**: `templates/forms/index.html.twig`
- **JS (AJAX + client-side validation)**: `public/js/forms-page.js`
- **CSS**: `public/css/forms-page.css`
- **Сущности Doctrine**:
  - `src/Entity/RegisteredUser.php`
  - `src/Entity/FeedbackMessage.php`
- **DTO/валидация backend**:
  - `src/Dto/RegisterRequest.php`
  - `src/Dto/FeedbackRequest.php`
- **Тесты**:
  - Functional: `tests/Controller/FormsControllerTest.php`
  - Unit: `tests/Unit/*`

## Тесты

```bash
php bin/phpunit
```

### Что именно тестируется

- **Functional (интеграционные)**:
  - рендер страницы `/forms`
  - `POST /api/register`: CSRF, backend-валидация, уникальность email, сохранение в БД
  - `POST /api/feedback`: CSRF, backend-валидация, привязка к пользователю **по введённому email**
- **Unit (юнит)**:
  - `RegisteredUser`: `getUserIdentifier()`, `getRoles()`
  - DTO-валидация `RegisterRequest` / `FeedbackRequest` (атрибуты Symfony Validator)

### Примечание про БД в тестах

- Для тестов используется SQLite из `.env.test`: `var/app_test.db`
- Перед каждым тестом схема БД пересоздаётся через `SchemaTool` (см. `tests/DatabaseTestCase.php`)

