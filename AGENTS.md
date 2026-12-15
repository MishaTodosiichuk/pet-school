# Repositories Guidelines

## Мова та кодування (обов'язкові правила)
- Мова комунікації та документів: тільки українська. Якщо вихідний документ англійською — перекладати українською та зберігати переклад.
- Кодування всіх текстових файлів (Markdown, конфіги у текстовому форматі, документація): UTF-8 без BOM, переклад рядків LF (Unix). Виявлені файли з іншим кодуванням необхідно конвертувати в UTF-8.
- Розміщення службових документів агента: усі нові документи (крім `AGENTS.md`) зберігати у каталозі `/.claude`.
  Виняток: документи конкретної задачі (план, звіт) — у її каталозі `_REF/<задача>/`, якщо задача цього вимагає.

## Project Structure & Module Organization
- Laravel app code in `app/`; HTTP routes in `routes/` (`web.php`, `api.php`).
- Views and assets in `resources/` (Blade in `resources/views`, JS/CSS in `resources/js|css`).
- Public web root is `public/` (served by the web server).
- Database files in `database/` (`migrations/`, `seeders/`, `factories/`).
- Tests live in `tests/` (`Unit/`, `Feature/`).
- Build tooling: Vite (`vite.config.js`), `package.json`; PHP deps via `composer.json`.

## Build, Test, and Development Commands
- Install PHP deps: `composer install` (use PHP 8.3+).
- Install Node deps: `npm ci` (or `npm install` for local dev).
- Dev assets (Vite dev server): `npm run dev`.
- Prod assets: `npm run build`.
- Serve locally: `php artisan serve` (or `composer dev` for server + queue + logs + Vite).
- Run migrations/seeders: `php artisan migrate --seed`.
- Run tests: `php artisan test` (or `composer test`).
- Check code style: `vendor/bin/pint --test`.

## Coding Style & Naming Conventions
- PHP: PSR-12 via Laravel Pint. Format with `vendor/bin/pint` (fixers: PHP-CS-Fixer available).
- Indentation: 4 spaces (no tabs). Strict types/return types where possible.
- Naming: Classes StudlyCase, methods camelCase, config/env UPPER_SNAKE_CASE. DB tables snake_case plural.
- Blade: components in `resources/views/components`, names kebab-case.

## Testing Guidelines
- Framework: PHPUnit (config in `phpunit.xml`).
- Place unit tests in `tests/Unit`, feature/integration in `tests/Feature`.
- Test files end with `Test.php` (e.g., `UserServiceTest.php`).
- Run focused tests: `php artisan test --filter MethodOrClassName`.

## Commit & Pull Request Guidelines
- Commit message format, language (English changelog entry) and hooks are defined in `CLAUDE.md`,
  section «Коммиты и changelog». The `.githooks/commit-msg` hook enforces it.
- PRs must include: clear description, linked issues, test coverage for changes, steps to reproduce/verify, and screenshots for UI.
- Call out schema changes (migrations), env/config changes, and any breaking changes.

## Security & Configuration
- Never commit secrets; use `.env` and keep `.env.example` updated.
- Ensure `APP_KEY` is set (`php artisan key:generate`).
- Cache config/routes in production: `php artisan config:cache` and `php artisan route:cache`.

## Мова комунікації
- Усі обговорення, описи PR, коментарі в коді та документація ведуться лише українською мовою (кирилиця). Використовуйте чіткі формулювання та професійну лексику.
- Виняток: повідомлення комітів пишуться англійською, бо з них збирається changelog (див. `CLAUDE.md`).

## Правила для файлів агента
- Усі нові документи (крім файлів з ім'ям `AGENTS.md` і документів задачі в `_REF/<задача>/`) завжди створюйте всередині каталогу `/.claude`.
- Виняток: файли з ім'ям `AGENTS.md` створюються або оновлюються в директорії своєї області дії (корінь репозиторію або відповідний підкаталог), а не в `/.claude`.

## Frontend Guidelines

Для всіх завдань, пов'язаних з фронтендом (верстка, стилі), агент повинен керуватися правилами файлу:
**`/.claude/frontend-guidelines.md`**

Агент повинен повністю ознайомитися з документом і суворо дотримуватись зазначених у ньому вимог:
- правила за версткою та стилями (Tailwind, SCSS, Bootstrap 4 в адмінці),
- структурі файлів,
- код-стайлу,
- адаптивності та доступності.

Будь-які фронтенд-зміни мають відповідати цим правилам.

## Сервісний шар та DTO (обов'язкові правила проекту)

Ці правила мають пріоритет над будь-якими загальними порадами Laravel/Claude і відносяться до всіх нових і існуючих сутностей, включно з `User` (auth-контролери Breeze теж працюють через сервіс).

Структура каталогів:

```
app/Data/<Name>Data.php                          # DTO (spatie/laravel-data)
app/Repositories/<Name>Repository.php             # єдине місце роботи з Eloquent
app/Services/<Domain>/<Name>ServiceInterface.php  # контракт сервісу
app/Services/<Domain>/<Name>Service.php           # реалізація, extends BaseService
```

1. **Вся робота з моделями – лише через сервіси**

    - Контролери, джоби, листенери, команди тощо. **не повинні** безпосередньо викликати методи моделей (`Model::query()`, `$model->save()` тощо).
    - Для кожної доменної моделі має існувати відповідний сервіс. Генератора сервісів у проєкті немає: сервіс,
      його інтерфейс і репозиторій створюються вручну за зразком уже наявних у `app/Services` / `app/Repositories`.
    - Виняток: код всередині репозиторіїв, які є єдиним місцем прямої роботи з Eloquent.
    - Route-model binding дозволено: коли id приходить з фронту, контролер отримує модель через binding
      (`update(UpdateRequest $request, News $news)`) і передає її в сервіс як є
      (`$newsService->update($news, NewsData::from($request->validated()))`). Сам контролер методів моделі не викликає.

2. **Сервіси завжди повертають DTO, а не моделі**

   Якщо DTO ще немає – його потрібно згенерувати командою (клас `App\Data\NewsData`):
    ```bash
    php artisan make:data News
    ```

    - Публічні методи сервісів **зобов'язані** повертати:
        - один DTO-класс (`ExternalUserUuidDTO` и т.п.),
        - колекцію DTO,
        - примітиви (`bool`, `int`, `string`), `null` или `void`,
        - але **ніколи** Eloquent-моделі або колекції моделей.
    - Використовуємо `spatie/laravel-data` як основний інструмент для DTO:
        - вхідні дані по можливості також приймаємо як DTO (`ExternalUserUuidDTO` и т.п.);
        - перетворення моделей на DTO відбувається **всередині** сервісу чи репозиторія.
    - Мета: знизити споживання пам'яті, ізолювати шар зберігання даних та спростити серіалізацію/тестування.

3. **Мінімум кастомних методів: максимально використовуємо базовий API сервісів**

    - Спочатку пробуємо обійтися базовими методами `BaseService`/батьківського сервісу (`index`, `show`, `create`, `update`, `delete` и т.п.).
    - Не створюємо методи-синоніми, які просто прокидають базовий CRUD під іншим ім'ям:
        - Погано: `record()`, який усередині просто викликає `create()`.
        - Погано: `modify()`, який просто викликає `update()`.
    - Додаткові методи сервісу пишемо тільки тоді, коли в них є реальна доменна логіка:
        - кілька операцій над різними моделями,
        - транзакції,
        - складні перевірки/валідація на рівні домену,
        - інтеграція із зовнішніми сервісами.
    - Будь-який новий метод сервісу повинен відповідати на ясне бізнес-питання (наприклад, `calculateVATData()`), а не просто іншою назвою для CRUD-операції.

4. **Підключення сервісу лише через інтерфейс**

    - Для кожного сервісу має існувати інтерфейс, наприклад:
      ```php
      interface ExternalUserUuidServiceInterface
      {
          public function create(ExternalUserUuidDTO $data): BabyEventData;
          // ...
      }
      ```
    - Реалізація сервісу має імплементувати цей інтерфейс:
      ```php
      class ExternalUserUuidService extends BaseService implements ExternalUserUuidServiceInterface
      {
          // ...
      }
      ```
    - У всіх місцях використання (контролери, джоби тощо) впроваджуємо **інтерфейс**, а не конкретний клас:
      ```php
      public function __construct(
          public ExternalUserUuidServiceInterface $externalUserUuidService,
      ) { }
      ```
    - Це критично для:
        - тестованості (можна легко замінювати реалізацію моком),
        - гнучкості архітектури (зміна реалізації сервісу одному місці, без масових правок коду).

5. **Усі сервіси — singleton у контейнері Laravel**

    - Всі послуги реєструються в контейнері як `singleton`:
      ```php
      // App\Providers\AppServiceProvider
      use App\Services\ExternalUserUuidService;
      use App\Services\ExternalUserUuidServiceInterface;
 
      public function register(): void
      {
          $this->app->singleton(ExternalUserUuidServiceInterface::class, ExternalUserUuidService::class);
      }
      ```
    - Не можна створювати послуги через `new ServiceClass()`. Завжди використовуємо:
        - авто-впровадження через конструктор,
        - або `app(ExternalUserUuidServiceInterface::class)` за необхідності вручну отримати сервіс із контейнера.
    - Це гарантує:
        - єдиний екземпляр сервісу на запит,
        - передбачуване використання ресурсів,
        - коректну роботу, якщо сервіс зберігає стан на час обробки запиту (наприклад, кеш проміжних обчислень).

> Коротко: **моделі живуть лише у репозиторіях**, вся бізнес-логіка — у сервісах, назовні сервіси віддають лише DTO, сервіси завжди впроваджуються за інтерфейсом та реєструються як singleton.
