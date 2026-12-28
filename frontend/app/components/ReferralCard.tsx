'use client';

import { useEffect, useState } from 'react';
import { useCart } from '../context/CartContext';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';

type R = { enabled: boolean; needs_phone?: boolean; points?: number; code?: string; link?: string; joined?: number; pending?: number };

/** Refer a friend (My Orders page). Points set in Admin → Store & Receipt Config → Refer a friend. */
export default function ReferralCard() {
  const { customerToken } = useCart();
  const [r, setR] = useState<R | null>(null);
  const [copied, setCopied] = useState(false);

  useEffect(() => {
    if (!customerToken) return;
    fetch(`${API}/referral`, { headers: { Accept: 'application/json', Authorization: `Bearer ${customerToken}` } })
      .then(res => (res.ok ? res.json() : null))
      .then(setR)
      .catch(() => {});
  }, [customerToken]);

  if (!r || !r.enabled) return null;

  if (r.needs_phone) {
    return (
      <div className="ref-card">
        <div className="ref-title">🤝 Refer a friend, you both get {r.points} points</div>
        <div className="ref-sub">Place one order with your mobile number to get your invite link.</div>
      </div>
    );
  }

  const text = `I order from Swaad E Punjab 🍛 Use my link and get ${r.points} points on your first order: ${r.link}`;
  const share = async () => {
    try {
      if ((navigator as any).share) { await (navigator as any).share({ title: 'Swaad E Punjab', text, url: r.link }); return; }
    } catch { return; }
    window.open(`https://wa.me/?text=${encodeURIComponent(text)}`, '_blank', 'noopener');
  };
  const copy = async () => {
    try { await navigator.clipboard.writeText(r.link || ''); setCopied(true); setTimeout(() => setCopied(false), 2000); } catch {}
  };

  return (
    <div className="ref-card">
      <div className="ref-title">🤝 Refer a friend, you both get {r.points} points</div>
      <div className="ref-sub">When a new friend orders with your link and the order is delivered, you each get {r.points} points.</div>
      <div className="ref-link">
        <code>{r.link}</code>
        <button type="button" onClick={copy}>{copied ? 'Copied ✓' : 'Copy'}</button>
      </div>
      <div className="ref-actions">
        <button type="button" className="ref-share" onClick={share}>Share on WhatsApp</button>
        {(r.joined || r.pending) ? <span className="ref-stats">{r.joined || 0} joined{r.pending ? ` · ${r.pending} on the way` : ''}</span> : null}
      </div>
    </div>
  );
}
