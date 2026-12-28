'use client';

import { useEffect, useState } from 'react';
import { useCart } from '../context/CartContext';
import { loadMenu } from '../lib/menuStore';
import { buildReorder, PastOrderItem } from '../lib/reorder';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';

type PastOrder = {
  id: number;
  order_number: string;
  status: string;
  total: number | string;
  created_at: string;
  items: PastOrderItem[];
};

const DONE = ['cancelled', 'rejected', 'awaiting_payment', 'payment_failed'];

/** Re-adds a past order to the cart (today's prices). Returns a short message for a toast. */
export async function reorderToCart(order: { items: PastOrderItem[] }, dispatch: (a: any) => void): Promise<{ ok: boolean; msg: string }> {
  let menu;
  try {
    menu = await loadMenu();
  } catch {
    return { ok: false, msg: 'Could not load the menu. Please try again.' };
  }
  const { lines, skipped } = buildReorder(order.items, menu);
  if (lines.length === 0) {
    return { ok: false, msg: 'Sorry, these dishes are not available right now.' };
  }
  lines.forEach(l => dispatch({ type: 'ADD', item: l.item, options: l.options, quantity: l.quantity }));
  dispatch({ type: 'OPEN_CART' });
  return {
    ok: true,
    msg: skipped.length
      ? `Added to cart. Not available now: ${skipped.slice(0, 2).join(', ')}${skipped.length > 2 ? '…' : ''}`
      : 'Your last order is in the cart 🛒',
  };
}

/** Home page card: "Order again" for a logged-in customer's last order. */
export default function OrderAgain({ onMessage }: { onMessage?: (msg: string, type?: 'success' | 'error') => void }) {
  const { customerToken, dispatch } = useCart();
  const [order, setOrder] = useState<PastOrder | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    if (!customerToken) { setOrder(null); return; }
    let alive = true;
    fetch(`${API}/orders/history`, { cache: 'no-store', headers: { Accept: 'application/json', Authorization: `Bearer ${customerToken}` } })
      .then(r => (r.ok ? r.json() : null))
      .then(d => {
        if (!alive || !d) return;
        const last = (d.data || []).find((o: PastOrder) => !DONE.includes(o.status) && Array.isArray(o.items) && o.items.some(i => !i.is_free));
        setOrder(last || null);
      })
      .catch(() => {});
    return () => { alive = false; };
  }, [customerToken]);

  if (!order) return null;

  const names = order.items.filter(i => !i.is_free).map(i => `${i.quantity > 1 ? i.quantity + '× ' : ''}${i.name}`);
  const when = (() => {
    const d = new Date(order.created_at);
    if (isNaN(d.getTime())) return '';
    const days = Math.floor((Date.now() - d.getTime()) / 86400000);
    return days <= 0 ? 'Today' : days === 1 ? 'Yesterday' : `${days} days ago`;
  })();

  const go = async () => {
    if (busy) return;
    setBusy(true);
    const r = await reorderToCart(order, dispatch);
    setBusy(false);
    onMessage?.(r.msg, r.ok ? 'success' : 'error');
  };

  return (
    <section className="order-again" aria-label="Order again">
      <div className="order-again-icon" aria-hidden>🔁</div>
      <div className="order-again-body">
        <div className="order-again-title">Order again <span>{when}</span></div>
        <div className="order-again-items">{names.slice(0, 3).join(', ')}{names.length > 3 ? ` +${names.length - 3} more` : ''}</div>
      </div>
      <button type="button" className="order-again-btn" onClick={go} disabled={busy}>
        {busy ? '…' : 'Add'}
      </button>
    </section>
  );
}
