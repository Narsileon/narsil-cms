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

class InputBuilderFieldset extends Component
{
    #region CONSTRUCTOR

    /**
     * @param mixed $fieldset
     * @param mixed $id
     * @param mixed $languages
     * @param mixed $value
     *
     * @return void
     */
    public function __construct(
        mixed $fieldset,
        mixed $id,
        mixed $languages = [],
        mixed $value = null,
    ) {
        $this->fieldset = $fieldset;
        $this->id = $id;
        $this->languages = $languages;
        $this->value = $value;
        $this->elements = $this->getElements($fieldset, $id, $value);
    }

    #endregion

    #region PROPERTIES

    /**
     * @var array
     */
    public readonly array $elements;

    /**
     * @var mixed
     */
    public readonly mixed $fieldset;

    /**
     * @var mixed
     */
    public readonly mixed $id;

    /**
     * @var mixed
     */
    public readonly mixed $languages;

    /**
     * @var mixed
     */
    public readonly mixed $value;

    #endregion

    #region PUBLIC METHODS

    /**
     * @return View
     */
    public function render(): View
    {
        return view('narsil-cms::components.blocks.input.input-builder-fieldset');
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
