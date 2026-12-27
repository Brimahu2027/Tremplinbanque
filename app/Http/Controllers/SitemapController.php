<?php

namespace App\Http\Controllers;

use App\Models\SitePage;
use App\Support\PublicSeo;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $pages = SitePage::query()->where('is_published', true)
            ->whereIn('slug', array_keys(PublicSeo::PAGES))
            ->get(['slug', 'updated_at'])
            ->keyBy('slug');

        $entries = [];
        foreach (PublicSeo::PAGES as $slug => $route) {
            if ($slug !== 'accueil' && ! $pages->has($slug)) {
                continue;
            }

            $entries[] = [
                'url' => PublicSeo::url($route),
                'modified' => $pages->get($slug)?->updated_at?->toAtomString(),
            ];
        }

        return response()->view('seo.sitemap', compact('entries'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
