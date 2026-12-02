<?php

declare(strict_types=1);

namespace Narsil\Cms\Database\Seeders\Blocks;

#region USE

use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Narsil\Base\Http\Data\Forms\Inputs\AssetInputData;
use Narsil\Base\Http\Data\Forms\Inputs\SelectInputData;
use Narsil\Cms\Database\Seeders\Fields\RichTextFieldSeeder;
use Narsil\Cms\Enums\ContentElements\MediaPosition;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\BlockElement;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Collections\FieldOption;

#endregion

final class TextMediaBlockSeeder extends Seeder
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
     * The name of the "media" field.
     *
     * @var string
     */
    public const MEDIA = 'media';

    /**
     * The name of the "media position" field.
     *
     * @var string
     */
    public const MEDIA_POSITION = 'media_position';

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
        $block = Block::firstWhere(Block::HANDLE, 'text_media');

        if (!$block)
        {
            $block = $this->createBlock();
        }

        $this->renameLegacyFields($block);
        $this->syncMediaPositionOptions();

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
            ->hasAttached(
                Field::factory()->state([
                    Field::HANDLE => self::MEDIA,
                    Field::LABEL => 'Media',
                    Field::TYPE => AssetInputData::TYPE,
                ]),
                [
                    BlockElement::HANDLE => self::MEDIA,
                    BlockElement::LABEL => 'Media',
                    BlockElement::POSITION => 3,
                    BlockElement::REQUIRED => true,
                ],
                Block::RELATION_FIELDS
            )
            ->hasAttached(
                Field::factory()->has(
                    FieldOption::factory()
                        ->count(count(MediaPosition::cases()))
                        ->sequence(...$this->getMediaPositionOptions())
                        ->state(new Sequence(function (Sequence $sequence): array
                        {
                            return [FieldOption::POSITION => $sequence->index];
                        })),
                    Field::RELATION_OPTIONS
                )->state([
                    Field::HANDLE => self::MEDIA_POSITION,
                    Field::LABEL => 'Media Position',
                    Field::SETTINGS => [SelectInputData::DEFAULT_VALUE => MediaPosition::BESIDE_TEXT_LEFT->value],
                    Field::TYPE => SelectInputData::TYPE,
                ]),
                [
                    BlockElement::HANDLE => self::MEDIA_POSITION,
                    BlockElement::LABEL => 'Media Position',
                    BlockElement::POSITION => 4,
                    BlockElement::REQUIRED => true,
                ],
                Block::RELATION_FIELDS
            )
            ->create([
                Block::HANDLE => 'text_media',
                Block::LABEL => 'Text Media',
            ]);
    }

    /**
     * @return array<int,array<string,string>>
     */
    private function getMediaPositionOptions(): array
    {
        return Arr::map(MediaPosition::cases(), function (MediaPosition $mediaPosition): array
        {
            return [
                FieldOption::LABEL => Str::headline($mediaPosition->value),
                FieldOption::VALUE => $mediaPosition->value,
            ];
        });
    }

    /**
     * @param Block $block
     *
     * @return void
     */
    private function renameLegacyFields(Block $block): void
    {
        foreach ([
            'image' => [self::MEDIA, 'Media'],
            'image_position' => [self::MEDIA_POSITION, 'Media Position'],
        ] as $legacyHandle => [$handle, $label])
        {
            $field = Field::firstWhere(Field::HANDLE, $legacyHandle);
            $blockElement = null;

            if ($field && $block->fields()->whereKey($field->getKey())->exists())
            {
                $blockElement = $field
                    ->block_elements()
                    ->where(BlockElement::OWNER_ID, $block->getKey())
                    ->first();
            }

            if ($field && $blockElement && !Field::query()->where(Field::HANDLE, $handle)->exists())
            {
                $field->update([
                    Field::HANDLE => $handle,
                    Field::LABEL => $label,
                ]);
                $blockElement->update([
                    BlockElement::HANDLE => $handle,
                    BlockElement::LABEL => $label,
                ]);
            }
        }
    }

    /**
     * @return void
     */
    private function syncMediaPositionOptions(): void
    {
        $field = Field::firstWhere(Field::HANDLE, self::MEDIA_POSITION);

        if ($field)
        {
            $uuids = [];

            foreach ($this->getMediaPositionOptions() as $position => $option)
            {
                $fieldOption = $field->options()->updateOrCreate([
                    FieldOption::VALUE => $option[FieldOption::VALUE],
                ], [
                    FieldOption::LABEL => $option[FieldOption::LABEL],
                    FieldOption::POSITION => $position,
                ]);

                $uuids[] = $fieldOption->{FieldOption::UUID};
            }

            $field->options()->whereNotIn(FieldOption::UUID, $uuids)->delete();
            $settings = (array) $field->{Field::SETTINGS};
            $settings[SelectInputData::DEFAULT_VALUE] = MediaPosition::BESIDE_TEXT_LEFT->value;
            $field->update([
                Field::SETTINGS => $settings,
            ]);
        }
    }

    #endregion
}
