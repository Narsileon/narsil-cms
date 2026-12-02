<?php

declare(strict_types=1);

namespace Narsil\Cms\View\Components\Blocks\Input;

#region USE

use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Narsil\Base\Http\Data\OptionData;
use Narsil\Cms\Http\Data\Forms\Inputs\PageInputData;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

final class InputPage extends Component
{
    #region CONSTRUCTOR

    /**
     * @param mixed $element
     * @param mixed $id
     * @param mixed $input
     * @param mixed $languages
     * @param string|null $name
     * @param array $options
     * @param mixed $value
     *
     * @return void
     */
    public function __construct(
        mixed $element,
        mixed $id,
        mixed $input,
        mixed $languages = [],
        ?string $name = null,
        array $options = [],
        mixed $value = null,
    ) {
        $this->fetchParams = [PageInputData::TYPES => $input->types ?? []];
        $this->multiple = (bool) ($input->multiple ?? false);
        $this->id = $id;
        $this->name = $name ?? (string) $id;
        $this->options = $this->getOptions($input, $options, $value);
        $this->required = (bool) ($element->required ?? false);
        $this->value = $value;
    }

    #endregion

    #region PROPERTIES

    /**
     * @var array<string,mixed>
     */
    public readonly array $fetchParams;

    /**
     * @var mixed
     */
    public readonly mixed $id;

    /**
     * @var boolean
     */
    public readonly bool $multiple;

    /**
     * @var string
     */
    public readonly string $name;

    /**
     * @var array
     */
    public readonly array $options;

    /**
     * @var boolean
     */
    public readonly bool $required;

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
        return view('narsil-cms::components.blocks.input.input-page');
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param mixed $input
     * @param array $options
     * @param mixed $value
     *
     * @return array
     */
    private function getOptions(mixed $input, array $options, mixed $value): array
    {
        if ($options === [])
        {
            $options = $input->options ?? [];
        }

        $ids = Collection::make(Arr::wrap($value))->filter(function (mixed $identifier): bool
        {
            return is_string($identifier) && Str::startsWith($identifier, SitePage::TABLE . '-');
        })->map(function (string $identifier): string
        {
            return Str::after($identifier, SitePage::TABLE . '-');
        });

        if ($ids->isNotEmpty())
        {
            $selectedOptions = SitePage::query()->whereKey($ids->all())->get()->map(function (SitePage $page): OptionData
            {
                $page->previewRevision = true;

                return $page->toOption();
            });
            $options = Collection::make($options)
                ->merge($selectedOptions)
                ->unique(OptionData::VALUE)
                ->values()
                ->all();
        }

        return $options;
    }

    #endregion
}
