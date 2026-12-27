# Рев'ю гілки `fix/review-task-4` (Task-1…Task-4)

Дата: 2026-12-16. Гілка: `fix/review-task-4`, коміт `1dfaeab` поверх `main` (`e65a546`). Коміт закриває знахідки
`_REF/Task-4/review.md`: 64 файли, +937 / −372.

Звірено з задачами:

- **Task-1**: аудит на відповідність правилам і `plan.md`.
- **Task-2**: блоки сторінки оновлюються на місці, а не створюються заново.
- **Task-3**: усі анімації на GSAP, суперечливі місця фронтенду винесено на рішення, адаптивність.
- **Task-4**: швидкодія за PageSpeed.

Метод. Тести не запускались (умова задачі). Диф гілки прочитано повністю, рядок за рядком. Підсумковий код також
прочитано повністю: `app/` (сервіси, репозиторії, контролери, запити, DTO, ресурси, моделі, менеджери, composer),
`routes/`, `bootstrap/app.php`, `config/admin.php`, `config/trustedproxy.php`, міграції зображень і slug,
Blade-форма адмінки та поля, `public/js/admin.js`, усі Vue/TS-модулі й сторінки, роутер, `vite.config.js`,
`welcome.blade.php`, `dev_deploy.yml`.
Правила: `CLAUDE.md`, `AGENTS.md`, `.claude/frontend-guidelines.md`, плани `_REF/Task-*/plan.md`. Рекомендації
минулих рев'ю прецедентом не вважались.

Звірено з кодом `vendor/` (не з документацією):

- `ApplicationBuilder::buildRoutingCallback`: `api.php` реєструється раніше за `web.php`. JSON-fallback для
  `/api/*` перехоплює запит раніше за SPA-fallback.
- `Route::prepareForSerialization` серіалізує closure-маршрути (`SerializableClosure`). `route:cache` з
  closure-fallback у `api.php` працює.
- `ManagesTransactions::afterCommit` існує, і `DB::afterCommit()` є у фасаді.
- `php -r 'ini_get("memory_limit")'` повертає `128M`. Розрахунок для S3 нижче.

## Підсумок

| Рівень | К-сть | Коротко |
|---|---|---|
| **Блокери** | 0 | — |
| **Суттєве** | 6 | S1 — регресія гілки: на інфосторінках зникла GSAP-поява блоків. S2 — ризик першого деплою: сайт може лишитися в режимі обслуговування. S3 — фікс ліміту зображень не захищає від OOM. S4 — відмову reCAPTCHA не видно користувачу. S5 — немає unique-індексу на slug. S6 — base64-зображення з редактора роздувають API (Task-4) |
| **Дрібниці** | 22 | DRY/KISS/SOLID у нових правках, неузгоджені патерни, a11y/безпека дрібного рівня, незакриті пункти Task-3 «на рішення» |

Позначка «(раніше)» означає, що вада не внесена цією гілкою, але потрапляє в зону Task-1…4 і не закрита.

Відповідність задачам:

| Задача | Стан | Що лишилось |
|---|---|---|
| Task-1 | Шари Controller → ServiceInterface → Service → Repository, DTO, Pint дотримано | D5 (strict types у переписаних запитах), D10 |
| Task-2 | Виконано. Блок з id своєї сторінки оновлюється на місці, після помилки валідації новий блок більше не перезаписує наявний (`max(data-index)+1`), «Поточний файл» повертається | D16, D17 (раніше) |
| Task-3 | Анімації на GSAP. Регресія **S1**: інфосторінки з кількома блоками | D15 — пункти 5–8 і 10 «на рішення» з плану Task-3 досі без рішення |
| Task-4 | Виконано. Відстежено S6 (вага відповідей API) | S2 (деплой), S6 |

Безпека: блокерів немає. Вхід в адмінку через `auth`, реєстрацію прибрано. Публічні POST мають `throttle`.
reCAPTCHA перевіряє `action` і `score`. HTML санітизує DOMPurify з білим списком iframe. Файли блоків перевіряються
за білим списком розширень і `mimetypes` і зберігаються з випадковим ім'ям. Розширення зображень визначається за
вмістом. Конфіг передається в JS через `@json` (екранування `JSON_HEX_*`). Ризики: S3 (пам'ять, лише для адміна),
S5 (цілісність), D12.

---

## Суттєве

### S1. Інфосторінка з кількома блоками більше не анімує їх появу (регресія гілки, Task-3)

`resources/js/pages/page-info/show.vue:19,39,42,62-64`, `resources/js/modules/app/composables/useReveal.ts:53-56`

Фікс D16 (без «даних не знайдено» під час завантаження) додав прапорець `isLoaded` і умову `v-else-if="isLoaded"` на
контейнер `ref="blocksRef"`. `useReveal` запускається у двох випадках: на `onMounted` і коли змінюється `blocks.value`
(`flush: 'post'`). Порядок подій такий:

1. `pageStore.getPageData()` записує `pageInfo`, і `blocks` змінюється. Vue ставить у чергу рендер і post-watcher
   (мікрозадача M1).
2. M1 виконується, поки `isLoaded === false`. Контейнер не рендериться, `blocksRef === null`, тож `reveal()` одразу
   виходить на `if (!container.value) return`.
3. `isLoaded.value = true` спрацьовує пізніше: це продовження `await` після обгортки дії Pinia (`ret.then`). Контейнер
   з'являється, але `blocks` вже не змінюється, тому `reveal()` більше не викликається.

До гілки контейнер рендерився в тому самому flush, що й зміна `blocks`, і поява працювала. Тепер акордеон-блоки
з'являються без GSAP-анімації. Контент не ховається, бо `gsap.set` теж не викликається, але анімація Task-3 на цій
сторінці зникла. Тест цього не ловить.

**Виправлення:** додати прапорець у джерело спостереження:
`useReveal(blocksRef, '.page-block-card', () => isLoaded.value && blocks.value)`. Інший варіант — тримати
`isLoading` у `pageStore`, як у `newsStore` (див. D9), і рендерити контейнер в одному flush з даними.

### S2. Перший деплой гілки переобробить усі зображення, і один збій лишить сайт у режимі обслуговування

`app/Repositories/ImageRepository.php:58-68`, `app/Services/Image/ImageService.php:96-112`,
`.github/workflows/dev_deploy.yml:137-172`

Міграція `2026_12_18_…` додає `thumb_width`/`thumb_small_width` зі значенням `NULL`. `uploadedWithoutThumbs()` тепер
вибирає записи, де `NULL` хоча б одна з ширин, тобто **усі** завантажені раніше зображення. До гілки вибирались лише
ті, де немає копій. Під час деплою `images:optimize` заново декодує й кодує кожне з них, поки сайт у режимі
`artisan down`.

Що з цього виходить:

- `optimizeStoredImages()` не перехоплює помилки окремих зображень. Пошкоджений оригінал чи збій GD кидає виняток,
  команда завершується з помилкою, і `set -e` зупиняє скрипт до `artisan up`. Сайт лишається в режимі обслуговування,
  доки хтось не втрутиться вручну. Міграцію тоді вже застосовано, бекап на місці.
- Простій під час деплою росте пропорційно кількості зображень. Раніше на звичайному деплої команда нічого не робила.

**Виправлення:**

- у циклі `optimizeStoredImages()` перехоплювати `Throwable` на кожному зображенні: `report($e)` і перейти до
  наступного (`continue`);
- `artisan up` винести в `trap … EXIT` або запускати `images:optimize` після `artisan up`: копії не потрібні, щоб сайт
  працював, без ширин просто не буде `srcset`;
- для наявних копій ширини можна прочитати з файлу (`getimagesize` на `-thumb.webp`), не кодуючи зображення заново.

### S3. Ліміт 6000 px не рятує GD від нестачі пам'яті, а фатальна помилка обходить прибирання файлів

`app/Services/Image/ImageServiceInterface.php:19`, `app/Http/Requests/News/StoreRequest.php:40`,
`app/Http/Requests/PhotoGallery/StoreRequest.php:39`, `app/Services/Image/ImageService.php:60-93`

У коміті сказано «Limit uploaded images to 6000 px per side so GD cannot run out of memory», але:

- GD тримає truecolor-зображення по 4 байти на піксель. 6000 × 6000 × 4 = 144 000 000 B ≈ **137 МіБ**, а
  `memory_limit` за замовчуванням (і локально) — 128M. Правило `dimensions` пропускає 36 Мп, тож OOM лишається
  можливим ще до копій і EXIF-повороту. Типове фото 6000×4000 займе ≈ 92 МіБ і також близьке до межі.
- OOM — фатальна помилка, а не `Throwable`. `catch` у `syncImages()` не спрацює, і збережені файли (оригінал і
  копії) лишаться на диску без запису. Транзакцію відкотить СУБД, коли обірветься з'єднання.

**Виправлення:**

- узгодити ліміт з `memory_limit` FPM на сервері: для 128M — сторона ≤ 4000 (≈ 61 МіБ) або ліміт площі (Мп) через
  власне правило;
- або явно підняти `memory_limit` для запитів адмінки й записати це в README/деплой;
- виправити опис у PHPDoc константи.

### S4. Відмову reCAPTCHA користувач не бачить (раніше, зона Task-4)

`resources/js/modules/contact/components/ContactFormSection.vue:56-61`, `contact/stores/contactStore.ts:35-37`,
`app/Rules/Recaptcha.php:40-50`

Якщо Google повертає низький `score` або іншу `action`, або сервіс недоступний (`ConnectionException`), правило
`captcha` віддає 422 з `errors.captcha`. Стор кладе це в `errors`, але поля `captcha` у формі немає. Код показує
загальне повідомлення лише тоді, коли `errors` порожній. Підсумок: кнопка «Надіслати» нічого не відповідає, а тексти
«Система безпеки відхилила запит…» / «Не вдалося перевірити запит…» не показуються.

**Виправлення:** якщо є `errors.captcha`, викликати `errorNotify(errors.captcha[0])` (або вивести помилку під
кнопкою). Тест компонента чи e2e — на розсуд.

### S5. Немає unique-індексу (і взагалі індексу) на `news.slug` і `menus.slug` (раніше, Task-1)

`database/migrations/2026_05_01_190944_create_news_table.php:18`, `…_create_menus_table.php:17`

Унікальність slug забезпечує лише перевірка перед вставкою (`unique` у валідації, `slugExists()` у
`GeneratesSlugFromTitle`). Два одночасні збереження з однаковою назвою дадуть два записи з одним slug, і другий
стане недосяжним на сайті (саме від цього захищає трейт). Без індексу кожен публічний запит за slug сканує всю
таблицю. Сторінка новини робить два таких запити: `SpaController::news()` і API `news-show-single`.

**Виправлення:** міграція з `unique('slug')` для `news` і `menus`. Перед нею перевірити наявні дублікати, бо
soft-deleted записи теж займають slug. `slugExists()` уже враховує `withTrashed`, тож це узгоджено.

### S6. Зображення з Summernote лягають у HTML як base64 і роздувають відповіді API (раніше, Task-4)

`public/js/admin.js:6-18` (кнопка `picture` без `callbacks.onImageUpload`), `app/Http/Requests/Page/StoreRequest.php:30`
(`blocks.*.text` без `max`), `app/Http/Resources/NewsResource.php:21`, `resources/js/modules/news/components/Card.vue:33`

Summernote за замовчуванням вставляє картинку як `data:image/…;base64`. Наслідки:

- у блоці сторінки розмір тексту не обмежено, тож мегабайти base64 потрапляють у БД і у відповідь
  `page-info-by-slug`;
- у новині `max:10000` відхиляє таке збереження з незрозумілим для адміна повідомленням;
- список новин віддає повний `description` кожної картки й рендерить його через `v-html` у картці, хоча картка
  показує кілька рядків.

Для PageSpeed (Task-4) це некерована вага сторінки, яку Lighthouse на тестових даних не побачив.

**Виправлення:**

- прибрати `picture` з тулбару (для зображень є свої поля) або додати `onImageUpload` з завантаженням на сервер;
- `max` для `blocks.*.text`;
- у `NewsResource` для списку віддавати короткий текстовий анонс (`Str::limit(strip_tags(...))`) замість повного HTML.

---

## Дрібниці

### Архітектура, DRY, KISS, SOLID (нові правки гілки)

| # | Де | Проблема | Пропозиція |
|---|---|---|---|
| D1 | `app/composables/useNotFound.ts` (`showNotFound`), `infoPage/composables/useDocumentFile.ts` (`isPdfFile`) | Гілка відклала D15 («`use*`-файли, що не є composable») і водночас додала ще два такі файли. Борг зростає | Нові утиліти класти в `utils/` модуля або давати імена без `use` (`notFound.ts`, `documentFile.ts`) |
| D2 | `ImageService::syncImages()` (`:51-94`), `ImageServiceInterface.php:28-37` | Атомарність залежить від транзакції викликача (неявний контракт). Без неї запис зображення лишається, а файл видаляється. Тест `test_failed_upload_removes_files_it_already_stored` якраз лишає рядок у `images` і цього не перевіряє. Крім того, в проєкті два різні патерни атомарного збереження: `PageService` кладе файли до транзакції, новини й галереї обробляють GD всередині транзакції й довго тримають блокування | Обгорнути тіло `syncImages` у власний `DB::transaction` (savepoint); у тесті перевіряти й `assertDatabaseCount('images', 0)` |
| D3 | `NewsService.php:56-76`, `PhotoGalleryService.php:37-57` | Чотири майже однакові замикання «транзакція → запис → `syncImages`» | Спільний захищений метод або трейт `SavesWithImages` (за зразком `GeneratesSlugFromTitle`) |
| D4 | `News/StoreRequest.php:32-41` ↔ `PhotoGallery/StoreRequest.php:31-40`; `ImageServiceInterface::MAX_UPLOAD_SIDE` | Блок правил `images`/`images_uploads.*` скопійовано дослівно. Обмеження форми живе в контракті сервісу (як D13 у минулому рев'ю) | Метод/трейт з правилами зображень у `Requests`, константу — в `config/` або в одне місце з `mimes`/`max` |
| D5 | `Requests/News/UpdateRequest.php`, `Page/UpdateRequest.php`, `PhotoGallery/UpdateRequest.php` та `StoreRequest`-и | Класи переписано, а `declare(strict_types=1)` не додано. Правило 4.2 плану Task-1: додавати у файли, які переписуються | Додати в змінені файли |
| D6 | `PageBlockSingle.vue:45-67,206-210` ↔ `PageBlockAccordionItem.vue:131-150,260-264` | Розмітку «PDF в iframe / посилання» і стиль `.download-file` продубльовано у двох компонентах | Компонент `BlockDocument.vue` у `infoPage/components` |
| D7 | `useReveal.ts:13-49` | `once`-тригери після спрацювання самі себе вбивають, але лишаються в масиві `triggers`. `mm.add` і далі створює новий контекст на кожен виклик (D20 закрито частково) | Видаляти з масиву в `onEnter` або перейти на один контекст і `ScrollTrigger.batch` на компонент |
| D8 | `useRequest.ts:7-20` → `news/show.vue:46-48`, `page-info/show.vue:32-36` | Будь-яка помилка (500, мережа, таймаут) показує сторінку 404 «такої сторінки не існує»: `useRequest` втрачає статус (раніше, тепер централізовано в `showNotFound`) | Повертати статус або розрізняти 404 і решту; для решти — повідомлення «Не вдалося завантажити» |
| D9 | `page-info/show.vue:19` ↔ `newsStore.ts:17,26,43` | Стан завантаження на сторінці новин тримає стор (`isLoading`), а на інфосторінці — локальний прапорець. Два патерни для однієї задачі (з цього й виникла S1) | `isLoading` у `pageStore`, як у `newsStore` |
| D10 | `app/View/Composers/AdminSidebarComposer.php:29-32` | `app()` замінено на `Container::make()`. Клас перенесено правильно, але це той самий service locator (D27 позначено «виправлено») | Прийнятно для списку класів з конфігу. Можна інжектити `iterable` менеджерів через tagged-binding |
| D11 | `GridImages.vue:25` | `:key="index"` разом з `data-revealed`: якщо список зображень зміниться в межах того самого компонента, вузли перевикористаються, і нові фото не анімуються | `:key="image.url"` |

### Фронтенд, доступність, безпека (раніше, у зоні Task-3/4)

| # | Де | Проблема | Пропозиція |
|---|---|---|---|
| D12 | `news/composables/useShare.ts:8-25`; `TheFooter.vue:26` | `window.open(..., '_blank')` без `noopener` (reverse tabnabbing із відкритих вкладок), посилання `http://t.me` без https | `window.open(url, '_blank', 'noopener')`, `https://t.me/…` |
| D13 | `pages/NotFound.vue:12,47` | Клас `.button-contacts` на кнопці «Перейти на головну» лишився від копіювання | Нейтральна назва (`.not-found-link`) |
| D14 | `PageBlockAccordionItem.vue:93-100,120-129` | Клік по посиланню всередині `v-html` тексту блоку також згортає/розгортає акордеон (обробник на всій картці) | Ігнорувати кліки з `event.target.closest('a')` |
| D15 | План Task-3, «На рішення», п. 5–8 і 10; `_variables.scss:5`, `tailwind.config.js:16`, `welcome.blade.php:32-34`, `App.vue:97,100,163-170`, `AccessibilityPanel.vue`, `BackToTop.vue:59`, `TheSidebar.vue:30`, `FixedMainMenu.vue:102` | Рішення не зафіксоване ніде, код без змін: `Poppins` (`$font-heading`) не завантажується, і заголовки рендеряться системним шрифтом; `Figtree` у Tailwind; fallback-CSS Tailwind v4 у `welcome`; мертвий `@media` і `clamp` з мінімумом більшим за максимум у `h3`; глобальний `transition` на `h3`; закоментована `AccessibilityPanel` разом зі стором і стилями; захардкоджені брейкпоінти | Отримати рішення від замовника й записати його в план Task-3 (або окрему задачу) |
| D22 | `welcome.blade.php:37` | `<body id="app">`: Vue монтується в `body`, туди ж телепортуються лоадер, нотифікації Element Plus і бейдж reCAPTCHA | Окремий `<div id="app">` |
| D21 | `scheduleStore.ts:20-44` | «Поточний урок» рахується за часовим поясом відвідувача, а не школи | `Intl.DateTimeFormat` з `timeZone: 'Europe/Kyiv'` |

### Адмінка, Laravel (раніше)

| # | Де | Проблема | Пропозиція |
|---|---|---|---|
| D16 | `admin/includes/form/fields/string.blade.php:5,8`, `text.blade.php:4,7` (у блоках `$name = 'blocks[0][title]'`) | `@error('blocks[0][title]')` ніколи не збігається з ключем `blocks.0.title`. Помилки полів блоків не показуються, хоча `documents.blade.php` вже має `$errorName` | Передавати `errorName` (dot-ключ) у всі поля, як у `documents` |
| D17 | `admin/includes/form/form.blade.php:62-71`; `fields/images.blade.php:21-40` | Якщо прибрати всі блоки й отримати помилку валідації, `old('blocks') === null`, і блоки повертаються з моделі. Прибрані адміном зображення після помилки валідації теж з'являються знову, бо список береться з моделі, а не з `old('images')` | Розрізняти «old є, але порожній»: `session()->hasOldInput('blocks')`; фільтрувати `images` за `old('images')` |
| D18 | `MenuRepository::publishedRootsWithChildren()` (`:39-46`), `Menu::children()` | Сайт показує лише 2 рівні меню, хоча адмінка дозволяє будь-яку вкладеність (`getParentOptions`). Порядок пунктів на сайті не визначено: немає `defaultOrder()`/`orderBy` | Обмежити батьків у формі пунктами верхнього рівня або вантажити дерево (`defaultOrder()->get()->toTree()`) |
| D19 | `Menu/StoreRequest.php:29-30`, `Menu/UpdateRequest.php:42-45`, `News/StoreRequest.php:33` | `exists:menus,id` / `exists:pages,id` / `exists:images,id` пропускають soft-deleted записи | `Rule::exists(...)->withoutTrashed()` |
| D20 | `dev_deploy.yml:103-111,141` | `rsync --delete` без виключення `vendor/` видаляє залежності сервера до `composer install`. Сайт у цей час у режимі обслуговування, але вікно простою довше, а при збої `composer install` сайт лишається без `vendor` | `--exclude vendor/` (і `node_modules/` — його на сервері не треба) |

---

## Що перевірено і що ні

Перевірено читанням коду: усе, що перелічено в «Метод». S1, S2 і S4 виведено з порядку виконання й коду, а не з
запуску.

Не перевірялось:

- тести, `npm run build`, `typecheck`, Pint не запускались (умова задачі);
- поведінка в браузері: S1 варто підтвердити на сторінці з ≥ 2 блоками (поява без анімації), S4 — з неправильним
  `RECAPTCHA_SECRET_KEY`;
- `memory_limit` PHP-FPM на сервері (S3) і кількість та стан наявних зображень на сервері (S2);
- фактичні показники PageSpeed після гілки;
- `composer.lock` / `package-lock.json`, вендорні `public/plugins`, `public/dist`, бінарні файли.

## Порядок виправлення

1. S1: правка в одному рядку джерела `useReveal`; заразом D9.
2. S2: `try/catch` на кожне зображення в `optimizeStoredImages` і `trap` на `artisan up`. Зробити **до** деплою гілки.
3. S3: погодити ліміт з `memory_limit` сервера.
4. S4: показати `errors.captcha`.
5. S5: міграція з unique-індексом на slug (перед нею перевірити дублікати).
6. S6: прибрати base64 із Summernote, анонс замість повного HTML у списку.
7. Дрібниці — окремими комітами; для D15 спершу отримати рішення.

## Рішення під час виправлення (2026-12-26)

Усі пункти виправлено на гілці `fix/review-task-4`, крім позначених «лишаємо». Рішення, що відходять від
пропозицій вище або їх уточнюють:

- S3: ліміт сторони завантаження — 4000 px (`ValidatesImages::MAX_UPLOAD_SIDE`), ≈61 MiB у GD при `memory_limit` 128M.
- S5: дублікати slug перед unique-індексом перейменовуються (`-2`, `-3`…), найменший id лишає slug без суфікса.
- S6: у Summernote лише текст (кнопку `picture` прибрано, `<img>` у тексті відхиляє валідація); `max:20000` для
  `blocks.*.text`; список новин віддає текстовий анонс до 400 символів.
- D2, другий абзац (однаковий патерн атомарного збереження) — **лишаємо**. Новини й галереї обробляють зображення
  GD у транзакції, сторінки кладуть файли до неї. Перенесення обробки до транзакції потребує uuid власника до його
  створення (тека `uploads/{таблиця}/{uuid}`) і зміни `ImageServiceInterface`; блокування стосується одного рядка
  під час збереження цього ж запису, тож для сайту з кількома адмінами виграш малий. `syncImages` атомарний сам по
  собі (власна транзакція / savepoint).
- D10 — **лишаємо** як є.
- D15: рішення записано в `_REF/Task-3/plan.md` (заголовки на Instrument Sans 700, Figtree лишається для Breeze,
  панель доступності видалено, `$breakpoint-xs: 510px`).
- D17: ознака «форму щойно повернули з помилкою» — `session()->hasOldInput()` без ключа: коли прибрано всі блоки
  чи зображення, ключа `blocks`/`images` у запиті немає зовсім, тож `hasOldInput('blocks')` не допоміг би.
- D18: меню обмежено двома рівнями (батько — лише пункт верхнього рівня; пункт із дочірніми не стає дочірнім),
  порядок на сайті — за деревом nestedset.
- D19: `withoutTrashed()` лише для `menus` і `pages`; таблиця `images` не має soft delete, `exists:images,id` коректний.
