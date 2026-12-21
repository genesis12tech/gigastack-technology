<?php

use App\Domain\Settings\Models\SiteSettingsVersion;

/**
 * The browser's Site Settings form: the stored draft with $changes applied (dot keys).
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function settingsForm(array $changes = []): array
{
    $form = SiteSettingsVersion::currentDraft()->settings()->toArray();
    foreach ($changes as $key => $value) {
        data_set($form, $key, $value);
    }

    return $form;
}
