<?php

declare(strict_types=1);

/**
 * Українські повідомлення для правил, які використовує проєкт. Для решти діє запасна локаль (англійська): додаючи нове
 * правило у FormRequest, додайте сюди його текст.
 */
return [
    'array' => 'Поле «:attribute» має бути списком.',
    'boolean' => 'Поле «:attribute» може бути лише «так» або «ні».',
    'date' => 'Поле «:attribute» має бути датою.',
    'date_format' => 'Поле «:attribute» має бути у форматі :format.',
    'after_or_equal' => 'Поле «:attribute» має бути не раніше за :date.',
    'distinct' => 'Поле «:attribute» повторюється.',
    'email' => 'Поле «:attribute» має бути адресою електронної пошти.',
    'exists' => 'Вибране значення поля «:attribute» не існує.',
    'extensions' => 'Поле «:attribute»: дозволені розширення — :values.',
    'file' => 'Поле «:attribute» має бути файлом.',
    'image' => 'Поле «:attribute» має бути зображенням.',
    'in' => 'Вибране значення поля «:attribute» неприпустиме.',
    'integer' => 'Поле «:attribute» має бути цілим числом.',
    'max' => [
        'array' => 'Поле «:attribute»: не більше ніж :max за один раз.',
        'file' => 'Поле «:attribute»: файл не може бути більшим за :max КБ.',
        'numeric' => 'Поле «:attribute» не може бути більшим за :max.',
        'string' => 'Поле «:attribute» не може бути довшим за :max символів.',
    ],
    'mimes' => 'Поле «:attribute»: дозволені формати — :values.',
    'mimetypes' => 'Поле «:attribute»: вміст файлу не відповідає дозволеним форматам.',
    'min' => [
        'array' => 'Поле «:attribute»: не менше ніж :min.',
        'file' => 'Поле «:attribute»: файл не може бути меншим за :min КБ.',
        'numeric' => 'Поле «:attribute» не може бути меншим за :min.',
        'string' => 'Поле «:attribute» не може бути коротшим за :min символів.',
    ],
    'not_in' => 'Вибране значення поля «:attribute» неприпустиме.',
    'not_regex' => 'Поле «:attribute» має неприпустимий вміст.',
    'numeric' => 'Поле «:attribute» має бути числом.',
    'prohibited' => 'Поле «:attribute» заповнювати не можна.',
    'regex' => 'Поле «:attribute» має неприпустимий формат.',
    'required' => 'Поле «:attribute» обов’язкове.',
    'string' => 'Поле «:attribute» має бути текстом.',
    'unique' => 'Таке значення поля «:attribute» вже зайняте.',
    'uploaded' => 'Не вдалося завантажити файл у полі «:attribute»: можливо, він завеликий.',

    'custom' => [
        'slug' => [
            'regex' => 'Слаг може містити лише літери, цифри, дефіс і підкреслення.',
        ],
    ],

    'attributes' => [
        'address' => 'Адреса',
        'blocks' => 'Динамічні блоки',
        'blocks.*' => 'Динамічний блок',
        'blocks.*.file' => 'Файл блоку',
        'blocks.*.id' => 'Номер блоку',
        'blocks.*.publish' => 'Опублікувати блок',
        'blocks.*.sort_order' => 'Порядок блоку',
        'blocks.*.text' => 'Опис блоку',
        'blocks.*.title' => 'Назва блоку',
        'captcha' => 'reCAPTCHA',
        'code_edrpou' => 'Код ЄДРПОУ',
        'description' => 'Опис',
        'email' => 'Електронна адреса',
        'head_institution' => 'Керівник установи',
        'images' => 'Зображення',
        'images.*' => 'Зображення',
        'images_uploads' => 'Нові зображення',
        'images_uploads.*' => 'Нове зображення',
        'key' => 'Ключ',
        'message' => 'Повідомлення',
        'name' => 'ПІБ',
        'page_id' => 'Сторінка',
        'parent_id' => 'Батьківський елемент',
        'password' => 'Пароль',
        'phone' => 'Телефон',
        'phone_number' => 'Контактний телефон',
        'publish' => 'Опублікувати',
        'query' => 'Пошук',
        'schedule' => 'Графік роботи',
        'slug' => 'Слаг',
        'title' => 'Назва',
        'zip_code' => 'Поштовий індекс',
    ],
];
