<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites;

#region USE

use Illuminate\Http\RedirectResponse;
use Narsil\Base\Http\Controllers\RedirectController;
use Narsil\Cms\Contracts\Requests\SiteShowRequest;
use Narsil\Cms\Models\Sites\Site;

#endregion

final class SiteShowController extends RedirectController
{
    #region PUBLIC METHODS

    /**
     * @param SiteShowRequest $request
     * @param Site $site
     *
     * @return RedirectResponse
     */
    public function __invoke(SiteShowRequest $request, Site $site): RedirectResponse
    {
        return redirect()->route('sites.edit', [
            ...$request->query(),
            'site' => $site->getKey(),
        ]);
    }

    #endregion
}
