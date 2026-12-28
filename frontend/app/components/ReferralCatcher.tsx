'use client';

import { useEffect, useState } from 'react';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';

/** Remembers ?ref=CODE from a friend's link (30 days) and shows a small welcome note. */
export default function ReferralCatcher() {
  const [points, setPoints] = useState(0);
  useEffect(() => {
    const code = new URLSearchParams(window.location.search).get('ref');
    if (!code || !/^[A-Za-z0-9]{4,12}$/.test(code)) return;
    fetch(`${API}/referral/check/${code}`)
      .then(r => (r.ok ? r.json() : null))
      .then(d => {
        if (!d?.valid) return;
        try { localStorage.setItem('swaad_ref', JSON.stringify({ code: code.toUpperCase(), at: Date.now() })); } catch {}
        setPoints(d.points || 0);
        setTimeout(() => setPoints(0), 7000);
      })
      .catch(() => {});
  }, []);
  if (!points) return null;
  return <div className="ref-welcome" role="status">🎁 Welcome! You&apos;ll get <b>{points} points</b> when your first order is delivered.</div>;
}
