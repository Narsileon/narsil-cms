<?php

declare(strict_types=1);

namespace Narsil\Cms\Observers;

#region USE

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Narsil\Base\Http\Data\Forms\FieldData;
use Narsil\Base\Http\Data\Forms\InputData;
use Narsil\Base\Http\Data\Forms\Inputs\TableInputData;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Base\Narsil;
use Narsil\Cms\Models\Collections\BlockElement;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Collections\TemplateTabElement;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Pages\PageNode;
use Narsil\Cms\Models\Pages\PageNodeRelation;

#endregion

class PageNodeObserver
{
    #region PUBLIC METHODS

    /**
     * @param PageNode $model
     *
     * @return void
     */
    public function saved(PageNode $model): void
    {
        if ($model->{PageNode::ELEMENT_TYPE})
        {
            $this->syncRelations($model);
        }
    }

    /**
     * @param PageNode $model
     *
     * @return void
     */
    public function saving(PageNode $model): void
    {
        if ($model->owner()->value(Page::REVISION) !== -1)
        {
            throw ValidationException::withMessages(['content' => 'Saved page revisions cannot be edited.']);
        }

        match ($model->{PageNode::ELEMENT_TYPE})
        {
            BlockElement::TABLE => $model->{PageNode::BLOCK_ELEMENT_UUID} = $model->{PageNode::ELEMENT_ID},
            TemplateTabElement::TABLE => $model->{PageNode::TEMPLATE_TAB_ELEMENT_UUID} = $model->{PageNode::ELEMENT_ID},
            default => null,
        };
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @param PageNode $pageNode
     *
     * @return void
     */
    protected function syncRelations(PageNode $pageNode): void
    {
        $pageNode->loadMissing([
            PageNode::RELATION_ELEMENT . '.' . AbstractFormElement::RELATION_BASE,
        ]);

        $field = $pageNode->{PageNode::RELATION_ELEMENT}?->{AbstractFormElement::RELATION_BASE};

        if (in_array($field?->{Field::TYPE}, app(Narsil::class)->relations()) || $field?->{Field::TYPE} === TableInputData::TYPE)
        {
            $pageNode->relations()->delete();

            foreach ($pageNode->getTranslations(PageNode::VALUE) as $language => $translation)
            {
                $identifiers = $this->getIdentifiers($field, $translation);

                foreach ($identifiers as $identifier)
                {
                    if (is_string($identifier) && Str::contains($identifier, '-'))
                    {
                        [$table, $id] = explode('-', $identifier, 2);

                        $pageNode->relations()->create([
                            PageNodeRelation::LANGUAGE => $language,
                            PageNodeRelation::OWNER_UUID => $pageNode->{PageNode::OWNER_UUID},
                            PageNodeRelation::TARGET_ID => $id,
                            PageNodeRelation::TARGET_TYPE => $table,
                        ]);
                    }
                }
            }
        }
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param Field $field
     * @param mixed $translation
     *
     * @return array
     */
    private function getIdentifiers(Field $field, mixed $translation): array
    {
        if (is_array($translation) && isset($translation['asset']))
        {
            $translation = $translation['asset'];
        }

        $identifiers = Arr::wrap($translation);

        if ($field->{Field::TYPE} === TableInputData::TYPE)
        {
            $identifiers = [];

            foreach (Arr::get((array) $field->{Field::SETTINGS}, TableInputData::COLUMNS, []) as $column)
            {
                if (in_array(Arr::get($column, FieldData::INPUT . '.' . InputData::TYPE), app(Narsil::class)->relations(), true))
                {
                    $columnId = Arr::get($column, FieldData::ID);
                    $columnValues = Arr::pluck($translation, $columnId);
                    $columnIdentifiers = Arr::flatten($columnValues);

                    $identifiers = collect($identifiers)
                        ->merge($columnIdentifiers)
                        ->all();
                }
            }
        }

        return $identifiers;
    }

    #endregion
}
