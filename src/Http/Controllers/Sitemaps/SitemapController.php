<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sitemaps;

#region USE

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Narsil\Cms\Contracts\Requests\SitemapRequest;

#endregion

class SitemapController extends Controller
{
    #region PUBLIC METHODS

    /**
     * @param SitemapRequest $request
     * @param string $country
     *
     * @return Response
     */
    public function __invoke(SitemapRequest $request, string $country): Response
    {
        $host = $request->getHost();

        $path = "{$host}/sitemap/{$country}.xml";

        if (!Storage::disk('public')->exists($path))
        {
            abort(404);
        }

        $file = Storage::disk('public')->get($path);

        return response($file, 200, [
            'Content-Type' => 'application/xml',
        ]);
    }

    #endregion
}
