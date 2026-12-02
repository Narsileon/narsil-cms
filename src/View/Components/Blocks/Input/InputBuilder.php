<?php

declare(strict_types=1);

namespace Narsil\Cms\View\Components\Blocks\Input;

#region USE

use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Narsil\Base\Http\Data\OptionData;
use Narsil\Cms\Http\Data\Forms\Inputs\BuilderInputData;

#endregion

class InputBuilder extends Component
{
    #region CONSTRUCTOR

    /**
     * @param mixed $element
     * @param mixed $id
     * @param mixed $input
     * @param mixed $languages
     * @param mixed $name
     * @param mixed $value
     *
     * @return void
     */
    public function __construct(
        mixed $element,
        mixed $id,
        mixed $input,
        mixed $languages = [],
        mixed $name = null,
        mixed $value = null,
    ) {
        $this->element = $element;
        $this->id = $id;
        $this->input = $input;
        $this->languages = $this->resolveLanguages($languages);
        $this->name = $name ?? (string) $id;
        $tokens = $this->getBuilderTokens((string) $id);
        $this->indexToken = $tokens['index'];
        $this->uuidToken = $tokens['uuid'];
        $this->builderKey = $tokens['key'];
        $this->blocks = $this->resolveBlocks($input);
        $this->items = $this->resolveItems($value);
        $this->templateUrls = $this->getTemplateUrls();
    }

    #endregion

    #region PROPERTIES

    /**
     * @var array<string,mixed>
     */
    public readonly array $blocks;

    /**
     * @var string
     */
    public readonly string $builderKey;

    /**
     * @var mixed
     */
    public readonly mixed $element;

    /**
     * @var mixed
     */
    public readonly mixed $id;

    /**
     * @var string
     */
    public readonly string $indexToken;

    /**
     * @var mixed
     */
    public readonly mixed $input;

    /**
     * @var array<int,mixed>
     */
    public readonly array $items;

    /**
     * @var array<int,array{label:mixed,value:string}>
     */
    public readonly array $languages;

    /**
     * @var string
     */
    public readonly string $name;

    /**
     * @var array<string,string>
     */
    public readonly array $templateUrls;

    /**
     * @var string
     */
    public readonly string $uuidToken;

    #endregion

    #region PUBLIC METHODS

    /**
     * @return View
     */
    public function render(): View
    {
        return view('narsil-cms::components.blocks.input.input-builder');
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param string $id
     *
     * @return array<string,string>
     */
    private function getBuilderTokens(string $id): array
    {
        preg_match_all('/__BUILDER_INDEX_(\d+)__/', $id, $matches);

        $depth = 0;
        $builderKey = (string) Str::uuid();

        if ($matches[1] !== [])
        {
            $parentDepth = (int) Arr::last($matches[1]);
            $depth = $parentDepth + 1;
            $builderKey .= "-__BUILDER_UUID_{$parentDepth}__";
        }

        return [
            'index' => "__BUILDER_INDEX_{$depth}__",
            'key' => $builderKey,
            'uuid' => "__BUILDER_UUID_{$depth}__",
        ];
    }

    /**
     * @return array<string,string>
     */
    private function getTemplateUrls(): array
    {
        $urls = [];

        $blockIds = collect($this->blocks)
            ->keys();

        foreach ($blockIds as $blockId)
        {
            $urls[$blockId] = URL::signedRoute($this->input->templateRoute, [
                $this->input->templateParameter => $blockId,
                'languages' => $this->languages,
            ]);
        }

        return $urls;
    }

    /**
     * @param mixed $input
     *
     * @return array<string,mixed>
     */
    private function resolveBlocks(mixed $input): array
    {
        $blocks = [];

        foreach (Arr::get($input, BuilderInputData::ELEMENTS, $input->{BuilderInputData::ELEMENTS} ?? []) as $block)
        {
            $blockId = Arr::get($block, 'block_id', $block->block_id ?? null);

            if ($blockId === null)
            {
                continue;
            }

            $blocks[(string) $blockId] = $block;
        }

        return $blocks;
    }

    /**
     * @param mixed $value
     *
     * @return array<int,mixed>
     */
    private function resolveItems(mixed $value): array
    {
        $items = [];

        if (is_array($value) || is_object($value))
        {
            $sourceItems = collect((array) $value)
                ->values();

            foreach ($sourceItems as $index => $item)
            {
                $items[] = [
                    'block' => $this->blocks[(string) Arr::get($item, 'block_id', $item->block_id ?? null)] ?? null,
                    'item' => $item,
                    'uuid' => Arr::get($item, 'uuid', $item->uuid ?? 'item-' . $index),
                ];
            }
        }

        return $items;
    }

    /**
     * @param mixed $languages
     *
     * @return array<int,array{label:mixed,value:string}>
     */
    private function resolveLanguages(mixed $languages): array
    {
        $resolvedLanguages = [];

        if (is_iterable($languages))
        {
            foreach ($languages as $language)
            {
                $value = (string) Arr::get($language, OptionData::VALUE, $language->{OptionData::VALUE} ?? '');

                if ($value !== '')
                {
                    $resolvedLanguages[] = [
                        'label' => Arr::get($language, OptionData::LABEL, $language->{OptionData::LABEL} ?? $value),
                        'value' => $value,
                    ];
                }
            }
        }

        if ($resolvedLanguages === [])
        {
            $locale = app()->getLocale();

            $resolvedLanguages[] = [
                'label' => $locale,
                'value' => $locale,
            ];
        }

        return $resolvedLanguages;
    }

    #endregion
}
