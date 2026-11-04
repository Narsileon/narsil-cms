<?php

declare(strict_types=1);

namespace Narsil\Cms\Services\LiveEditor;

#region USE

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Narsil\Base\Http\Data\Forms\FieldData as BaseFieldData;
use Narsil\Base\Http\Data\OptionData;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Base\Models\Storages\Asset;
use Narsil\Cms\Http\Data\Forms\FieldData;
use Narsil\Cms\Http\Data\Forms\FieldsetData;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Pages\PageNode;
use Narsil\Cms\Models\Pages\PageNodeRelation;

#endregion

class PageNodeInspectorService
{
    #region CONSTANTS

    /**
     * The name of the "block id" attribute.
     *
     * @var string
     */
    final public const BLOCK_ID = 'blockId';

    /**
     * The name of the "data" attribute.
     *
     * @var string
     */
    final public const DATA = 'data';

    /**
     * The name of the "node uuid" attribute.
     *
     * @var string
     */
    final public const NODE_UUID = 'nodeUuid';

    /**
     * The name of the "options" attribute.
     *
     * @var string
     */
    final public const OPTIONS = 'options';

    #endregion

    #region PROPERTIES

    /**
     * @var array
     */
    private array $data = [];

    /**
     * @var Collection<string,Collection<integer,PageNode>>
     */
    private Collection $nodes;

    /**
     * @var array
     */
    private array $options = [];

    #endregion

    #region PUBLIC METHODS

    /**
     * @param Page $revision
     * @param PageNode $node
     *
     * @return array
     */
    public function build(Page $revision, PageNode $node): array
    {
        $nodes = $revision->{Page::RELATION_NODES};

        $nodes->loadMissing([
            PageNode::RELATION_BLOCK,
            PageNode::RELATION_ELEMENT,
            PageNode::RELATION_RELATIONS,
        ]);

        $node->loadMissing([
            PageNode::RELATION_BLOCK,
        ]);

        $block = $node->{PageNode::RELATION_BLOCK};

        $this->data = [];
        $this->nodes = $nodes->groupBy(PageNode::PARENT_UUID);
        $this->options = [];

        $elements = $this->processElements(
            $block->{Block::RELATION_ELEMENTS},
            $node->{PageNode::UUID},
        );

        return [
            self::BLOCK_ID => $node->{PageNode::BLOCK_ID},
            self::DATA => $this->data,
            FieldsetData::ELEMENTS => $elements,
            OptionData::LABEL => $block->{Block::LABEL},
            self::NODE_UUID => $node->{PageNode::UUID},
            self::OPTIONS => $this->options,
        ];
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param string|null $parentUuid
     *
     * @return Collection<string,PageNode>
     */
    private function childNodesByHandle(?string $parentUuid): Collection
    {
        $nodes = collect();

        if ($parentUuid)
        {
            $nodes = $this->nodes
                ->get($parentUuid, collect())
                ->filter(function (PageNode $node)
                {
                    return $node->{PageNode::RELATION_ELEMENT} !== null;
                })
                ->keyBy(function (PageNode $node)
                {
                    return $node->{PageNode::RELATION_ELEMENT}->{AbstractFormElement::HANDLE};
                });
        }

        return $nodes;
    }

    /**
     * @param Collection $elements
     * @param string|null $parentUuid
     * @param string|null $path
     *
     * @return array
     */
    private function processElements(Collection $elements, ?string $parentUuid, ?string $path = null): array
    {
        $childNodes = $this->childNodesByHandle($parentUuid);

        $fields = [];

        foreach ($elements as $element)
        {
            $handle = $element->{AbstractFormElement::HANDLE};

            $key = $handle;

            if ($path)
            {
                $key = "$path.$handle";
            }

            $childNode = $childNodes->get($handle);

            if ($element->{AbstractFormElement::BASE_TYPE} === Field::TABLE)
            {
                $field = $element->{AbstractFormElement::RELATION_BASE};

                if ($field->{Field::TYPE} === PageNodeTreeService::TYPE_BUILDER)
                {
                    continue;
                }

                if ($childNode)
                {
                    $this->setValue($element, $childNode, $key);
                }

                $fields[] = FieldData::fromElement($element)
                    // The inspector is a narrow panel, so the column widths of
                    // the regular form layout are dropped for a single column.
                    ->set(BaseFieldData::WIDTH, 100);

                continue;
            }

            $base = $element->{AbstractFormElement::RELATION_BASE};

            $fieldset = FieldsetData::fromElement($element);

            $fieldset->set(FieldsetData::ELEMENTS, $this->processElements(
                $base->{Block::RELATION_ELEMENTS},
                $childNode?->{PageNode::UUID},
                $key,
            ));

            $fields[] = $fieldset;
        }

        return $fields;
    }

    /**
     * @param AbstractFormElement $element
     * @param PageNode $node
     * @param string $key
     *
     * @return void
     */
    private function setValue(AbstractFormElement $element, PageNode $node, string $key): void
    {
        $relations = $node->{PageNode::RELATION_RELATIONS};

        if (count($relations) > 0)
        {
            $this->options[$key] = $relations
                ->map(function (PageNodeRelation $relation): ?OptionData
                {
                    $target = $relation->{PageNodeRelation::RELATION_TARGET};

                    if ($target instanceof Asset)
                    {
                        return new OptionData(
                            label: $target->{Asset::ATTRIBUTE_FILENAME},
                            value: Asset::TABLE . '-' . $target->getKey(),
                        );
                    }

                    return $target?->toOption();
                })
                ->filter()
                ->values()
                ->all();

        }

        if ($element->{AbstractFormElement::TRANSLATABLE})
        {
            $value = $node->getTranslations(PageNode::VALUE);

            if (empty($value))
            {
                $value = (object) [];
            }
        }
        else
        {
            $value = null;

            if ($node->getTranslations(PageNode::VALUE) !== [])
            {
                $value = $node->{PageNode::VALUE};
            }
        }

        if ($element->{AbstractFormElement::TRANSLATABLE})
        {
            foreach ($value as $language => $translation)
            {
                if (is_array($translation) && isset($translation['asset']))
                {
                    $value[$language] = $translation['asset'];
                }
            }
        }
        elseif (is_array($value) && isset($value['asset']))
        {
            $value = $value['asset'];
        }

        Arr::set($this->data, $key, $value);
    }

    #endregion
}
