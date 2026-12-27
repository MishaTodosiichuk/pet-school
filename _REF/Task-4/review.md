# Рев'ю гілки `main` після Task-1…Task-4

Дата: 2026-12-16. Гілка: `main` (`e65a546`). Діапазон: від `f0ba102` (останній коміт перед Task-1) до `HEAD`,
~310 файлів без lock-файлів і бінарних зображень.

Задачі, з якими звірявся код:

- **Task-1** — аудит відповідності правилам і `plan.md` (план виконано в гілці повністю: сервісний шар, DTO,
  репозиторії, UUID, фронтенд, інфраструктура комітів).
- **Task-2** — оновлювати блоки сторінки на місці, а не перестворювати.
- **Task-3** — усі анімації на GSAP, суперечливі місця фронтенду, перегляд адаптивності.
- **Task-4** — показники PageSpeed (мобільний і десктоп).

Метод: построкове читання підсумкового коду (не лише диффу) без запуску тестів: `app/` повністю, `routes/`,
`config/`, `bootstrap/`, нові міграції, сідери/фабрики (дифф), Blade адмінки (форма, блоки, поля, таблиця, layout),
`public/js/admin.js`, усі Vue/TS-модулі, сторінки, роутер, `welcome.blade.php`, CI (`dev_deploy.yml`), git-хуки.
Правила: `CLAUDE.md`, `AGENTS.md`, `.claude/frontend-guidelines.md`. Рекомендації минулого рев'ю
(`_REF/Task-2/review.md`) прецедентом не вважались — код звірявся з правилами та з самим кодом.

Окремо перевірено без тестового набору:

- `php -r`: `method_exists(new App\Models\Menu, 'defaultOrder') === false`,
  `method_exists(Kalnoy\Nestedset\QueryBuilder::class, 'defaultOrder') === true` (пункт S2);
- `vendor/.../TrustProxies.php:105` — `config('trustedproxy.proxies')` справді читається, тож `config/trustedproxy.php`
  працює без змін у `bootstrap/app.php`;
- контраст кольорів пораховано за формулою WCAG (пункт D6).

## Підсумок

| Рівень | К-сть | Коротко |
|---|---|---|
| **Блокери** | 0 | — |
| **Суттєве** | 7 | Втрата даних блоку сторінки після помилки валідації (Task-2); список меню в адмінці не деревом (мертва перевірка); неатомарне збереження новин/галерей; відсутній ліміт розмірів зображень (GD); завантажувач reCAPTCHA зависає й вантажиться двічі (Task-4); doc/xls у акордеоні качаються замість показу; константи прев'ю продубльовано PHP↔TS |
| **Дрібниці** | 37 | DRY/KISS/SOLID, неймінг, слабкі типи, a11y/контраст, Laravel-дрібниці, CI |
| **Наявні раніше** | позначено «(раніше)» | Не регресії цих задач, але потрапили в зону Task-1/3/4 і не закриті |

Відповідність задачам:

| Задача | Стан | Що лишилось |
|---|---|---|
| Task-1 | Виконано: шари Controller → ServiceInterface (singleton) → Service → Repository, DTO на spatie/laravel-data, strict types у нових файлах, Pint, хуки комітів | D27 (`SidebarService`), D28 (ширини колонок таблиці inline) |
| Task-2 | Виконано: блок з id своєї сторінки оновлюється на місці, `created_at`/`uuid` зберігаються, чужий id → новий блок, `old_file` не довіряється, транзакція з прибиранням файлів | **S1** — після помилки валідації новий блок перезаписує наявний |
| Task-3 | Виконано: CSS-переходи замінено GSAP (`useGsapTransition`, `useReveal`, ScrollToPlugin), `prefers-reduced-motion` враховано, бургер на планшеті | S6, D7 — суперечливі місця фронтенду, які не винесено на рішення |
| Task-4 | Виконано: бандл, шрифт, WebP/srcset, lazy карта й reCAPTCHA, контраст, CLS | S5, D6, D10 |

Безпека: блокерів не знайдено. Вхід адмінки — `auth`, реєстрацію прибрано; публічні POST мають `throttle`;
reCAPTCHA перевіряє `action` і `score`; HTML з редактора санітизується DOMPurify з білим списком iframe; файли
блоків — білий список розширень + `mimetypes` + випадкове ім'я; зображення — розширення за вмістом; довірені проксі
налаштовуються явно. Ризики — S4 (DoS пам'яті через зображення, лише для адміна), D11, D24.

---

## Суттєве

### S1. Новий блок сторінки перезаписує наявний після помилки валідації (Task-2, втрата даних)

`resources/views/admin/includes/form/form.blade.php:62-65`, `public/js/admin.js:125`

Після помилки валідації блоки рендеряться з `old('blocks')` зі збереженими ключами масиву (`collect($oldDynamicItems)`).
Якщо адмін перед збереженням видалив середній блок, ключі будуть, наприклад, `0` і `2`. JS рахує наступний індекс як
кількість блоків:

```js
let blockIndex = wrapper.querySelectorAll('.page-block-item').length; // 2
```

Кнопка «+» додає блок з іменами `blocks[2][…]` — вони збігаються з наявним блоком `blocks[2]`. PHP бере останнє
значення поля: `title`/`text`/`publish` приходять з порожнього нового блоку, а прихований `blocks[2][id]` — від
наявного. `PageService::syncBlocks()` оновлює наявний блок порожніми даними. Правило `blocks.*.id: distinct` це не
ловить, бо id один. Крім того, номери блоків до першого додавання показуються як «1, 3» (`page-block-item.blade.php:34`).

Відтворення: редагування сторінки з 3 блоками → видалити 2-й → назва сторінки з 2 символів → «Зберегти» (422) →
«+» → заповнити новий → «Зберегти». Текст колишнього 3-го блоку зник.

Вада в JS була й до Task-2, але саме Task-2 почав передавати `id`, і колізія стала тихим перезаписом наявного
блоку.

**Виправлення:** у `initPageBlocks()` брати `max(data-index) + 1` (атрибут `data-index` уже є на `.page-block-item`)
замість кількості. Тест: POST з блоками `[0, 2]` і помилкою → `followingRedirects()` → у формі є
`data-index="2"`. Для JS — ручна перевірка.

### S2. Список меню в адмінці відсортовано за id ↓ замість дерева: перевірка `defaultOrder` ніколи не спрацьовує

`app/Repositories/BaseRepository.php:70-75`

```php
if (empty($search) && method_exists($query->getModel(), 'defaultOrder')) {
    $query->defaultOrder();
```

`defaultOrder()` — метод `Kalnoy\Nestedset\QueryBuilder`, а не моделі (перевірено `php -r`, див. вище). Гілка
мертва для всіх моделей, тож меню сортується `orderByDesc('id')`: дочірні пункти (з префіксом `_` у колонці ID,
`table.blade.php:97`) відірвані від батьківських. Коментар у коді описує поведінку, якої немає. До Task-2 перевірка
теж була мертва, але список ішов у порядку вставки; зміна «newest-first» (`1d51783`) зробила його зворотним.

Також це порушення OCP/LSP: база вгадує поведінку нащадка через `method_exists`.

**Виправлення:** прибрати гілку з `BaseRepository`; винести порядок у захищений метод
(`protected function applyDefaultOrder(Builder $query): void { $query->orderByDesc('id'); }`) і перевизначити його в
`MenuRepository` (`$query->defaultOrder()`). Тест: два батьки з дітьми → порядок рядків на `admin.menus.index`.

### S3. Збереження новини й галереї неатомарне: запис створюється, а зображення падають

`app/Services/News/NewsService.php:51-67`, `app/Services/PhotoGallery/PhotoGalleryService.php:33-49`,
`app/Services/Image/ImageService.php:57-72`

`create()` спершу пише новину/галерею, потім `syncImages()` кладе файли на диск, декодує їх GD і робить прев'ю. Якщо
обробка зображення падає (пошкоджений файл, що пройшов `image`, нестача пам'яті — див. S4), користувач бачить 500,
але новина вже в базі (без зображень), а файли попередніх завантажень того ж запиту лишаються на диску без запису.
Повторне «Зберегти» створює другу новину зі slug `…-2`. На `update()` — частково оновлена новина.

У `PageService::saveWithBlocks()` (`PageService.php:90-115`) той самий клас проблем уже розв'язано: файли до
транзакції, прибирання при помилці, видалення старих файлів після коміту. Для новин і галерей — ні (неузгодженість,
DRY).

**Виправлення:** за зразком `PageService` — запис і `syncToOwner` в `DB::transaction`, збережені файли прибирати в
`catch`, `deleteOrphans` — після коміту. Тест: `ImageServiceInterface` мок, що кидає виняток → `assertDatabaseCount('news', 0)`.

### S4. Немає обмеження розмірів зображення: GD може вичерпати пам'ять

`app/Http/Requests/News/StoreRequest.php:35`, `News/UpdateRequest.php:43`, `PhotoGallery/StoreRequest.php:34`,
`PhotoGallery/UpdateRequest.php:37`; `ImageService.php:109`

`'images_uploads.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048']` обмежує лише вагу файлу. PNG 15000×15000
однотонного кольору важить кілька сотень КБ, а декодований у GD займає ~900 МБ → fatal error (memory limit) → 500 і
частковий стан з S3. Завантажувати може лише адмін, тож це радше надійність, ніж атака ззовні.

**Виправлення:** додати `dimensions:max_width=6000,max_height=6000` (значення погодити) у чотири запити.

### S5. Завантажувач reCAPTCHA зависає, якщо скрипт не завантажився, і може підключити скрипт двічі (Task-4)

`resources/js/modules/app/composables/useRecaptcha.ts:13-29`, `contact/components/ContactFormSection.vue:35-39,46`

1. `loadRecaptcha()` не має `script.onerror`: якщо Google заблоковано (блокувальник, мережа), проміс ніколи не
   завершується, `executeRecaptcha()` чекає вічно, повідомлення про помилку немає, кожне натискання «Надіслати»
   додає ще один завислий виклик.
2. Task-4 почав вантажити скрипт за `@focusin` форми. Якщо користувач надсилає форму до завантаження,
   `executeRecaptcha()` знову викликає `loadRecaptcha()`; `window.grecaptcha` ще немає → у `<head>` додається
   другий `<script src=…api.js>`.

**Виправлення:** зберігати проміс завантаження в змінній модуля (повторний виклик повертає той самий), додати
`onerror` → `reject`, а в `executeRecaptcha` вже є `catch` з `errorNotify`. `removeRecaptcha()` має скидати цей
проміс.

### S6. Документ doc/docx/xls/xlsx у блоці-акордеоні завантажується щоразу при розгортанні (раніше, Task-3)

`resources/js/modules/infoPage/components/PageBlockAccordionItem.vue:130-137`

Акордеон кладе в `<iframe>` будь-який `filePath`. Браузер не показує Word/Excel в iframe, а завантажує файл — тобто
кожне розгортання блоку качає документ. `PageBlockSingle.vue:18-20,50-66` ту саму ситуацію обробляє (`isPdf` →
iframe, інакше посилання «Відкрити документ»). Два компоненти показують одні дані по-різному — це «суперечливе
місце», яке Task-3 мав винести на рішення.

**Виправлення:** винести перевірку PDF у спільну функцію модуля `infoPage` і в акордеоні для не-PDF показувати
посилання, як у `PageBlockSingle`.

### S7. Розміри прев'ю продубльовано в PHP і TS (DRY між шарами)

`resources/js/modules/image/composables/useImageSrcset.ts:3-5` ↔ `app/Services/Image/ImageService.php:24,30`

Фронтенд перераховує ширини WebP-копій за константами, скопійованими з `ImageService` («Мають збігатися…»). Зміна
однієї сторони без іншої дає неправдиві дескриптори `w` у `srcset` — браузер вибиратиме не ту копію, а помилки ніхто
не побачить. Бекенд уже знає реальні розміри копій у момент їх створення.

**Виправлення:** зберігати ширини копій (`thumb_width`, `thumb_small_width`) під час `storeThumb()` і віддавати їх в
`ImageResource`; або хоча б віддавати готовий `srcset` з бекенду. Потрібна міграція й повторний `images:optimize`,
тому — окремою задачею.

---

## Дрібниці

### Архітектура, SOLID, DRY, KISS

| # | Де | Проблема | Пропозиція |
|---|---|---|---|
| D1 | `app/Repositories/ImageRepository.php:71-83`, `ImageService.php:49,55,66`, `ImageServiceInterface.php:30` | Власник зображень — `News\|PhotoGallery` з розгалуженням `instanceof News`; новий тип власника = правка сервісу й репозиторію (OCP). Сервіс читає атрибути моделі (`getTable()`, `uuid`, `title`) повз репозиторій | Доки власників два — прийнятно; при третьому — контракт власника (інтерфейс з `images()`, текою й alt) |
| D2 | `app/Services/Concerns/GeneratesSlugFromTitle.php:34` | Трейт викликає `$this->repository->slugExists()`, а `$repository` типізовано як `BaseRepository`, де такого методу немає: контракт лише в PHPDoc | Абстрактний метод у трейті (`abstract protected function slugExists(...)`) або інтерфейс репозиторію зі slug |
| D3 | `GeneratesSlugFromTitle.php:30` | Назва без літер/цифр (`"!!!"`, проходить `min:3`) дає `Str::slug() === ''` → slug порожній, новина/пункт меню недосяжні на сайті | Якщо `$base === ''` — запасний slug (наприклад, `Str::lower(Str::random(8))`) або правило валідації на назву |
| D4 | `resources/js/pages/news/show.vue:45-55`, `pages/page-info/show.vue:30-38` | Однаковий блок «показати 404, лишивши адресу» (`router.replace({name: 'not-found', …})`) скопійовано | Функція в `modules/app` (наприклад, `showNotFound(router, route)`) |
| D5 | `contactStore.ts:18-29`, `menuStore.ts:32-44`, `imageStore.ts:18-28`, `galleryStore.ts:18-30`, `newsStore.ts:25-57` vs `newsStore.ts:63`, `pageStore.ts:19` | Два способи запиту з лоадером: вручну `showLoading/hideLoading/try/catch` у п'яти місцях і `useRequest` у двох | Перевести стори на `useRequest` |
| D8 | `pages/page-info/show.vue:51-57` | `watch(route.params.slug)` ніколи не спрацьовує: `TheMainContent.vue:15` ключує сторінку за `route.path`, і зміна slug перемонтовує компонент | Прибрати watch (KISS) |
| D12 | `app/Http/Requests/News/StoreRequest.php` ↔ `UpdateRequest.php`, так само `PhotoGallery/*`, `Page/*` (правило файлу блоку повторено дослівно: `Page/StoreRequest.php:33-41`, `UpdateRequest.php:36-44`) | Пари запитів відрізняються лише `unique()->ignore()` | Спільний метод правил (трейт у `Requests/<Module>`), Update додає своє |
| D13 | `Page/StoreRequest.php:39-40`, `UpdateRequest.php:42-43` | Правила валідації HTTP беруть константи з контракту сервісу (`PageServiceInterface::BLOCK_FILE_*`) — інтерфейс сервісу несе конфігурацію форми | Прийнятно як єдине джерело; альтернатива — `config/` або enum |
| D14 | `MenuService.php:32-46`, `ContactService.php:25-34`, `FeedbackService.php:25-34` | Перевизначення `show/create/update` лише заради типу повернення — шум (коментар це визнає) | PHPDoc `@method` / generics на `BaseService` замість методів-обгорток |
| D15 | `resources/js/modules/app/composables/useRequest.ts`, `useSanitizeHtml.ts`, `useImageSrcset.ts`, `useScrollTo.ts`, `useGsap.ts` | Файли `use*` не є composable (функції/константи модуля, `useRequest` — звичайна async-функція) — суперечить конвенції guidelines | Перейменувати в `utils`/`lib` модуля або на імена без `use` |

### Фронтенд: доступність, контраст, продуктивність (Task-3/Task-4)

| # | Де | Проблема | Пропозиція |
|---|---|---|---|
| D6 | `app/components/Schedule.vue:92-94`; `$color-error` (`_variables.scss`) у `ContactFormSection.vue:160-163`, `FormGroup.vue`, `Textarea.vue`; `PageBlockAccordionItem.vue:257-260`; `news/components/Card.vue:61,66`, `PageBlockAccordionItem.vue:160-163` | Контраст нижче AA: `red` на білому — 4.0:1 (поточний урок), `#f53434` — 3.87:1 (тексти помилок форми), іконка-стрілка `$color-accent` — 2.1:1 (для не-тексту треба 3:1), hover-заголовки `$color-accent` на `$color-gray-100` ≈ 2:1. Task-4 виправив контраст лише там, де його бачив Lighthouse | `$color-accent-on-light` для тексту/іконок на світлому, темніший відтінок помилки (≥4.5:1) |
| D7 | `PageBlockSingle.vue:82-89`, `pages/NotFound.vue:12-19` (раніше) | `<button>` усередині `<RouterLink>` (`<a>`) — вкладені інтерактивні елементи, невалідний HTML, подвійна зупинка фокусу | Класи кнопки на сам `RouterLink` |
| D9 | `PageBlockSingle.vue:51-55` | У iframe PDF немає `title` (в акордеоні є) — Lighthouse `frame-title` | `:title="singleBlock.title ?? 'Документ'"` |
| D10 | `pages/news/show.vue:95-100` | Головне фото новини — оригінал до 2 МБ без `srcset` у блоці 450px заввишки; поруч уже є `thumbUrl` і `imageSrcset()` | `:src="image.thumbUrl ?? image.url"` + `srcset`, як у `Card.vue` |
| D16 | `PageBlockSingle.vue:71-91`, `page-info/show.vue:66` (раніше) | Поки сторінка вантажиться, `blocks = []` → показується «Нам шкода, даних не знайдено» і зникає за мить (на новинах це вже виправлено заглушкою `isLoading`) | Передавати стан завантаження, як у `CardList.vue:38` |
| D17 | `PageBlockSingle.vue:246-248`, `NotFound.vue:66-71` | Мертве правило `.button-contacts span` (у кнопці немає span) і дубль глобального `.el-button--warning` через `!important` | Прибрати: контраст уже дає глобальна змінна в `App.vue:215-220` |
| D18 | `app/layouts/TheHeader.vue:27-33` (раніше) | `alt="Logo"`, `alt="Other logo"` англійською й без змісту | Назви закладу/герба українською |
| D19 | `image/components/GridImages.vue:22-27` (раніше) | Клікабельний `<div>` відкриває лайтбокс, з клавіатури недоступний | `<button type="button">` з `aria-label` |
| D20 | `app/composables/useReveal.ts:24-39` | Кожен виклик `reveal()` додає новий контекст `mm.add`; ScrollTrigger-и елементів, прибраних зі списку (нова сторінка пагінації), живуть до розмонтування | Один контекст на компонент і `ScrollTrigger.batch` у ньому; або `kill()` тригерів старих елементів |
| D21 | `app/components/Pagination.vue:9`, `Datepicker.vue:7`, `contact/stores/contactStore.ts:37` | `fetchData: Function`, `range: any`, `error: any` при `strict: true` | Точні сигнатури, `unknown` + `axios.isAxiosError` |
| D22 | `app/components/Pagination.vue:48` | `<style lang="scss">` без `scoped`: глобальні `.pagination-wrapper`, `.load-more-btn` | Scoped + `:deep()` для Element Plus |
| D23 | `vite.config.js` (`moduleSideEffects: [{test: /\.vue$/, sideEffects: false}]`) | Будь-який майбутній `.vue` з побічним ефектом у `<script>` (реєстрація плагіна, глобальний хук) тихо випаде з бандла | Лишити, але задокументувати правило в `frontend-guidelines.md` |
| D25 | `menu/components/List.vue:19-21` (раніше) | `List` змонтовано і в `TheSidebar`, і в `SideMenuModal` (`v-if`): меню запитується двічі, а потім щоразу при відкритті бічного меню, з глобальним лоадером | Завантажувати один раз, якщо `menus` вже є |
| D26 | `app/components/Loader.vue` (раніше) | Напівпрозорий оверлей на весь екран на кожен API-запит, зокрема фонові (меню, контакти) | Лоадер лише для дій користувача або локальні скелетони |

### Laravel, бекенд, адмінка

| # | Де | Проблема | Пропозиція |
|---|---|---|---|
| D11 | `resources/views/welcome.blade.php:24-25` | Конфіг у JS через `"{{ … }}"`: HTML-екранування в контексті JS-рядка некоректне (лапки стають `&quot;`). Ключ Maps публічний — має бути обмежений HTTP referrer у Google Console | `@json(config(...))` або `Js::from()`; перевірити обмеження ключа |
| D24 | `routes/web.php:19` | `Route::fallback` віддає HTML-оболонку SPA зі статусом 404 і на невідомі `/api/*` — API-клієнт отримує HTML | Fallback лише для не-`api` шляхів або окремий `fallback` у `routes/api.php` з JSON |
| D27 | `app/Services/SidebarService.php` (раніше, Task-1 план 3.1) | View composer у `Services` з назвою «Service», без `strict_types`, `app()` як service locator | Перенести в `app/View/Composers/AdminSidebarComposer.php` |
| D28 | `resources/views/admin/includes/table.blade.php:69-83` | Inline `style="width: …"` лишився; у плані Task-1 це пояснено «динамічними значеннями», але `$serviceWidth`/`$actionsWidth` — константи шаблону | Класи в `public/css/admin.css` |
| D29 | `resources/views/admin/layouts/default.blade.php:59` | `asset('js/admin.js')` без версії: після деплою браузер може тримати старий скрипт | `?v={{ filemtime(public_path('js/admin.js')) }}` |
| D30 | `public/js/admin.js:127-139` (раніше) | Новий блок сторінки, доданий «+», отримує звичайний textarea без Summernote | Ініціалізувати `.summernote` у щойно вставленому блоці |
| D31 | `page-block-item.blade.php:11-14`, `fields/documents.blade.php:2,10` | Після помилки валідації в наявного блоку зникає посилання «Поточний файл» (файли не потрапляють в `old()`), хоча файл у базі лишається | Брати поточний файл з DTO за id блоку |
| D32 | `app/Http/Controllers/API/PageController.php:15` (раніше) | Єдиний ресурс, що повертається через `->resolve()` без обгортки `data` — відповідь API несумісна з рештою | Узгодити разом з фронтендом окремою задачею |

### CI та інфраструктура

| # | Де | Проблема | Пропозиція |
|---|---|---|---|
| D33 | `.github/workflows/dev_deploy.yml:95,124` (раніше) | `appleboy/ssh-action@master` — незакріплена версія дії, що отримує SSH-ключ і пароль БД (ризик ланцюга постачання) | Закріпити тег або SHA коміту |
| D34 | `dev_deploy.yml:55` vs `:12` | `actions/checkout@v2` у deploy і `@v4` у test | `@v4` в обох |
| D35 | `dev_deploy.yml:163-170` | Немає `route:cache` (вимога `AGENTS.md` → Security & Configuration); `cache:clear` на кожен деплой скидає ключі «перегляд новини за 24 год» | Додати `route:cache`; кеш переглядів — окремий store або не чистити весь кеш |
| D36 | `.agents/skills/mandatory-code-workflow/SKILL.md` і `.claude/skills/mandatory-code-workflow/SKILL.md` | Дві однакові копії скіла (зараз ідентичні), розійдуться при першій правці | Одна копія + посилання з іншого місця |
| D37 | `tests/Feature/Admin/PageServiceTest.php`, `ImageServiceTest.php`; `tests/Unit/` порожній | Тести сервісів лежать у `Feature/Admin` поруч з тестами контролерів | `tests/Feature/Services/` (структура, не поведінка) |

---

## Що перевірено і що ні

Перевірено читанням коду: усі файли, перелічені в «Метод». Факти про бібліотеки звірено з кодом у `vendor/`
(TrustProxies, kalnoy/nestedset), не з документацією.

Не перевірялось:

- тести не запускались (умова завдання), тож твердження про S1–S5 — з читання коду; S1 і S5 варто підтвердити
  тестом/вручну перед виправленням;
- робота в браузері: адаптивність, анімації GSAP, фактичні показники PageSpeed після Task-4;
- продакшн-конфігурація сервера (nginx, `TRUSTED_PROXIES`, обмеження ключа Google Maps);
- вміст бінарних файлів (зображення, шрифти) і `public/dist`, `public/plugins` (вендорні ресурси AdminLTE);
- `.claude/hooks/*.mjs` — лише прочитано `settings.json` і `.githooks/*`, логіку хуків Claude детально не розбирано;
- `composer.lock` / `package-lock.json` — за правилом `CLAUDE.md` не оцінюються.

## Порядок виправлення

1. S1 (втрата даних у Task-2) і S2 (адмінське меню) — малі точкові правки з тестами.
2. S3 + S4 разом: транзакція для новин/галерей і `dimensions`.
3. S5 — memo-проміс і `onerror`.
4. S6, D6, D7, D9, D10, D16 — фронтенд-доробки Task-3/Task-4.
5. Решта дрібниць — за нагоди, окремими комітами.

---

## Стан виправлень (2026-12-16)

Перевірка: `vendor/bin/pint --test` (змінені PHP-файли), `npm run typecheck`, `npm run build`, `node --check public/js/admin.js`,
`php artisan test` — 204 тести, усі зелені (з них 7 нових на S1, S2, S3, S7, D3, D24).

| Пункт | Стан | Що зроблено |
|---|---|---|
| S1 | Виправлено | `admin.js`: наступний індекс — `max(data-index) + 1`, номери блоків перенумеровуються одразу |
| S2 | Виправлено | `BaseRepository::applyListOrder()`, перевизначено в `MenuRepository` (`defaultOrder()`) |
| S3 | Виправлено | Новини й галереї зберігаються в `DB::transaction`; `syncImages` прибирає свої файли при збої, файли сиріт видаляє після коміту |
| S4 | Виправлено | `dimensions` ≤ `ImageServiceInterface::MAX_UPLOAD_SIDE` (6000 px) |
| S5 | Виправлено | Один проміс завантаження на сторінку, `onerror` → `reject` |
| S6 | Виправлено | `isPdfFile()` у `infoPage/composables`; для не-PDF в акордеоні — посилання |
| S7 | Виправлено | Колонки `thumb_width`/`thumb_small_width`, `srcset` з них; для наявних зображень — `images:optimize` (уже є в деплої) |
| D2, D3 | Виправлено | Абстрактний `slugExists()` у трейті; запасний slug для назв без літер |
| D4, D8, D16 | Виправлено | `showNotFound()`; прибрано мертвий `watch`; без «даних не знайдено» під час завантаження |
| D5, D21, D25 | Виправлено | Стори на `useRequest` (крім відправки форми — їй потрібні помилки 422); точні типи; меню вантажиться один раз |
| D6, D7, D9, D10, D17–D20, D22 | Виправлено | Контраст, посилання замість вкладеної кнопки, `title` iframe, WebP на сторінці новини, мертві стилі, alt, кнопки в сітці фото, тригери `useReveal`, scoped-стилі пагінації |
| D11, D24, D27–D31 | Виправлено | `@json`, JSON 404 для `/api/*`, `AdminSidebarComposer`, класи замість inline-ширин, версія `admin.js`/`admin.css`, Summernote у нових блоках, «Поточний файл» після помилки |
| D12 | Виправлено | `UpdateRequest` наслідує `StoreRequest` (новини, галереї, сторінки) |
| D23 | Виправлено | Правило про побічні ефекти `.vue` — у `frontend-guidelines.md` |
| D33–D35 | Виправлено | `ssh-action` закріплено комітом v1.2.5, `checkout@v4`, `route:cache` замість `cache:clear` |
| D37 | Виправлено | Тести сервісів — у `tests/Feature/Services` |
| D36 | Хибна знахідка | `.agents/.../SKILL.md` — символічне посилання на `.claude/.../SKILL.md`, копії немає |
| D1, D13, D14 | Свідомо без змін | Рев'ю саме й радило лишити, доки власників зображень два і константи мають одне джерело; заміна перевизначень на PHPDoc прибрала б статичний тип повернення |
| D15 | Не зроблено | Перейменування `use*`-файлів зачіпає імпорти всього фронтенду — окремою задачею |
| D26 | Не зроблено | Чи показувати глобальний лоадер для фонових запитів — рішення щодо UX; після D25 фонових запитів стало менше |
| D32 | Не зроблено | Зміна формату відповіді API сторінки — окремою задачею разом із фронтендом |
