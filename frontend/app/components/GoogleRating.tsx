'use client';

import { useEffect, useState } from 'react';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';
let cache: { rating: number | null; count?: number | null; url?: string | null } | null = null;

/** "⭐ 4.6 Google (230)" pill — numbers set in Admin → Store & Receipt Config → Google rating. */
export default function GoogleRating() {
  const [g, setG] = useState(cache);
  useEffect(() => {
    if (cache) return;
    fetch(`${API}/google-rating`).then(r => (r.ok ? r.json() : null)).then(d => { cache = d || { rating: null }; setG(cache); }).catch(() => {});
  }, []);
  if (!g || !g.rating) return null;
  const body = (
    <>
      <span aria-hidden style={{ color: '#E6A817' }}>★</span>
      <b>{Number(g.rating).toFixed(1)}</b>&nbsp;Google{g.count ? ` (${Number(g.count).toLocaleString('en-IN')})` : ''}
    </>
  );
  return g.url ? (
    <a className="status-pill" href={g.url} target="_blank" rel="noopener noreferrer" aria-label={`Rated ${g.rating} on Google`}>{body}</a>
  ) : (
    <span className="status-pill" aria-label={`Rated ${g.rating} on Google`}>{body}</span>
  );
}
