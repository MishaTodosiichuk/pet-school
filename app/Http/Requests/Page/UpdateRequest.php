<?php

declare(strict_types=1);

namespace App\Http\Requests\Page;

use App\Http\Requests\Concerns\DetectsChangedText;
use App\Http\Requests\Concerns\ReadsLoadedIds;
use App\Services\Page\PageServiceInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Fluent;

/**
 * Правила як у створенні; наявні блоки ще й передають свій id, а обмеження тексту діють лише для змінених.
 */
class UpdateRequest extends StoreRequest
{
    use DetectsChangedText, ReadsLoadedIds;

    /**
     * Збережені тексти блоків сторінки за id, щоб не читати їх із бази для кожного блоку.
     *
     * @var array<int, string|null>|null
     */
    private ?array $savedBlockTexts = null;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // distinct: два рядки з одним id оновили б один блок двічі, і другий блок зник би
            'blocks.*.id' => ['nullable', 'integer', 'distinct'],
            'loaded_blocks' => $this->loadedIdsRules(),
        ];
    }

    /**
     * Блок без id або з чужим id — новий. Наявний блок змінений, якщо його текст відрізняється від збереженого.
     */
    protected function blockTextChanged(Fluent $block): bool
    {
        $this->savedBlockTexts ??= app(PageServiceInterface::class)->getBlockTexts($this->route('page'));

        $id = (int) $block->get('id');

        if (! array_key_exists($id, $this->savedBlockTexts)) {
            return true;
        }

        return $this->textChanged($block->get('text'), $this->savedBlockTexts[$id]);
    }
}
