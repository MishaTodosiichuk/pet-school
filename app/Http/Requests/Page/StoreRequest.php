<?php

declare(strict_types=1);

namespace App\Http\Requests\Page;

use App\Rules\AllowedVideoSources;
use App\Services\Page\PageServiceInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Fluent;

class StoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150', 'min:3'],
            'blocks' => ['sometimes', 'array'],
            'blocks.*' => ['array'],
            'blocks.*.title' => ['nullable', 'string', 'max:255'],
            // Обмеження тексту — у withValidator(): лише для нових і змінених блоків
            'blocks.*.text' => ['nullable', 'string'],
            'blocks.*.publish' => ['nullable', 'boolean'],
            // max — межа колонки INT у MySQL: більше число дало б помилку бази
            'blocks.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            // extensions — розширення від клієнта (з ним файл і зберігається), mimetypes — фактичний вміст: HTML, SVG чи
            // PHP під іменем .pdf не проходять. application/zip — так PHP часто розпізнає справжні docx/xlsx.
            'blocks.*.file' => [
                'nullable',
                'file',
                'max:'.PageServiceInterface::BLOCK_FILE_MAX_KILOBYTES,
                'extensions:'.implode(',', PageServiceInterface::BLOCK_FILE_EXTENSIONS),
                'mimetypes:'.implode(',', PageServiceInterface::BLOCK_FILE_MIME_TYPES),
            ],
        ];
    }

    /**
     * Зображення в тексті лягали б base64 у HTML і роздували відповідь сторінки; max — щоб і без них текст блоку не
     * розростався без меж (вдвічі більше, ніж опис новини). Обмеження з'явились пізніше за контент, тож перевіряються
     * лише для нового й зміненого тексту: форма надсилає всі блоки, і старий блок не заважає зберегти сторінку.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->sometimes(
            'blocks.*.text',
            ['max:20000', 'not_regex:/<img\\b/i', new AllowedVideoSources],
            // Блок, який не є масивом, приходить сюди як є: його відхиляє правило blocks.*
            fn (Fluent $input, mixed $block) => $block instanceof Fluent && $this->blockTextChanged($block),
        );
    }

    /**
     * Чи новий або змінений текст блоку. Під час створення сторінки всі блоки нові.
     */
    protected function blockTextChanged(Fluent $block): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [
            'blocks.*.text.not_regex' => 'Текст блоку не може містити зображень: лише текст і посилання на відео.',
            'blocks.*.text.max' => 'Текст блоку не може бути довшим за :max символів.',
        ];
    }
}
