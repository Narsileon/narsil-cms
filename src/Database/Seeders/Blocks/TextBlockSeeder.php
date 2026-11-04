<?php

declare(strict_types=1);

namespace Narsil\Cms\Database\Seeders\Blocks;

#region USE

use Illuminate\Database\Seeder;
use Narsil\Cms\Database\Seeders\Fields\RichTextFieldSeeder;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\BlockElement;

#endregion

final class TextBlockSeeder extends Seeder
{
    #region CONSTANTS

    /**
     * The name of the "heading" block.
     *
     * @var string
     */
    public const HEADING = 'heading';

    /**
     * The name of the "layout" block.
     *
     * @var string
     */
    public const LAYOUT = 'layout';

    /**
     * The name of the "text" field.
     *
     * @var string
     */
    public const TEXT = 'text';

    #endregion

    #region PUBLIC METHODS

    /**
     * @return Block
     */
    public function run(): Block
    {
        $block = Block::firstWhere(Block::HANDLE, 'text');

        if (!$block)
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
        $headingBlock = new HeadlineBlockSeeder()->run();
        $layoutBlock = new LayoutBlockSeeder()->run();
        $richTextField = new RichTextFieldSeeder()->run();

        return Block::factory()
            ->hasAttached(
                $layoutBlock,
                [
                    BlockElement::HANDLE => self::LAYOUT,
                    BlockElement::LABEL => 'Layout',
                    BlockElement::POSITION => 0,
                ],
                Block::RELATION_BLOCKS
            )
            ->hasAttached(
                $headingBlock,
                [
                    BlockElement::HANDLE => self::HEADING,
                    BlockElement::LABEL => 'Heading',
                    BlockElement::POSITION => 1,
                ],
                Block::RELATION_BLOCKS
            )
            ->hasAttached(
                $richTextField,
                [
                    BlockElement::HANDLE => self::TEXT,
                    BlockElement::LABEL => 'Text',
                    BlockElement::POSITION => 2,
                    BlockElement::REQUIRED => true,
                    BlockElement::TRANSLATABLE => true,
                ],
                Block::RELATION_FIELDS
            )
            ->create([
                Block::HANDLE => 'text',
                Block::LABEL => 'Text',
            ]);
    }

    #endregion
}
