<?php

namespace Database\Seeders\Concerns;

use RuntimeException;

trait ReadsFixtures
{
    /**
     * A fixture from packages/contracts/fixtures (config cms.fixtures_path), e.g. getPage/home.json.
     *
     * @return array<string, mixed>
     */
    protected function fixture(string $path): array
    {
        $file = rtrim((string) config('cms.fixtures_path'), '/\\').'/'.$path;

        if (! is_file($file)) {
            throw new RuntimeException("Fixture not found: {$file}. Set CMS_FIXTURES_PATH to packages/contracts/fixtures.");
        }

        /** @var array<string, mixed> */
        return json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }
}
