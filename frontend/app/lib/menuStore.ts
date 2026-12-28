'use client';

import type { MenuItem } from '../context/CartContext';

/**
 * One shared copy of the menu + categories for the whole website.
 * - Only ONE download per page visit, however many parts of the page ask for it.
 * - The last menu is remembered on the phone, so a returning visitor sees it instantly
 *   while the fresh one loads in the background (prices / sold-out are refreshed within a second).
 */
const API = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';
const MENU_KEY = 'swaad_menu_v1';
const CATS_KEY = 'swaad_cats_v1';
const MAX_AGE = 3 * 24 * 3600 * 1000; // ignore a remembered menu older than 3 days
const FRESH_FOR = 60 * 1000;           // within one visit, re-use a download for 1 minute

let menuMem: MenuItem[] | null = null;
let menuAt = 0;
let menuInflight: Promise<MenuItem[]> | null = null;

let catsMem: any[] | null = null;
let catsInflight: Promise<any[]> | null = null;

function readLS<T>(key: string): T | null {
  try {
    const raw = localStorage.getItem(key);
    if (!raw) return null;
    const { at, data } = JSON.parse(raw);
    if (!Array.isArray(data) || Date.now() - at > MAX_AGE) return null;
    return data as T;
  } catch {
    return null;
  }
}

function writeLS(key: string, data: unknown) {
  try {
    localStorage.setItem(key, JSON.stringify({ at: Date.now(), data }));
  } catch {
    /* storage full or blocked: fine, we just don't remember */
  }
}

/** Menu we can show right now without waiting (this visit's copy, or the one remembered on the phone). */
export function cachedMenu(): MenuItem[] | null {
  if (menuMem) return menuMem;
  if (typeof window === 'undefined') return null;
  return readLS<MenuItem[]>(MENU_KEY);
}

/** Fresh menu from the server (shared: many callers → one download). */
export function loadMenu(force = false): Promise<MenuItem[]> {
  if (!force && menuMem && Date.now() - menuAt < FRESH_FOR) return Promise.resolve(menuMem);
  if (menuInflight) return menuInflight;
  menuInflight = fetch(`${API}/menu`, { cache: 'no-store' })
    .then(r => {
      if (!r.ok) throw new Error(`menu ${r.status}`);
      return r.json();
    })
    .then(j => {
      const list: MenuItem[] = Array.isArray(j.data) ? j.data : [];
      menuMem = list;
      menuAt = Date.now();
      writeLS(MENU_KEY, list);
      return list;
    })
    .finally(() => {
      menuInflight = null;
    });
  return menuInflight;
}

export function cachedCategories(): any[] | null {
  if (catsMem) return catsMem;
  if (typeof window === 'undefined') return null;
  return readLS<any[]>(CATS_KEY);
}

export function loadCategories(): Promise<any[]> {
  if (catsInflight) return catsInflight;
  catsInflight = fetch(`${API}/categories`)
    .then(r => {
      if (!r.ok) throw new Error(`categories ${r.status}`);
      return r.json();
    })
    .then(j => {
      const list = Array.isArray(j.data) ? j.data : [];
      catsMem = list;
      writeLS(CATS_KEY, list);
      return list;
    })
    .finally(() => {
      catsInflight = null;
    });
  return catsInflight;
}
