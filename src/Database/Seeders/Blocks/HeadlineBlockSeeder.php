<?php

declare(strict_types=1);

namespace Narsil\Cms\Database\Seeders\Blocks;

#region USE

use Illuminate\Database\Seeder;
use Narsil\Cms\Database\Seeders\Fields\HeadlineFieldSeeder;
use Narsil\Cms\Database\Seeders\Fields\SubtitleFieldSeeder;
use Narsil\Cms\Database\Seeders\Fields\TitleFieldSeeder;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\BlockElement;

#endregion

final class HeadlineBlockSeeder extends Seeder
{
    #region CONSTANTS

    /**
     * The name of the "level" field.
     *
     * @var string
     */
    public const LEVEL = 'level';

    /**
     * The name of the "style" field.
     *
     * @var string
     */
    public const STYLE = 'style';

    /**
     * @var string
     */
    public const SUBTITLE = 'subtitle';

    /**
     * The name of the "title" field.
     *
     * @var string
     */
    public const TITLE = 'title';

    #endregion

    #region PUBLIC METHODS

    /**
     * @return Block
     */
    public function run(): Block
    {
        $block = Block::firstWhere(Block::HANDLE, 'headline');

        if (!$block)
        {
            $block = $this->createBlock();
        }

        if (!$block->blocks()->wherePivot(BlockElement::HANDLE, LayoutBlockSeeder::HANDLE)->exists())
        {
            $layoutBlock = new LayoutBlockSeeder()->run();

            $block->blocks()->attach($layoutBlock, [
                BlockElement::HANDLE => LayoutBlockSeeder::HANDLE,
                BlockElement::LABEL => 'Layout',
                BlockElement::POSITION => 0,
            ]);
        }

        if (!$block->fields()->wherePivot(BlockElement::HANDLE, self::SUBTITLE)->exists())
        {
            $subtitleField = new SubtitleFieldSeeder()->run();

            $block->fields()->attach($subtitleField, [
                BlockElement::HANDLE => self::SUBTITLE,
                BlockElement::LABEL => 'Subtitle',
                BlockElement::POSITION => 3,
                BlockElement::TRANSLATABLE => true,
            ]);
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
        $headlineField = new HeadlineFieldSeeder()->run();
        $titleField = new TitleFieldSeeder()->run();

        return Block::factory()
            ->hasAttached(
                $titleField,
                [
                    BlockElement::HANDLE => self::TITLE,
                    BlockElement::LABEL => 'Title',
                    BlockElement::POSITION => 0,
                    BlockElement::REQUIRED => true,
                    BlockElement::TRANSLATABLE => true,
                ],
                Block::RELATION_FIELDS
            )
            ->hasAttached(
                $headlineField,
                [
                    BlockElement::HANDLE => self::LEVEL,
                    BlockElement::LABEL => 'Level',
                    BlockElement::POSITION => 1,
                    BlockElement::REQUIRED => true,
                    BlockElement::WIDTH => 50,
                ],
                Block::RELATION_FIELDS
            )
            ->hasAttached(
                $headlineField,
                [
                    BlockElement::HANDLE => self::STYLE,
                    BlockElement::LABEL => 'Style',
                    BlockElement::POSITION => 2,
                    BlockElement::REQUIRED => true,
                    BlockElement::WIDTH => 50,
                ],
                Block::RELATION_FIELDS
            )
            ->create([
                Block::COLLAPSIBLE => true,
                Block::HANDLE => 'headline',
                Block::LABEL => 'Headline',
            ]);
    }

    #endregion
}
