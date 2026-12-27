<?php

namespace App\Support;

use App\Models\SitePage;

class PublicSeo
{
    public const PAGES = [
        'accueil' => 'home',
        'a-propos' => 'public.about',
        'services' => 'public.services',
        'comptes' => 'public.accounts',
        'ouvrir-un-compte' => 'public.open-account',
        'faq' => 'public.faq',
        'mentions-legales' => 'public.legal',
        'contact' => 'contact.create',
    ];

    public static function url(string $routeName): string
    {
        return rtrim(config('app.url'), '/').route($routeName, [], false);
    }

    public static function metadata(?SitePage $page, ?string $routeName): array
    {
        $defaults = [
            'home' => ['Tremplin Banque | L’élan de vos projets', 'Découvrez les services et les comptes de Tremplin Banque, ainsi que les étapes pour créer votre espace.'],
            'contact.create' => ['Contact | Tremplin Banque', 'Contactez Tremplin Banque et retrouvez les informations utiles pour adresser votre demande à notre équipe.'],
        ];
        $fallback = $defaults[$routeName] ?? ['Tremplin Banque', 'Découvrez les informations et services de Tremplin Banque.'];
        $canonical = self::url($routeName && in_array($routeName, self::PAGES, true) ? $routeName : 'home');

        return [
            'title' => $page?->meta_title ?: $fallback[0],
            'description' => $page?->meta_description ?: $fallback[1],
            'canonical' => $canonical,
            'image' => rtrim(self::url('home'), '/').'/'.ltrim(PublicImages::optimizedPath($page?->sections->firstWhere('section_key', 'hero')?->media_path ?: 'images/hero-home.png'), '/'),
        ];
    }
}
