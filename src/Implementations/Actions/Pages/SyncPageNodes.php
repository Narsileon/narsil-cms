<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Actions\Pages;

#region USE

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Narsil\Base\Implementations\Action;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Cms\Contracts\Actions\Pages\SyncPageNodes as Contract;
use Narsil\Cms\Http\Data\Forms\Inputs\BuilderInputData;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Collections\TemplateTab;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Pages\PageNode;

#endregion

class SyncPageNodes extends Action implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function run(Page $revision, array $attributes): Page
    {
        foreach ($revision->{Page::RELATION_TEMPLATE}->{Template::RELATION_TABS} as $templateTab)
        {
            static::syncElements($revision, $templateTab->{TemplateTab::RELATION_ELEMENTS}, $attributes);
        }

        return $revision;
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param Page $revision
     * @param Collection $elements
     * @param array $attributes
     * @param PageNode|null $parent
     * @param string|null $path
     *
     * @return void
     */
    private static function syncElements(Page $revision, Collection $elements, array $attributes, ?PageNode $parent = null, ?string $path = null): void
    {
        foreach ($elements as $position => $element)
        {
            $handle = $element->{AbstractFormElement::HANDLE};

            if ($element->{AbstractFormElement::BASE_TYPE} === Field::TABLE)
            {
                $field = $element->{AbstractFormElement::RELATION_BASE};

                $key = $handle;

                if ($path)
                {
                    $key = "$path.$handle";
                }

                $value = Arr::get($attributes, $key, []);

                if ($field->{Field::TYPE} === BuilderInputData::TYPE)
                {
                    $fieldPageNode = PageNode::create([
                        PageNode::ELEMENT_ID => $element->getKey(),
                        PageNode::ELEMENT_TYPE => $element->getTable(),
                        PageNode::OWNER_UUID => $revision->{Page::UUID},
                        PageNode::PARENT_UUID => $parent?->getKey(),
                        PageNode::PATH => $key,
                    ]);

                    if (!is_array($value))
                    {
                        continue;
                    }

                    foreach ($value as $index => $block)
                    {
                        $blockPageNode = PageNode::create([
                            PageNode::ACTIVE => Arr::get($block, PageNode::ACTIVE, [
                                Config::get('app.locale') => true,
                            ]),
                            PageNode::BLOCK_ID => Arr::get($block, PageNode::BLOCK_ID),
                            PageNode::OWNER_UUID => $revision->{Page::UUID},
                            PageNode::PARENT_UUID => $fieldPageNode->getKey(),
                            PageNode::PATH => "$key.$index",
                            PageNode::POSITION => $index,
                        ]);

                        $blockPageNode->loadMissing([
                            PageNode::RELATION_BLOCK,
                        ]);

                        $nextPath = "$key.$index." . PageNode::RELATION_CHILDREN;

                        static::syncElements($revision, $blockPageNode->{PageNode::RELATION_BLOCK}->{Block::RELATION_ELEMENTS}, $attributes, $blockPageNode, $nextPath);
                    }
                }
                else
                {
                    PageNode::create([
                        PageNode::ELEMENT_ID => $element->getKey(),
                        PageNode::ELEMENT_TYPE => $element->getTable(),
                        PageNode::OWNER_UUID => $revision->{Page::UUID},
                        PageNode::PARENT_UUID => $parent?->getKey(),
                        PageNode::PATH => $key,
                        PageNode::POSITION => $position,
                        PageNode::VALUE => $value,
                    ]);
                }
            }
            else
            {
                $block = $element->{AbstractFormElement::RELATION_BASE};

                if ($block->{Block::VIRTUAL})
                {
                    $nextPath = $path;
                }
                else
                {
                    $nextPath = $handle;

                    if ($path)
                    {
                        $nextPath = "$path.$handle";
                    }
                }

                $blockPageNode = PageNode::create([
                    PageNode::ELEMENT_ID => $element->getKey(),
                    PageNode::ELEMENT_TYPE => $element->getTable(),
                    PageNode::OWNER_UUID => $revision->{Page::UUID},
                    PageNode::PARENT_UUID => $parent?->getKey(),
                    PageNode::PATH => $nextPath,
                    PageNode::POSITION => $position,
                ]);

                static::syncElements($revision, $block->{Block::RELATION_ELEMENTS}, $attributes, $blockPageNode, $nextPath);
            }
        }
    }

    #endregion
}
