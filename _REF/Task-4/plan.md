# Task-4. Швидкодія публічного сайту (PageSpeed, мобільний і десктоп)

## Context

Задача (`_REF/Task-4/task.md`): виправити показники PageSpeed на мобільному й десктопі. Звіт з проду
(аналіз `9c9wrmibeu5i9sokkikucv`, головна сторінка):

| | Perf | FCP | LCP | TBT | CLS | SI | Вага |
|---|---|---|---|---|---|---|---|
| Мобільний | 84 | 1,6 с | **3,8 с** | 20 мс | 0,076 | **4,9 с** | 5,6 МБ |
| Десктоп | 90 | 0,4 с | 0,8 с | 30 мс | **0,178** | 1,6 с | 5,8 МБ |

Причини зі звіту, звірені з кодом:

1. **Кеш.** Вся статика має TTL None (≈5,6 МБ). Прод працює на **nginx** і не віддає `Cache-Control`, тоді як
   `public/.htaccess` під nginx не діє.
2. **Зображення** (оцінка економії 3,1–3,7 МБ):
   - `public/images/header/otherLogo.png`: 1000×1000, 971 КБ, а показується як 124×124 (`TheHeader.vue`);
   - фото новин і галереї віддаються оригіналами (до 2 МБ, 1800×1350) у картках 281×187. `ImageService::syncImages`
     лише зберігає файл і не заповнює `width`/`height`, хоча колонки є в `images`;
   - LCP-елемент — `<main class="bg-image">`: фон `bg-image.jpeg` (286 КБ) знаходиться лише через CSS. Затримка
     завантаження ресурсу становить 720 мс, `fetchpriority=high` немає.
3. **Блокування рендера** (до 1 020 мс на мобільному): CSS `fonts.bunny.net` (Instrument Sans) і
   `plugins/fontawesome-free/css/all.min.css`, а за ними два woff2 FA (≈150 КБ) заради 8 іконок. Зауваження:
   Instrument Sans не має кирилиці, тому українського тексту він не стосується.
4. **Невикористаний JS** (157 КБ з 262 КБ `app-*.js`; 804 КБ у сирому вигляді). Сторінки вже ліниві, але каркас
   (`App.vue`, `TheSidebar`, `SideMenuModal`, `TheFooter`) імпортує компоненти з barrel-файлу
   `@/modules/app/components/index.ts`, а той тягне `MapSection` (Google Maps), `Datepicker`/`Pagination`
   (Element Plus + dayjs). Barrel `@/modules/app/composables` тягне `useNotify` (ElNotification + CSS) і `useSanitizeHtml`
   (DOMPurify). Наявність усього цього в зібраному `app-C-OIOuq4.js` перевірено пошуком сигнатур.
5. **CLS**: на мобільному зсувається секція «Новини» (0,067): спершу новини ще не завантажені, потім список росте. На
   десктопі (0,178) зсуваються `Organization` у сайдбарі під асинхронним меню (0,085), «Новини» (0,071) і `main` (0,022).

Погоджено з користувачем:
- кеш налаштовується в **nginx**; доступ до сервера є. Я готую конфігураційний блок, застосовує його користувач;
- фото з адмінки: **ресайз + WebP** під час завантаження, а також artisan-команда для вже завантажених;
- **Font Awesome на публічному сайті прибираємо** (в адмінці лишається). **Instrument Sans беремо локально.**

Адмінки (Blade + AdminLTE) задача не стосується. Виняток — бекенд завантаження зображень, бо він спільний.

## Зміни

### 1. Головний бандл: імпорти каркаса без barrel
Каркас, тобто все, що монтується з `App.vue`, імпортує компоненти й composables напряму з файлів. Такий патерн у
проєкті вже є: `List.vue` → `./Card.vue`, `Loader.vue` → `composables/useLoading`.
- `resources/js/App.vue`: `BackToTop`, `Loader`;
- `modules/menu/components/TheSidebar.vue`: `Organization`, `Schedule`, `SocialNetworks`;
- `modules/menu/components/SideMenuModal.vue`: `Organization`; `modules/app/layouts/TheFooter.vue`: `SocialNetworks`;
- `modules/app/components/Organization.vue`: `BaseLine` (зараз `.../components/index`);
- composables у каркасі (`gsap`, `useGsapTransition`, `scrollToTop`, `useModalLock`) імпортуються з `useGsap.ts`,
  `useGsapTransition.ts` тощо, а не з `composables/index.ts`.
Самі barrel-файли лишаються для сторінок. Перевірка: після `npm run build` у `app-*.js` не повинно бути сигнатур
`maps.googleapis`, `ElDatePicker`, `dayjs`, `DOMPurify`, а розмір має помітно зменшитися.

### 2. Шрифт Instrument Sans локально
- `npm install @fontsource/instrument-sans` (400/500/600, `font-display: swap`, unicode-range підмножини). Перед
  використанням API звірити через Context7.
- Імпорт у `resources/js/app.js` (поруч з глобальним CSS Element Plus). З `welcome.blade.php` прибрати `preconnect` і
  `<link>` на `fonts.bunny.net`.
- `Poppins` (`$font-heading`) ніде не завантажується. Це варто знати, але задача його не стосується, тож не чіпаємо.

### 3. Font Awesome → SVG на публічному сайті
- UI-іконки беремо з `@element-plus/icons-vue` + `ElIcon`, як у `BackToTop.vue`/`menu/Card.vue`:
  `fa-bars` → `Menu` (`TopNavbar.vue`, `FixedMainMenu.vue`), `fa-times` → `Close` (`SideMenuModal.vue`),
  `fa-print` → `Printer` (`pages/news/show.vue`).
- Брендові іконки й `fa-adjust` оформлюємо як SVG-компоненти за наявним патерном `modules/app/components/NzUaIcon.vue`:
  instagram (`SocialNetworks.vue`), facebook/telegram/viber (`pages/news/show.vue`), adjust (`AccessibilityPanel.vue`).
  Поточні розміри й кольори з `.fa-*` у scoped-стилях переносимо на нові елементи.
- З `welcome.blade.php` прибрати `all.min.css`; в `admin/layouts/default.blade.php` він лишається.

### 4. Статичні зображення та LCP
- `otherLogo.png` → WebP 248×248 (2× від 124) через GD (`imagewebp`, розширення є локально); імпорт у
  `TheHeader.vue` оновити, старий PNG видалити. Перед видаленням перевірити, що його ніде більше не використовують.
- `bg-image.jpeg` і `header.jpg` → WebP того ж розміру. Шляхи в `App.vue` (`.bg-image`) і `TheHeader.vue` оновити.
- `welcome.blade.php`: `<link rel="preload" as="image" href="/images/body/bg-image.webp" fetchpriority="high">`,
  щоб LCP-фон браузер знаходив уже з HTML.

### 5. Зображення з адмінки: ресайз + WebP
- Залежність `intervention/image` (драйвер GD). API v3 перевірити через Context7.
- Міграція: до `images` додати `thumb_url` (nullable). `width`/`height` уже є.
- `ImageService::syncImages`: після збереження оригіналу
  - записати `width`/`height` оригіналу (зараз лишаються `null`);
  - згенерувати поряд `{uuid}-thumb.webp` (найбільша сторона ≤ 800px, якість ~80) і зберегти `thumb_url`;
  - `deleteOrphans` видаляє й thumb-файл.
- `ImageData`: нове поле `?string $thumbUrl` (камел/снейк — як прийнято в наявних Data-класах); фронтовий
  `ImageType` теж оновити.
- Фронт: `thumb_url ?? url` у прев'ю: `news/Card.vue`, `image/GridImages.vue`, `gallery/MainSwiper.vue`.
  Оригінал лишається в `ImagesLightbox.vue` і на сторінці новини `pages/news/show.vue`. У `MainSwiper` перший слайд
  отримує `fetchpriority="high"`.
- Artisan-команда в `routes/console.php`, у файлі вже є патерн `Artisan::command`, наприклад `images:optimize`:
  проходить записи `disk = public` без `thumb_url`, генерує thumb і заповнює `width`/`height`. Повторний запуск
  безпечний (ідемпотентна). Запускається один раз на сервері після деплою.

### 6. CLS
- Секція «Новини» (`modules/news/components/NewsSection.vue` / `CardList.vue`, `pages/home/index.vue`): поки перше
  завантаження не завершилось, показувати заглушку фіксованої висоти, а не «Новин поки немає». Стан завантаження
  брати з `newsStore`, якщо його там немає — додати прапорець за патерном `galleryStore.isLoading`.
- Сайдбар (`menu/components/List.vue`): поки меню вантажиться, резервувати висоту, щоб `Schedule`/`Organization` не
  стрибали.
- Обидва фікси перевірити в Chrome DevTools (Performance → Layout shifts) на локальній збірці. Секцію з
  найбільшим зсувом виправляти першою.

### 7. Кеш nginx (не в репозиторії, застосовує користувач)
У фінальній відповіді дати готовий блок для `server {}`:
- `/build/` → `Cache-Control: public, max-age=31536000, immutable` (файли з хешем Vite);
- `/storage/uploads/` → 1 рік, immutable (імена з UUID);
- `/images/`, `/fonts/`, favicon → 30 днів;
- HTML лишається `no-cache` (так зараз віддає Laravel).
Після застосування: `nginx -t && systemctl reload nginx`, перевірка через `curl -I`.

## Порядок виконання
1 → 2 → 3 → 4 (фронт, одна зміна за раз, після кожної `npm run build`) → 5 (бекенд + тести) → 6 → 7.
Гілку створити від `main` перед першою правкою (напр. `perf/pagespeed`), назву узгодити з користувачем.

## Verification
- `npm run typecheck`, `npm run build`. Порівняти розмір `public/build/assets/app-*.js` до (804 КБ) і після, а також
  відсутність сигнатур бібліотек (див. п. 1).
- `php artisan test` (зокрема розширити `tests/Feature/Admin/ImageServiceTest.php`: `Storage::fake('public')` +
  `UploadedFile::fake()->image()` → створено thumb, заповнено `width`/`height`/`thumb_url`, orphan видаляє обидва
  файли; тест команди `images:optimize`), `vendor/bin/pint --test`.
- Локально `php artisan serve` + збірка: Lighthouse у Chrome DevTools (mobile/desktop) для головної, `/news`,
  `/news/{slug}`; візуально перевірити іконки, шрифт, лого, фон, слайдер, лайтбокс.
- Після деплою та налаштування nginx повторно запустити PageSpeed для проду (мобільний і десктоп) і порівняти з
  таблицею вище.
- Наприкінці записати повідомлення коміту в `.git/claude-commit-msg.txt` (`perf(site): ... (Task-4)`).

## Відхилення під час виконання

- **Іконки (п. 3).** В `@element-plus/icons-vue` немає гамбургера (`Menu` — сітка квадратів), тому всі 8 іконок
  рендерить один компонент `modules/app/components/FaIcon.vue`. Він використовує контури тієї самої версії Font Awesome
  (5.15.3) з `public/plugins/fontawesome-free/webfonts/*.svg`. Корінь — `<i>`, висота `1em`, колір `currentColor`, тож
  наявні стилі (`font-size`, `color`, `.fa-*`) працюють без змін, і вигляд не змінюється. Градієнт Instagram задається
  `radialGradient` усередині SVG, як у `NzUaIcon.vue`.
- **Прев'ю (п. 5).** Найбільша сторона — 1024px, а не 800: прев'ю показується й у слайдері на головній (430px заввишки
  на всю ширину контенту).
- **CLS (п. 6).** Секцію «Новини» на проді зсуває не сам список, а `MainSwiper` над нею: поки галерея вантажиться,
  там лише рядок «Завантаження галереї...». Тому заглушка слайдера отримала висоту слайдера. Для новин під час
  завантаження замість «Новин поки немає» показується порожній блок тієї ж висоти.
- **Локальний Lighthouse** не запускався: зсуви перевірено вимірюванням геометрії в Chrome у стані «завантажується» і
  «завантажено».
