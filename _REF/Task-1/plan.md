# Task-1. Аудит відповідності проєкту правилам і план виправлень

Дата аудиту: 2026-12-15. Гілка: `feat/update-frontend-architecture`.

## 0. Що перевірялось і як

Правила, з якими звірявся код:

- `CLAUDE.md` (корінь);
- `AGENTS.md` (корінь);
- `.claude/frontend-guidelines.md`;
- `.agents/skills/mandatory-code-workflow/SKILL.md`.

Команди і фактичний результат:

| Перевірка | Команда | Результат |
|---|---|---|
| Тести | `php artisan test` | **1 failed**, 1 incomplete, 105 passed (315 assertions) |
| Код-стайл PHP | `vendor/bin/pint --test` | **fail**: порушення у ~90 файлах (`app/`, `config/`, `database/`, `routes/`, `tests/`) |
| `declare(strict_types=1)` | `grep -rL "declare(strict_types" app` | **0 з 87** файлів `app/` мають strict types |
| Збірка фронтенду | `npm run build` | ✓ збирається; `app-*.js` = **907 kB** (warning > 500 kB); 3× `DEPRECATION WARNING [import]` від Sass |
| Типи TS/Vue | `npx vue-tsc --noEmit -p tsconfig.json` | 1 помилка: `TS5101` (`baseUrl` deprecated у TS 6) |
| Баг видалення feedback | тимчасовий тест у scratchpad (не в репозиторії) | **підтверджено**: після `DELETE admin/feedback/{id}` запис не видалено (`deleted_at = null`) |

Не перевірялось: робота в браузері (адаптивність, a11y, контраст), продакшн-деплой, `.github/` workflows.

---

## 1. Суперечності в самих правилах (виправити першими)

Поки правила суперечать одне одному, перевіряти код «на відповідність» однозначно неможливо.
Тут потрібне рішення власника проєкту. Варіант за замовчуванням позначено **(рек.)**.

| # | Суперечність | Де | Пропозиція |
|---|---|---|---|
| 1.1 | `CLAUDE.md` посилається на `.codex/frontend-guidelines.md`, а файл лежить у `.claude/frontend-guidelines.md`; каталогу `.codex` немає | `CLAUDE.md` → «Фронтенд» | Виправити шлях на `.claude/frontend-guidelines.md` **(рек.)** |
| 1.2 | `CLAUDE.md`: «Follow project skills from `.claude/skills`», а скіл лежить у `.agents/skills/` | `CLAUDE.md` → «Always» | Виправити шлях на `.agents/skills` або перенести скіл у `.claude/skills` **(рек.: виправити шлях)** |
| 1.3 | Розділ «Фронтенд» у `CLAUDE.md` описує чужий стек: Blade/**PCSS**/**Alpine**, компоненти `x-front.images-gallery`, `x-ui.submit-button`, `x-front.modal`, `x-icon.*`. Жодного з них у проєкті немає. Насправді публічна частина — Vue 3 + Pinia + TS + SCSS + Element Plus, адмінка — Blade + AdminLTE (Bootstrap 4) + jQuery | `CLAUDE.md` | Переписати розділ під реальний стек (Vue/SCSS для фронту, Bootstrap/AdminLTE для адмінки) і прибрати неіснуючі компоненти **(рек.)** |
| 1.4 | `frontend-guidelines.md`: документи з фронтенду — у `/.codex`; `AGENTS.md`: усі нові документи — у `/.claude` | обидва файли | Єдине місце — `/.claude` **(рек.)** |
| 1.5 | Мова комітів: `CLAUDE.md` — англійська, формат `type(scope): summary (STAT-1234)` + bullets; `AGENTS.md` — «коміти й описи PR лише українською», ≤72 символи, `Refs #123` | обидва файли | Залишити один формат. Оскільки з комітів збирається changelog, **(рек.)** — формат `CLAUDE.md`, а з `AGENTS.md` прибрати розділ «Commit & Pull Request Guidelines» і слово «комміти» з «Мова комунікації». Уточнити, що робити з `(STAT-1234)`: у проєкті немає трекера з такими ключами → або `(#issue)` GitHub, або зробити ключ необов'язковим |
| 1.6 | `CLAUDE.md` посилається на неіснуючу інфраструктуру: `.githooks/commit-msg`, `.claude/settings.json` (хуки та вимкнена атрибуція), `phpstan-baseline.neon`. Немає ні phpstan, ні hooks, `core.hooksPath` і `commit.template` не налаштовані | `CLAUDE.md` | Або створити (див. розділ 7), або прибрати згадки. **(рек.)**: створити `.githooks/commit-msg` і `.claude/settings.json`; пункт про phpstan прибрати, доки phpstan не підключено |
| 1.7 | `CLAUDE.md` → «Ревью MR» скопійовано з іншого проєкту (lock-файли, phpstan baseline, «STAT-»). Частина пунктів (правило про scope моделі) корисна, частина нерелевантна | `CLAUDE.md` | Залишити правило про scope і шари; про phpstan — див. 1.6 |
| 1.8 | `AGENTS.md` описує неіснуючий тулінг: `webpack.mix.js`, `npm run watch`, `npm run prod`, `npm ci`/`phpunit` (замість `php artisan test`). Проєкт на **Vite** (`npm run dev` / `npm run build`) | `AGENTS.md` → «Project Structure», «Build, Test…» | Оновити команди під Vite і `php artisan test` / `composer test` |
| 1.9 | `AGENTS.md` вимагає генерувати сервіси через `sail artisan make:service` і DTO через `sail artisan make:laravel-data-dto` — **таких команд немає** (`php artisan list` показує лише `make:data` від spatie/laravel-data). `BaseService` теж не існує | `AGENTS.md` → «Сервісний шар» | Або написати ці генератори (stubs), або замінити в правилах на `php artisan make:data` + ручне створення сервісу за шаблоном. **(рек.)**: другий варіант, бо генератори — нова інфраструктура заради 7 сутностей |
| 1.10 | `frontend-guidelines.md` містить сміття після генерації: `[cite: 1, 2]`, `[cite: 2]` тощо | `.claude/frontend-guidelines.md` | Видалити маркери `[cite: …]` |
| 1.11 | `frontend-guidelines.md` → форми і сітки «на Bootstrap, якщо він підключений». На публічній частині Bootstrap не підключено (там власний SCSS + Element Plus), на auth-сторінках — Tailwind (Breeze) | `.claude/frontend-guidelines.md` | Явно розписати, що де: адмінка — Bootstrap 4/AdminLTE; публічна частина — SCSS + Element Plus; auth — див. 5.6 |
| 1.12 | Розташування нашого документа: `AGENTS.md` вимагає класти документи агента в `/.claude`, а задача — у `_REF/Task-1/plan.md` | — | Пріоритет має явна вимога задачі; цей файл лежить там, де просить задача. У правилах варто додати виняток для `_REF/` |

---

## 2. Баги (виправити незалежно від рефакторингу)

### 2.1 Видалення повідомлення зворотного зв'язку не працює — критично

`app/Http/Controllers/Admin/FeedbackController.php:44`

```php
public function destroy(Contact $contact)
```

Маршрут — `DELETE admin/feedback/{feedback}`. Ім'я параметра `$contact` не збігається з `{feedback}`, тож неявний
route-model binding не спрацьовує: Laravel підставляє порожній `new Contact()`, `delete()` на ньому нічого не робить,
а користувач бачить «Повідомлення успішно видалено!». Відтворено тестом.

**Виправлення:** `public function destroy(Feedback $feedback)` і `$this->crudFeedbackAction->destroy($feedback)`,
прибрати невикористаний `use App\Models\Contact`. Додати feature-тест `admin.feedback.destroy` → `assertSoftDeleted`.

### 2.2 Тест, що падає, звертається до неіснуючого маршруту

`tests/Feature/Admin/PublicApiControllerTest.php:62` — `route('get-news')`. У `routes/api.php` маршрут називається
`get.index.news`.

**Виправлення:** виправити назву в тесті (поведінку API не міняти).

### 2.3 Незавершені тести (`markTestIncomplete`)

`PublicApiControllerTest.php:181, 224, 269`: галереї повертають 404, тест капчі пропущено.

**Виправлення:** для галерей — створювати в тесті `PhotoGallery` з потрібним `key` (`main_slider` / `page_gallery`)
і `publish = true`, тоді 404 зникне. Для капчі — `Http::fake(['www.google.com/recaptcha/*' => Http::response(['success' => true, 'score' => 0.9])])`.
Жодного `markTestIncomplete` у підсумку.

### 2.4 Дрібні дефекти, які варто закрити разом з рефакторингом модуля

- `Admin/NewsController`: властивість називається `$crudMenuAction` (копіпаст з меню) — перейменувати.
- `Admin/PhotoGalleryController::store`, `Admin/NewsController::store`: змінна `$menu` — перейменувати.
- `API/PageController` не наслідує `App\Http\Controllers\Controller` — привести до спільного патерну.
- `BaseCrudContract` не збігається з реалізацією: `index(string $search)` проти `?string $search`, `getViewAfterAction(string $action)` проти `?string`.
- `PhotoGallery`: `use … softDeletes` (з малої літери), `scopeByKey` оголошено `static`.
- `Menu::children()` без return type, `parent()` з повним FQCN замість імпорту.
- `POST api/news/{news:slug}/views` інкрементує перегляди й неопублікованої новини.

---

## 3. Архітектура бекенду: сервісний шар, DTO, репозиторії

Найбільший пункт. `AGENTS.md` (розділ «Сервісний шар та DTO») і `CLAUDE.md` («Правило живе в сервісі, запити — в
репозиторії») вимагають такий ланцюжок:

```
Controller → ServiceInterface (singleton) → Service → Repository (єдине місце Eloquent) → Model
                         ↑ повертає DTO (spatie/laravel-data), не моделі
```

### 3.1 Поточний стан

| Вимога | Як зараз | Порушення |
|---|---|---|
| Робота з моделями лише через сервіси/репозиторії | `app/Actions/*` напряму роблять `Model::query()`, `create`, `update`, `delete`, `increment` | Немає ні сервісів, ні репозиторіїв |
| Сервіси повертають DTO | `BaseCrudAction` повертає `Model` і `LengthAwarePaginator` моделей; `Get*Action` повертають `JsonResource` / `JsonResponse` | spatie/laravel-data встановлено (`composer.json`), але не використовується ніде |
| Підключення за інтерфейсом | Контролери отримують конкретні класи (`CrudNewsAction`, `GetNewsAction`…) | Інтерфейсів сервісів немає (`BaseCrudContract` реалізує лише база, інжектиться не він) |
| Усі сервіси — singleton | `AppServiceProvider::register()` порожній | Жодних біндингів |
| HTTP поза доменом | `BaseCrudAction::getViewAfterAction()` повертає `RedirectResponse`; `StoreFeedbackAction` — `JsonResponse` з хардкод-текстом; `GetNewsAction::incrementViews` читає `request()->ip()` | Доменний шар знає про HTTP |
| Eloquent лише в репозиторіях | `ProcessesImagesTrait` (`Image::query()->create`), `HandlesDynamicBlocksTrait` (`$model->blocks()->delete()/create()`), `HasRelationFieldsTrait` (запити + `Schema::hasColumn` на кожен рендер форми), `Admin/PageController::edit` (`$page->load('blocks')`) | Запити розкидано по трейтах, менеджерах і контролерах |
| Scope моделі — лише простий фільтр | `scopePublished`, `scopeByKey` — прості `where` | ✓ відповідає |

`SidebarService` за змістом — view composer, а не доменний сервіс; правило «для кожної моделі — сервіс» на нього
не поширюється, але назва вводить в оману.

### 3.2 Цільова структура (без вигаданих сутностей понад те, що вимагають правила)

Доменні моделі: `Contact`, `Feedback`, `Image`, `Menu`, `News`, `Page` (+ `PageBlock` як агрегат сторінки),
`PhotoGallery`. `User` — під Breeze; **(рек.)** зафіксувати в `AGENTS.md` виняток для auth-контролерів Breeze,
інакше доведеться переписувати вендорний скафолдинг.

```
app/
  Data/                      # DTO на spatie/laravel-data (php artisan make:data)
    NewsData.php, MenuData.php, PageData.php, PageBlockData.php, PhotoGalleryData.php,
    ImageData.php, ContactData.php, FeedbackData.php
  Repositories/
    BaseRepository.php       # з BaseCrudAction: newQuery, paginate+search, create, update, delete
    NewsRepository.php …     # специфічні запити (published+filters, bySlug, byKey, дерево меню)
  Services/
    BaseService.php          # згадується в AGENTS.md: index/show/create/update/delete → DTO
    News/NewsServiceInterface.php
    News/NewsService.php …
```

Розташування (`app/Data`, `app/Repositories`, `app/Services/<Domain>/`) треба погодити — у правилах його не
зафіксовано. Що з поточного коду куди переходить:

| Зараз | Куди |
|---|---|
| `BaseCrudAction::index/store/update/destroy/search` | `BaseRepository` (запити) + `BaseService` (хуки `processData`/`afterStore`/`afterUpdate`, мапінг у DTO) |
| `BaseCrudAction::getViewAfterAction` + `CrudActions` | Не домен: в адмін-контролер (базовий метод або trait в `Http/Controllers/Admin`) |
| `Crud*Action::processData` (slug із title тощо) | Відповідний `*Service` (це бізнес-правило) |
| `ProcessesImagesTrait` | `ImageService` (`attachUploads(...)`) + `ImageRepository`; сервіси новин/галерей викликають його через інтерфейс |
| `HandlesDynamicBlocksTrait` | `PageService` (синхронізація блоків у транзакції) + `PageBlockRepository` |
| `Get*Action` (API) | Методи `*Service`, що повертають DTO; `JsonResource` лишається в контролері |
| `GetNewsAction::incrementViews` | `NewsService::registerView(int $newsId, string $ip)`; IP передає контролер |
| `StoreFeedbackAction` | `FeedbackService::create(FeedbackData)`; текст відповіді — у контролері |
| `GetMenuPageInfoAction` | `MenuService` (дані) + контролер (route/label) |
| `HasRelationFieldsTrait` (запити) | Опції select і картинки форми — через сервіси відповідних моделей; `Schema::hasColumn` замінити явною конфігурацією в менеджері |
| `Managers/*` | Лишаються як конфігурація UI адмінки, але без прямих запитів до БД |

### 3.3 Відкриті питання до архітектури (потрібне рішення)

1. **Route-model binding.** Контролери зараз отримують моделі (`edit(News $news)`), що формально суперечить
   «контролери не працюють з моделями». Варіанти: (а) приймати `int $id` і викликати `$service->show($id)`;
   (б) дозволити binding як виняток, але далі передавати в сервіс лише `id`. **(рек.)** — (а), так буде одноманітно.
2. **Пагінація з DTO.** Адмінські списки використовують `LengthAwarePaginator` у Blade
   (`admin/includes/pagination.blade.php`). spatie/laravel-data вміє `Data::collect($paginator)` → `PaginatedDataCollection`;
   перед реалізацією звірити API з актуальною документацією v4 (Context7).
3. **Форми адмінки** читають атрибути моделі (`$model?->title`, `old(...)`). Після переходу на DTO менеджери
   приймають `?XxxData`, а не `?Model`.

### 3.4 Як мігрувати (по модулю за MR, без «великого вибуху»)

Порядок — від простого до складного; кожен крок — окремий MR із зеленими тестами:

1. Інфраструктура: `BaseRepository`, `BaseService`, біндинги singleton в `AppServiceProvider` — разом із першим
   модулем, а не окремо «про запас».
2. `Feedback` (найпростіший, заодно закриває баг 2.1, якщо його не виправлено раніше).
3. `Contact`.
4. `Image` (потрібен для News/Gallery).
5. `Menu` (дерево, nestedset).
6. `News`.
7. `PhotoGallery`.
8. `Page` + `PageBlock` (файли, синхронізація блоків — найризиковіший).
9. Видалити порожні `app/Actions/*`, `app/Contracts/BaseCrudContract.php`, трейти, що переїхали.

Для кожного модуля: DTO → репозиторій → інтерфейс + сервіс → біндинг → контролери (admin + API) → менеджер →
тести. Перед стартом модуля — feature-тести на поточну поведінку (є для Menu/News/Gallery/трейтів; для
Contact/Feedback/Page їх треба дописати), щоб рефакторинг не змінив відповідей API і редиректів.

---

## 4. Код-стайл PHP

| # | Проблема | Виправлення |
|---|---|---|
| 4.1 | `pint --test` падає у ~90 файлах | Один **окремий** MR `style: apply pint` без функціональних змін (скіл забороняє змішувати форматування з логікою). Робити **до** рефакторингу з розділу 3, щоб диффи модулів були чистими |
| 4.2 | Жоден файл не має `declare(strict_types=1)` (AGENTS.md: «Strict types … where possible») | Додавати в кожен файл, який створюється або переписується в розділі 3. Масово в старі файли не вставляти: strict types змінюють поведінку (приведення типів), це не косметика |
| 4.3 | Немає `pint.json` — використовується пресет за замовчуванням | Зафіксувати пресет `laravel` у `pint.json`, щоб правило було явним |
| 4.4 | Невикористані імпорти (`StoreFeedbackController`, `API/NewsController`, `FeedbackController`, `CrudPageAction` …) | Закриваються пунктом 4.1 (`no_unused_imports`) |

---

## 5. Фронтенд

### 5.1 Глобальна шина подій замість стану

`resources/js/eventBus.ts` (mitt) використовується лише для `open-side-menu`
(`menu/components/FixedMainMenu.vue:38` → `SideMenuModal.vue:20`). Guidelines: модалки керуються станом компонента /
composable / Pinia, «без зайвих глобальних подій».

**Виправлення:** додати `isSideMenuOpen` + `openSideMenu()`/`closeSideMenu()` у наявний `menu/stores/menuStore.ts`,
використати в обох компонентах, видалити `eventBus.ts` і залежність `mitt`.

### 5.2 Sass `@import` замість `@use`

`vite.config.js` → `additionalData: '@import "@scss/variables";'`, при збірці 3× deprecation warning. Guidelines
вимагають `@use` / `@forward`.

**Виправлення:** `additionalData: '@use "@scss/variables" as *;'`, перевірити, що збірка проходить без warning і
змінні доступні в усіх `<style lang="scss">`.

### 5.3 Inline-стилі

Статичні `style="…"` (порушення правила):

- Vue: `app/components/MapSection.vue:40`, `menu/components/FixedMainMenu.vue:41`;
- Blade адмінки: `admin/includes/table.blade.php:21,38,68`, `form/form-show.blade.php:15`, `form/form.blade.php:51`,
  `form/fields/image.blade.php:17`, `form/fields/images.blade.php:28,36`, `form/fields/select.blade.php:15`,
  `buttons/form/all-buttons.blade.php:2`, `admin/layouts/default.blade.php:166-202` (у JS-шаблонах).

**Виправлення:** у Vue — scoped-класи у `<style lang="scss">` компонента. В адмінці — спершу утиліти Bootstrap 4
(`w-100`, `position-absolute`, `text-truncate` …; **увага:** `gap-*` у Bootstrap 4 немає), решту — в один
адмінський CSS-файл у `public/` поруч з AdminLTE.

Динамічні `:style` (`menu/components/Card.vue` — відступ за рівнем вкладеності, `SocialNetworks.vue` — розміри й
кольори з props, `Organization.vue`) — технічно обґрунтований виняток; **не чіпати**. `style="display:none"` у
Breeze-компонентах зникне разом із 5.5.

### 5.4 Великий inline SVG

`app/components/SocialNetworks.vue:66-99` — 34 рядки SVG у шаблоні (guidelines: виносити в компоненти-іконки).

**Виправлення:** окремий компонент іконки в `modules/app/components/` (кольори через props).

### 5.5 Alpine і мертві Breeze-компоненти

`resources/js/app.js` імпортує й запускає Alpine у Vue SPA. Alpine (`x-data`) використовують лише
`components/dropdown.blade.php` і `components/modal.blade.php`, а їх ніде не підключено. Не використовуються
також `danger-button`, `dropdown-link`, `nav-link`, `responsive-nav-link`, `secondary-button`.

**Виправлення:** прибрати Alpine з `app.js` і `package.json`, видалити 7 невикористаних Blade-компонентів
(перевірити `grep` ще раз перед видаленням).

### 5.6 Auth-сторінки тягнуть увесь SPA

`layouts/guest.blade.php` підключає `resources/js/app.js` (Vue + Element Plus + router, 907 kB), але `#app`
є лише в `welcome.blade.php` → на login/register Vue монтується в нікуди. Це також єдине місце, де працює Tailwind
(Breeze), тоді як правила кажуть «Bootstrap».

**Виправлення (потрібне рішення):**
- мінімум **(рек.)**: у `guest.blade.php` лишити тільки `resources/css/app.css`, без `app.js`;
- далі: або залишити Tailwind лише для auth і прописати це як виняток у guidelines, або перевести auth на
  AdminLTE/Bootstrap (як решту адмінки) і прибрати Tailwind, `@tailwindcss/forms`, `tailwind.config.js`.
  У `package.json` також є невикористаний `@tailwindcss/vite` v4 при Tailwind v3 — прибрати в будь-якому разі.

### 5.7 Розмір бандла

`app-*.js` = 907 kB: глобально підключено весь Element Plus (`app.use(ElementPlus)` + повний CSS).

**Виправлення (perf, не порушення правил):** імпортувати лише використані компоненти Element Plus у місцях
використання. Нових бібліотек (unplugin-*) без погодження не додавати — guidelines це забороняють.

### 5.8 TypeScript-конфіг

`tsconfig.json`: `baseUrl` deprecated у TS 6 (TS5101), немає `strict`, немає скрипта перевірки типів.

**Виправлення:** прибрати `baseUrl` (`paths` працюють і без нього в TS ≥ 4.1 — звірити з документацією TS 6),
додати `"strict": true` і скрипт `"typecheck": "vue-tsc --noEmit"` (`vue-tsc` — у devDependencies; зараз його
немає). Помилки після `strict` виправляти окремим MR.

### 5.9 Структура модулів

`useScheduleStore` лежить у `modules/menu/stores/scheduleStore.ts`, а використовується в
`modules/app/components/Schedule.vue`. Guidelines: «не змішувати відповідальності модулів».

**Виправлення:** перенести стор і тип `menu/types/schedule.ts` в `modules/app/` (разом з `useManageTime`, якщо його
використовує лише розклад), оновити `index.ts`.

### 5.10 Адмінка

- `admin/pages/index.blade.php` — демо-дашборд AdminLTE з вигаданими цифрами («150 New Orders», «53% Bounce Rate»).
  Це placeholder, що прямо заборонено. **Виправлення:** прибрати демо-плитки або показати реальні лічильники
  (новини, повідомлення, галереї) через сервіси з розділу 3.
- `admin/layouts/default.blade.php:134-230` — ~95 рядків inline jQuery з HTML-шаблонами в рядках. jQuery тут —
  частина AdminLTE, правило «не підключати нові бібліотеки» не порушено. **(рек.)**: винести скрипт в окремий файл
  у `public/` поруч з AdminLTE, стилі — у класи (5.3). Переписувати на Vue не потрібно.

### 5.11 Хардкод текстів інтерфейсу

Guidelines: «не хардкодити там, де очікуються переклади». Системи перекладів у проєкті немає, сайт одномовний →
**(рек.)** вважати неприйнятним до запуску i18n і явно записати це в guidelines.

---

## 6. Тести

| # | Проблема | Виправлення |
|---|---|---|
| 6.1 | Падає `PublicApiControllerTest` | див. 2.2 |
| 6.2 | 3× `markTestIncomplete` | див. 2.3 |
| 6.3 | `tests/Unit/` порожня; сервісів немає → немає unit-тестів | Під час розділу 3: unit-тести сервісів з моками репозиторіїв (саме для цього правила вимагають інтерфейси) |
| 6.4 | Немає feature-тестів на admin `Contact`, `Feedback`, `Page` (store/update/destroy) | Дописати перед рефакторингом відповідних модулів (див. 3.4) |
| 6.5 | Pint: `php_unit_method_casing` у тестах | Закривається 4.1 |
| 6.6 | `phpunit.xml:26` задає `DB_DATABASE=testing`, а `.env.testing` — `:memory:`. Тому `vendor/bin/phpunit` (команда з `AGENTS.md`) створює в корені SQLite-файл `testing`, а `php artisan test` — ні | Виставити в `phpunit.xml` `DB_DATABASE=:memory:` (і `DB_CONNECTION=sqlite`), щоб обидва запуски поводились однаково |

---

## 7. Git, коміти, інфраструктура правил

| # | Проблема | Виправлення |
|---|---|---|
| 7.1 | Історія комітів не відповідає жодному з форматів (`fix`, `update packages`, `Updated file request validation`) | Нова історія — за єдиним форматом після рішення 1.5. Стару історію не переписувати |
| 7.2 | Немає `.githooks/commit-msg`, `core.hooksPath` не налаштовано | Створити хук: перевірка `type(scope): …` ≤ 120 символів, порожній другий рядок, тіло з `- `, відхилення `Co-Authored-By: Claude` / «Generated with Claude Code». У README — інструкція `git config core.hooksPath .githooks` |
| 7.3 | Немає `.claude/settings.json` (атрибуція, хуки Claude) | Створити з вимкненою атрибуцією комітів/PR (`includeCoAuthoredBy: false` або актуальний ключ — звірити з документацією Claude Code) |
| 7.4 | `commit.template` не налаштовано | Інструкція в README/`CLAUDE.md` (вже є, але не виконана) |
| 7.5 | `.env.testing` у git | Містить лише тестовий `APP_KEY` і sqlite `:memory:`, тому ризик низький; залишити, але переконатися, що туди не потраплять реальні ключі (recaptcha тощо) |

---

## 8. Порядок виконання

Кожен пункт — окремий MR. Нічого не змішувати.

| Етап | Зміст | Розділи | Ризик |
|---|---|---|---|
| 1 | Привести правила до ладу (після рішень щодо суперечностей) | 1 | низький, лише документи |
| 2 | Баг видалення feedback + тест | 2.1 | низький |
| 3 | Полагодити тести (назва маршруту, incomplete → фабрики/`Http::fake`) | 2.2, 2.3 | низький |
| 4 | `pint.json` + `pint` по всьому проєкту, лише форматування | 4.1, 4.3 | низький (механічно), великий дифф |
| 5 | Інфраструктура комітів: `.githooks`, `.claude/settings.json` | 7.2–7.4 | низький |
| 6 | Фронтенд, «дешеві» пункти: eventBus → store, `@use`, Alpine і мертві компоненти, guest layout без `app.js`, перенесення schedule-стора | 5.1, 5.2, 5.5, 5.6 (мін.), 5.9 | низький-середній, ручна перевірка в браузері |
| 7 | Inline-стилі, SVG-іконка, демо-дашборд, винесення адмінського JS | 5.3, 5.4, 5.10 | середній (вигляд адмінки) |
| 8 | Дописати feature-тести на Contact/Feedback/Page | 6.4 | низький |
| 9 | Сервісний шар — по модулю за MR у порядку з 3.4 | 3, 4.2, 6.3, 2.4 | **високий**, найбільший обсяг |
| 10 | TS `strict` + `typecheck`, оптимізація Element Plus | 5.7, 5.8 | середній |

**Уточнення після рішень (2026-12-15):**

- Етап 5 (git-хуки) об'єднано з етапом 1: Claude-хуки в `.claude/settings.json` без `.githooks/commit_changelog.mjs`
  не працюють.
- Етап 4 (Pint) виконується **одразу після етапу 1**, до багів: Stop-хук `stop_quality_gate.mjs` при будь-якій
  правці PHP запускає `pint --test` по всьому проєкту, і без форматування кожна PHP-правка блокується.
- Підсумковий порядок: 1+5 → 4 → 2 → 3 → 6 → 7 → 8 → 9 → 10. Кожен етап — окремий коміт розробника в IDE; після
  кожного етапу Claude зупиняється.
- До етапу 6 додається: `tailwind.config.js` → `content` += `./resources/js/**/*.vue` (рішення 6 з розділу 9).

Статус: етап 1+5 — виконано; етап 4 (Pint) — виконано, разом із ним правила й хуки перекладено з російської на
українську; етап 3 (тести) — виконано разом із 6.6: `php artisan test` і `vendor/bin/phpunit` — 108 passed,
0 failed/incomplete/skipped. Під час етапу знайдено, що тест головної галереї проходив фіктивно (404 → запасний URL →
SPA catch-all `/{any}` з кодом 200), а п'ять `Render*PagesTest` без `RefreshDatabase` залежали від стану файлу `testing`.
Етап 2 (баг видалення feedback) — виконано: `destroy(Feedback $feedback)`, тест `FeedbackControllerTest`; 110 passed.
Етап 6 (дешеві правки фронтенду) — код виконано (5.1, 5.2, 5.5, 5.6 мінімум, 5.9, Tailwind для `.vue`); збірка, типи, тести
зелені; браузер (Chrome, desktop 1512px): бічне меню відкривається/закривається (фон і «×»), прокрутка
блокується й розблоковується, розклад рендериться з коректною активною перервою, `/login` без SPA, консоль без помилок.
Мобільна ширина не перевірена (вікно не змінило розмір). Знахідки етапу:
- Element Plus імпортує `@vue/shared`, не оголошуючи його; імпорт задовольняла застаріла `@vue/shared` 3.1.5, яку приносив
  Alpine. Після видалення Alpine виконано `npm dedupe`: `@vue/shared` 3.5.40 піднято на верхній рівень (разом із ним
  оновились у межах semver транзитивні пакети збірки: `@babel/*`, `picomatch`, `readdirp`, `confbox`, `exsolve`, `pkg-types`).
- Нові утиліти Tailwind від сканування `.vue` (`collapse`, `outline`, `blur` …) з'являються лише з `<style>`/JS; як класи
  в шаблонах не використовуються — візуальних змін не очікується.
- `infoPage/components/PageBlockSingle.vue:128` — вкладений `:deep { … }` дає 14 попереджень Vue компілятора
  (`:deep` як комбінатор застарів). Існувало й до етапу; виправити на `:deep(…)` разом з етапом 7.

Етап 7 (inline-стилі, SVG, демо адмінки, inline JS) — виконано (5.3, 5.4, 5.10, `:deep`):
- Адмінка: inline-стилі Blade-партіалів замінено класами Bootstrap 4 (`w-100`, `h-auto`, `text-truncate`) і класами
  нового `public/css/admin.css`; ширини колонок таблиці (`style="width: …"` з PHP-змінних) лишились — значення динамічні.
- У вендорний `public/dist/css/adminlte.min.css` колись дописали власні правила (`logout-*`, `custom-card-header`, колір
  `custom-switch`); вендорний файл повернуто до оригіналу AdminLTE 3.1.0, правила перенесено в `public/css/admin.css`.
- Inline-скрипт layout (Summernote, прев'ю файлів) винесено в `public/js/admin.js`; функцію `syncInputAndPreview`, обробник
  `.remove-file` і `fileStorage` видалено — `fileStorage` ніде не заповнювався, тому цей код ніколи не спрацьовував.
- Демо AdminLTE прибрано: дропдауни «повідомлень/сповіщень» у шапці, плитки з вигаданими цифрами на головній; головна
  показує плитки-посилання на розділи з того ж `SidebarService`, що й сайдбар. Реальні лічильники — на етапі 9 через сервіси.
- Vue: inline-стилі `MapSection`/`FixedMainMenu` → Tailwind; SVG «НЗ» винесено з `SocialNetworks` у `NzUaIcon.vue`;
  динамічні `:style` із пропсів (розмір іконок, відступ за рівнем меню, розміри логотипу) лишились — значення з даних.
- `PageBlockSingle.vue`: `:deep { … }` → `:deep(span)`, `:deep(p)` …; скомпільовані селектори ті самі
  (`.description[data-v-…] p`), попереджень Vue компілятора більше немає.
- Перевірено: `php artisan test` 111 passed, Pint pass, `npm run build` без попереджень `:deep`; Chrome (desktop):
  головна адмінки, список і форма новини (Summernote, прев'ю нового файлу додається й видаляється), select2 у меню,
  кнопка динамічних блоків сторінки, карта контактів (450px, радіус 12px), іконки «НЗ», sticky-меню; консоль без помилок
  коду (лише `RefererNotAllowedMapError` Google Maps — обмеження API-ключа для `localhost`). Мобільна ширина не перевірена.

Етап 8 (feature-тести Contact/Feedback/Page) — виконано: `ContactControllerTest` (6), `PageControllerTest` (7),
`FeedbackControllerTest` + список, пошук, перегляд (3); `php artisan test` — 127 passed, Pint pass. Знахідка етапу:
- `Contact/UpdateRequest` — правило `'unique:contacts,code_edrpou'.$contactId` склеювалось у колонку `code_edrpou1`
  (без коми): у SQLite перевірка мовчки завжди проходила й чужий код падав 500 на unique-індексі, у MySQL — SQL-помилка
  на кожному збереженні. Замінено на `Rule::unique('contacts', 'code_edrpou')->ignore($contactId)`, як у News/Menu;
  тест `test_contact_cannot_take_edrpou_code_of_another_contact` падав до виправлення.

Етап 9 (сервісний шар) — по модулю за коміт. Модуль 1/8 **Feedback** — виконано разом з інфраструктурою:
- `App\Repositories\BaseRepository` (з `BaseCrudAction`: `paginate` з пошуком/`defaultOrder`, `create`, `update`, `delete`;
  модель і колонки пошуку — абстрактні `modelClass()`/`searchableColumns()`), `FeedbackRepository`.
- `App\Services\BaseService` (`index` → `LengthAwarePaginator` з DTO через `Data::collect`, `show`, `create`, `update`,
  `delete`; клас DTO — `dataClass()`), `Services\Feedback\FeedbackServiceInterface` + `FeedbackService`, singleton
  в `AppServiceProvider::register()`. Хуки `processData`/`afterStore`/`afterUpdate` додамо в `BaseService`, коли їх
  вимагатиме модуль (News/Page), — не «про запас».
- `App\Data\FeedbackData` (`php artisan make:data Feedback`): `id` — `int|Optional`, тому при створенні не потрапляє в
  `toArray()` і не затирає ключ/мітки часу.
- Інтерфейс повертає `Data` з `@return FeedbackData`: успадкований від `BaseService` метод повертає `Data`, а PHP не
  дозволяє інтерфейсу вимагати вужчий тип, ніж у реалізації; параметри інтерфейсу — конкретні (`FeedbackData`, `Feedback`).
- Перехідне: менеджери приймають `Model|Data|null` (решта модулів ще передає моделі); адмінська таблиця й кнопки дій
  читають рядок через `data_get()` — працює і з моделлю, і з DTO. Після переходу всіх модулів `Model` з менеджерів прибрати.
- Видалено `Actions/Feedback/CrudFeedbackAction`, `StoreFeedbackAction`; текст відповіді API — у контролері.
- Перевірено: 129 passed, Pint pass; Chrome — список/перегляд повідомлень, таблиця меню (`_` для дочірніх, publish-URL).

Позаплановий етап UUID: на публічну частину не віддаємо автоінкрементні id.
Рішення: адмінка лишається на звичайних id (доступ лише у власника); нова міграція замість правки create-міграцій;
окремим етапом зараз; старі завантаження переносимо.
- Міграція `2026_12_15_100000_add_uuid_to_public_models`: `uuid` (UUIDv7, `char(36)`, unique, not null) для `news`,
  `photo_galleries`, `page_blocks` — лише моделі, чий ідентифікатор виходить на сайт; заповнення наявних рядків;
  перенесення файлів `uploads/<таблиця>/<id>/` → `uploads/<таблиця>/<uuid>/` з оновленням `images.url`; `down()` повертає
  файли й URL назад. Меню, контакти, повідомлення, сторінки на сайт свій id не віддають — колонку не додаємо.
- Моделі `News`, `PhotoGallery`, `PageBlock`: `HasUuids` з `uniqueIds() = ['uuid']` — `id` лишається цілим ключем,
  route binding адмінки не змінюється. Заодно `softDeletes` → `SoftDeletes` у `PhotoGallery` (2.4).
- `ProcessesImagesTrait` кладе нові файли в теку за `uuid`; API блоків сторінки віддає `uuid` замість `id`, Vue
  (`PageBlockType`, `page-info/show.vue`) — ключ і акордеон за `uuid`.
- Перевірено: 133 passed (тест міграції up/down на SQLite), Pint, збірка; MySQL (Sail): migrate → rollback → migrate,
  колонка `char(36) NOT NULL UNI`; жоден публічний API-ендпоінт не віддає ключ `id`.
- UUIDv7 містить мітку часу створення (мс) — для новин/галерей це не секрет (дата публікації і так показується).

Етап 9, модуль 2/8 **Contact** — виконано:
- `ContactData` (`make:data`), `ContactRepository` (+ `first()`), `ContactServiceInterface`/`ContactService` (singleton);
  доменний метод `getInstitutionContact()` — контактна картка закладу для API; `ContactResource` і JSON без змін.
- Редирект після збереження винесено з `BaseCrudAction::getViewAfterAction` у трейт
  `Http/Controllers/Admin/Concerns/RedirectsAfterSave`; контролери інших модулів переходять на нього разом зі своїм модулем.
- Баг: форма контактів показувала «Зберегти та створити новий», а маршруту `admin.contact.create` немає — після
  збереження 500 (`RouteNotFoundException`), хоча дані вже записано. `getFormActions()` додає кнопку лише за наявності
  маршруту `create`, трейт редиректу без нього веде до списку. Тести падали до виправлення.
- Хлібні крихти редагування читають назву через `data_get()` (у DTO немає `title`, модель мовчки давала `null`).
- Видалено `CrudContactAction`, `GetContactAction` і невикористовуваний `Contact/StoreRequest` (маршруту store немає).
- Знахідки, не виправлені (поза модулем або потребують рішення): хлібна крихта редагування контактів порожня (у контакту
  немає `title`); `GET api/get-contact-info` без жодного запису контактів дає 500 — у закладу запис завжди є (сид).
- Перевірено: 137 passed, Pint; Chrome — список/форма контактів (кнопки save і save-and-close, поля), у новин
  save-and-new лишився, API контактів — ті самі 7 полів.

Етап 9, модуль 3/8 **Image** — виконано: `ImageData`, `ImageRepository` (`random`, `syncToOwner`),
`ImageServiceInterface`/`ImageService` (singleton) з `getRandomImages()` і `syncImages(News|PhotoGallery, …)`.
`CrudNewsAction`/`CrudPhotoGalleryAction` отримують сервіс через інтерфейс (до переїзду своїх модулів).
Видалено `ProcessesImagesTrait` (разом із невикористовуваним параметром власної теки й гілкою «images як колекція») і
`GetImageAction`; `ProcessesImagesTraitTest` → `ImageServiceTest`. Запити поля картинок форми (`HasRelationFieldsTrait`)
переїдуть із News/PhotoGallery. Перевірено: 139 passed, Pint, `api/random-images` — 10 зображень, ті самі поля.

Етап 9, модуль 4/8 **Menu** — виконано:
- `MenuData` (необов'язкові поля — `Optional`: відсутні в запиті не змінюють БД; `children` — лише коли завантажені),
  `OptionData` (опції select форм), `MenuRepository`, `PageRepository` (для опцій сторінок і перевірки прив'язаної
  сторінки; `PageService` з'явиться з модулем Page), `MenuServiceInterface`/`MenuService` (singleton).
- `BaseService`: хук `attributes()` (Menu: порожній slug → slug із назви) і `setPublished()` (піде й у News/Gallery);
  `BaseRepository`: `find()`, `all()`.
- Форма меню будує select «Батьківський елемент»/«Сторінка» через сервіс (`getParentOptions`, `getPageOptions`) замість
  `HasRelationFieldsTrait` (трейт лишається для картинок News/Gallery); посилання «Перейти на інформаційну сторінку» —
  `findLinkedPageId()` + маршрут у контролері (замість `GetMenuPageInfoAction`).
- API меню: `getPublishedTree()`; `MenuResource` читає DTO; відповідь `/api/menu` на локальних даних ідентична старій.
  Тест `test_get_menu_returns_success_and_correct_structure` перевіряв лише статус — тепер точну структуру.
- Видалено `CrudMenuAction`, `GetMenuAction`, `GetMenuPageInfoAction`.
- Перевірено: 144 passed, Pint; Chrome — таблиця меню (`_` для дочірніх), форма редагування (вибрані батько/сторінка,
  без самого пункту в списку батьків, посилання на сторінку, хлібні крихти), форма створення (publish вимкнено).

Етап 9, модуль 5/8 **News** — виконано:
- `NewsData` (`images` — колекція `ImageData`, лише коли завантажені), `NewsRepository` (опубліковані зі
  зображеннями й періодом, за слагом, лічильник переглядів), `NewsServiceInterface`/`NewsService` (singleton);
  створення/оновлення разом із прив'язкою зображень через `ImageServiceInterface::syncImages()`.
- Правило «порожній slug → slug із назви» винесено в трейт `App\Services\Concerns\GeneratesSlugFromTitle`
  (Menu і News, без дублювання).
- Форма новини: поле галереї будує `BaseIntegrateManager::imagesField()` з DTO замість запиту з
  `HasRelationFieldsTrait` (піде й у PhotoGallery); поля читаються через `data_get`, на створенні publish вимкнено.
- Пункт 2.4 закрито частково: перегляд неопублікованої новини більше не збільшує лічильник (404);
  ім'я `$crudMenuAction` у `NewsController` зникло разом з action. Таймаут кешу переглядів був 1440 с (24 хв)
  замість доби — за рішенням власника виправлено окремим комітом: `now()->addHours(24)`.
- API `/api/news` (сторінки, фільтр дат) і `/api/news-show-single/{slug}` на локальних даних побайтно ті самі.
- Видалено `CrudNewsAction`, `GetNewsAction`.
- Перевірено: 149 passed, Pint; Chrome — список, форма редагування (поля, 4 зображення = БД, хлібні крихти,
  кнопки), форма створення (publish вимкнено, поле завантаження).

Етап 9, модуль 6/8 **PhotoGallery** — виконано:
- `PhotoGalleryData` (`images` — колекція `ImageData` у порядку `sort_order`, лише коли завантажені),
  `PhotoGalleryRepository` (опублікована за ключем), `PhotoGalleryServiceInterface`/`PhotoGalleryService`
  (singleton); створення/оновлення разом із зображеннями через `ImageServiceInterface::syncImages()`.
- Ключі публічних галерей (`main_slider`, `page_gallery`) — константи інтерфейсу сервісу замість рядків у контролері.
- Форма галереї: поле зображень — `BaseIntegrateManager::imagesField()`; поля через `data_get`, на створенні
  publish вимкнено. `HasRelationFieldsTrait` більше не використовується менеджерами (прибрати в чистці).
- API `/api/main-gallery`, `/api/page-gallery` на локальних даних побайтно ті самі.
- Видалено `CrudPhotoGalleryAction`, `GetGalleryAction`.
- Перевірено: 153 passed, Pint; Chrome — список, обидві форми редагування (зображення в порядку БД, хлібні
  крихти), форма створення.

Етап 9, модуль 7/8 **Page + PageBlock** — виконано:
- `PageData`, `PageBlockData`, `PageServiceInterface`/`PageService` (singleton). Синхронізацію блоків
  (`HandlesDynamicBlocksTrait`) перенесено в `PageService` без зміни поведінки (файли прибраних/замінених блоків
  видаляються з диска); запити до блоків — у `PageRepository`. Трейт видалено, його тест перенесено
  в `PageServiceTest` (ті самі 4 сценарії через сервіс).
- Публічний ендпоінт `page-info-by-slug`: `PageService::getInfoByMenuSlug()` +
  `MenuRepository::findBySlugWithPublishedPageBlocksOrFail()`; `MenuData` отримав `created_at` і `page`
  (лише коли завантажені). API `PageController` тепер успадковує `Controller` (пункт 2.4).
- Форма: `form.blade.php` бере динамічні блоки з DTO (`data_get($model, 'blocks')`) замість запиту з шаблону.
- API на локальних даних: усі 90 слагів меню побайтно ті самі; неіснуючий slug — той самий 404.
- Видалено `CrudPageAction`, `GetPageInfoBySlugAction`, `HandlesDynamicBlocksTrait`.
- `published` кожного блоку в API бралося з дати створення пункту меню — за рішенням власника виправлено
  окремим комітом: тепер дата створення блоку (`PageBlockData::$created_at`).
- Перевірено: 158 passed, Pint; Chrome — список, форма редагування (2 блоки = БД: назви, текст, файли,
  publish, порядок), форма створення (1 порожній блок), посилання з меню на сторінку.

Етап 9, крок 8/8 **чистка** — виконано:
- Видалено `BaseCrudAction`, `BaseCrudContract` (разом із розбіжністю сигнатур з 2.4), `HasRelationFieldsTrait` і його
  тест (6 тестів; поведінку селектів і поля зображень покривають тести модулів Menu/News/PhotoGallery).
  Тек `app/Actions`, `app/Traits` більше немає.
- `CrudActions` перенесено в `App\Http\Controllers\Admin\Concerns` поруч із `RedirectsAfterSave`.
- Менеджери приймають лише DTO (`?Data`), значення читають через `data_get`; `getModelClass()` і імпорти моделей
  з менеджерів прибрано (його використовували лише Feedback/Contacts для порожньої моделі на формі створення).
- 2.4: `Menu::children(): HasMany`; `PhotoGallery::scopeByKey` — не `static`. Решта пунктів 2.4 закрита в модулях
  (`$crudMenuAction`/`$menu` зникли разом з actions, API `PageController` успадковує `Controller`, перегляди
  неопублікованої новини — 404); `softDeletes` у `PhotoGallery` уже був виправлений (`SoftDeletes`).
- Перевірено: 152 passed (158 − 6 тестів видаленого трейту), Pint, `route:list`; Chrome — усі екрани адмінки
  (списки, створення, редагування меню/новин/галерей/сторінок, контакт, перегляд повідомлення) 200, кнопки форм ті самі.
- Порожні невідстежувані теки `app/Contracts/Admin/CRUD`, `app/Enums`, `app/Proxy` не чіпав (не в git).

Етап 10 (5.7, 5.8) — виконано (після `npm install` dev-сервер Vite треба перезапустити: його кеш залежностей застаріває, нові імпорти → 504):
- `tsconfig.json`: прибрано `baseUrl` (TS5101), шляхи `paths` з префіксом `./` (за release notes TS 6.0),
  `strict: true`, `skipLibCheck: true` (інакше ~130 помилок із `.d.ts` бібліотек: `google` у vue3-google-map,
  `GlobalComponents` в Element Plus). `vue-tsc` ^3.4.1 у devDependencies, скрипт `npm run typecheck`.
- `npm run typecheck` після `strict` дав 15 помилок у нашому коді — виправлено в цьому ж етапі (хук завершення
  вимагає зеленого typecheck), тепер 0:
  - `useRecaptcha.ts`: `useNotify` без виклику → `useNotify()` (раніше збій капчі давав TypeError замість сповіщення);
  - `MapSection.vue`: прибрано дубль оголошень `Window.grecaptcha`/`recaptchaSiteKey` (джерело — `useRecaptcha.ts`),
    капча вантажиться лише за наявного ключа (раніше — скрипт з `render=undefined`);
  - `formBlocks/Textarea.vue`: `error` → `errors` (клас `has-error` на полі повідомлення ніколи не вмикався),
    за замовчуванням `errors: ''` як у `FormGroup.vue`;
  - `formDataType` отримав `captcha` (форма його вже надсилала);
  - `contact/stores/index.ts`, `infoPage/stores/index.ts` реекспортували неіснуючий `newsStore` → свої сторі;
    `infoPage/composables/index.ts` реекспортував неіснуючі файли й ніде не імпортувався — видалено;
    `menu/types/menu.ts` імпортував неіснуючий `infoPage/types/pageInfo` → `infoPage/types`.
- Element Plus: прибрано `app.use(ElementPlus)` і повний CSS; `ElNotification`, `ElPagination`, `ElDatePicker`,
  `ElIcon` імпортуються в місцях використання разом із `element-plus/es/components/*/style/css` (без нових плагінів).
  Стилі кнопки — глобально в `app.js`: шаблони ставлять класи `el-button` на звичайні кнопки/посилання (5 файлів).
- Розмір: JS `app` 862 → 512 kB (gzip 276 → 171), CSS Element Plus 367 → 110 kB.
- Перевірено в Chrome (desktop): новини — кнопка «OK», календар діапазону дат, пагінація, «Показати ще»;
  контакти — кнопка форми, CSS сповіщень, капча вантажиться з ключем; інформаційна сторінка — акордеон з іконками;
  404 — кнопка; головна — кнопка «вгору». Консоль без помилок, крім `RefererNotAllowedMapError` Google Maps
  (ключ карти не дозволяє localhost — налаштування ключа, не код). Стан помилки поля повідомлення в браузері
  не відтворювався (потрібна відправка форми з капчею).

Критерій готовності для кожного MR: `php artisan test` — 0 failed / 0 incomplete; `vendor/bin/pint --test` — pass
(після етапу 4); `npm run build` — без нових warning; для фронтенд-MR — ручна перевірка змінених сторінок на
desktop і мобільній ширині.

## 9. Рішення, потрібні від власника проєкту

1. Створюємо hooks/settings чи прибираємо згадки з `CLAUDE.md` (1.6); phpstan — підключати чи прибрати з правил.
Створюємо hooks/settings, я їх додав
2. Генератори `make:service` / `make:laravel-data-dto` — писати чи замінити на `make:data` + шаблон (1.9).
заміни
3. Route-model binding в адмін-контролерах — `int $id` чи виняток (3.3.1).
Коли передаємо id з фронта, то робимо через Route-model binding
4. Розташування `app/Data`, `app/Repositories`, `app/Services/<Domain>` (3.2).
Правильно
5. Breeze/`User` — виняток із сервісного шару? (3.2)
Ні, він має включати всі правила
6. Auth-сторінки: залишаємо Tailwind чи переводимо на Bootstrap/AdminLTE (5.6).
Залишаємо Tailwind, дописуємо в документі, що використовуємо Tailwind де це можливо, в випадках де не можна, використовуємо препроцесор, якщо компонент не має стилів які в блоці `<style>...</style>` то такий блок прибираємо з файлу
