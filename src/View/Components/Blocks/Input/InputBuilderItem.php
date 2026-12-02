<?php

declare(strict_types=1);

namespace Narsil\Cms\View\Components\Blocks\Input;

#region USE

use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\View\Component;
use Narsil\Base\Http\Data\Forms\FieldsetData;
use Traversable;

#endregion

class InputBuilderItem extends Component
{
    #region CONSTRUCTOR

    /**
     * @param string $builderId
     * @param string $builderName
     * @param integer|string $itemIndex
     * @param string $itemUuid
     * @param mixed $item
     * @param mixed $block
     * @param array<int,mixed> $languages
     *
     * @return void
     */
    public function __construct(
        string $builderId,
        string $builderName,
        string|int $itemIndex,
        string $itemUuid,
        mixed $item,
        mixed $block,
        array $languages = [],
    ) {
        $this->activeValues = Arr::get($item, 'active', $item->active ?? []);
        $this->block = $block;
        $this->blockId = Arr::get($block, 'block_id', $block->block_id ?? Arr::get($item, 'block_id', $item->block_id ?? null));
        $this->builderId = $builderId;
        $this->builderName = $builderName;
        $this->item = $item;
        $this->itemIndex = $itemIndex;
        $this->itemUuid = $itemUuid;
        $this->languages = $languages;
        $this->elements = $this->getElements($block, $builderId . '.' . $itemIndex . '.children', Arr::get($item, 'children', $item->children ?? []));
    }

    #endregion

    #region PROPERTIES

    /**
     * @var mixed
     */
    public readonly mixed $activeValues;

    /**
     * @var mixed
     */
    public readonly mixed $block;

    /**
     * @var mixed
     */
    public readonly mixed $blockId;

    /**
     * @var string
     */
    public readonly string $builderId;

    /**
     * @var string
     */
    public readonly string $builderName;

    /**
     * @var array
     */
    public readonly array $elements;

    /**
     * @var mixed
     */
    public readonly mixed $item;

    /**
     * @var int|string
     */
    public readonly string|int $itemIndex;

    /**
     * @var string
     */
    public readonly string $itemUuid;

    /**
     * @var array<int,mixed>
     */
    public readonly array $languages;

    #endregion

    #region PUBLIC METHODS

    /**
     * @return View
     */
    public function render(): View
    {
        return view('narsil-cms::components.blocks.input.input-builder-item');
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param mixed $fieldset
     * @param string $path
     * @param mixed $values
     *
     * @return array
     */
    private function getElements(mixed $fieldset, string $path, mixed $values): array
    {
        $elements = [];

        foreach (Arr::get($fieldset, FieldsetData::ELEMENTS, $fieldset->{FieldsetData::ELEMENTS} ?? []) as $element)
        {
            $id = Arr::get($element, FieldsetData::ID, $element->{FieldsetData::ID} ?? null);
            $nested = Arr::get($element, FieldsetData::ELEMENTS, $element->{FieldsetData::ELEMENTS} ?? null);
            $elements[] = [
                'element' => $element,
                'fieldset' => is_array($nested) || $nested instanceof Traversable,
                'id' => $path . '.' . $id,
                'value' => Arr::get(Arr::accessible($values) ? $values : (array) $values, $id),
            ];
        }

        return $elements;
    }

    #endregion
}
