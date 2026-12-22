{{-- Machine Imports sub-navigation. Pass $active = orders|companies --}}
<div class="imp-nav no-print">
  <nav class="imp-tabs">
    <a href="{{ url('/imports') }}" class="imp-tab {{ $active === 'orders' ? 'on' : '' }}">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 14h18l-2.2 5.2a1.5 1.5 0 01-1.4.8H6.6a1.5 1.5 0 01-1.4-.8L3 14zM6 14V9h12v5M12 9V4m-2 0h4"/></svg>
      Import Orders
    </a>
    <a href="{{ url('/imports/companies') }}" class="imp-tab {{ $active === 'companies' ? 'on' : '' }}">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
      Companies
    </a>
  </nav>
  <div class="flex-1"></div>
  <div class="flex items-center gap-2 flex-wrap">@yield('imp-actions')</div>
</div>
