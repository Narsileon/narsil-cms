<?php

declare(strict_types=1);

namespace Narsil\Cms\Services\Sites;

#region USE

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Uri;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;

#endregion

final class PageTypeService
{
    #region PROPERTIES

    /**
     * @var Collection|null
     */
    private ?Collection $templates = null;

    #endregion

    #region PUBLIC METHODS

    /**
     * @param string $url
     *
     * @return array
     */
    public function choices(string $url): array
    {
        $this->templates ??= Template::query()
            ->get();

        return $this->templates->map(function (Template $template) use ($url): array
        {
            return [
                'label' => $template->{Template::SINGULAR},
                'url' => (string) Uri::of($url)->withQuery([
                    Page::TEMPLATE_ID => $template->getKey(),
                ]),
            ];
        })->all();
    }

    #endregion
}
