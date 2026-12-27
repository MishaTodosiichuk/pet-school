$.ajaxSetup({
    headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')}
});

function showWarning(title, body) {
    $(document).Toasts('create', {
        class: 'bg-warning',
        title: title,
        body: body,
        autohide: true,
        delay: 5000
    });
}

// Редактор: і для полів сторінки, і для доданих кнопкою «+» динамічних блоків.
// Фото приймає лише редактор з data-image-upload-url (текст блоку інфосторінки): файл завантажується на сервер, а в текст
// потрапляє посилання на нього. В описі новини фото немає, для них — поле «Галерея» (CLAUDE.md, «Редактор Summernote»).
function initSummernote($textareas) {
    $textareas.each(function () {
        $(this).summernote(summernoteOptions(this.dataset));
    });
}

function summernoteOptions({imageUploadUrl, maxImageKilobytes, maxImagePixels}) {
    return {
        height: 300,
        lang: 'uk-UA',
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'underline', 'clear']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', imageUploadUrl ? ['link', 'picture', 'video'] : ['link', 'video']],
            ['view', ['fullscreen', 'codeview', 'help']]
        ],
        // Меню, що з'являється після кліку на фото: стандартні кнопки й «Опис фото»
        popover: {
            ...$.summernote.options.popover,
            image: [
                ['image', ['resizeFull', 'resizeHalf', 'resizeQuarter', 'resizeNone']],
                ['float', ['floatLeft', 'floatRight', 'floatNone']],
                ['custom', ['imageAlt']],
                ['remove', ['removeMedia']]
            ]
        },
        buttons: {imageAlt: imageAltButton},
        callbacks: {
            // Підпис і підказку поля прив'язано до схованої textarea, а фокус отримує область редактора
            onInit: function (context) {
                context.editable.attr({
                    'aria-label': $(this).closest('.form-group').children('label').text(),
                    'aria-describedby': $(this).attr('aria-describedby')
                });
                // Вікно вибору фото лежить усередині форми: без цього вибраний оригінал відправлявся б ще й разом із нею
                context.editor.find('.note-image-input').removeAttr('name');
            },
            // Правки в режимі коду Summernote сам у textarea не переносить: без цього форма надсилала б старий текст
            onChangeCodeview: function (contents) {
                $(this).val(contents);
            },
            // Без цього обробника Summernote вставляє файл (вибраний, перетягнутий чи з буфера) як base64 прямо в HTML
            onImageUpload: function (files) {
                if (imageUploadUrl) {
                    uploadEditorImages($(this), Array.from(files), imageUploadUrl, imageLimits({maxImageKilobytes, maxImagePixels}));

                    return;
                }

                const hasImagesField = $('.preview-trigger').length > 0;

                showWarning(
                    'Зображення не додано',
                    'У редактор можна додати лише текст і посилання на відео.'
                        + (hasImagesField ? ' Для фото є поле «Галерея» в цій формі.' : '')
                );
            }
        }
    };
}

// Опис фото для людей, які користуються екранною читалкою. Без опису сайт підставляє назву блоку (useSanitizeHtml.ts)
function imageAltButton(context) {
    return $.summernote.ui.button({
        contents: 'Опис фото',
        tooltip: 'Що на фото: прочитає екранна читалка',
        click: function () {
            const $image = $(context.invoke('editor.restoreTarget'));
            const alt = prompt('Що зображено на фото? Опис прочитає екранна читалка.', $image.attr('alt') ?? '');

            // null — вікно закрили без збереження
            if (alt === null) {
                return;
            }

            const text = alt.replace(/[<>"]/g, '').trim();

            text === '' ? $image.removeAttr('alt') : $image.attr('alt', text);
            // Переносить зміну в textarea й історію редактора
            context.invoke('editor.afterCommand');
        }
    }).render();
}

// Знімок з телефона часто більший за ліміт ваги чи площі або має формат, якого сервер не приймає (HEIC, AVIF): браузер
// зменшує його й зберігає як JPG (прозоре тло стає білим). Файл, який браузер не може відкрити (HEIC поза Safari,
// пошкоджений), лишається як є: його відхилить валідація.
const SHRUNK_IMAGE_MAX_SIDE = 2560;

// Формати, які приймає сервер: ті самі, що в правилі mimes (ValidatesImages)
const UPLOAD_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

function imageLimits({maxImageKilobytes, maxImagePixels}) {
    return {maxBytes: Number(maxImageKilobytes) * 1024, maxPixels: Number(maxImagePixels)};
}

async function shrinkImage(file, {maxBytes, maxPixels}) {
    if (!file.type.startsWith('image/')) {
        return file;
    }

    try {
        // Поворот з EXIF тут уже застосовано
        const bitmap = await createImageBitmap(file);

        if (UPLOAD_IMAGE_TYPES.includes(file.type) && file.size <= maxBytes && bitmap.width * bitmap.height <= maxPixels) {
            bitmap.close();

            return file;
        }

        const scale = Math.min(1, SHRUNK_IMAGE_MAX_SIDE / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);

        const drawing = canvas.getContext('2d');
        drawing.fillStyle = '#fff';
        drawing.fillRect(0, 0, canvas.width, canvas.height);
        drawing.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        for (const quality of [0.85, 0.7, 0.5]) {
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));

            if (blob && blob.size <= maxBytes) {
                return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', {type: 'image/jpeg'});
            }
        }
    } catch {
        return file;
    }

    return file;
}

// Форма, у якій фото ще обробляються, не відправляється
function changeImagesInProgress($form, change) {
    $form.data('imagesInProgress', ($form.data('imagesInProgress') || 0) + change);
}

// Файли завантажуються по одному: так фото стають у текст у тому порядку, в якому їх вибрали. Поки завантаження триває,
// форма не відправляється (перевірка нижче): фото, яке ще не потрапило в текст, не збереглося б.
async function uploadEditorImages($textarea, files, url, limits) {
    const $form = $textarea.closest('form');

    changeImagesInProgress($form, 1);

    for (const file of files) {
        const body = new FormData();
        body.append('image', await shrinkImage(file, limits));

        try {
            const {data} = await $.ajax({url: url, type: 'post', data: body, dataType: 'json', processData: false, contentType: false});

            // Фото потрапляє в текст лише після завантаження браузером: до того форму відправляти не можна
            await $textarea.summernote('insertImage', data.url, function ($image) {
                $image.attr({width: data.width, height: data.height});
            });
        } catch (response) {
            showWarning(
                'Фото не додано',
                // Текст помилки містить назву файлу, а сповіщення виводить HTML
                $('<div>').text(`${file.name}: ${editorImageError(response)}`).html()
            );
        }
    }

    changeImagesInProgress($form, -1);
}

function editorImageError(response) {
    if (response.status === 413) {
        return 'файл завеликий.';
    }

    // Сесія або її токен застаріли, доки форма була відкрита
    if (response.status === 401 || response.status === 419) {
        return 'сеанс завершився. Скопіюйте введене, оновіть сторінку й увійдіть знову.';
    }

    return response.responseJSON?.errors?.image?.[0] ?? 'не вдалося завантажити. Спробуйте ще раз.';
}

$(document).ready(function () {
    // Шаблон нового блоку лежить у <template>: його textarea редактор не отримує, лише вставлені копії.
    initSummernote($('.summernote'));

    $('.select2-init').select2({
        theme: 'bootstrap4',
        language: 'uk',
        width: '100%',
        placeholder: 'Почніть вводити...',
        allowClear: true
    });

    bsCustomFileInput.init();

    // Повідомлення про успішну дію зникає саме.
    const $success = $('.card-success');

    if ($success.length) {
        setTimeout(function () {
            $success.fadeOut('slow');
        }, 5000);
    }

    initPageBlocks();
});

// Підтвердження перед відправкою форми з data-confirm (наприклад, видалення запису).
$(document).on('submit', 'form[data-confirm]', function (event) {
    if (!confirm($(this).data('confirm'))) {
        event.preventDefault();
    }
});

// Фото, яке ще завантажується в редактор, не потрапило б у збережений текст, а незменшене відхилив би сервер
$(document).on('submit', 'form', function (event) {
    if ($(this).data('imagesInProgress')) {
        event.preventDefault();
        showWarning('Форму не надіслано', 'Фото ще завантажується. Зачекайте кілька секунд і збережіть ще раз.');
    }
});

// Перевірка обмежень PHP до відправки форми: сервер перевищення не помічає, а форма лишається відкритою з усім введеним.
// - post_max_size (0 — без обмеження): більший запит PHP відкидає цілком, і введене втрачається;
// - max_file_uploads: зайві файли зникають мовчки, і блок зберігся б без документа;
// - max_input_vars: зникають поля з кінця форми, і блоки, які не дійшли, видалилися б як прибрані. Порожні поля файлів
//   теж рахуємо: від цього обмеження залежить і найбільша кількість частин запиту.
$(document).on('submit', 'form[data-max-bytes]', function (event) {
    const problem = requestLimitProblem(this);

    if (problem) {
        event.preventDefault();
        showWarning('Форму не надіслано', problem);
    }
});

// Захист від повторної відправки: другий запит, поки форма зберігається (новина з фото — кілька секунд), створив би
// дубль запису. Обробник має стояти після перевірок вище: скасована ними відправка не рахується.
// - Кнопку не вимикаємо: вимкнена не передала б redirect_after.
// - Подвійне клацання ігноруємо, а пізніше повторне запитуємо: якщо завантаження зупинили (Esc), сторінка про це не
//   дізнається, і форма без запитання лишилася б заблокованою з усім введеним.
const DOUBLE_CLICK_MS = 2000;

$(document).on('submit', 'form', function (event) {
    // Пошук у таблиці (GET) нічого не створює
    if (this.method !== 'post' || event.isDefaultPrevented()) {
        return;
    }

    const submittedAt = $(this).data('submittedAt');

    if (submittedAt) {
        const isDoubleClick = Date.now() - submittedAt < DOUBLE_CLICK_MS;

        if (isDoubleClick || !confirm('Форма ще зберігається. Надіслати її ще раз? Може з\'явитися дубль запису.')) {
            event.preventDefault();

            return;
        }
    }

    $(this).data('submittedAt', Date.now());
});

// «Назад» може повернути сторінку з пам'яті браузера разом із позначкою про відправку
window.addEventListener('pageshow', function () {
    $('form').removeData('submittedAt');
});

function requestLimitProblem(form) {
    const maxBytes = Number(form.dataset.maxBytes);
    const maxFiles = Number(form.dataset.maxFiles);
    const maxFields = Number(form.dataset.maxFields);
    const values = Array.from(new FormData(form).values());
    const filesCount = values.filter(value => value instanceof File && value.name !== '').length;

    if (filesCount > maxFiles) {
        return `Вибрано файлів: ${filesCount}, а за одне збереження можна надіслати до ${maxFiles}. Приберіть частину й додайте її наступним збереженням.`;
    }

    // >= бо натиснута кнопка («Зберегти» тощо) додає до запиту ще одне поле
    if (values.length >= maxFields) {
        return 'У формі забагато блоків: сервер прийме не всі. Розділіть вміст на кілька сторінок.';
    }

    if (maxBytes > 0 && requestBytes(values) > maxBytes) {
        const maxMegabytes = Math.floor(maxBytes / 1024 / 1024);

        return `Файли разом завеликі: за одне збереження можна надіслати до ${maxMegabytes} МБ. Приберіть частину й додайте її наступним збереженням.`;
    }

    return null;
}

// Приблизний розмір multipart-запиту: вміст полів і файлів та до 512 байтів службових заголовків на кожне поле
function requestBytes(values) {
    return values.reduce(function (total, value) {
        return total + 512 + (value instanceof File ? value.size : new Blob([value]).size);
    }, 0);
}

// Перемикач публікації в таблиці: URL маршруту приходить з data-url.
$(document).on('change', '.publish-switch', function () {
    const $checkbox = $(this);
    const isPublished = $checkbox.prop('checked') ? 1 : 0;

    $.ajax({
        url: $checkbox.data('url'),
        type: 'post',
        data: {publish: isPublished},
        error: function () {
            $checkbox.prop('checked', !isPublished);
            alert('Помилка при оновленні');
        }
    });
});

// Уже прив'язане зображення: прибирається разом зі своїм прихованим id, тож після збереження відв'яжеться.
$(document).on('click', '.existing-image .img-preview-remove', function () {
    $(this).closest('.existing-image').remove();
});

// Прев'ю обраних, але ще не завантажених зображень. Список прев'ю завжди відповідає файлам в input:
// новий вибір замінює прев'ю, а «×» прибирає файл і з input, тож він не завантажиться.
$(document).on('change', '.preview-trigger', function () {
    const maxFiles = Number($(this).data('max-files'));

    if (this.files.length > maxFiles) {
        showWarning('Забагато файлів', `За один раз можна додати не більше ніж ${maxFiles}. Лишилися перші ${maxFiles}.`);

        const transfer = new DataTransfer();
        Array.from(this.files).slice(0, maxFiles).forEach(file => transfer.items.add(file));
        this.files = transfer.files;
        // Повторна подія оновить і підпис поля (bs-custom-file-input), і прев'ю
        this.dispatchEvent(new Event('change', {bubbles: true}));

        return;
    }

    renderNewImagePreviews(this);
    shrinkSelectedImages(this);
});

// Замінює в полі «Галерея» завеликі фото зменшеними
async function shrinkSelectedImages(input) {
    const $form = $(input).closest('form');
    const files = Array.from(input.files);
    const run = ($(input).data('shrinkRun') || 0) + 1;

    $(input).data('shrinkRun', run);
    changeImagesInProgress($form, 1);

    const shrunk = [];

    // По одному: кілька великих знімків одразу зайняли б забагато пам'яті
    for (const file of files) {
        shrunk.push(await shrinkImage(file, imageLimits(input.dataset)));
    }

    changeImagesInProgress($form, -1);

    // Поки фото зменшувалися, вибір змінили: його обробляє новий виклик
    if ($(input).data('shrinkRun') !== run || shrunk.every((file, index) => file === files[index])) {
        return;
    }

    const transfer = new DataTransfer();
    shrunk.forEach(file => transfer.items.add(file));
    input.files = transfer.files;
    input.dispatchEvent(new Event('change', {bubbles: true}));
}

$(document).on('click', '.new-image-preview .img-preview-remove', function () {
    const $preview = $(this).closest('.new-image-preview');
    const input = $preview.data('input');
    const removedIndex = $preview.data('index');
    const transfer = new DataTransfer();

    Array.from(input.files).forEach(function (file, index) {
        if (index !== removedIndex) {
            transfer.items.add(file);
        }
    });

    input.files = transfer.files;
    // Нативна подія: її слухають і bs-custom-file-input (підпис поля), і renderNewImagePreviews.
    input.dispatchEvent(new Event('change', {bubbles: true}));
});

function renderNewImagePreviews(input) {
    const $container = $($(input).data('preview-container'));

    $container.find('.new-image-preview').remove();

    Array.from(input.files).forEach(function (file, index) {
        const $preview = $(`
            <div class="col-md-2 col-sm-4 mb-2 new-image-preview">
                <div class="position-relative">
                    <img src="" alt="" class="img-thumbnail img-preview">
                    <button type="button" class="btn btn-danger btn-sm position-absolute img-preview-remove" aria-label="Прибрати зображення">
                        &times;
                    </button>
                </div>
            </div>`);

        $preview.data({input: input, index: index});
        $preview.find('img').attr('src', URL.createObjectURL(file));
        $container.append($preview);
    });
}

// Динамічні блоки інформаційної сторінки: додавання з шаблону, видалення і перенумерація.
function initPageBlocks() {
    const wrapper = document.getElementById('page-blocks-wrapper');
    const addButton = document.getElementById('add-page-block');
    const template = document.getElementById('page-block-template');

    if (!wrapper || !addButton || !template) {
        return;
    }

    // Наступний індекс — після найбільшого наявного, а не за кількістю блоків: після помилки валідації блоки
    // приходять з old() з «дірками» в індексах (0, 2), і новий блок з індексом 2 перезаписав би поля наявного.
    let blockIndex = Math.max(-1, ...Array.from(wrapper.querySelectorAll('.page-block-item'), function (item) {
        return Number(item.dataset.index);
    })) + 1;

    // Номери блоків з old() теж мають «дірки» (Блок 1, Блок 3) — перенумеровуємо одразу.
    updateBlockNumbers();

    addButton.addEventListener('click', function () {
        const html = template.innerHTML
            .replaceAll('__INDEX__', blockIndex)
            .replaceAll('__NUMBER__', blockIndex + 1);

        wrapper.insertAdjacentHTML('beforeend', html);
        blockIndex++;

        updateBlockNumbers();

        initSummernote($(wrapper.lastElementChild).find('.summernote'));

        bsCustomFileInput.destroy();
        bsCustomFileInput.init();
    });

    wrapper.addEventListener('click', function (event) {
        const removeButton = event.target.closest('.remove-page-block');

        if (!removeButton) {
            return;
        }

        removeButton.closest('.page-block-item').remove();
        updateBlockNumbers();
    });

    function updateBlockNumbers() {
        wrapper.querySelectorAll('.page-block-item').forEach(function (item, index) {
            const number = item.querySelector('.block-number');
            const sortOrder = item.querySelector('.block-sort-order');

            if (number) {
                number.textContent = index + 1;
            }

            if (sortOrder) {
                sortOrder.value = index;
            }
        });
    }
}
