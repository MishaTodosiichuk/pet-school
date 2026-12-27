# Task-3. Анімації на GSAP, суперечливі місця фронтенду, адаптивність

## Context

Завдання (`_REF/Task-3/task.md`) складається з трьох частин:

1. Покращити UI публічної частини. Усі анімації переробити на GSAP.
2. Знайти суперечливі місця фронтенду й винести їх на рішення.
3. Переглянути всі сторінки на десктопі, планшеті та мобільному.

Зараз анімації в публічній частині (Vue 3, `resources/js`) зроблені трьома різними способами:
- CSS-класи `<Transition name="...">`, причому однаковий `fade` скопійовано в `SideMenuModal.vue` і `ImagesLightbox.vue`;
- inline-стилі й `transitionend` у `menu/composables/useCollapseAnimation.ts`;
- `transition: max-height` в акордеоні та `@keyframes` у трьох компонентах.

`prefers-reduced-motion` ніде не враховано. Плавна прокрутка нативна (`behavior: 'smooth'`) і живе у трьох місцях.

Погоджено з користувачем:
- на GSAP переходять **появи й зникнення** елементів і **нескінченні `@keyframes`**. Короткі hover-переходи кольору та
  тіні лишаються в CSS. Внутрішні анімації Swiper та Element Plus не чіпаємо;
- плавна прокрутка переходить на **GSAP ScrollToPlugin**;
- додаємо нові анімації: **перехід між сторінками**, **появу елементів під час прокрутки**, **появу шапки** під час
  першого завантаження;
- на ширині ≤1024px **бургер з'являється і в TopNavbar** (розв'язання суперечності з меню на планшеті).

Адмінку (Blade + AdminLTE) задача не зачіпає.

## Що знайдено в коді (наявні анімації)

| Де | Що зараз | Чим стане |
|---|---|---|
| `menu/components/SideMenuModal.vue` | CSS `fade` (оверлей) + `slide` (панель, `translateX(-100%)`) | GSAP-хуки: fade + slide-x |
| `menu/components/FixedMainMenu.vue` | CSS `fade-slide` (`translateY(-100%)`) | GSAP-хуки: slide-y |
| `menu/components/Card.vue` + `menu/composables/useCollapseAnimation.ts` | висота через inline-стилі, `transitionend`; `beforeLeave` написаний, але в `Card.vue` не підключений | GSAP-хуки: collapse (висота + opacity) |
| `app/components/BackToTop.vue` | CSS `back-top-fade`, cubic-bezier із «відскоком» | GSAP-хуки: scale-pop (`back.out`), прокрутка через ScrollToPlugin |
| `image/components/ImagesLightbox.vue` | CSS `fade` (копія з SideMenuModal) | GSAP-хуки: fade + легкий scale контейнера |
| `infoPage/components/PageBlockAccordionItem.vue` | `transition: max-height` + зміна `style.maxHeight` у `watch` | `gsap.to(textRef, {maxHeight})`, у `checkTruncation` → `gsap.set` |
| `app/components/Loader.vue` | `@keyframes spinner-spin` | GSAP-tween `rotation: 360, repeat: -1`, fade оверлею |
| `app/components/MapSection.vue` | `@keyframes marker-pulse` | GSAP-timeline `repeat: -1` |
| `pages/news/show.vue` (скелетон) | `@keyframes shimmer` | GSAP-tween `backgroundPosition`, `repeat: -1` |
| `router/router.ts`, `app/components/Pagination.vue`, `BackToTop.vue` | `window.scrollTo({behavior:'smooth'})` / `behavior: 'smooth'` у `scrollBehavior` | спільний `scrollToTop()` на ScrollToPlugin |

Hover-переходи (`transition: 0.3s ease` у TopNavbar, news `Card`, `GridImages`, футері, формах тощо) лишаються в CSS.

## Зміни

### 1. Залежність
`npm install gsap` (у `dependencies`). ScrollTrigger і ScrollToPlugin входять у пакет `gsap`. Реєстрація через
`gsap.registerPlugin(...)`, як вимагає документація (перевірено через Context7, `/websites/gsap`).

### 2. Спільний шар анімацій у модулі `app` (composables)
Нові файли лежать у `resources/js/modules/app/composables/` і експортуються з `composables/index.ts` за наявним
патерном.

- `useGsap.ts`. Єдине місце, де імпортується `gsap` і реєструються `ScrollTrigger` та `ScrollToPlugin`. Тут же
  `isReducedMotion()` (`window.matchMedia('(prefers-reduced-motion: reduce)')`) і спільні константи тривалості та ease
  (`0.3`, `power2.out`, тобто ті самі значення, що зараз у CSS). Решта коду бере `gsap` звідси, а не з пакета
  напряму.
- `useGsapTransition.ts`. Набір JS-хуків для Vue `<Transition :css="false">`: `fade`, `slideX`, `slideY`, `pop`,
  `collapse`. Кожен пресет повертає `{onEnter, onLeave}` (у `collapse` ще `onBeforeEnter`). Хуки викликають `done` в
  `onComplete`, тож Vue коректно знімає елемент. Якщо в користувача ввімкнено reduced motion, тривалість дорівнює 0.
  Цей файл замінює `menu/composables/useCollapseAnimation.ts`: старий composable видаляємо разом з експортом у
  `menu/composables/index.ts`, а заодно зникає баг з непідключеним `beforeLeave`.
- `useScrollTo.ts`. Функція `scrollToTop()` на `gsap.to(window, {scrollTo: 0})`. За reduced motion прокрутка миттєва.
- `useReveal.ts`. Поява елементів під час прокрутки: `useReveal(containerRef, itemSelector, source)`. Працює через
  `gsap.matchMedia()` з умовою `(prefers-reduced-motion: no-preference)` (на reduced motion нічого не ховає) і
  `ScrollTrigger.batch(..., {once: true})` зі stagger. Початковий прихований стан ставить сам JS (`gsap.set`), тож
  без JS контент видно. Після зміни `source` (наприклад, «Показати ще» в пагінації) на `nextTick` обробляються лише
  нові елементи, позначені `data-revealed`. Вже показані не блимають. На `onUnmounted` викликається `mm.revert()`.

У всіх компонентах, де tween запускається з `onMounted`, анімації створюються в `gsap.context(..., rootRef)` або
`gsap.matchMedia()`, а прибираються через `revert()` на `onUnmounted`. Це патерн із GSAP-доків для Vue.

### 3. Переведення наявних анімацій (таблиця вище)
- `SideMenuModal.vue`, `FixedMainMenu.vue`, `BackToTop.vue`, `ImagesLightbox.vue`: `<transition name>` замінюється
  на `<Transition :css="false" @enter @leave>` з пресетами. CSS-класи `*-enter-*` / `*-leave-*` видаляються.
- `menu/components/Card.vue`: пресет `collapse` замість `useCollapseAnimation`.
- `PageBlockAccordionItem.vue`: `maxHeight` анімує GSAP. Рядок `transition: max-height` видаляється, логіка
  `checkTruncation` / `getCollapsedHeight` лишається без змін. Поворот стрілки (`is-rotated`) лишається в CSS, бо це
  клас стану, а не поява чи зникнення.
- `Loader.vue`: оверлей огортається в `<Transition>` із `fade`. Обертання стартує в `onEnter` і вбивається в
  `onAfterLeave`. `@keyframes spinner-spin` видаляється. За reduced motion спінер крутиться далі, бо це функціональний
  індикатор.
- `MapSection.vue`: пульс маркера — це `gsap.timeline({repeat: -1})` на `ref` елемента `.marker-pulse` у
  `gsap.context`. За reduced motion пульсу немає. `@keyframes marker-pulse` видаляється. Окремо перевірити в
  браузері, коли `CustomMarker` монтує вміст (ref може з'явитися пізніше за `onMounted` сторінки).
- `pages/news/show.vue`: shimmer скелетона стартує, коли з'являється блок `.skeleton`, і прибирається разом із ним.
  За reduced motion анімації немає. `@keyframes shimmer` видаляється.
- `router/router.ts`: у `scrollBehavior` при `savedPosition` повертається ця позиція (як зараз), інакше викликається
  `scrollToTop()` і повертається `false`. `Pagination.vue` і `BackToTop.vue` викликають `scrollToTop()`.

### 4. Нові анімації
- **Перехід між сторінками.** `app/layouts/TheMainContent.vue`:
  `<RouterView v-slot="{Component, route}">` → `<Transition mode="out-in" :css="false">` →
  `<div :key="route.path" class="page-view"><component :is="Component"/></div>`. Обгортка потрібна, бо сторінки
  `home`, `gallery`, `contacts` і `page-info` мають кілька кореневих вузлів, а `<Transition>` вимагає один. Ключ
  `route.path`, тому перехід між пунктами меню `/page/{slug}` теж анімується. Наявний `watch` на `route.params.slug` у
  `page-info/show.vue` лишається. Анімація: fade + `y: 12`, з `fade`/`useGsap`.
- **Поява під час прокрутки** (`useReveal`): картки новин (`news/components/CardList.vue`, `article`), фото в
  `image/components/GridImages.vue` (`.image-item`), блоки сторінки (`pages/page-info/show.vue`, `.page-blocks`).
  Джерело для повторної обробки — сам список (`news`, `images`, `blocks`).
- **Шапка.** `app/layouts/TheHeader.vue`: одноразовий timeline в `onMounted`. Логотипи заїжджають з боків, назва
  з'являється з `y`. За reduced motion анімації немає.

### 5. Суперечливі місця фронтенду

**Входять у задачу (вирішено або випливають із переходу на GSAP):**
1. *Меню на планшеті 769–1024px.* Бічне меню (`TheSidebar`) видно лише з 1025px, а бургер є тільки в sticky-панелі
   `FixedMainMenu`, яка з'являється після прокрутки. **Рішення:** у `TopNavbar.vue` з'являється кнопка-бургер
   (`menuStore.openSideMenu()`, як у `FixedMainMenu`) на ширині ≤`$breakpoint-lg`. Щоб у sticky-панелі не було двох
   бургерів, `TopNavbar` отримує prop (наприклад `withBurger`, за замовчуванням `true`), а `FixedMainMenu` передає
   `false`.
2. *Дубль `id="main-navigate"`.* `TopNavbar` рендериться і в контенті, і в `FixedMainMenu`. Коли sticky-панель
   видно, на сторінці два однакові id, а `FixedMainMenu` шукає ціль через `getElementById`. **Рішення:** id лишається
   тільки в екземпляра в `TheMainContent` (той самий prop / окремий атрибут). У `FixedMainMenu` логіка не змінюється.
3. *Дубльований `fade` і непідключений `beforeLeave`.* Закриваються спільним `useGsapTransition`.
4. *Немає `prefers-reduced-motion`.* Закривається шаром з п. 2.

**На рішення (у цій задачі не робимо, поки не погодите):**
5. `resources/views/welcome.blade.php`: шрифти. `$font-heading: 'Poppins'` ніде не підключено (з bunny.net
   вантажиться лише `instrument-sans`), тож заголовки показуються системним sans-serif. У `tailwind.config.js` вказано
   `Figtree`, який теж не підключено. Пропозиція: підключити Poppins (400/600/700), Figtree з конфігу прибрати.
6. `welcome.blade.php`: гілка `@else <style>…</style>` містить вбудований CSS Tailwind **v4** зі стартового шаблону
   Laravel, хоча проєкт на Tailwind v3. Гілка спрацьовує лише без збірки. Пропозиція: видалити.
7. `App.vue`: у `.container-site` два однакові `@media (max-width: $breakpoint-xl)`, перший (`margin: 0 60px`)
   мертвий. У `h3` `clamp(1.255rem, …, 1.25rem)` має мінімум, більший за максимум, тож розмір фактично фіксований.
   До того ж на всіх `h3` висить глобальний `transition`. Пропозиція: прибрати мертвий media, виправити clamp,
   глобальний transition прибрати.
8. `AccessibilityPanel` закоментовано в `App.vue`, але компонент, його стор і стилі `.accessibility-contrast` у
   `App.vue` лишилися. Пропозиція: або повернути панель, або видалити мертвий код (окрема задача).
9. Розмітка з погляду доступності: `NotFound.vue` має `<button>` усередині `<RouterLink>` (вкладені інтерактивні
   елементи). У `GridImages.vue` клікабельний `div` без клавіатури. У `BackToTop.vue` клік висить на обгортці `div`,
   а в `button` немає `type`. Кнопки «поділитися» в `news/show.vue` без `aria-label`. Пропозиція: виправити окремим
   невеликим пунктом.
10. Брейкпоінти, захардкоджені поза `_variables.scss`: `1024px` у `BackToTop`, `1025px` у `TheSidebar`, `510px` у
    `FixedMainMenu`. Пропозиція: перейти на `$breakpoint-*`.

**Рішення щодо п. 5–8 і 10 (2026-12-26, після рев'ю гілки `fix/review-task-4`, D15):**
- п. 5: заголовки на Instrument Sans (`$font-heading`), Poppins не підключаємо; додано насиченість 700 з
  `@fontsource`. `Figtree` у `tailwind.config.js` лишається: його вантажить `layouts/guest.blade.php` для
  auth-сторінок Breeze.
- п. 6: гілку `@else` з CSS Tailwind v4 у `welcome.blade.php` видалено.
- п. 7: два `@media (max-width: $breakpoint-xl)` у `.container-site` злито в один (`width: auto` з першого
  лишився), `h3` — фіксований `1.25rem`, глобальний `transition` прибрано (картки новин і акордеону мають свій).
- п. 8: `AccessibilityPanel`, `accessibilityStore`, тип `AccessibilityState` і стилі `.accessibility-contrast`
  видалено як мертвий код.
- п. 10: `$breakpoint-lg` у `BackToTop`, `$breakpoint-lg + 1` у `TheSidebar`, нова змінна `$breakpoint-xs: 510px`
  у `FixedMainMenu`.

### 6. Перегляд сторінок: десктоп, планшет, мобільний
Сторінки: `/`, `/news`, `/news/{slug}` (зі скелетоном), `/gallery`, `/contacts`, `/page/{slug}` (один блок і
акордеон), 404. Стани: бічне меню, sticky-панель, лайтбокс, «вгору», лоадер, «Показати ще».
Ширини: **1440**, **1024** і **768** (межі планшета), **375** (мобільний), а також **320** для перевірки
горизонтального скролу.

Перевіряємо в Chrome (claude-in-chrome, `resize_window` + скриншоти) на локальному сайті (`APP_URL=http://localhost`,
`npm run dev`).

Підозрілі місця з коду, які треба підтвердити:
- `NotFound.vue` `.button-contacts { width: 363px }`: на 320–375px, імовірно, дасть горизонтальний скрол;
- `news/show.vue` `.news-page__image { height: 450px }` на мобільному;
- `GoogleMap` `h-[450px]` на мобільному;
- скелетон `.skeleton__info` (2×150px + share в одному flex-рядку) на 320px;
- кнопка закриття лайтбокса (`top: 20px; right: 30px`) та висота `.lightbox-container` 70% на мобільному;
- `FixedMainMenu` з `overflow-x: auto` на ≤510px.

Результати записуються в `_REF/Task-3/plan.md`, розділ «Результати перегляду» (сторінка, ширина, проблема).
Явні поломки верстки (горизонтальний скрол, перекриття, обрізаний контент) виправляються в межах задачі за
`.claude/frontend-guidelines.md`: спершу Tailwind, SCSS лише там, де Tailwind не покриває. Решта йде в список
«на рішення».

## Критичні файли
- нові: `resources/js/modules/app/composables/{useGsap,useGsapTransition,useScrollTo,useReveal}.ts`;
- видаляється: `resources/js/modules/menu/composables/useCollapseAnimation.ts`;
- змінюються: `package.json`, `package-lock.json`, `router/router.ts`, `app/layouts/{TheMainContent,TheHeader}.vue`,
  `app/components/{BackToTop,Loader,MapSection,Pagination}.vue`, `menu/components/{SideMenuModal,FixedMainMenu,Card,TopNavbar}.vue`,
  `image/components/{ImagesLightbox,GridImages}.vue`, `news/components/CardList.vue`,
  `infoPage/components/PageBlockAccordionItem.vue`, `pages/{news/show,page-info/show}.vue`, `composables/index.ts`
  модулів `app` і `menu`.

## Перевірка
1. `npm run typecheck`: без помилок.
2. `npm run build`: збірка проходить.
3. `grep -rnE "@keyframes|-enter-active|-leave-active|behavior: 'smooth'" resources/js` нічого не знаходить.
4. У браузері на всіх ширинах із п. 6:
   - бічне меню відкривається й закривається (Esc, оверлей, хрестик), підменю згортається;
   - sticky-панель з'являється після прокрутки;
   - на 769–1024px бургер є у TopNavbar, а в sticky-панелі він один;
   - кнопка «вгору» з'являється і прокручує сторінку;
   - лайтбокс відкривається й закривається;
   - акордеон розгортається, і після повороту або зміни ширини відкритий блок лишається відкритим;
   - лоадер крутиться;
   - маркер карти пульсує;
   - скелетон новини мерехтить;
   - є переходи між сторінками, зокрема `/page/a` → `/page/b`;
   - картки з'являються під час прокрутки, а після «Показати ще» з'являються лише нові.
5. Консоль браузера без помилок і попереджень GSAP чи Vue (`read_console_messages`).
6. Reduced motion (вручну, бо розширення не емулює): у macOS увімкнути «Зменшити рух». Анімації появи, пульсу й
   shimmer зникають, прокрутка миттєва, а меню й лайтбокс працюють без анімації.
7. `php artisan test` не потрібен, бо бекенд не змінюється.

Після змін записати повідомлення коміту в `.git/claude-commit-msg.txt` за правилами CLAUDE.md
(наприклад `feat(site): move public-site animations to GSAP, add page and scroll reveal transitions (Task-3)`).
Поточна гілка `main`, тож перед комітом людиною уточнити гілку.

## Результати перегляду

Сайт перевірено локально (`http://localhost`, dev-сервер Vite). Сім сторінок (`/`, `/news`, `/news/{slug}`,
`/gallery`, `/contacts`, `/page/istoriia-zakladu-osviti`, 404) завантажувалися в iframe шириною 1440, 1024, 768, 375
і 320. На кожній вимірювалося, чи `scrollWidth` документа перевищує ширину екрана.

| Сторінка | Ширина | Проблема | Стан |
|---|---|---|---|
| 404 | 320 | горизонтальний скрол +21px: кнопка «Перейти на головну» має `width: 363px` | виправлено: ширину обмежує посилання (`width: 100%; max-width: 363px`), на 1440 кнопка, як і раніше, 363px |
| решта 34 поєднання сторінок і ширин | — | горизонтального скролу немає | — |

Межі меню звірено за точною шириною:
- з 1025px видно бічне меню, бургера немає;
- на 769–1024px бургер є в TopNavbar, sticky-панелі вгорі сторінки немає;
- на ≤768px TopNavbar прихований, а sticky-панель із бургером видно одразу.

Окремо `id="main-navigate"` на сторінці один і тоді, коли sticky-панель видно.

Візуально (скриншоти 375 і 900px):
- головна, новина й лайтбокс галереї на мобільному без поломок;
- фото новини на мобільному лишається заввишки 450px (`object-fit: cover`). Це не поломка, але кандидат на рішення.

Не перевірено локально:
- **пульс маркера карти**. Ключ Google Maps не дозволений для `localhost` (`RefererNotAllowedMapError`), тому карта й
  маркер не рендеряться;
- **рух shimmer скелетона**. Новина вантажиться за частку секунди. Підтверджено лише, що tween стартує:
  `background-position: -468px`;
- **«Зменшити рух»**. Розширення Chrome його не емулює, перевіряти вручну в налаштуваннях macOS.

Під час перевірки знайдено й виправлено баг:
- з початкового `max-height: none` GSAP не виставляв `maxHeight` числом, тому акордеон показувався розгорнутим;
- тепер значення передаються рядком з `px`.
