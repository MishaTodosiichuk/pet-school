<?php

namespace App\Http\Requests\Page;

use App\Services\Page\PageServiceInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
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
            // distinct: два рядки з одним id оновили б один блок двічі, і другий блок зник би
            'blocks.*.id' => ['nullable', 'integer', 'distinct'],
            'blocks.*.title' => ['nullable', 'string', 'max:255'],
            'blocks.*.text' => ['nullable', 'string'],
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
}
