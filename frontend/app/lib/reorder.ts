'use client';

import { MenuItem, ChosenOption, isOnNow, cleanGroups } from '../context/CartContext';

export type PastOrderItem = {
  menu_item_id: number | null;
  name: string;
  quantity: number;
  is_free?: boolean;
  options?: { group?: string; choice?: string; price?: number | string }[] | null;
};

export type ReorderLine = { item: MenuItem; options?: ChosenOption[]; quantity: number };

/**
 * Turns a past order into cart lines using TODAY's menu and prices.
 * Skips free offer items, dishes that are sold out / removed / outside selling hours,
 * and dishes whose saved choices no longer exist.
 */
export function buildReorder(items: PastOrderItem[], menu: MenuItem[]): { lines: ReorderLine[]; skipped: string[] } {
  const byId = new Map(menu.map(m => [m.id, m]));
  const lines: ReorderLine[] = [];
  const skipped: string[] = [];

  for (const it of items || []) {
    if (it.is_free) continue; // free offer gifts are added again by the offer itself
    const dish = it.menu_item_id ? byId.get(Number(it.menu_item_id)) : undefined;
    if (!dish || dish.is_available === false || !isOnNow(dish)) {
      skipped.push(it.name);
      continue;
    }
    const groups = cleanGroups(dish);
    const saved = Array.isArray(it.options) ? it.options : [];

    if (groups.length === 0) {
      lines.push({ item: dish, quantity: Math.max(1, Number(it.quantity) || 1) });
      continue;
    }

    // Re-check each saved choice against today's choices and prices
    const options: ChosenOption[] = [];
    let ok = true;
    for (const o of saved) {
      const g = groups.find(x => x.name.toLowerCase() === String(o.group || '').toLowerCase());
      const c = g?.choices.find((x: any) => String(x.name).toLowerCase() === String(o.choice || '').toLowerCase() && x.available !== false);
      if (!g || !c) { ok = false; break; }
      options.push({ group: g.name, choice: (c as any).name, price: Number((c as any).price) || 0 });
    }
    // Every required group must still be answered
    if (ok && groups.some(g => g.required && !options.some(o => o.group === g.name))) ok = false;

    if (!ok) {
      skipped.push(it.name);
      continue;
    }
    lines.push({ item: dish, options, quantity: Math.max(1, Number(it.quantity) || 1) });
  }
  return { lines, skipped };
}
