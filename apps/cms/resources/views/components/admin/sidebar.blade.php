{{-- The reference/cms sidebar. Sections and items come from App\Support\AdminNavigation. --}}
@php
    $user = auth()->user();
    $sections = app(\App\Support\AdminNavigation::class)->sections($user);
@endphp
<aside class="sidebar">
    <a class="logo-chip" href="{{ route('dashboard') }}" aria-label="Gigastack Technology CMS home"><img class="logo" src="/images/cms/logo.png" alt="Gigastack Technology Pvt Ltd"></a>
    <nav class="side-nav" aria-label="CMS">
@foreach ($sections as $section)
      <span class="side-label">{{ $section['label'] }}</span>
@foreach ($section['items'] as $item)
@if ($item['group'])
@php($open = $item['active'] || collect($item['children'])->contains('active', true))
      <div class="side-group{{ $open ? ' is-open' : '' }}" data-group="{{ $item['group'] }}"><div class="side-group-head"><a class="side-item{{ $item['active'] ? ' is-active' : '' }}" href="{{ $item['href'] }}"@if ($item['active']) aria-current="page"@endif><x-icon :name="$item['icon']" />{{ $item['label'] }}</a><button type="button" class="side-toggle" data-name="{{ $item['label'] }}" aria-controls="sub-{{ $item['group'] }}" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-label="{{ $open ? 'Hide' : 'Show' }} {{ $item['label'] }} sections"><x-icon name="chevron-down" class="icon-sm" /></button></div><div class="side-sub" id="sub-{{ $item['group'] }}" role="group" aria-label="{{ $item['label'] }} sections">@foreach ($item['children'] as $child)<a class="side-subitem{{ $child['active'] ? ' is-active' : '' }}" href="{{ $child['href'] }}"@if ($child['active']) aria-current="page"@endif><span class="sub-text">{{ $child['label'] }}</span>@if ($child['locked'])<x-icon name="lock" class="icon-sm sub-lock" label="Manage code permission" />@endif<span class="sub-dot" aria-hidden="true"></span></a>@endforeach</div></div>
@else
      <a class="side-item{{ $item['active'] ? ' is-active' : '' }}" href="{{ $item['href'] }}"@if ($item['active']) aria-current="page"@endif><x-icon :name="$item['icon']" />{{ $item['label'] }}@if ($item['count'] > 0)<span class="count" aria-label="{{ $item['count'] }} {{ Str::plural('new lead', $item['count']) }}">{{ $item['count'] }}</span>@endif</a>
@endif
@endforeach
@endforeach
    </nav>
    <div class="role-card"><span class="avatar">{{ $user->initials() }}</span><span><strong>{{ $user->name }}</strong><br><span class="muted">{{ $user->cmsRole()?->label() }}</span></span></div>
</aside>
