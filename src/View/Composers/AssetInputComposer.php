<?php

declare(strict_types=1);

namespace Narsil\Cms\View\Composers;

#region USE

use Illuminate\Support\Str;
use Illuminate\View\View;
use Narsil\Cms\Models\Pages\PageNode;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

final class AssetInputComposer
{
    #region PUBLIC METHODS

    /**
     * @param View $view
     *
     * @return void
     */
    public function compose(View $view): void
    {
        $data = $view->getData();
        $cropName = $this->getCropName($data['name']);

        if ($cropName && !$data['cropName'])
        {
            $view->with([
                'cropName' => $cropName,
                'crops' => $this->getCrops((string) $data['id'], $cropName),
            ]);
        }
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param string $name
     *
     * @return string|null
     */
    private function getCropName(string $name): ?string
    {
        $cropName = null;

        if (Str::startsWith($name, 'content['))
        {
            $cropName = 'image_crops' . Str::after($name, 'content');
        }
        elseif (Str::startsWith($name, '__BUILDER_NAME__['))
        {
            $cropName = 'image_crops' . Str::after($name, '__BUILDER_NAME__');
        }

        return $cropName;
    }

    /**
     * @param string $id
     * @param string|null $cropName
     *
     * @return array<string,mixed>
     */
    private function getCrops(string $id, ?string $cropName): array
    {
        $crops = [];
        $sitePage = request()->route('sitePage');
        $path = Str::after($id, 'content.');
        $oldCrops = old('image_crops.' . $path);

        if (is_string($oldCrops) && is_array(json_decode($oldCrops, true)))
        {
            $crops = json_decode($oldCrops, true);
        }
        elseif ($cropName && $sitePage instanceof SitePage && Str::startsWith($id, 'content.'))
        {
            $node = $sitePage->revision()?->nodes()
                ->where(PageNode::PATH, $path)
                ->first();

            foreach ($node?->getTranslations(PageNode::VALUE) ?? [] as $language => $value)
            {
                if (is_array($value) && isset($value['asset'], $value['crop']))
                {
                    $crops[$language] = $value;
                }
            }
        }

        return $crops;
    }

    #endregion
}
