{{--
| S35, reference/cms access-restricted: shown in the admin shell when a Policy refuses the signed-in user.
| The sentence names the refused area (App\Domain\Identity\Enums\Area); the button leads back to the
| user's dashboard, "Back to content" for a Content Editor as in the reference.
--}}
@php($back = auth()->user()?->cmsRole() === \App\Domain\Identity\Enums\Role::ContentEditor ? 'Back to content' : 'Back to dashboard')
<x-layouts.admin title="Access restricted · Gigastack Technology CMS">
      <div class="card empty-state"><div class="icon-badge"><x-icon name="lock" class="icon-xl" /></div><h1 class="h2">You don’t have access to this page</h1>@if ($area)<p class="muted">{{ $area->restrictedMessage() }}</p>@endif<x-ui.button :href="route('dashboard')">{{ $back }}</x-ui.button></div>
</x-layouts.admin>
