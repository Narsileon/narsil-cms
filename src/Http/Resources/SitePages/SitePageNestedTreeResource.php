<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Resources\SitePages;

#region USE

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Narsil\Cms\Http\Resources\NestedTreeResource;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\Sites\PageTypeService;

#endregion

class SitePageNestedTreeResource extends NestedTreeResource
{
    #region CONSTRUCTOR

    /**
     * @param mixed $resource
     *
     * @return void
     */
    public function __construct(mixed $resource)
    {
        $resource->previewRevision = true;

        parent::__construct($resource);
    }

    #endregion

    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function toArray(Request $request): array
    {
        $createUrl = $this->getCreateUrl();
        $createTypes = app(PageTypeService::class)->choices($createUrl);

        return [
            ...parent::toArray($request),

            self::BADGE => $this->getBadge(),
            self::CREATE_URL => $createUrl,
            'create_types' => $createTypes,
            self::DESTROY_URL => $this->getDestroyUrl(),
            self::EDIT_URL => $this->getEditUrl(),
            self::ID => $this->{SitePage::ID},
            self::LABEL => $this->getLabel(),
            self::LIVE_EDITOR_URL => $this->getLiveEditorUrl($request),
            self::MENU => [
                [
                    'children' => $createTypes,
                    'icon' => 'fa-regular-plus',
                    'label' => trans('narsil::ui.add_child'),
                ],
            ],
        ];
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @return string
     */
    protected function getBadge(): string
    {
        return $this->{SitePage::COUNTRY};
    }

    /**
     * {@inheritDoc}
     */
    protected function getChildren(Request $request, Collection $children)
    {
        return $children->map(function ($child) use ($request)
        {
            $resource = new static($child);

            return $resource->toArray($request);
        })->toArray();
    }

    /**
     * @return string
     */
    protected function getCreateUrl(): string
    {
        return route('site-pages.create', [
            'site' => $this->{SitePage::SITE_ID},
            SitePage::COUNTRY => request()->query(SitePage::COUNTRY, 'default'),
            SitePage::PARENT_ID => $this->{SitePage::ID},
        ]);
    }

    /**
     * @return string
     */
    protected function getDestroyUrl(): string
    {
        return route('site-pages.destroy', [
            'site' => $this->{SitePage::SITE_ID},
            'sitePage' => $this->{SitePage::ID},
        ]);
    }

    /**
     * @return string
     */
    protected function getEditUrl(): string
    {
        return route('site-pages.edit', [
            'site' => $this->{SitePage::SITE_ID},
            'sitePage' => $this->{SitePage::ID},
            SitePage::COUNTRY => request()->query(SitePage::COUNTRY, 'default'),
        ]);
    }

    /**
     * @return array|string
     */
    protected function getLabel(): array|string
    {
        return $this->resource->revision($this->resource->previewRevision)?->getTranslations(SitePage::TITLE) ?? [];
    }

    /**
     * @param Request $request
     *
     * @return string
     */
    protected function getLiveEditorUrl(Request $request): string
    {
        $parameters = [
            'sitePage' => $this->{SitePage::ID},
        ];

        if ($request->query(SitePage::COUNTRY))
        {
            $parameters[SitePage::COUNTRY] = $request->query(SitePage::COUNTRY);
        }

        return route('live-editor.show', $parameters);
    }

    #endregion
}
