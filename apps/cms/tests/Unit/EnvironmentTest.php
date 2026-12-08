<?php

it('has the PHP extensions the CMS packages need', function (string $ext) {
    expect(extension_loaded($ext))->toBeTrue("ext-{$ext} is not loaded");
})->with(['zip', 'gd', 'intl', 'exif', 'sockets', 'pdo_mysql', 'mbstring', 'fileinfo']);
