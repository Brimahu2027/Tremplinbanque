<?php

namespace App\Support;

class PublicImages
{
    public static function optimizedPath(string $path): string
    {
        if (preg_match('~^images/hero-[a-z0-9-]+\.png$~', $path)) {
            $webp = substr($path, 0, -4).'.webp';
            if (is_file(public_path($webp))) {
                return $webp;
            }
        }

        return $path;
    }
}
