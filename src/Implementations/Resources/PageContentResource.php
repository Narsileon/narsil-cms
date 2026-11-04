<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Resources;

#region USE

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Narsil\Base\Implementations\Resource;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Cms\Contracts\Resources\PageContentResource as Contract;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Pages\PageNode;

#endregion

class PageContentResource extends Resource implements Contract
{
    #region CONSTRUCTOR

    /**
     * {@inheritDoc}
     */
    public function __construct(mixed $resource)
    {
        $this->nodes = $resource->{Page::RELATION_NODES}
            ->groupBy(PageNode::PARENT_UUID);

        parent::__construct($resource);
    }

    #endregion

    #region PROPERTIES

    /**
     * @var array
     */
    protected array $data = [];

    /**
     * @var Collection<string,PageNode>
     */
    protected readonly Collection $nodes;

    #endregion

    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function toArray(Request $request): array
    {
        $this->data = [];

        $this->processNodes();

        return $this->data;
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @param string|null $parentUuid
     * @param string|null $path
     *
     * @return void
     */
    protected function processNodes(?string $parentUuid = null, ?string $path = null): void
    {
        $nodes = $this->nodes->get($parentUuid, []);

        foreach ($nodes as $node)
        {
            $element = $node->{PageNode::RELATION_ELEMENT};

            $handle = $element->{AbstractFormElement::HANDLE};

            if ($element->{AbstractFormElement::BASE_TYPE} === Field::TABLE)
            {
                $field = $element->{AbstractFormElement::RELATION_BASE};

                $key = $handle;

                if ($path)
                {
                    $key = "$path.$handle";
                }

                if ($field->{Field::TYPE} === 'builder')
                {
                    $blockNodes = $this->nodes->get($node->{PageNode::UUID}, []);

                    foreach ($blockNodes as $index => $blockNode)
                    {
                        Arr::set($this->data, "$key.$index", [
                            PageNode::ACTIVE => $blockNode->getTranslations(PageNode::ACTIVE),
                            PageNode::BLOCK_ID => $blockNode->{PageNode::BLOCK_ID},
                            PageNode::UUID => $blockNode->{PageNode::UUID},
                        ]);

                        $nextPath = "$key.$index." . PageNode::RELATION_CHILDREN;

                        $this->processNodes($blockNode->{PageNode::UUID}, $nextPath);
                    }
                }
                else
                {
                    if ($element->{AbstractFormElement::TRANSLATABLE})
                    {
                        $value = $node->getTranslations(PageNode::VALUE);

                        if (empty($value))
                        {
                            $value = [];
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

                $this->processNodes($node->{PageNode::UUID}, $nextPath);
            }
        }
    }

    #endregion
}
