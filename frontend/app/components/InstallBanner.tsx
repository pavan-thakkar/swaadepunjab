'use client';

import { useEffect, useState } from 'react';

const KEY = 'swaad_install_dismissed';

/**
 * "Add Swaad E Punjab to your home screen" — phones only, not when already installed,
 * at most once every 14 days after the customer closes it.
 * Android Chrome: real Install button. iPhone Safari: short how-to (Share → Add to Home Screen).
 */
export default function InstallBanner() {
  const [prompt, setPrompt] = useState<any>(null);
  const [mode, setMode] = useState<'android' | 'ios' | null>(null);

  useEffect(() => {
    if (typeof window === 'undefined') return;
    const standalone = window.matchMedia('(display-mode: standalone)').matches || (navigator as any).standalone;
    const small = window.matchMedia('(max-width: 820px)').matches;
    let dismissedAt = 0;
    try { dismissedAt = Number(localStorage.getItem(KEY) || 0); } catch {}
    if (standalone || Date.now() - dismissedAt < 14 * 86400000) return;

    const onPrompt = (e: Event) => {
      e.preventDefault();
      setPrompt(e);
      setTimeout(() => setMode('android'), 12000); // don't interrupt the first look at the menu
    };
    window.addEventListener('beforeinstallprompt', onPrompt);

    const ua = navigator.userAgent;
    const isIos = small && /iPhone|iPad|iPod/.test(ua) && /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS/.test(ua);
    const t = isIos ? setTimeout(() => setMode('ios'), 15000) : null;

    return () => { window.removeEventListener('beforeinstallprompt', onPrompt); if (t) clearTimeout(t); };
  }, []);

  const close = () => {
    setMode(null);
    try { localStorage.setItem(KEY, String(Date.now())); } catch {}
  };

  if (!mode) return null;

  return (
    <div className="install-banner" role="dialog" aria-label="Install Swaad E Punjab">
      <img src="/icon.png" alt="" width={40} height={40} />
      <div className="install-banner-text">
        <b>Order faster with our app</b>
        {mode === 'ios'
          ? <span>Tap <b>Share</b> <span aria-hidden>⬆️</span> then <b>Add to Home Screen</b></span>
          : <span>{typeof window !== 'undefined' && window.innerWidth > 820 ? 'Install Swaad E Punjab on this computer' : 'Add Swaad E Punjab to your home screen'}</span>}
      </div>
      {mode === 'android' && prompt && (
        <button type="button" className="install-banner-btn" onClick={async () => { try { prompt.prompt(); await prompt.userChoice; } catch {} close(); }}>
          Install
        </button>
      )}
      <button type="button" className="install-banner-close" onClick={close} aria-label="Close">✕</button>
    </div>
  );
}
