<?php

declare(strict_types=1);

namespace Narsil\Cms\Database\Seeders\Blocks;

#region USE

use Illuminate\Database\Seeder;
use Narsil\Base\Http\Data\Forms\FieldData;
use Narsil\Base\Http\Data\Forms\Inputs\TableInputData;
use Narsil\Cms\Http\Data\Forms\Inputs\PageInputData;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\BlockElement;
use Narsil\Cms\Models\Collections\Field;

#endregion

final class NavigationBlockSeeder extends Seeder
{
    #region CONSTANTS

    /**
     * The handle of the navigation block.
     *
     * @var string
     */
    public const HANDLE = 'navigation';

    /**
     * @var string
     */
    public const PAGE = 'page';

    /**
     * The name of the pages field.
     *
     * @var string
     */
    public const PAGES = 'pages';

    #endregion

    #region PUBLIC METHODS

    /**
     * @return Block
     */
    public function run(): Block
    {
        $block = Block::firstWhere(Block::HANDLE, self::HANDLE);

        if ($block)
        {
            if (!$block->fields()->wherePivot(BlockElement::HANDLE, self::PAGES)->exists())
            {
                $block->fields()->attach($this->createPagesField(), [
                    BlockElement::HANDLE => self::PAGES,
                    BlockElement::LABEL => 'Pages',
                    BlockElement::POSITION => 1,
                ]);
            }

            $field = $block->fields()->wherePivot(BlockElement::HANDLE, self::PAGES)->firstOrFail();
            $field->update($this->pagesFieldAttributes());
        }
        else
        {
            $block = $this->createBlock();
        }

        return $block;
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @return Block
     */
    private function createBlock(): Block
    {
        $layoutBlock = new LayoutBlockSeeder()->run();

        $pageField = $this->createPagesField();

        return Block::factory()
            ->hasAttached(
                $layoutBlock,
                [
                    BlockElement::HANDLE => 'layout',
                    BlockElement::LABEL => 'Layout',
                    BlockElement::POSITION => 0,
                ],
                Block::RELATION_BLOCKS
            )
            ->hasAttached(
                $pageField,
                [
                    BlockElement::HANDLE => self::PAGES,
                    BlockElement::LABEL => 'Pages',
                    BlockElement::POSITION => 1,
                ],
                Block::RELATION_FIELDS
            )
            ->create([
                Block::HANDLE => self::HANDLE,
                Block::LABEL => 'Navigation',
            ]);
    }

    /**
     * @return Field
     */
    private function createPagesField(): Field
    {
        return Field::factory()->create($this->pagesFieldAttributes());
    }

    /**
     * @return array
     */
    private function pagesFieldAttributes(): array
    {
        return [
            Field::HANDLE => self::PAGES,
            Field::LABEL => 'Pages',
            Field::SETTINGS => new TableInputData(
                columns: [
                    new FieldData(
                        id: self::PAGE,
                        input: new PageInputData(),
                        label: 'Page',
                        required: true,
                    ),
                ],
            )->toArray(),
            Field::TYPE => TableInputData::TYPE,
        ];
    }

    #endregion
}
