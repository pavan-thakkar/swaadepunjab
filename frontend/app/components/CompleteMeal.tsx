'use client';

import { useEffect, useState } from 'react';
import { useCart, MenuItem, isOnNow } from '../context/CartContext';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';

function photo(m: MenuItem): string | null {
  const imgs = Array.isArray((m as any).image) ? (m as any).image : (m as any).image ? [(m as any).image] : [];
  const p = imgs.find(Boolean);
  if (!p) return null;
  return /^https?:\/\//.test(p) ? p : `${API.replace(/\/api\/?$/, '')}/storage/${String(p).replace(/^\/+/, '')}`;
}

/** "Complete your meal": dishes that go with what's in the cart (lassi, papad, dessert…), one-tap ADD. */
export default function CompleteMeal({ title = 'Complete your meal' }: { title?: string }) {
  const { state, dispatch } = useCart();
  const [list, setList] = useState<MenuItem[]>([]);
  const ids = state.items.map(i => i.menu_item_id);
  const anchor = ids[ids.length - 1]; // the dish added last
  const key = ids.join(',');

  useEffect(() => {
    if (!anchor) { setList([]); return; }
    let alive = true;
    fetch(`${API}/menu/${anchor}/pairs?exclude=${encodeURIComponent(key)}`)
      .then(r => (r.ok ? r.json() : null))
      .then(d => { if (alive && d && Array.isArray(d.data)) setList(d.data.filter((m: MenuItem) => m.is_available !== false && isOnNow(m) && !ids.includes(m.id)).slice(0, 4)); })
      .catch(() => {});
    return () => { alive = false; };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [anchor, key]);

  if (list.length === 0) return null;

  return (
    <div className="complete-meal">
      <div className="complete-meal-title">🍽️ {title}</div>
      <div className="complete-meal-row">
        {list.map(m => {
          const src = photo(m);
          return (
            <div key={m.id} className="complete-meal-card">
              {src ? <img src={src} alt={m.name} loading="lazy" /> : <div className="complete-meal-ph" aria-hidden>🍽️</div>}
              <div className="complete-meal-name">{m.name}</div>
              <div className="complete-meal-foot">
                <span>₹{Number(m.price).toFixed(0)}</span>
                <button type="button" onClick={() => dispatch({ type: 'ADD', item: m })} aria-label={`Add ${m.name}`}>ADD</button>
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}
