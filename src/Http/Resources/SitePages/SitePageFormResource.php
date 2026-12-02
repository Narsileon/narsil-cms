<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Resources\SitePages;

#region USE

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Narsil\Cms\Contracts\Resources\PageContentResource;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Pages\PageNode;

#endregion

final class SitePageFormResource extends JsonResource
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function toArray(Request $request): array
    {
        $sitePage = $this->resource;
        $sitePage->previewRevision = true;
        $revision = $sitePage->revision();
        $revisionAttributes = $revision?->toArrayWithTranslations() ?? [];
        $revisionTranslations = $revision?->getTranslations() ?? [];
        $attributes = $sitePage->attributesToArray();

        $data = collect($revisionAttributes)
            ->merge($revisionTranslations)
            ->merge($attributes)
            ->all();
        $data[Page::CONTENT] = [];

        if ($revision)
        {
            $revision->loadMissing([
                Page::RELATION_NODES . '.' . PageNode::RELATION_ELEMENT,
                Page::RELATION_NODES . '.' . PageNode::RELATION_RELATIONS,
            ]);
            $data[Page::CONTENT] = app(PageContentResource::class, ['resource' => $revision])->toArray($request);
        }

        foreach ([Page::PUBLISHED_FROM, Page::PUBLISHED_TO] as $key)
        {
            if ($revision?->{$key})
            {
                $data[$key] = $revision->{$key}->format('Y-m-d\TH:i');
            }
        }

        return $data;
    }

    #endregion
}
