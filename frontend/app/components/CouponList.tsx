'use client';

import { useEffect, useState } from 'react';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';

type C = { code: string; description: string | null; type: string; value: number; max: number | null; min_order: number };
let cache: C[] | null = null;

function offText(c: C) {
  if (c.type === 'percent') return `${c.value}% off${c.max ? ` up to ₹${c.max}` : ''}`;
  return `₹${c.value} off`;
}

/** Coupons the owner switched "Show in cart" on — tap to apply. */
export default function CouponList({ subtotal, onApply, busy }: { subtotal: number; onApply: (code: string) => void; busy?: boolean }) {
  const [list, setList] = useState<C[]>(cache || []);
  useEffect(() => {
    if (cache) return;
    fetch(`${API}/coupons/available`).then(r => (r.ok ? r.json() : null)).then(d => { cache = Array.isArray(d?.data) ? d.data : []; setList(cache!); }).catch(() => {});
  }, []);
  if (list.length === 0) return null;

  return (
    <div className="coupon-list">
      {list.map(c => {
        const need = Math.max(0, Math.ceil(c.min_order - subtotal));
        return (
          <div key={c.code} className={`coupon-chip${need > 0 ? ' locked' : ''}`}>
            <div className="coupon-chip-main">
              <div className="coupon-chip-code">🏷️ {c.code} <span>· {offText(c)}</span></div>
              <div className="coupon-chip-desc">{need > 0 ? `Add ₹${need} more to use this` : (c.description || (c.min_order > 0 ? `On orders above ₹${c.min_order}` : 'On any order'))}</div>
            </div>
            <button type="button" disabled={need > 0 || busy} onClick={() => onApply(c.code)}>Apply</button>
          </div>
        );
      })}
    </div>
  );
}
