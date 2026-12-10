{{-- Temporary: the admin layout (C2 step 2) and the role-based dashboards (step 6) replace this page. --}}
<x-layouts.auth title="Dashboard · Gigastack Technology CMS">
<main class="auth-main">
  <div class="auth-form">
    <h1 class="h2">Signed in</h1>
    <p class="muted">{{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
    <form method="post" action="{{ route('sign-out') }}">
      @csrf
      <button class="btn btn-primary" type="submit">Sign out</button>
    </form>
  </div>
</main>
</x-layouts.auth>
