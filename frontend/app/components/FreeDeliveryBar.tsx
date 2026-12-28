'use client';

import { useEffect, useState } from 'react';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';

type Cfg = { freeAbove: number | null; delivery: boolean };
let cache: Cfg | null = null;
let pending: Promise<Cfg> | null = null;

function loadFreeDelivery(): Promise<Cfg> {
  if (cache) return Promise.resolve(cache);
  if (!pending) {
    pending = fetch(`${API}/delivery-status`, { cache: 'no-store' })
      .then(r => r.json())
      .then((d): Cfg => (cache = { freeAbove: d.free_above ? Number(d.free_above) : null, delivery: d.services ? !!d.services.delivery : true }))
      .catch((): Cfg => (cache = { freeAbove: null, delivery: false }));
  }
  return pending;
}

/** "Add ₹60 more for FREE delivery" — amount set in Admin → Store & Receipt Config → Free delivery. */
export default function FreeDeliveryBar({ subtotal, compact = false }: { subtotal: number; compact?: boolean }) {
  const [cfg, setCfg] = useState<Cfg | null>(cache);
  useEffect(() => { loadFreeDelivery().then(setCfg); }, []);

  if (!cfg || !cfg.delivery || !cfg.freeAbove || subtotal <= 0) return null;
  const need = Math.max(0, Math.ceil(cfg.freeAbove - subtotal));
  const pct = Math.min(100, Math.round((subtotal / cfg.freeAbove) * 100));
  const done = need === 0;

  return (
    <div className={`free-del${done ? ' done' : ''}${compact ? ' compact' : ''}`} role="status">
      <div className="free-del-text">
        {done ? <>🎉 You get <b>FREE delivery</b></> : <>🛵 Add <b>₹{need}</b> more for <b>FREE delivery</b></>}
      </div>
      <div className="free-del-track"><div className="free-del-fill" style={{ width: `${pct}%` }} /></div>
    </div>
  );
}
