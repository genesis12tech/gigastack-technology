{{--
| The invite link's page (FR-C14), in the reference/cms sign-in layout. New copy, listed in the C6 PR.
--}}
<div class="auth">
  <div class="auth-panel">
    <span class="logo-chip"><img class="logo" src="{{ asset('images/cms/logo.png') }}" alt="Gigastack Technology Pvt Ltd" width="602" height="120"></span>
    <div class="stack"><h1 class="h2">Gigastack Technology CMS</h1><p><x-icon name="lock" class="icon-sm" /> Authorized users only</p></div>
    <p class="small">Innovate. Create. <span class="accent-on-dark">Elevate.</span></p>
  </div>
  <main class="auth-main">
    <form class="auth-form" id="set-password" novalidate wire:submit="save">
      <h2 class="h2">Set your password</h2>
      @if ($expired)
        <div class="alert alert-error" id="expired" role="alert"><x-icon name="circle-alert" /><div class="alert-body"><strong>{{ $expiredMessage }}</strong></div></div>
        <p class="small muted"><a class="link" href="{{ route('login') }}">Sign in</a></p>
      @else
        <p class="muted">{{ $user->email }}</p>
        <div class="field"><label class="label" for="password">New password</label><label class="input @error('password') is-error @enderror"><input id="password" type="password" autocomplete="new-password" aria-describedby="password-err" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" wire:model="password"></label>@error('password')<span class="error-text" id="password-err"><x-icon name="circle-alert" class="icon-sm" /> <span>{{ $message }}</span></span>@enderror</div>
        <div class="field"><label class="label" for="password_confirmation">Confirm password</label><label class="input"><input id="password_confirmation" type="password" autocomplete="new-password" wire:model="password_confirmation"></label></div>
        <button class="btn btn-primary btn-block" type="submit" id="submit" wire:loading.attr="disabled" wire:target="save">Set password</button>
      @endif
    </form>
  </main>
</div>
