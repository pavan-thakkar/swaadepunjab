@php $spRider = (bool) auth()->user()?->hasRole('rider'); @endphp
<div id="sp-install" role="dialog" aria-label="Install {{ $spRider ? 'Swaad Rider' : 'Swaad Admin' }}">
  <img src="{{ $spRider ? '/admin-app/rider-icon-192.png' : '/admin-app/admin-icon-192.png' }}" alt="">
  <div><b>Install {{ $spRider ? 'Swaad Rider' : 'Swaad Admin' }}</b>{{ $spRider ? 'Your deliveries, one tap away' : 'Open orders & kitchen like an app' }}</div>
  <button type="button" class="go">Install</button>
  <button type="button" class="x" aria-label="Close">✕</button>
</div>
