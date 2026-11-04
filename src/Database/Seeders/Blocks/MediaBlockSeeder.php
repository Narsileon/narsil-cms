<?php

declare(strict_types=1);

namespace Narsil\Cms\Database\Seeders\Blocks;

#region USE

use Illuminate\Database\Seeder;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\BlockElement;
use Narsil\Cms\Models\Collections\Field;

#endregion

final class MediaBlockSeeder extends Seeder
{
    #region CONSTANTS

    /**
     * The handle of the media block.
     *
     * @var string
     */
    public const HANDLE = 'media';

    /**
     * The name of the media field.
     *
     * @var string
     */
    public const MEDIA = 'media';

    #endregion

    #region PUBLIC METHODS

    /**
     * @return Block
     */
    public function run(): Block
    {
        $block = Block::firstWhere(Block::HANDLE, self::HANDLE);
        $field = $this->getMediaField();

        if (!$block)
        {
            $block = $this->createBlock($field);
        }
        else
        {
            $this->attachMediaField($block, $field);
        }

        return $block;
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param Block $block
     * @param Field $field
     *
     * @return void
     */
    private function attachMediaField(Block $block, Field $field): void
    {
        if (!$block->fields()->wherePivot(BlockElement::HANDLE, self::MEDIA)->exists())
        {
            $block->fields()->attach($field, [
                BlockElement::HANDLE => self::MEDIA,
                BlockElement::LABEL => 'Media',
                BlockElement::POSITION => 0,
                BlockElement::REQUIRED => true,
            ]);
        }
    }

    /**
     * @param Field $field
     *
     * @return Block
     */
    private function createBlock(Field $field): Block
    {
        return Block::factory()
            ->hasAttached(
                $field,
                [
                    BlockElement::HANDLE => self::MEDIA,
                    BlockElement::LABEL => 'Media',
                    BlockElement::POSITION => 0,
                    BlockElement::REQUIRED => true,
                ],
                Block::RELATION_FIELDS
            )
            ->create([
                Block::HANDLE => self::HANDLE,
                Block::LABEL => 'Media',
            ]);
    }

    /**
     * @return Field
     */
    private function getMediaField(): Field
    {
        return (new TextMediaBlockSeeder())
            ->run()
            ->fields()
            ->wherePivot(BlockElement::HANDLE, TextMediaBlockSeeder::MEDIA)
            ->firstOrFail();
    }

    #endregion
}
