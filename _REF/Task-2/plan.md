# Task-2. Оновлювати блоки сторінки замість перестворення

## Context

Коли сторінку зберігають в адмінці (`PATCH admin/page/{page}`), `PageService::syncBlocks()`
(`app/Services/Page/PageService.php:72`) видаляє всі блоки (`PageRepository::deleteBlocks`) і створює їх заново.
Через це в кожного блоку оновлюються `created_at` і `uuid`. Сайт показує дату блоку з `created_at`
(`app/Http/Resources/MenuWithPageInfoResource.php:29`, поле `published`), тому дата на сайті фактично означає
«коли сторінку востаннє зберегли». А `uuid` (ключ блоку в публічному API та `:key` у Vue) після кожного збереження
інший.

Мета: наявні блоки оновлювати на місці, нові створювати, а видаляти лише ті, які прибрали з форми. Після цього
`created_at` і `uuid` блоку не змінюються, а `updated_at` змінюється тільки тоді, коли блок справді відредагували
(Eloquent не пише в базу без змін, якщо атрибути не «брудні»).

## Що знайдено в коді

- Форма блоку `resources/views/admin/includes/form/page-block-item.blade.php` не передає `id` блоку. Є лише
  прихований `sort_order`, а для файлу — `old_file` з `fields/documents.blade.php`. У `UpdateRequest` правило
  `blocks.*.id` вже є, але форма цього поля не надсилає.
- Сервіс зіставляє старі й нові блоки за рядком `old_file`, який приходить із форми. Це ненадійно: блоки без
  файлу ніяк не зіставити, а користувач може підставити в `old_file` довільний шлях, і цей шлях запишеться як файл
  блоку.
- Блоки з форми приходять як `old(...)` (якщо валідація не пройшла) або з `PageBlockData`. `PageBlockData` вже має
  `id`, тож `$blockData['id'] ?? $block?->id` у партіалі підхопить його без змін у DTO.
- Публічна частина (Vue, `resources/js/modules/infoPage`) нічого не змінює: вона й далі читає `published` і `uuid`.

## Зміни

### 1. Форма: передавати id блоку
`resources/views/admin/includes/form/page-block-item.blade.php`. Поруч із `block-sort-order` додати
`<input type="hidden" name="{{ $prefix }}[id]" value="…">`. Значення брати так само, як для інших полів:
`old("{$oldPrefix}.id", $blockData['id'] ?? $block?->id)`. Поле виводиться лише тоді, коли значення є. Шаблон
нового блоку (`<template id="page-block-template">`, `block => null`) id не отримує, тож доданий через JS блок
приходить без id і створюється як новий. JS у `form.blade.php` перенумеровує лише `block-number` і
`block-sort-order`, тому id не зачіпає.

### 2. Репозиторій: точкові операції з блоками сторінки
`app/Repositories/PageRepository.php`. Прибрати `deleteBlocks(Page)` (більше не викликається) і додати:
- `updateBlock(PageBlock $block, array $attributes): PageBlock` — `$block->update($attributes)`;
- `deleteBlock(PageBlock $block): void` — `$block->delete()`.

`blocksOf(Page)` і `createBlock()` лишаються. Нових scope у моделі не додаємо (правило CLAUDE.md про шари).

### 3. Сервіс: синхронізація за id
`app/Services/Page/PageService.php`, метод `syncBlocks()` переписати так:

1. `$existing = $this->pageRepository->blocksOf($page)->keyBy('id')`, тобто лише блоки **цієї** сторінки.
2. Надіслані `id`, яких серед `$existing` немає (чужа сторінка, вже видалений блок), не використовуються: такий
   блок створюється як новий. Так не можна змінити блок іншої сторінки, підставивши його id.
3. Блоки з `$existing`, чиїх id немає серед надісланих, видаляються (`deleteBlock`) разом із файлом на диску
   `public`.
4. Для кожного надісланого блоку зібрати атрибути `title`, `text`, `publish`, `sort_order` (за замовчуванням так
   само, як зараз, `sort_order` береться з `$index`). Далі:
   - **наявний блок**: файл береться з бази (`$oldBlock->file`), а не з `old_file`. Якщо завантажено новий
     `UploadedFile`, новий файл зберегти в `page-blocks`, старий видалити з диска і передати новий шлях. Потім
     викликати `updateBlock`;
   - **новий блок**: файл є лише тоді, коли його завантажили (`file`), і тоді викликати `createBlock`.
5. `old_file` сервіс більше не читає. Через це закривається підстановка довільного шляху.

Опис `syncBlocks()` і `update()` у `PageServiceInterface` (`app/Services/Page/PageServiceInterface.php:36`) змінити
з «замінює блоки» на «оновлює наявні (за id), створює нові, видаляє прибрані».

Транзакцію не додаємо: у проєкті їх ніде немає (`grep transaction app` порожній), а поведінка «частково збережено»
така сама, як і зараз.

### 4. Валідація
`app/Http/Requests/Page/UpdateRequest.php`: правило `blocks.*.id` (`nullable|integer`) лишається, власник блоку
перевіряється в сервісі (п. 3.2). `blocks.*.old_file` прибрати, бо сервіс його не читає. Прихований інпут
`old_file` у `fields/documents.blade.php` лишити: поле `documents` використовує тільки цей модуль, і без інпута
форма працює так само. Видаляти інпут — окрема дрібна чистка поза межами задачі.

### 5. Тести
`tests/Feature/Admin/PageServiceTest.php` і `tests/Feature/Admin/PageControllerTest.php`:
- наявні тести з `old_file` переписати на `id` (`test_it_keeps_old_file_if_block_remains_unchanged`,
  `test_it_deletes_old_file_and_stores_new_one_on_file_replacement`); `test_page_update_replaces_blocks`
  перейменувати й перевіряти, що блок без id створюється, а блок, якого немає в запиті, видаляється;
- нові тести:
  - блок, надісланий з `id`, зберігає той самий `id`, `uuid` і `created_at` (час пересунути через
    `$this->travel(...)`), а `title` в нього оновлюється;
  - незмінений блок не змінює `updated_at`;
  - `id` блоку іншої сторінки не змінює той блок, а створює новий на поточній сторінці;
  - підставлений `old_file` не потрапляє в `file` блоку;
  - форма редагування виводить `name="blocks[0][id]" value="{id}"`; шаблон нового блоку `[id]` не має.

## Файли
- `resources/views/admin/includes/form/page-block-item.blade.php`
- `app/Repositories/PageRepository.php`
- `app/Services/Page/PageService.php`
- `app/Services/Page/PageServiceInterface.php` (лише PHPDoc)
- `app/Http/Requests/Page/UpdateRequest.php`
- `tests/Feature/Admin/PageServiceTest.php`, `tests/Feature/Admin/PageControllerTest.php`
- `.git/claude-commit-msg.txt`, наприклад: `fix(page): update existing page blocks in place instead of recreating them (Task-2)`

Міграції не потрібні: `page_blocks` уже має `id`, `uuid` і timestamps.

## Перевірка
- `php artisan test --filter=Page`, потім повний прогін `php artisan test`;
- `vendor/bin/pint --test` для змінених PHP-файлів;
- вручну в адмінці: відредагувати сторінку з 2–3 блоками (змінити текст одного, додати новий, видалити один,
  замінити файл) і переконатися, що на сайті дата незміненого блоку не змінилася, а в API `uuid` наявних блоків
  ті самі.
