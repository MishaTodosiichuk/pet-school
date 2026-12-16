# Рев'ю гілки `feat/update-frontend-architecture` (Task-1, Task-2)

Дата: 2026-12-15. База: `main` (merge-base `bbfd731`), 25 комітів, 324 файли.

> **Поточний стан (2026-12-16): усі пункти рев'ю закрито.** Виправлено B1–B3, S1–S8, S10–S13, D1–D25, H1–H5,
> F1–F25, P1–P15. Без зміни коду лишились: S9 (рекомендація щодо обсягу гілки) і D6 (дублювання властивості
> репозиторію потрібне для типізації, див. «Порція 4»). P8 закрито відновленням видалених новин і сторінок в
> адмінці. Повний набір — 190 тестів, `php artisan test --parallel`, Pint і збірка фронтенду проходять. Таблиця
> «Підсумок», «Порядок виправлення» й «Що не перевірено» нижче описують стан на момент рев'ю; статус кожного пункту —
> у примітці під його розділом.
Метод: построкове читання диффу й підсумкового коду без запуску тестів: PHP (`app/`, `routes/`, `config/`,
`database/`), Blade адмінки, усі Vue/TS-модулі й сторінки, `public/js|css`, усі змінені тести, хуки `.claude/hooks`
і `.githooks`, CI. Факти бібліотек звірено з документацією Laravel 13 (Context7). Окремі твердження перевірено без
тестового набору: семантику PHP для B1 — `php -r`, поведінку валідатора й імен файлів для B2/B3 — `artisan tinker`
на тимчасових файлах у scratchpad. Поведінку на `main` звірено через `git show main:<файл>`.

Завдання:
- **Task-1**: перевірити проєкт на відповідність правилам і написати `plan.md` з тим, що й як виправляти. Гілка,
  крім плану, виконала весь план (сервісний шар, DTO, UUID-міграція, фронтенд, інфраструктура комітів). У `plan.md`
  записано, що власник ці етапи погодив.
- **Task-2**: оновлювати блоки сторінки на місці, а не перестворювати їх.

## Підсумок

| Рівень | Кількість | Коротко |
|---|---|---|
| **Блокери** | 3 | 500 на формі сторінки після помилки валідації (Task-2); stored XSS через файл блоку (`.html`/`.svg`); stored XSS через зображення з клієнтським розширенням |
| **Суттєве** | 13 | Синхронізація блоків без транзакції й з неправильним порядком роботи з файлами; дубльований id блоку; порушення шарів між доменами; правило AGENTS.md щодо `User`; фальшиві значення й фіктивні тести; міграція не атомарна; три регресії публічного сайту (контакти порожні, фільтр новин «перетікає» на головну, помилки запиту новини не обробляються) |
| **Дрібниці** | 50+ | DRY/KISS/SOLID, мертвий код, плейсхолдери, типи TS, a11y, хуки комітів |
| **Наявні раніше (не з цієї гілки)** | 15 | Перелічено окремо, щоб не плутати з регресіями |

Task-2 по суті виконано: блок з id своєї сторінки оновлюється на місці, `created_at` і `uuid` зберігаються, чужий id
створює новий блок, `old_file` більше не довіряється, сценарії покрито тестами. Але в задачі є блокер B1 і суттєві
пункти S1–S3. Мерджити гілку можна після виправлення B1–B3 і регресій S10–S12 (на 2026-12-16 виправлено — див.
«Поточний стан» угорі).

---

## Блокери

### B1. Форма сторінки падає з 500 після будь-якої помилки валідації, якщо в ній є блок без id (Task-2, регресія)

> **Статус: виправлено.** `data_get($block, 'id')`; тести `test_create_form_is_shown_again_with_entered_blocks_after_validation_error`, `test_edit_form_keeps_block_ids_and_new_blocks_after_validation_error` (обидва падали до виправлення).

`resources/views/admin/includes/form/page-block-item.blade.php:27`

```php
$blockId = old("{$oldPrefix}.id", $blockData['id'] ?? $block?->id);
```

Після помилки валідації `form.blade.php:62-65` бере блоки з `old('blocks')`, тобто `$block` — **масив**. У нового
блоку (форма створення, або блок, доданий кнопкою «+» на редагуванні) ключа `id` немає. Тоді `??` обчислює праву
частину `$block?->id` на масиві, і PHP видає `Warning: Attempt to read property "id" on array`. Перевірено:

```
$ php -r '... $id = $blockData["id"] ?? $block?->id;'
ERR: Attempt to read property "id" on array
```

Laravel перетворює warning на `ErrorException`, тож рендер Blade дає 500, а введене адміном пропадає.

Як відтворити: `admin/page/create` → назва з 2 символів (або файл `.txt`) + будь-який блок → «Зберегти» → 500.
Або: редагування сторінки → «+» новий блок → недопустимий файл → 500.

Рядок 13 того самого файлу такої проблеми не має, бо там `$block?->{$fieldName}` стоїть **ліворуч** від `??`
(isset-семантика). Тести це пропустили: `test_page_requires_title` перевіряє лише `assertSessionHasErrors` і не
відкриває форму повторно, а в запиті немає блоків.

**Виправлення:** `$blockId = old("{$oldPrefix}.id", data_get($block, 'id'));`. `data_get` однаково працює і з
масивом, і з `PageBlockData`. Додати тест: POST `admin.page.store` з помилкою й блоком без id →
`followingRedirects()` → `assertOk()`.

### B2. Файл блоку сторінки перевіряється лише за розширенням від клієнта: HTML/SVG зберігається як `.html`/`.svg` (безпека, stored XSS)

> **Статус: виправлено.** Розширення й MIME-типи — константи `PageServiceInterface::BLOCK_FILE_EXTENSIONS` / `BLOCK_FILE_MIME_TYPES`; правило `extensions` + `mimetypes` + `max:10240` в обох запитах; `PageService::storeBlockFile()` зберігає під випадковим іменем із розширенням із білого списку (інакше відмова). `mimetypes` замість `mimes`, бо справжні docx/xlsx finfo часто розпізнає як `application/zip` (старий `store()` клав такі як `.zip`). Тести на справжніх файлах: HTML/SVG під `.pdf` → 422; pdf і docx-як-zip приймаються й лягають як `.pdf`/`.docx`.

`app/Http/Requests/Page/StoreRequest.php:32`, `app/Http/Requests/Page/UpdateRequest.php:34-38`,
`app/Services/Page/PageService.php:102,111`

```php
'blocks.*.file' => ['nullable', 'file', 'extensions:pdf,doc,docx,xls,xlsx'],
...
$uploadedFile->store(self::BLOCK_FILES_DIRECTORY, 'public');
```

Комміт `b4d3719` цієї гілки замінив `mimes:` на `extensions:`. Документація Laravel 13: *«You should never rely on
validating a file by its user-assigned extension alone… always used in combination with the mimes or mimetypes
rules»*. `store()` дає ім'я через `hashName()`, а розширення в ньому вгадується **за вмістом**.

Перевірено на реальних файлах (валідатор і `UploadedFile` Laravel через `artisan tinker`, не тести):

| Завантажено як | Вміст | Правило гілки | Розширення в `hashName()` |
|---|---|---|---|
| `doc.pdf` | `<html><script>…` | **PASS** | **`html`** |
| `doc.pdf` | `<svg><script>…` | **PASS** | **`svg`** |
| `evil.pdf` | `<?php …` | **PASS** | порожнє (MIME `text/x-php` не має відповідника) |
| `evil.pdf` | `<?php …` + `mimes:pdf,…` | **FAIL** | — |

Отже, `.php` на диск не потрапить і RCE через цей шлях не підтверджується. Зате HTML/SVG з `<script>` лягає в
`storage/app/public/page-blocks/<hash>.html` і відкривається як `https://<сайт>/storage/page-blocks/<hash>.html`
(сервер віддає `text/html` за розширенням) — на **тому самому домені**, що й адмінка. Це stored XSS: посилання на
такий «документ» відкриває адмін, і скрипт від його сесії читає CSRF-токен зі сторінок адмінки та виконує будь-які
дії в ній. Завантажити такий файл може лише користувач адмінки, але скомпрометований або неуважний обліковий запис
дає захоплення адмінки інших.

**Виправлення:** `['nullable', 'file', 'max:10240', 'extensions:pdf,doc,docx,xls,xlsx', 'mimes:pdf,doc,docx,xls,xlsx']`
(перевірено: PHP-вміст із `mimes` → FAIL). Якщо `mimes` відхиляє справжні `docx`/`xlsx` (через що, ймовірно, його й
прибрали), використати `mimetypes:application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,…`
і зберігати під іменем із **білого списку** розширень (`storeAs(dir, Str::uuid().'.'.$validatedExt)`), а не через
вгадане. Тест: `UploadedFile::fake()->createWithContent('doc.pdf', '<html><script>')` → 422.

### B3. Зображення зберігаються з розширенням від клієнта: PNG, названий `x.html`/`x.svg`, стає `.html`/`.svg` (безпека, stored XSS)

> **Статус: виправлено.** `Str::uuid().'.'.$file->extension()` (розширення за вмістом); тест `test_uploaded_image_extension_comes_from_its_content_not_from_client_name` на справжньому PNG з іменем `x.html` (падав до виправлення).

`app/Services/Image/ImageService.php:41`

```php
$filename = Str::uuid().'type'.$file->getClientOriginalExtension();
```

Правило `images_uploads.*` (`image|mimes:jpg,jpeg,png,webp`) перевіряє **вміст**, а розширення файлу береться від
клієнта. Перевірено (`artisan tinker`): справжній PNG із дописаним `<script>`, названий `x.html` або `x.svg`, —
**PASS**, `getClientOriginalExtension()` = `html`/`svg`, тож файл ляже як `uploads/<table>/<uuid>/<uuid>.html` на
публічному диску й відкриється як HTML на домені сайту (stored XSS, як у B2). Імена `x.php`/`x.phtml` — **FAIL**:
Laravel сам блокує PHP-розширення (`shouldBlockPhpUpload`), тому RCE тут не підтверджується. Код походить зі старого
`ProcessesImagesTrait`, але гілка переписала його в новий `ImageService`, тож це вже код гілки. Документація Laravel:
`getClientOriginalExtension` *«considered unsafe»*, слід брати `extension()` / `hashName()`.

**Виправлення:** `$filename = $file->hashName();` (або `Str::uuid().'.'.$file->extension()`). Тест:
`UploadedFile::fake()->image('x.html')` → збережений URL закінчується на `.png`/`.jpg`, а не на `.html`.

---

## Суттєве

### S1. `syncBlocks()` без транзакції, а файли видаляються до того, як збережено базу (Task-2)

> **Статус: виправлено.** `PageService::saveWithBlocks()`: нові файли зберігаються до транзакції, сторінка й блоки пишуться в одній `DB::transaction`; якщо вона впала — нові файли прибираються, виняток летить далі; файли прибраних і замінених блоків видаляються лише після успішного збереження (`syncBlocks()` повертає їх списком). Тести `test_failed_update_keeps_page_blocks_and_files_unchanged`, `test_failed_create_leaves_no_page_and_no_files` (падали на старій логіці).

`app/Services/Page/PageService.php:73-116`

- Спочатку видаляються прибрані блоки (рядки 83-88) разом із файлами, потім у циклі оновлюються й створюються
  інші. Якщо на N-му блоці буде виняток (диск, БД, unique), сторінка лишиться наполовину збереженою, а файли
  видалених блоків уже зникнуть.
- Під час заміни файлу (рядки 109-111) старий файл видаляється **до** збереження нового й до `updateBlock`. Якщо
  `store()` або `update` впаде, блок у БД посилатиметься на файл, якого вже немає.

`plan.md` Task-2 відмовився від транзакції, бо «у проєкті їх ніде немає». Але AGENTS.md (розділ «Сервісний шар»,
п. 3) прямо називає транзакції підставою для доменного методу сервісу, і тут кілька записів у кількох таблицях —
типовий випадок для неї.

**Виправлення:** обгорнути `update()`/`create()` сторінки разом із блоками в `DB::transaction()`. Шляхи файлів, які
треба видалити, збирати в масив і видаляти **після** коміту (`DB::afterCommit` або після повернення з транзакції).
Новий файл зберігати до транзакції, а якщо транзакція впала, прибрати його.

### S2. Дубльований `id` у запиті мовчки «з'їдає» блок (Task-2)

> **Статус: виправлено.** `'blocks.*.id' => ['nullable', 'integer', 'distinct']`; тест `test_update_rejects_the_same_block_id_twice` (падав без правила).

`app/Http/Requests/Page/UpdateRequest.php:28`, `PageService.php:90-115`

Якщо `blocks[0][id]=5` і `blocks[1][id]=5`, обидва рядки оновлюють блок 5 (переможе останній), і одного блоку
стане менше. Через форму так не вийде, але валідатор цього не тримає.

**Виправлення:** `'blocks.*.id' => ['nullable', 'integer', 'distinct']`.

### S3. Мертвий `old_file`: сервіс його ігнорує, але форма й тест його закріплюють (Task-2, KISS)

> **Статус: виправлено.** `$oldFileName` і прихований інпут прибрано з `fields/documents.blade.php`; тест форми тепер перевіряє посилання на поточний файл і відсутність `[old_file]` (падав на старій розмітці). Тест `test_submitted_old_file_is_not_stored_as_block_file` лишився: він захищає від підробленого запиту.

`resources/views/admin/includes/form/fields/documents.blade.php:3,17`, `tests/Feature/Admin/PageControllerTest.php:57`

Прихований `old_file` і далі виводиться й надсилається, хоча правило валідації прибрано, а сервіс поле не читає.
Тест `test_edit_form_renders_all_blocks_in_sort_order` прямо перевіряє `name="blocks[1][old_file]"`, тобто
закріплює мертву розмітку. `plan.md` свідомо лишив інпут («окрема дрібна чистка»), але тоді не варто фіксувати
його тестом.

**Виправлення:** прибрати `$oldFileName` та інпут (поле `documents` використовує лише цей модуль) і рядок 57 тесту.

### S4. Майже всі тести адмінки надсилають неіснуючу дію `save_and_close`

> **Статус: виправлено.** Усі 21 виклик надсилають `CrudActions::SAVE_AND_CLOSE`.

21 виклик у `tests/Feature/Admin/{News,Page,Contact,Menu,PhotoGallery}ControllerTest.php`: `'redirect_after' => 'save_and_close'`.
Константа — `CrudActions::SAVE_AND_CLOSE = 'save-and-close'` (дефіси). Тести проходять лише тому, що невідоме
значення потрапляє в `default` гілку `match` у `RedirectsAfterSave` (редирект на index). Справжня кнопка «Зберегти
та закрити» окремо не тестується, а якщо змінити `default`, впадуть 21 тест без реальної причини.

**Виправлення:** `CrudActions::SAVE_AND_CLOSE` у тестах замість рядка.

### S5. Порушення шарів між доменами: сервіс одного домену ходить у репозиторій іншого

> **Статус: виправлено.** Опції сторінок і перевірка існування сторінки — `PageServiceInterface::getOptions()` / `findExistingId()`; `IntegrateManagerMenu` і `MenuController` звертаються до них через інтерфейс. Публічний пошук пункту меню зі сторінкою — `MenuServiceInterface::getWithPublishedPageBySlug()` (API `PageController` використовує його). `MenuService` більше не тримає `PageRepository`, `PageService` — `MenuRepository`; циклу між сервісами немає. Поведінку покривають наявні тести форми меню й API сторінки.

- `app/Services/Menu/MenuService.php:23,56,67` → `PageRepository` (опції сторінок, перевірка сторінки);
- `app/Services/Page/PageService.php:27,62` → `MenuRepository` (публічний endpoint сторінки за slug меню).

Водночас `NewsService`/`PhotoGalleryService` звертаються до зображень через `ImageServiceInterface`, тобто в
проєкті два різні патерни. Між `MenuService` і `PageService` до того ж виходить циклічна залежність через
репозиторії. AGENTS.md («Підключення сервісу лише через інтерфейс») і DIP: сусідній домен — через його інтерфейс.

**Виправлення:** опції сторінок і `findLinkedPageId` — методи `PageServiceInterface`; пошук пункту меню зі
сторінкою — метод `MenuServiceInterface` (або перенести `getInfoByMenuSlug` у `MenuService`, бо повертає він
`MenuData`).

### S6. Інтерфейси сервісів повертають базовий `Data`, а реалізації приймають будь-яку `Model`

Усі `*ServiceInterface` (`create/update/show`) мають `: Data` і `@return XxxData` лише в PHPDoc. Реалізації
(`NewsService::show(Model $model)`, `update(Model $model, Data $data, …)`) приймають будь-яку модель і будь-який DTO:
`NewsService::update($page, $menuData)` пройде перевірку типів. Причина в тому, що `BaseService` повертає `Data`,
а PHP не дає звузити тип успадкованого методу без його перевизначення. AGENTS.md вимагає «один DTO-клас», а не
базовий.

**Виправлення:** параметр звузити не можна: `show(News $news)` поверх `BaseService::show(Model $model)` дає
fatal error (параметри нащадка мають бути не вужчими, перевірено `php`). Звужувати можна лише тип повернення.
Інтерфейси вже мають конкретні параметри, тож IDE ловить чужу модель під час виклику через інтерфейс.

> **Статус: виправлено (типи повернення).** Інтерфейси Contact, Feedback, Menu, News, Page, PhotoGallery повертають
> свій DTO (`NewsData` тощо) замість `Data`; News/Page/PhotoGallery звузили тип у своїх перевизначеннях, а
> Contact/Feedback/Menu отримали однорядкові перевизначення методів інтерфейсу через `parent::`. PHP тепер перевіряє
> тип повернення під час виконання. Параметри реалізацій лишаються `Model`/`Data` — обмеження мови.

### S7. AGENTS.md вимагає сервіс і для `User`, але Breeze-контролери працюють з моделлю напряму

> **Статус: виправлено.** `UserRepository` (+ `forceUpdate()` для `remember_token`/`email_verified_at`), `UserData`, `UserServiceInterface`/`UserService` (`updatePassword`, `resetPassword` з подією `PasswordReset`, `markEmailAsVerified` з подією `Verified`), singleton в `AppServiceProvider`. `PasswordController`, `NewPasswordController`, `VerifyEmailController` працюють через інтерфейс. Мертві `RegisteredUserController`, `auth/register.blade.php`, закоментовані маршрути й `ProfileUpdateRequest` видалено. Тести скидання пароля посилено (новий пароль, `remember_token`, подія), додано тест повторного підтвердження email.

`AGENTS.md:73` («включно з `User` (auth-контролери Breeze теж працюють через сервіс)»), а
`app/Http/Controllers/Auth/NewPasswordController.php:46-49` (`forceFill()->save()`),
`PasswordController.php:23` (`update()`), `RegisteredUserController.php:39` (`User::create`). `plan.md` (3.2)
рекомендував записати виняток для Breeze, але ні виняток, ні `UserService` не зроблено. Правило формально
порушене.

**Виправлення:** або виняток в AGENTS.md (рекомендовано: вендорний скафолдинг), або `UserServiceInterface`.
`RegisteredUserController` — мертвий код (маршрути закоментовано в `routes/auth.php:15-18`), його можна видалити.

### S8. Міграція UUID переносить файли на диску й не атомарна

> **Статус: виправлено.** Міграція ще не виконувалась на сервері (є лише в цій гілці, деплой — з `main`), тож правилась на місці. Кожен крок перевіряє, чи вже зроблений (`hasColumn`, `whereNull('uuid')`, `hasIndex`); файл, уже перенесений до збою, лише отримує новий URL; `up()` переносить тільки числові теки, `down()` — тільки UUID-теки. Окрема знахідка: на MySQL `19 = '019b…'` істинне (перевірено в Docker), тож повторний `up()` переніс би файли новини з UUID-текою в теку новини з id 19 — виправлено перевіркою `ctype_digit`. Коментар про `ProcessesImagesTrait` замінено на `ImageService::syncImages()`, нагадування про бекап — у docblock. Тести: повторний `up()` нічого не змінює, `up()` дозбирує напівзроблене, UUID-тека не плутається з id; усі тести міграції пройдено й на MySQL.

`database/migrations/2026_12_15_100000_add_uuid_to_public_models.php`

- `up()` по черзі змінює схему трьох таблиць і переносить файли. У MySQL DDL комітиться автоматично. Якщо щось
  упаде посередині, повторний `migrate` впаде на «column already exists», а частина файлів уже буде в нових теках.
  Ідемпотентності немає (`Schema::hasColumn`, пропуск рядків з уже заповненим `uuid`).
- Переміщення файлів у міграції — незворотна операція з продакшн-даними поза БД. `down()` є, але відпрацює лише
  тоді, коли `up()` пройшов повністю.
- Коментар у рядку 19 посилається на видалений `ProcessesImagesTrait`.

**Виправлення:** перевірки `hasColumn`/`whereNull('uuid')`, щоб міграцію можна було запустити повторно; перед
деплоєм — бекап `storage/app/public/uploads` і БД (записати в опис MR); оновити коментар.

### S9. Обсяг і склад гілки

> **Статус: рекомендація, кодом не виправляється.** Переписувати історію запушеної гілки правила проєкту забороняють. Для наступних задач — менші MR (одна задача — один MR) і повідомлення комітів за форматом changelog (перевіряє `.githooks/commit-msg`).

- `Task-1/task.md` вимагає лише `plan.md`. Гілка виконала весь план: 324 файли, бекенд, фронтенд, міграція,
  інфраструктура. Погодження етапів записано в `plan.md`, але такий MR практично неможливо відрев'ювити як одне
  ціле, а регресії B1–B3 якраз сховались у ньому.
- У гілці є коміти до Task-1 з повідомленнями не за форматом CLAUDE.md (`fix`, `update packages`,
  `Updated file request validation`, `Updated frontend architecture…`). Саме `b4d3719` вніс B2.

**Рекомендація:** розбити на MR за етапами `plan.md` (правила/інфраструктура → Pint → баги й тести → фронтенд →
сервісний шар по модулях → UUID → Task-2). Якщо гілка йде одним MR, у описі перелічити етапи й ризики (S8, B2).

### S10. Сторінка «Контакти» показує порожні поля при першому відкритті (регресія фронтенду)

> **Статус: виправлено.** Шаблон читає `contact?.…` реактивно; `getContact()` перенесено з `ContactFormSection` в `ContactBlock` (`onMounted`). Перевірено в браузері: прямий захід на `/contacts` — усі сім полів заповнені.

`resources/js/modules/contact/components/ContactBlock.vue` (setup), `ContactFormSection.vue` (`onMounted` →
`getContact()`), `resources/js/pages/contacts/index.vue`

```ts
const { code_edrpou = '', zip_code = '', … } = contact.value || {}
```

Деструктуризація `contact.value` у `setup` знімає реактивність: значення беруться один раз. `ContactBlock` монтується
**до** того, як `ContactFormSection` у своєму `onMounted` завантажить контакти, тож за прямого заходу на `/contacts`
усі сім полів порожні. Заповняться вони лише після переходу на іншу сторінку й назад (стор уже заповнений). На
`main` сторінка читала `contact?.code_edrpou` у шаблоні реактивно (`git show main:resources/js/pages/contacts/index.vue`).
Окремо: завантажувати контакти — відповідальність сторінки або `ContactBlock`, а не форми зворотного зв'язку (SRP).

**Виправлення:** у шаблоні `contact?.code_edrpou` (або `computed`/`storeToRefs`), `getContact()` викликати в
`ContactBlock` чи на сторінці, прибрати з `ContactFormSection`.

### S11. Фільтр дат зі сторінки «Новини» перетікає на головну (регресія фронтенду)

> **Статус: виправлено.** Головна викликає `getNews(1, false, null)` — фільтр дат скидається. Перевірено в браузері: фільтр на `/news` (0 новин) → перехід на головну → `filters.dates = null`, 10 новин.

`resources/js/modules/news/stores/newsStore.ts:24-48`, `resources/js/pages/home/index.vue` (`getNews()`),
`resources/js/pages/news/index.vue`

Головна й `/news` тепер користуються одним станом `news` і одним `filters.dates`. Головна викликає `getNews()` без
`dates` (`undefined`), а стор тоді **лишає** попередній фільтр. Сценарій: на `/news` обрати період → перейти на
головну → блок «Новини» показує відфільтрований список, а якщо за періодом нічого немає, то текст «за заданими датами
нічого не знайдено» на головній. Після «Показати ще» на `/news` головна покаже й дописані сторінки. На `main` головна
мала окремий запит без фільтрів і окремий стан (`news` проти `allNews`).

**Виправлення:** головна передає явно `getNews(1, false, null)` або має окремий стан/дію `getLatestNews()`.

### S12. Помилка запиту однієї новини не обробляється (регресія фронтенду)

> **Статус: виправлено.** `useRequest` ловить помилку, логує й повертає `null`; стор скидає попередню новину перед запитом; `show.vue` за `null` показує маршрут `not-found` зі збереженням адреси. Перевірено в браузері: `/news/neisnuyucha-novyna` → «404 - Сторінку не знайдено», без unhandled rejection. Перенесення helper в `modules/app` (DRY з `useLoading().wrap`) не робилось — окремий пункт.

`resources/js/modules/news/composables/useRequest.ts`, `pages/news/show.vue:21`

`useRequest` має `try/finally` без `catch`. На `main` аналогічний `_wrapRequest` ловив помилку й повертав `null`.
Тепер на неіснуючий або знятий з публікації slug `getNewsBySlug` кидає виняток в `onMounted`: виходить unhandled
rejection, а користувач назавжди бачить скелетон завантаження замість 404.

**Виправлення:** `catch` → `null` і перехід на `not-found`; helper перенести в `modules/app/composables` (поруч уже є
`useLoading().wrap`, що робить те саме — DRY).

### S13. Фіктивні тести публічних сторінок і тест кешу на моках

> **Статус: виправлено.** `RenderAllPagesTest` — два тести: SPA віддає `welcome` на публічні адреси, і catch-all не перехоплює API (непублікована новина: SPA 200, API 404). Тест кешу на моках видалено. Random-images перевіряє 10 різних картинок і поля `url`, `alt`, `width`, `height`.

- `tests/Feature/RenderAllPagesTest.php`: усі 6 тестів (`/news`, `/news/{slug}`, `/page/{slug}` тощо) отримують 200
  від SPA catch-all `/{any}` (`routes/web.php:8-10`), який віддає `welcome` на **будь-який** шлях. Фікстури (новина,
  меню, сторінка) на результат не впливають: `/news/neisnuiuchyi-slug` теж дасть 200. Це той самий фіктивний
  патерн, який `plan.md` знайшов для галерей.
- `tests/Feature/Admin/PublicApiControllerTest.php` → `test_increment_news_views_updates_database_and_uses_cache`:
  `Cache::spy()` підміняє кеш, а `Cache::shouldReceive('has')->andReturn(true)` перевіряє поведінку мока, а не
  кешу. Реальну логіку перевіряє лише наступний тест (`…only_after_a_day`). Тест-дублікат можна видалити.
- `test_get_random_images_returns_success` перевіряє лише статус 200, без кількості (10) і полів.

**Виправлення:** публічні сторінки перевіряти через API (`getJson`), а `RenderAllPagesTest` звести до одного тесту
«SPA віддає `welcome`»; тест на моках видалити; у random-images перевірити `assertJsonCount(10, 'data')` і ключі.

---

## Дрібниці (DRY / KISS / SOLID / Laravel)

| # | Де | Що | Як виправити |
|---|---|---|---|
| D1 | `app/Http/Controllers/Admin/Concerns/RedirectsAfterSave.php:15` | `?string $action` приймає `$request->input('redirect_after')`; на `redirect_after[]=x` буде TypeError і 500 | `$request->string('redirect_after')->value()` або правило `in:` у запитах |
| D2 | `app/Http/Controllers/Admin/Concerns/CrudActions.php` | Клас констант лежить у `Concerns` (там трейти) | Перенести, наприклад, у `App\Http\Controllers\Admin\CrudActions` або в enum `CrudAction` |
| D3 | `app/Managers/BaseIntegrateManager.php:177` | `method_exists($this, 'getDynamicRelation')` завжди true: метод оголошено в базовому класі | `$this->getDynamicRelation()` |
| D4 | `app/Repositories/BaseRepository.php:41-51` | Без пошуку сортує лише nestedset (Menu); решта списків без `ORDER BY`, порядок пагінації не визначений | `->latest('id')` за замовчуванням, `defaultOrder` — перевизначенням у `MenuRepository` |
| D5 | `BaseRepository.php:44` | `LIKE` по `id` (integer): у MySQL працює, у PostgreSQL — помилка; `%`/`_` з пошуку не екрануються | Для `id` — `where('id', (int) $search)`, коли рядок числовий; екранувати `%_` |
| D6 | Усі сервіси (`ContactService.php:13`, `ImageService.php:18`, …) | Репозиторій зберігається двічі: `$repository` у батька й `$xxxRepository` у нащадка | Прийнятно; або `@property` / getter з конкретним типом |
| D7 | `app/Services/News/NewsService.php:91-96` | `Cache::has` + `Cache::put` — не атомарно, у гонці можна зарахувати два перегляди | `if (Cache::add($key, true, now()->addHours(…))) { increment }` |
| D8 | `app/Repositories/MenuRepository.php:43` | `orderBy('sort_order')` дублює сортування, вже вбудоване в `Page::blocks()` (`Page.php:21`) | Прибрати з репозиторію |
| D9 | `app/Http/Requests/Page/{Store,Update}Request.php` | Правила `blocks.*.images*` нікому не потрібні: сервіс зображення блоків не обробляє, а запит приймає довільні завантаження | Видалити правила |
| D10 | `app/Http/Requests/PhotoGallery/UpdateRequest.php:29` | `'unique:photo_galleries,key,'.$galleryId` — склеювання рядка (через такий самий спосіб уже був баг у Contact) | `Rule::unique('photo_galleries', 'key')->ignore($galleryId)`, як у News/Menu |
| D11 | `resources/views/admin/includes/table.blade.php:115` vs `buttons/actions/publish.blade.php:6` | URL публікації складається в JS рядком, а правильний `data-url` з `route()` ніде не читається | `const url = $checkbox.data('url')`; прибрати конкатенацію |
| D12 | `form.blade.php:113-184`, `fields/select.blade.php:42-56`, `table.blade.php:102-132`, `fields/images.blade.php:35`, `public/js/admin.js:30` | Inline JS (блоки `<script>`, `onclick`) лишився в партіалах; `plan.md` (етап 7) пише, що inline-скрипти винесено, але винесено лише layout | Перенести в `public/js/admin.js`, обробники — делегуванням |
| D13 | `public/js/admin.js:19-38` | «×» на прев'ю нового зображення прибирає лише картинку, файл лишається в `<input type=file>` і все одно завантажиться. Після повторного вибору файлів старі прев'ю лишаються | Перебудовувати `input.files` через `DataTransfer` або чистити контейнер на `change` (до гілки «видалення» теж не працювало, але `plan.md` пише «прев'ю додається й видаляється» — це вводить в оману) |
| D14 | `app/Managers/IntegrateManagerFeedback.php:39,46,53,60` | Плейсхолдери скопійовано з контактів («Введіть код» для ПІБ, «поштовий індекс» для email) | Виправити або прибрати (форма лише для перегляду) |
| D15 | Змінені PHP-файли без `declare(strict_types=1)`: `AppServiceProvider`, усі `Admin/*Controller`, `API/*Controller`, `Managers/*`, `CrudActions` | AGENTS.md: «Strict types where possible»; `plan.md` 4.2: додавати у файли, що переписуються. Контролери й менеджери переписано суттєво | Додати при наступному дотику до файлу |
| D16 | `.agents/skills/…/SKILL.md` і `.claude/skills/…/SKILL.md` | Два ідентичні файли (DRY): з часом розійдуться | Лишити один, другий — симлінк або посилання |
| D17 | `.github/workflows/dev_deploy.yml:39-41` | `vars.*` → `secrets.*`: якщо секретів у GitHub не створено, у `.env` потраплять порожні ключі й reCAPTCHA/карта зламаються без помилки деплою | Перевірити наявність `DEV__RECAPTCHA_*`, `DEV__MAPS_API_KEY` у Secrets |
| D18 | `app/Http/Controllers/API/NewsController.php:36` | `['status' => '200']` — статус рядком у тілі відповіді, який дублює HTTP-код | `response()->noContent()` (фронт тіло не читає) |
| D19 | `routes/api.php:14` | `GET /api/news` змінив поведінку (раніше без фільтрів, тепер з ними), `GET /api/news-all-data` видалено. Для SPA узгоджено, але для сторонніх споживачів це breaking change | Записати в changelog/опис MR |
| D20 | `routes/api.php:31` | Порожня група `auth:sanctum` | Видалити |
| D21 | `app/Services/PhotoGallery/PhotoGalleryServiceInterface.php:38`, `app/Data/PhotoGalleryData.php:17` | Документація обіцяє «в заданому порядку»/«у порядку sort_order», але `ImageRepository::syncToOwner` робить `sync($ids)` без значень pivot `sort_order` (у міграції `default(0)`): у всіх зображень галереї `sort_order = 0`, порядок не визначений | Або `sync` з `[$id => ['sort_order' => $i]]`, або виправити PHPDoc |
| D22 | `package.json` | `@tailwindcss/vite` (v4) так і не прибрано, хоча `plan.md` 5.6 вимагав зробити це «в будь-якому разі»: плагін ніде не підключено, а в проєкті Tailwind v3 | Видалити залежність |
| D23 | `resources/views/admin/includes/form/fields/image.blade.php:8,11` | `data-preview-container="#preview-{{ $name }}"`, а контейнер має сталий `id="preview-image"`: прев'ю працює лише для поля з ім'ям `image`; ще й `Browse` без перекладу | `id="preview-{{ $name }}"`, «Оберіть файл» |
| D24 | `tests/Feature/Admin/PublicApiControllerTest.php` | Тести публічного API лежать у `Tests\Feature\Admin`; `test_published_scope_returns_only_published_news` (тест scope моделі) — у `NewsControllerTest` | `tests/Feature/Api/…`, тест scope — в окремий файл або видалити (scope покритий API-тестом) |
| D25 | `tests/Feature/Admin/ImageServiceTest.php` | Немає тесту на розширення збереженого файлу (див. B3) | Додати разом із виправленням B3 |

> **Статус дрібниць (порція 1).** Виправлено: D1 (трейт приймає будь-яке значення, нерядок — як невідома дія),
> D2 (`App\Http\Controllers\Admin\CrudActions`), D3, D4 (без пошуку — `defaultOrder` для дерева, інакше
> `orderBy('id')`; порядок «новіші зверху» не вводився — окреме рішення), D5 (id — точний збіг лише за числовим
> запитом; екранування `%`/`_` не робилось), D7 (`Cache::add`), D8, D9, D10, D11, D14, D18 (`204 No Content`), D20,
> D21 (pivot `sort_order` за позицією), D22, D23, D24 (тести API — `tests/Feature/Api`, тест scope видалено),
> D25 (разом із B3). D6 — прийнятно, без змін.
>
> **Порція 2.** D12: inline-скрипти й `onclick` з партіалів (`form`, `select`, `table`, `images`, `destroy`) перенесено
> в `public/js/admin.js` (делегування подій, `data-confirm` для видалення, CSRF з `<meta>` у layout). D13: прев'ю
> нових зображень завжди відповідають файлам в input — «×» прибирає файл і з input (`DataTransfer`), повторний вибір
> замінює прев'ю. Перевірено в браузері: публікація, підтвердження видалення, прев'ю, блоки сторінки, select2.

> **Порція 3.** D15: `declare(strict_types=1)` додано в `AppServiceProvider`, усі контролери Admin/API, менеджери
> й `CrudActions` (тести й обхід усіх сторінок адмінки та API — без помилок). D16/H5: копію скіла в `.agents/skills`
> замінено симлінком на `.claude/skills` (джерело одне, шлях для інших агентів працює). D17: перевірено `gh` —
> усі `secrets.*` і `vars.*` з `dev_deploy.yml` у репозиторії є, змін не потрібно. D19: breaking change API
> (`GET /api/news` тепер з фільтрами й пагінацією, `GET /api/news-all-data` видалено, `POST /api/news/{slug}/views`
> віддає 204) записано в повідомлення коміту для changelog.

> **Порція 4.** D4 доведено до кінця: списки адмінки без пошуку — новіші зверху (`orderByDesc('id')`), дерево
> меню — у своєму порядку. D5: `%` і `_` у пошуку — звичайні символи (`LIKE ? ESCAPE '!'`; `!` замість `\`, бо
> так однаково працюють MySQL, SQLite і PostgreSQL), тест `test_search_treats_percent_and_underscore_as_plain_characters`.
> D6 — свідомо без змін: дочірній сервіс тримає репозиторій конкретного типу (`NewsRepository` тощо), щоб викликати
> його власні методи з перевіркою типів; батьківська властивість має тип `BaseRepository`. Прибрати одну з них
> можна лише ціною `@var`-приведень або generics у docblock — це гірше за дві властивості.

### Хуки комітів і правил (`.claude/hooks`, `.githooks`)

| # | Де | Що | Як виправити |
|---|---|---|---|
| H1 | `.claude/hooks/commit_guard.mjs:11-12,56-66` | Перевіряється лише `--no-verify`/`-n` і глобальний `core.hooksPath`. `git -c core.hooksPath=/dev/null commit …` проходить: регулярка дозволяє `-c …` перед `commit`, але значення не перевіряє. І навпаки, `-n` у тексті повідомлення (`-m "… -n …"`) дає хибну відмову | Заборонити `-c core.hooksPath` у команді; шукати `-n` лише серед опцій до `-m`/`-F` |
| H2 | `.githooks/commit_changelog.mjs` (`AI_ATTRIBUTION_PATTERN`) | Ловить лише трейлер `Co-Authored-By: …Claude/Anthropic`, а CLAUDE.md забороняє й «Generated with Claude Code» та будь-яку іншу атрибуцію: такий рядок пройде | Додати `generated with claude`, `noreply@anthropic.com` |
| H3 | `.claude/hooks/stop_quality_gate.mjs:69` (`git diff --name-only`) | Бачить лише незастейджені зміни відстежуваних файлів: нові (untracked) і застейджені PHP/TS файли перевірок не запускають | `git status --porcelain --untracked-files=all`, як у `commit_message_gate.mjs` (DRY: одна функція на обидва хуки) |
| H4 | `.claude/hooks/stop_quality_gate.mjs:11,221` | На кожен Stop за будь-якої правки PHP запускається **повний** `php artisan test` з таймаутом 30 хв | Прийнятно, але варто `--parallel` або `--filter` за зміненими модулями |
| H5 | `.claude/hooks/inject_skills.mjs` | Скіли читаються лише з `.claude/skills`, тож копія в `.agents/skills` (D16) ніде не використовується | Лишити одну копію |

> **Статус хуків.** H1: `commit_guard` розбирає команду з урахуванням лапок і пропускає значення `-m`/`-F`/`-C`…,
> тож `-n` у тексті повідомлення більше не дає хибної відмови, а `"--no-verify"` у лапках, склеєні `-an`/`-na` і
> разове перевизначення `core.hooksPath` через `-c` відхиляються. Обмеження: хук і далі шукає команду коміту в
> усьому тексті shell-команди, тож heredoc з таким прикладом теж відхиляється. H2: `commit_changelog.mjs` відхиляє
> будь-яку атрибуцію (трейлер, рядок «Generated with/by», адресу anthropic). H3: обидва Stop-хуки беруть змінені
> файли зі спільного `.claude/hooks/changed_files.mjs` (`git status --porcelain --untracked-files=all`), тож нові й
> застейджені файли теж запускають перевірки. H4: виправлено — встановлено `brianium/paratest` (dev), і Stop-хук
> запускає повний набір через `php artisan test --parallel` (без пакета — звичайний прогін). Набір не звужується;
> перевірено, що паралельний прогін повертає ненульовий код на тесті, що падає. H5 — разом із D16 (симлінк).

### Фронтенд (Vue / TS)

| # | Де | Що | Як виправити |
|---|---|---|---|
| F1 | `modules/menu/types/menu.ts:1` ↔ `modules/infoPage/api/infoPage.ts:2`, `infoPage/stores/pageStore.ts:6` | Циклічна залежність модулів: `menu/types` імпортує `infoPage/types`, `infoPage` бере типи з `menu`. Порушує guidelines («не змішувати відповідальності модулів») | `MenuPageInfoType` / `MenuPageInfoResponseType` перенести в `infoPage/types` |
| F2 | `modules/infoPage/types/infoPage.ts:1-9` | `PageInfoType` і `PageInfoResponseType` однакові (DRY); так само `MenuPageInfoType`/`MenuPageInfoResponseType` | Один тип |
| F3 | `modules/news/composables/useRequest.ts` | Регресію (немає `catch`) винесено в S12. Окремо: загальний helper лежить у модулі news і дублює `useLoading().wrap` | Один helper у `app/composables` |
| F4 | `modules/infoPage/stores/pageStore.ts:11,19-26` | `pageInfo: {} as … \| null` — неправдивий тип; після помилки стан не скидається, тож переходом на неіснуючий slug показується попередня сторінка | `null` за замовчуванням, скидати перед запитом / на помилці |
| F5 | `modules/news/types/news.ts:10-11`, `infoPage/types/infoPage.ts:15`, `image/types/image.ts:2-5` | За `strict: true` типи не відповідають API: `image` може бути `null`, `published` — `null`, `alt/width/height` — `null` | `ImageType \| null`, `string \| null`, `number \| null` |
| F6 | `modules/news/stores/newsStore.ts:47-49` | Гілка `if (page === 1 && !dates) this.news = data.data` повторює вже виконане присвоєння | Видалити |
| F7 | `modules/app/composables/useRecaptcha.ts:41` | Залишок генерації: «// Додаємо експорт useRecaptcha, якого бракувало» | Видалити коментар |
| F8 | `modules/infoPage/api/infoPage.ts:6`, `news/api/news.ts:27,32` | `slug` вставляється в URL без `encodeURIComponent` | Екранувати |
| F9 | `modules/news/composables/useShare.ts:29-31` | `if (type === 'print')` усередині `case 'print'` | Прибрати |
| F10 | `modules/app/composables/useNotify.ts:9,19,29` | Inline-стилі в `h('span', {style})` (guidelines забороняють inline-стилі) | Класи + scoped/глобальні стилі нотифікацій |
| F11 | `modules/contact/types/contact.ts:15` | `formDataType` — тип з малої літери, на відміну від решти | `FeedbackFormType` |
| F12 | `pages/news/index.vue`, `pages/gallery/index.vue`, `modules/app/layouts/TheMainContent.vue`, `modules/image/components/RandomImagesSection.vue` | Порожній блок `<style>`: CLAUDE.md «Порожній блок `<style>` видаляти» | Видалити |
| F13 | `modules/app/components/MapSection.vue:40` | `map-id="DEMO_MAP_ID"` — демо-ідентифікатор Google у продакшні (плейсхолдер, заборонений CLAUDE.md) | Свій Map ID у `.env` (`VITE_…`) або прибрати атрибут |
| F14 | `modules/app/components/SocialNetworks.vue:43` | `href="https://facebook.com"` — посилання-заглушка на головну Facebook | Справжня сторінка закладу або прибрати іконку |
| F15 | `modules/app/components/MapSection.vue` (`onMounted`/`onUnmounted`) | Компонент карти завантажує й прибирає reCAPTCHA. Це відповідальність форми (SRP), а `ContactFormSection` і так завантажує її ліниво через `useRecaptcha` | Прибрати reCAPTCHA з `MapSection`; за потреби — `onUnmounted` у формі |
| F16 | `modules/menu/components/SideMenuModal.vue` | Блокування прокрутки `body` написано вручну, хоча є `gallery/composables/useModalLock` (DRY); немає закриття на Escape; кнопка «×» без `aria-label` | Перенести `useModalLock` в `app/composables` і використати тут |
| F17 | `modules/menu/components/FixedMainMenu.vue` | Відкриття меню — `<i class="fas fa-bars" @click>`: недоступно з клавіатури, без підпису | `<button type="button" aria-label="Відкрити меню">` |
| F18 | `modules/news/components/NewsSection.vue` | `<RouterLink><button>` — інтерактивний елемент усередині посилання (невалідний HTML, a11y) | `RouterLink` з класами `el-button` |
| F19 | `modules/news/components/Card.vue` | `:to="`news/${news.slug}`"` — відносний шлях, працює лише з `/` і `/news` | `{ name: 'news-show', params: { slug } }` |
| F20 | `modules/news/components/CardList.vue` | Порожній список на головній показує «за заданими датами нічого не знайдено» | Текст через prop або окремий стан |
| F21 | `modules/infoPage/components/PageBlockAccordionItem.vue` (`checkTruncation`) | На `resize` завжди ставиться згорнута `maxHeight`, навіть коли блок відкритий: після повороту екрана відкритий блок обрізається. Слухач `resize` без debounce; картка — клікабельний `div` без `role`/клавіатури; `iframe` без `title` | Враховувати `isOpened`; `button`/`role="button"` + `tabindex`; `title` для `iframe` |
| F22 | `modules/contact/components/formBlocks/FormGroup.vue`, `Textarea.vue` | `v-for="error in errors"` без `:key`; за `errors` рядком ітеруються символи; помилки поля `phone` у формі взагалі не виводяться | Тип `string[]`, `:key`; вивести `errors.phone` |
| F23 | `modules/image/components/GridImages.vue:1` ↔ `modules/gallery/types/gallery.ts:1` | Ще одна циклічна залежність модулів: `image` імпортує компонент з `gallery`, `gallery` — типи з `image` | Лайтбокс — у `app/components` або `GridImages` — у `gallery` |
| F24 | `modules/app/components/Schedule.vue` | У `thead` 4 колонки, у рядку 5 `td` (окремий `td` для «-») | Узгодити заголовки з рядками |
| F25 | `modules/gallery/components/MainSwiper.vue` | `loading="lazy"` і на першому слайді (погіршує LCP); `:key="index"` | `loading` лише для слайдів після першого; `key` = `url` |

> **Статус фронтенду, порція 1 (F1–F9, F11).** F1/F2: `MenuPageInfoType` переїхав у `infoPage/types`, дублі
> `*ResponseType` прибрано, `menu` більше не імпортує `infoPage`. F3: `useRequest` перенесено в `app/composables` і
> зведено до `useLoading().wrap`; тепер він повертає тіло відповіді, тож ним користуються і новини, і сторінки. F4:
> `pageInfo` за замовчуванням `null` і скидається перед запитом; неіснуючий slug показує 404 за тією ж адресою, як
> новини (S12). F5: `image`, `published`, `alt/width/height` — nullable; у шаблонах `?? undefined`, бо `img` не
> приймає `null` у типах (у рантаймі Vue й так не виводив атрибут). F6, F7, F9 — прибрано; F8 — `encodeURIComponent`;
> F11 — `FeedbackFormType`. Перевірено: `npm run typecheck`, `npm run build`, у браузері сторінка → неіснуюча → інша
> сторінка, новина, галерея, головна.
>
> **Статус фронтенду, порція 2 (F10, F12–F25).** F10: кольори нотифікацій — класи `notify-message--*` у глобальних
> стилях `App.vue` (ElNotification рендериться в `body`). F12: порожні `<style>` прибрано. F13: `map-id` прибрано —
> `CustomMarker` у `vue3-google-map` 0.27 побудований на `OverlayView` і Map ID не потребує. F14: іконку-заглушку
> Facebook прибрано. F15: reCAPTCHA вантажить і прибирає `ContactFormSection`, а не карта. F16/F23: `useModalLock` —
> в `app/composables`, меню закривається на Escape; лайтбокс із `useSwiperLightbox` переїхав у модуль `image`, тож
> `image` більше не імпортує `gallery`. F17/F18: кнопка меню — `<button aria-label>`, «Переглянути усі» —
> `RouterLink` з класами `el-button`. F19: картка новини веде на іменований маршрут. F20: порожній список без фільтра
> показує «Новин поки немає». F21: після зміни ширини відкритий блок бере нову висоту тексту (зокрема блок із
> файлом, який раніше взагалі не перераховувався), `resize` з debounce, `aria-expanded`/`aria-label` на кнопці,
> `title` в `iframe`. F22: `errors` — `string[]` з `:key`, помилки `phone` виводяться. F24: у `thead` 5 колонок,
> декоративний «-» прихований від читачів екрана. F25: перший слайд `eager`, `key` = `url`.
> Не перевірено: карта локально не малюється з будь-яким `map-id` — ключ не дозволяє `localhost`
> (`RefererNotAllowedMapError`); вигляд карти без Map ID треба глянути на dev-сервері.

---

## Наявні раніше (не регресії гілки, але варто закрити)

| # | Де | Що |
|---|---|---|
| P1 | `routes/api.php:17,27`, `bootstrap/app.php` | Публічні `POST` (перегляди, зворотний зв'язок) без `throttle`: у Laravel 11+ група `api` не обмежує частоту за замовчуванням. Рекомендовано `->middleware('throttle:10,1')` |
| P2 | `app/Rules/Recaptcha.php:19` | `Http::post` без `timeout()`; не перевіряються `action`/`hostname` відповіді |
| P3 | `bootstrap/app.php` | Немає `trustProxies`: за проксі/CDN усі відвідувачі матимуть IP проксі, і перегляд новини зараховуватиметься один раз на добу на всіх |
| P4 | `app/Http/Controllers/API/ContactController.php:13` | Без запису контактів `new ContactResource(null)` → 500 (відомо, зафіксовано в `plan.md`) |
| P5 | `app/Services/Page/PageService.php:60-63` / `MenuRepository.php:39-45` | Сторінка неопублікованого пункту меню віддається за прямим slug |
| P6 | `app/Services/Concerns/GeneratesSlugFromTitle.php:16-18` | Slug із назви не перевірявся на унікальність. Уточнення: unique-індексу на `slug` немає, тож 500 не було — другий запис мовчки отримував той самий slug і ставав недосяжним на сайті. **Виправлено**: `nazva-2`, `nazva-3`… з урахуванням видалених записів, довжина до 100 |
| P7 | `app/Http/Requests/Menu/UpdateRequest.php:37` | `parent_id` може бути самим пунктом або його нащадком → виняток nestedset (500) |
| P8 | `Page` (`SoftDeletes`) / `PageBlock` | Видалення сторінки не чіпає блоки й їхні файли |
| P9 | `ImageService::syncImages` | Відв'язані зображення ніколи не видаляються ні з `images`, ні з диска |
| P10 | `v-html` (`PageBlockSingle.vue:42`, `PageBlockAccordionItem.vue:111`, `news/Card.vue:26`, `pages/news/show.vue:73`) | HTML з Summernote виводиться без санітизації. Модель довіри: адмін; для захисту від скомпрометованої адмінки — HTMLPurifier на збереженні |
| P11 | `app/Http/Requests/Page/*Request.php` | ~~Немає `max:` для `blocks.*.file`~~ — закрито в B2 (`max:10240`) |
| P12 | `database/seeders/MenuAndPageSeeder.php` | `file => '/uploads/documents/sample.pdf'` не лежить на диску `public`; `Storage::url` дає неробоче посилання |
| P13 | `pages/news/index.vue` (`fetchNews(page, append, dates = null)`) + `newsStore.ts` (`if (dates !== undefined)`) | Пагінація й «Показати ще» викликають `fetchNews(page, …)` без дат → `dates = null` → стор **скидає** фільтр. Обрали період → сторінка 2 показує новини без фільтра. Так само на `main` |
| P14 | `routes/web.php:8-10` | SPA catch-all віддає 200 на будь-який шлях (м'який 404 для пошуковиків) |
| P15 | `modules/app/components/Organization.vue` | Логотипи партнерів підтягуються з чужих доменів (`rada.info`, `googleusercontent.com` proxy): зникнуть разом із чужими файлами |

---

> **Статус (P1, P5, P6, P7, P13).** P1: `throttle:60,1` на перегляди й `throttle:5,1` на зворотний зв'язок —
> ліміт рахується за IP, тож до P3 (`trustProxies`) за проксі всі відвідувачі ділитимуть один ліміт. P5: публічний
> пошук сторінки бере лише опублікований пункт меню. P6: див. рядок вище. P7: у формі серед батьківських пунктів
> немає самого пункту й нащадків, а `UpdateRequest` їх відхиляє (`Rule::notIn` з `getSubtreeIds`). P13: пагінація
> викликає `fetchNews` без дат і стор лишає період; при відкритті сторінки фільтр скидається явно. Тести: 8 нових,
> 7 з них падають на старому коді (8-й — захисний: власний slug при оновленні не стає `-2`).

> **Статус (P2, P3, P4).** P3: `config/trustedproxy.php` бере довірені проксі з `TRUSTED_PROXIES` (`.env.example`);
> порожньо — нікому не довіряти, тобто поведінка як раніше. Щоб ліміти P1, перегляди й reCAPTCHA бачили справжній
> IP за проксі, на сервері треба вписати адреси проксі (у `dev_deploy.yml` змінної ще немає). P2: `Recaptcha` чекає
> Google не довше 5 с, недоступний сервіс дає помилку валідації замість 500, токен приймається лише з дією
> `feedback_submit`; `hostname` не перевіряється, бо тестові ключі Google повертають чужий hostname. P4: без
> запису контактів API віддає `{"data": null}` зі статусом 200. Тести: 5 нових, 4 з них падають на старому коді
> (тест X-Forwarded-For перевіряє поведінку Laravel, конфіг — окремий тест).

> **Статус (P8, P9).** P9 виправлено: `ImageService::syncImages()` після відв'язування видаляє запис і файл
> зображення, якщо воно більше не прив'язане ні до новини, ні до галереї (прив'язка до видаленої soft delete новини
> чи галереї рахується — запис можна відновити). Файл стирається лише для диска `public` і шляху
> `/storage/uploads/...`. Вже наявні на сервері сироти не чистяться — лише ті, що з'являться після цієї зміни. P8 —
> за рішенням власника лишається як є: м'яке видалення сторінки навмисно не чіпає блоки й файли, щоб сторінку можна
> було відновити з бази.

> **Статус (P12, P14).** P12: `MenuAndPageSeeder` кладе на диск `public` невеликий коректний PDF
> `page-blocks/sample.pdf` (той самий формат шляху, що в адмінці) і посилається на нього; перевірено на MySQL
> `testing`: `Storage::url` → `/storage/page-blocks/sample.pdf`, 200 `application/pdf`. P14: замість catch-all
> `.*` у `routes/web.php` перелічено маршрути Vue (`/`, `/news`, `/news/{slug}`, `/gallery`, `/contacts`,
> `/page/{slug}`), а `Route::fallback` віддає ту саму оболонку зі статусом 404. Обмеження: неіснуючий slug
> (`/news/no-such`) і далі отримує 200 — щоб віддати 404, сервер мав би перевіряти slug у базі до рендеру SPA.
> Список маршрутів у `web.php` треба тримати в синхроні з Vue Router.
>
> **Доопрацювання P14.** Обмеження знято: `SpaController` для `/news/{slug}` і `/page/{slug}` перевіряє через
> сервіси (`hasPublishedSlug`, запит — у репозиторії), чи є опублікований запис, і віддає оболонку з 404, якщо його
> немає або його знято з публікації. Перевірено тестами й `curl` на dev: наявні slug — 200, `/news/no-such`,
> `/page/no-such` — 404.
>
> **Доопрацювання P8.** Видалені новини й сторінки тепер можна відновити в адмінці: у списку кнопка «Видалені»
> (`?trashed=1`) показує лише видалені записи з кнопкою «Відновити» (`PATCH admin.{news|page}.restore`,
> `withTrashed()` у маршруті). Блоки й файли сторінки при видаленні лишаються, тож після відновлення сторінка на
> сайті така сама (тест `test_deleted_page_can_be_restored_with_its_blocks_and_files`). Остаточного видалення з
> адмінки немає — його не просили.

> **Статус (P10, P15).** P10: HTML новин і блоків сторінок виводиться через `sanitizeHtml()`
> (`app/composables/useSanitizeHtml.ts`, DOMPurify 3.5): прибираються скрипти, обробники подій і `javascript:`;
> `iframe` лишається лише з адресою вбудованого плеєра YouTube/Vimeo (Summernote вставляє відео саме так), `srcdoc`
> заборонено, посилання з `target="_blank"` отримують `rel="noopener noreferrer"`. Перевірено в браузері на 10
> прикладах і на реальних сторінках (вміст блоку не змінився). P15: 5 логотипів партнерів завантажено в
> `public/images/organizations` (перевірено, що це PNG/JPEG і ті самі логотипи) і `Organization.vue` бере їх
> звідти. Окремо: `npm audit` показує high-вразливості в наявних `axios` і `@vue/server-renderer` — не цієї
> гілки, оновлювати окремою задачею.

## Що відповідає правилам (перевірено, зауважень немає)

- Scope моделей — лише прості `where` (`scopePublished`, `scopeByKey`); сирого SQL, join, `*Raw` у моделях немає
  (CLAUDE.md «Рев'ю MR»).
- Eloquent-запити лише в репозиторіях. Поза ними — тільки Breeze (S7) і `$owner->getTable()/uuid/title` у
  `ImageService`, що допустимо.
- Публічні методи сервісів повертають DTO, колекції DTO, примітиви або `void`; моделі назовні не виходять.
- Сервіси підключаються через інтерфейси й зареєстровані як singleton (`AppServiceProvider.php:31-37`).
- DTO, створені з `validated()`/`safe()->except()`, не пропускають зайвих полів у mass assignment (`views_count`,
  `created_at` у `$fillable` до `toArray()` не доходять).
- Route-model binding в адмінці дозволено правилами (AGENTS.md:90-92).
- Task-2: блок оновлюється на місці, `uuid`/`created_at` зберігаються, `updated_at` не змінюється без змін, id блоку
  чужої сторінки не змінює той блок, `old_file` не потрапляє в `file`. Покрито тестами
  (`PageServiceTest.php:178-276`, `PageControllerTest.php:98-133`).
- Видалення feedback (`FeedbackController::destroy(Feedback $feedback)`), unique ЄДРПОУ (`Rule::unique`), кнопка
  «Зберегти та створити» без маршруту create — виправлено, тести є.
- Admin-маршрути під `auth`, реєстрацію вимкнено (`routes/auth.php:15-18`), CSRF у формах і AJAX на місці.

---

## Порядок виправлення

> Виконано повністю (2026-12-16): усі кроки 1–9, включно з P*. Нижче — порядок, запропонований під час рев'ю.

1. **B1** (рядок 27 + тест повторного показу форми), **B2**, **B3** (валідація, безпечне ім'я файлу, тести).
2. **S10, S11, S12** — регресії публічного сайту (контакти, фільтр новин, помилка запиту новини).
3. **S1 + S2** — транзакція в `PageService`, файли після коміту, `distinct`.
4. **S3, S4, S13** — прибрати `old_file`, у тестах `CrudActions::SAVE_AND_CLOSE`, замінити фіктивні тести.
5. **S8** — ідемпотентність міграції, бекап перед деплоєм в описі MR.
6. **S5, S6, S7** — шари між доменами, типи інтерфейсів, рішення щодо `User`.
7. Плейсхолдери F13/F14 і порожні `<style>` F12 (прямі порушення CLAUDE.md), хуки H1–H3.
8. Решта дрібниць D*/F*/H* — разом із дотиком до відповідних файлів, окремими комітами.
9. P* — окремими задачами (насамперед P1, P3, P13).

## Що не перевірено

> **Після виправлень (2026-12-16).** Тести, Pint, `npm run typecheck` і `npm run build` запускались і проходять.
> Адмінку й SPA перевірено в браузері (окрім списку «Видалені»: вхід в адмінку з браузера в останній порції не
> виконувався, розмітку й дії перевіряють feature-тести). Лишаються неперевіреними: віддача файлів бойовим сервером
> (B2/B3), карта Google на `localhost` (F13 — ключ не дозволяє цей домен), справжнє відео з Summernote (P10),
> значення `TRUSTED_PROXIES` на сервері (P3). `npm audit` і `composer audit` показують вразливості в наявних
> залежностях (`axios`, `@vue/server-renderer` та 8 composer-пакетів) — окрема задача.
>
> Стан на момент рев'ю:

- Тести, Pint, `npm run build`, `vue-tsc` не запускалися (за умовою рев'ю). Цифри «152 passed» та інші — з
  `plan.md`, не перевірені тут.
- Поведінка в браузері (адмінка, SPA, мобільна ширина) не перевірялась. Регресії S10–S12 і F21 виведено з коду
  й порівняння з `main`, не відтворено в браузері.
- B2/B3: перевірено, що файли проходять валідацію й отримують розширення `.html`/`.svg` (`artisan tinker`). Що
  бойовий сервер віддає їх як `text/html`/`image/svg+xml` — типова поведінка Apache/nginx за розширенням, але
  конфігурацію сервера не перевірено. RCE через `.php` **не** підтвердилось: Laravel блокує PHP-розширення, а
  `hashName()` для PHP-вмісту дає файл без розширення.
- `composer.lock` / `package-lock.json` не розглядались (CLAUDE.md: оновлення lock у MR — стандартна практика).
- Вендорні `public/dist`, `public/plugins` не рев'ювились (окрім повернення `adminlte.min.css` до оригіналу).
- SCSS-стилі компонентів прочитано лише на предмет порожніх блоків і inline-стилів, без візуальної перевірки.
