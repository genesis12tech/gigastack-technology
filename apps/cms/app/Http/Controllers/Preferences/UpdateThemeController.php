<?php

namespace App\Http\Controllers\Preferences;

use App\Domain\Identity\Actions\SaveThemePreference;
use App\Domain\Identity\Enums\ThemePreference;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * The top-bar light/dark toggle saves the choice here (fetch, no page reload).
 */
final class UpdateThemeController extends Controller
{
    public function __invoke(Request $request, SaveThemePreference $save): Response
    {
        $validated = $request->validate([
            'theme' => ['required', Rule::enum(ThemePreference::class)],
        ]);

        /** @var User $user */
        $user = $request->user();

        $save->handle($user, ThemePreference::from($validated['theme']));

        return response()->noContent();
    }
}
