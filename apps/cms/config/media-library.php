<?php

/*
| spatie/laravel-medialibrary (FR-C08). Only the keys that differ from the package defaults are set;
| the package merges the rest.
*/

return [
    /*
     * Originals and their WebP sizes live on the public "media" disk.
     */
    'disk_name' => env('MEDIA_DISK', 'media'),

    /*
     * JPG, PNG and WebP up to 5 MB; uploads are validated before they reach the library too.
     */
    'max_file_size' => 5 * 1024 * 1024,

    /*
     * The 480/960/1600/2400 WebP sizes are made on the queue; the original is kept as uploaded.
     */
    'queue_conversions_by_default' => true,

    /*
     * No optimiser binaries are installed on the host; GD writes the WebP files directly.
     */
    'image_optimizers' => [],

    'image_driver' => env('IMAGE_DRIVER', 'gd'),
];
