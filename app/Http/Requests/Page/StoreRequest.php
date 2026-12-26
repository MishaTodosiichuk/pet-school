<?php

declare(strict_types=1);

namespace App\Http\Requests\Page;

use App\Services\Page\PageServiceInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'blocks' => ['nullable', 'array'],
            'blocks.*.title' => ['nullable', 'string', 'max:255'],
            // Зображення в тексті лягали б base64 у HTML і роздували відповідь сторінки; max — щоб і без них текст
            // блоку не розростався без меж (вдвічі більше, ніж опис новини)
            'blocks.*.text' => ['nullable', 'string', 'max:20000', 'not_regex:/<img\\b/i'],
            'blocks.*.publish' => ['nullable', 'boolean'],
            'blocks.*.sort_order' => ['nullable', 'integer'],
            // extensions — розширення від клієнта (з ним файл і зберігається), mimetypes — фактичний вміст: HTML, SVG чи
            // PHP під іменем .pdf не проходять. application/zip — так PHP часто розпізнає справжні docx/xlsx.
            'blocks.*.file' => [
                'nullable',
                'file',
                'max:10240',
                'extensions:'.implode(',', PageServiceInterface::BLOCK_FILE_EXTENSIONS),
                'mimetypes:'.implode(',', PageServiceInterface::BLOCK_FILE_MIME_TYPES),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'blocks.*.text.not_regex' => 'Текст блоку не може містити зображень.',
            'blocks.*.text.max' => 'Текст блоку не може бути довшим за :max символів.',
        ];
    }
}
