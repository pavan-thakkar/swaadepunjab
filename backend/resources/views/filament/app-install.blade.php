{{-- Admin as an installable app: "Swaad Admin" for staff, "Swaad Rider" for delivery boys --}}
@php $spRider = (bool) auth()->user()?->hasRole('rider'); @endphp
<link rel="manifest" href="{{ $spRider ? '/rider.webmanifest' : '/admin.webmanifest' }}">
<meta name="theme-color" content="{{ $spRider ? '#1D4ED8' : '#2C1A00' }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ $spRider ? 'Swaad Rider' : 'Swaad Admin' }}">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="apple-touch-icon" href="{{ $spRider ? '/admin-app/rider-apple-icon.png' : '/admin-app/admin-apple-icon.png' }}">
<style>
  #sp-install { position: fixed; z-index: 60; right: 16px; bottom: 16px; display: none; align-items: center; gap: 10px; padding: 10px 12px 10px 10px; background: #2C1A00; color: #FFF8E7; border-radius: 14px; box-shadow: 0 10px 30px rgba(0,0,0,.3); font-size: 13px; max-width: calc(100vw - 32px); }
  #sp-install.show { display: flex; }
  #sp-install img { width: 36px; height: 36px; border-radius: 9px; }
  #sp-install b { display: block; font-size: 14px; }
  #sp-install .go { border: 0; background: #E6A817; color: #2C1A00; font-weight: 800; border-radius: 10px; padding: 8px 14px; cursor: pointer; }
  #sp-install .x { border: 0; background: transparent; color: #FFF8E7; opacity: .7; font-size: 16px; cursor: pointer; padding: 4px; }
</style>
<script>
  (function () {
    if (!('serviceWorker' in navigator) || location.protocol !== 'https:') return;
    window.addEventListener('load', function () { navigator.serviceWorker.register('/admin-sw.js', { scope: '/admin' }).catch(function () {}); });

    var KEY = 'sp_admin_install_dismissed', deferred = null;
    var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone;
    var dismissed = 0; try { dismissed = Number(localStorage.getItem(KEY) || 0); } catch (e) {}
    if (standalone || Date.now() - dismissed < 7 * 86400000) return;

    window.addEventListener('beforeinstallprompt', function (e) {
      e.preventDefault(); deferred = e;
      var box = document.getElementById('sp-install');
      if (box) box.classList.add('show');
    });
    document.addEventListener('click', function (e) {
      var t = e.target;
      if (!t || !t.closest) return;
      if (t.closest('#sp-install .go') && deferred) {
        deferred.prompt(); deferred.userChoice.finally(function () { hide(); });
      } else if (t.closest('#sp-install .x')) { hide(); }
    });
    function hide() {
      var box = document.getElementById('sp-install'); if (box) box.classList.remove('show');
      try { localStorage.setItem(KEY, String(Date.now())); } catch (e) {}
    }
  })();
</script>
