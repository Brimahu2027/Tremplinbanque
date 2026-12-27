<?php

// Regenerate the WebP versions of the bundled hero images with PHP GD.
if (! function_exists('imagewebp')) {
    fwrite(STDERR, "GD avec WebP est requis.\n");
    exit(1);
}

foreach (glob(__DIR__.'/../public/images/hero-*.png') as $source) {
    $image = imagecreatefrompng($source);
    if (! $image) {
        fwrite(STDERR, "Image illisible : ".basename($source)."\n");
        continue;
    }

    $destination = substr($source, 0, -4).'.webp';
    if (imagewebp($image, $destination, 82)) {
        echo basename($destination)."\n";
    }
}
