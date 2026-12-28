'use client';

import { useState, useEffect, useRef, useMemo } from 'react';
import { useRouter } from 'next/navigation';
import { useCart, MenuItem, qtyInCart, hasOptions, isOnNow, isHiddenNow } from './context/CartContext';
import CartDrawer from './components/CartDrawer';
import Navbar from './components/Navbar';
import Toast from './components/Toast';
import FeaturedCards from './components/FeaturedCards';
import PlansSection from './components/PlansSection';
import PromoVideo from './components/PromoVideo';
import Icon from './components/Icon';
import SplashLoader from './components/SplashLoader';
import DeliveryScooter from './components/DeliveryScooter';
import OfferProgress from './components/OfferProgress';
import OrderAgain from './components/OrderAgain';
import GoogleRating from './components/GoogleRating';
import InstallBanner from './components/InstallBanner';
import ReferralCatcher from './components/ReferralCatcher';
import { searchMenu } from './lib/search';
import { cachedMenu, loadMenu, cachedCategories, loadCategories } from './lib/menuStore';
import { itemPath } from './lib/itemPath';
import NoPhoto, { LOGO_SRC, logoOnError } from './components/NoPhoto';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';

// Show the logo splash only on the first load of the site (not when coming back to Home)
let splashDone = false;

const DEFAULT_CATEGORIES = [
  { key: 'all',            label: 'All',            emoji: '🍽️' },
  { key: 'special_combo',  label: 'Special Combos',  emoji: '🍱' },
  { key: 'chur_chur_naan', label: 'Chur Chur Naan', emoji: '🫓' },
  { key: 'punjabi_sabji',  label: 'Punjabi Sabji',  emoji: '🍲' },
  { key: 'sabji_combo',    label: 'Sabji Combo',    emoji: '🍛' },
  { key: 'aloo_combo',     label: 'Aloo Combo',     emoji: '🥔' },
  { key: 'rice_combo',     label: 'Rice Combo',     emoji: '🍚' },
];

const DEFAULT_CATEGORY_EMOJI: Record<string, string> = {
  special_combo:  '🍱',
  chur_chur_naan: '🫓',
  punjabi_sabji:  '🍲',
  sabji_combo:    '🍛',
  aloo_combo:     '🥔',
  rice_combo:     '🍚',
};

const DEFAULT_CATEGORY_LABELS: Record<string, string> = {
  special_combo:  'Special Combos',
  chur_chur_naan: 'Chur Chur Naan',
  punjabi_sabji:  'Punjabi Sabji',
  sabji_combo:    'Sabji Combo',
  aloo_combo:     'Aloo Combo',
  rice_combo:     'Rice Combo',
};

/** Quick filter chips under the search box. A chip shows only if at least one dish matches. */
const QUICK_FILTERS: { key: string; label: string; test: (i: MenuItem) => boolean }[] = [
  { key: 'best',  label: '⭐ Bestsellers', test: i => !!i.is_featured },
  { key: 'u150',  label: '₹ Under 150',   test: i => Number(i.price) > 0 && Number(i.price) <= 150 },
  { key: 'combo', label: '🍱 Combos & Meals', test: i => /combo|meal|thali/i.test(`${i.name} ${i.category}`) },
  { key: 'jain',  label: '🟢 Jain',        test: i => !!i.is_jain },
  { key: 'spicy', label: '🌶️ Spicy',      test: i => !!i.is_spicy },
];

/** "Aloo Chur Chur Naan Meal – Choose Your Gravy" → ["Aloo Chur Chur Naan Meal", "Choose Your Gravy"] */
function splitName(name: string): [string, string] {
  const m = name.match(/^(.{6,}?)\s+[–—-]\s+(.{3,})$/);
  return m ? [m[1], m[2]] : [name, ''];
}

export default function HomePage() {
  const router = useRouter();
  const { dispatch, itemCount, total } = useCart();
  const [delivery, setDelivery] = useState<{ available: boolean; hours: string | null } | null>(null);
  const [savedArea, setSavedArea] = useState<string | null>(null);
  const [items, setItems]         = useState<MenuItem[]>([]);
  const [allItems, setAllItems]   = useState<MenuItem[]>([]);
  const [suggestions, setSuggestions] = useState<MenuItem[]>([]);
  const [loading, setLoading]     = useState(true);
  const [category, setCategory]   = useState('all');
  const [search, setSearch]       = useState('');
  const [searchQuery, setSearchQuery] = useState('');
  const [quick, setQuick] = useState('');
  const [toast, setToast] = useState<{ msg: string; type: 'success' | 'error' } | null>(null);
  const [allPromoSlides, setPromoSlides] = useState<any[]>([]);
  const [activeSlide, setActiveSlide] = useState(0);
  const [promoSound, setPromoSound] = useState(false); // customer turned banner video sound on
  const dropdownRef = useRef<HTMLDivElement>(null);
  const menuRef = useRef<HTMLElement>(null);
  const fetchSeq = useRef(0);
  const [activeIdx, setActiveIdx] = useState(-1);
  const [showSuggest, setShowSuggest] = useState(false);

  // Start empty: real categories from the admin load first (no placeholder categories flash)
  const [categories, setCategories] = useState<any[]>([]);
  // Timed sections from the admin (e.g. "Breakfast · 4 PM – 7 PM"), shown only during their hours
  const [timedSections, setTimedSections] = useState<{ id: number; title: string; subtitle?: string | null; emoji?: string | null; from: string; until: string; label: string; items: MenuItem[] }[]>([]);
  const [clockTick, setClockTick] = useState(0);
  // Promo banners with a schedule (Admin → Promo Banners → "Show at certain times") appear only in their hours
  const promoSlides = useMemo(
    () => allPromoSlides.filter(sl => !sl.schedule || isOnNow({ availability: { from: sl.schedule.from, until: sl.schedule.until, label: '', hide: true, now: true } })),
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [allPromoSlides, clockTick],
  );
  const [catsReady, setCatsReady] = useState(false);
  const [itemsReady, setItemsReady] = useState(false);
  const [splash, setSplash] = useState<'show' | 'hiding' | 'gone'>(() => (splashDone ? 'gone' : 'show'));
  const catRowRef = useRef<HTMLDivElement>(null);
  // Show the ‹ › arrows only when there are more categories off-screen
  const [catEdge, setCatEdge] = useState({ left: false, right: false });
  useEffect(() => {
    const el = catRowRef.current;
    if (!el) return;
    const update = () => {
      const max = el.scrollWidth - el.clientWidth;
      setCatEdge({ left: el.scrollLeft > 4, right: el.scrollLeft < max - 4 });
    };
    update();
    el.addEventListener('scroll', update, { passive: true });
    const ro = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(update) : null;
    ro?.observe(el);
    window.addEventListener('resize', update);
    return () => { el.removeEventListener('scroll', update); ro?.disconnect(); window.removeEventListener('resize', update); };
  }, [categories.length]);
  const [categoryEmoji, setCategoryEmoji] = useState<Record<string, string>>(DEFAULT_CATEGORY_EMOJI);
  const [categoryLabels, setCategoryLabels] = useState<Record<string, string>>(DEFAULT_CATEGORY_LABELS);

  const applyCategories = (list: any[]) => {
      if (list.length > 0) {
        const dynamicCats = [
          { key: 'all', label: 'All', emoji: '🍽️' },
          ...list.map((c: any) => ({
            key: c.slug,
            label: c.name,
            emoji: c.emoji || '🍽️',
            // Admin-uploaded category photo / icon (shown instead of the emoji)
            image: c.image ? (String(c.image).startsWith('http') ? c.image : `${API.replace(/\/api\/?$/, '')}/storage/${String(c.image).replace(/^\/+/, '')}`) : null,
          }))
        ];
        setCategories(dynamicCats);

        const emojiMap: Record<string, string> = {};
        const labelMap: Record<string, string> = {};
        list.forEach((c: any) => {
          emojiMap[c.slug] = c.emoji || '🍽️';
          labelMap[c.slug] = c.name;
        });
        setCategoryEmoji(emojiMap);
        setCategoryLabels(labelMap);
      } else {
        setCategories(DEFAULT_CATEGORIES);
      }
  };

  const fetchCategories = async () => {
    // Remembered categories → shown instantly; fresh ones replace them a moment later
    const remembered = cachedCategories();
    if (remembered && remembered.length) {
      applyCategories(remembered);
      setCatsReady(true);
    }
    try {
      applyCategories(await loadCategories());
    } catch (e) {
      if (remembered && remembered.length) return; // keep showing the remembered list
      console.error("Error fetching categories:", e);
      setCategories(DEFAULT_CATEGORIES); // offline / server error: show the basic list
    } finally {
      setCatsReady(true);
    }
  };

  const fetchPromoSlides = async () => {
    try {
      const res = await fetch(`${API}/marketing-cards`);
      const data = await res.json();
      setPromoSlides(data.data || []);
    } catch (e) {
      console.error("Error fetching promo cards:", e);
    }
  };

  const fetchAllItems = async () => {
    // Remembered menu → shown instantly; the fresh one (prices, sold-out) replaces it a moment later
    const remembered = cachedMenu();
    if (remembered && remembered.length) {
      setAllItems(remembered.filter((i: MenuItem) => !isHiddenNow(i)));
      setItemsReady(true);
    }
    try {
      const fresh = await loadMenu();
      setAllItems(fresh.filter((i: MenuItem) => !isHiddenNow(i))); // dishes hidden outside their selling hours
    } catch (e) {
      console.error(e);
    } finally {
      setItemsReady(true);
    }
  };

  // Hide the splash once categories + dish photos are ready (or after 6 s at most)
  useEffect(() => {
    if (splash !== 'show') return;
    const finish = () => {
      splashDone = true;
      setSplash('hiding');
      setTimeout(() => setSplash('gone'), 500);
    };
    if (catsReady && itemsReady) { finish(); return; }
    const t = setTimeout(finish, 6000);
    return () => clearTimeout(t);
  }, [catsReady, itemsReady, splash]);

  useEffect(() => {
    fetchPromoSlides();
    fetchAllItems();
    fetchCategories();
    fetch(`${API}/menu-sections`).then(r => r.json()).then(d => setTimedSections(Array.isArray(d.data) ? d.data : [])).catch(() => {});
    // Re-check timed sections / selling hours every minute while the page is open
    const clock = setInterval(() => setClockTick(t => t + 1), 60000);
    (window as any).__spClock && clearInterval((window as any).__spClock);
    (window as any).__spClock = clock;
    fetch(`${API}/delivery-status`, { cache: 'no-store' })
      .then(r => r.json())
      .then(d => setDelivery({ available: d.available !== false, hours: d.hours || null }))
      .catch(() => {});
    try {
      const saved = JSON.parse(localStorage.getItem('swaad_user_address') || 'null');
      if (saved) {
        const area = [saved.apartment_name, saved.city].filter(Boolean).join(', ') || saved.delivery_address;
        if (area) setSavedArea(String(area).slice(0, 40));
      }
    } catch {}
  }, []);

  useEffect(() => {
    if (promoSlides.length === 0) return;
    if (activeSlide >= promoSlides.length) { setActiveSlide(0); return; }
    // A video banner stays until its video finishes (PromoVideo moves on at the end); others change every 4.5 s
    const cur = promoSlides[activeSlide];
    if (cur && (cur.video_path || cur.video_url) && promoSlides.length > 1) return;
    const timer = setInterval(() => {
      setActiveSlide(prev => (prev + 1) % promoSlides.length);
    }, 4500);
    return () => clearInterval(timer);
  }, [promoSlides, promoSound, activeSlide]);

  const handlePromoOrder = (slide: any) => {
    const matchedItem = items.find(i => i.id === slide.menu_item_id);
    if (matchedItem) {
      handleAddToCart(matchedItem);
    } else {
      dispatch({ 
        type: 'ADD', 
        item: { 
          id: slide.menu_item_id || Math.floor(Math.random() * 1000 + 100), 
          name: slide.title, 
          price: parseFloat(slide.price ? slide.price.replace('₹', '') : '100'),
          category: 'special_combo',
          description: slide.description || '',
          prep_time: 30,
          rating: 4.8,
          is_available: true,
          is_featured: true,
          image: ''
        } 
      });
      showToast(`${slide.title} cart mein add ho gaya! 🛒`);
    }
  };

  const showToast = (msg: string, type: 'success' | 'error' = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 2500);
  };

  // One shared menu download; changing category just filters it (no new download)
  const pickCategory = (list: MenuItem[], cat: string) =>
    list.filter((i: MenuItem) => !isHiddenNow(i) && (cat === 'all' || i.category === cat));

  const fetchMenu = async (cat: string) => {
    const seq = ++fetchSeq.current;
    const remembered = cachedMenu();
    if (remembered && remembered.length) {
      setItems(pickCategory(remembered, cat));
      setLoading(false);
    } else {
      setLoading(true);
    }
    try {
      const fresh = await loadMenu();
      if (seq === fetchSeq.current) setItems(pickCategory(fresh, cat)); // ignore late, older replies
    } catch {
      if (remembered && remembered.length) return; // offline: keep the remembered menu
      if (seq === fetchSeq.current) showToast('Could not load the menu. Please check your internet and try again.', 'error');
    } finally {
      if (seq === fetchSeq.current) setLoading(false);
    }
  };

  useEffect(() => {
    fetchMenu(category);
  }, [category]);

  // Debounced search trigger as user types
  useEffect(() => {
    const handler = setTimeout(() => {
      setSearchQuery(search);
    }, 300);

    return () => clearTimeout(handler);
  }, [search]);

  // Suggestions while typing (forgiving search over the whole menu)
  useEffect(() => {
    setSuggestions(search.trim() ? searchMenu(allItems, search, categoryLabels).slice(0, 6) : []);
    setActiveIdx(-1);
  }, [search, allItems, categoryLabels]);

  // Results for the menu list: whole menu, every category
  const searchResults = useMemo(
    () => (searchQuery.trim() ? searchMenu(allItems.length ? allItems : items, searchQuery, categoryLabels) : null),
    [searchQuery, allItems, items, categoryLabels]
  );

  // Close suggestions dropdown when clicking outside
  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (dropdownRef.current && !dropdownRef.current.contains(event.target as Node)) {
        setShowSuggest(false);
      }
    };
    document.addEventListener("mousedown", handleClickOutside);
    return () => document.removeEventListener("mousedown", handleClickOutside);
  }, []);

  const handleSuggestionClick = (item: MenuItem) => {
    setShowSuggest(false);
    router.push(itemPath(item));
  };

  const showResults = () => {
    setSearchQuery(search);
    setShowSuggest(false);
    setTimeout(() => menuRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
  };

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    if (activeIdx >= 0 && suggestions[activeIdx]) { handleSuggestionClick(suggestions[activeIdx]); return; }
    showResults();
  };

  const clearSearch = () => {
    setSearch('');
    setSearchQuery('');
    setShowSuggest(false);
  };

  const handleSearchKey = (e: React.KeyboardEvent<HTMLInputElement>) => {
    if (e.key === 'ArrowDown' && suggestions.length) { e.preventDefault(); setShowSuggest(true); setActiveIdx(i => (i + 1) % suggestions.length); }
    else if (e.key === 'ArrowUp' && suggestions.length) { e.preventDefault(); setActiveIdx(i => (i <= 0 ? suggestions.length - 1 : i - 1)); }
    else if (e.key === 'Escape') { setShowSuggest(false); setActiveIdx(-1); }
  };

  const handleAddToCart = (item: MenuItem) => {
    dispatch({ type: 'ADD', item });
    // dishes with choices open the options sheet first; no toast yet
    if (!hasOptions(item)) showToast(`${item.name} cart mein add ho gaya! 🛒`);
  };

  // A dish photo for every category without its own image (bestsellers first); "All" gets a bestseller photo
  const catPhotos = useMemo(() => {
    const map: Record<string, string> = {};
    const list = [...allItems].sort((x, y) => Number(!!y.is_featured) - Number(!!x.is_featured) || Number(y.rating || 0) - Number(x.rating || 0));
    for (const it of list) {
      if (!it.is_available) continue;
      const img = firstImage(it.image);
      if (!img) continue;
      if (!map.all) map.all = img;
      if (!map[it.category]) map[it.category] = img;
    }
    return map;
  }, [allItems]);

  // "All" circle shows every category's photo in turn
  const allSlides = useMemo(() => {
    const seen = new Set<string>();
    const out: string[] = [];
    for (const c of categories) {
      if (c.key === 'all') continue;
      const ph = c.image || catPhotos[c.key];
      if (ph && !seen.has(ph)) { seen.add(ph); out.push(ph); }
    }
    return out;
  }, [categories, catPhotos]);
  const [allSlide, setAllSlide] = useState(0);
  useEffect(() => {
    if (allSlides.length < 2) return;
    if (typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
    const t = setInterval(() => setAllSlide(i => (i + 1) % allSlides.length), 2200);
    return () => clearInterval(t);
  }, [allSlides.length]);

  const featured = items.filter(i => i.is_featured);
  // Search shows every match (bestsellers too). Without search, the full menu skips the
  // bestsellers already shown above; a single category shows all its dishes.
  const quickDef = QUICK_FILTERS.find(f => f.key === quick);
  const quickChips = useMemo(() => QUICK_FILTERS.filter(f => allItems.some(f.test)), [allItems]);
  // A quick filter looks across the whole menu (like search); search + filter work together
  const quickResults = useMemo(
    () => (quickDef ? (searchResults || allItems).filter(quickDef.test) : null),
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [quick, searchResults, allItems],
  );
  const shownItems: MenuItem[] = quickResults ? quickResults : searchResults ? searchResults : items;

  // Full menu: dishes grouped by category, in the same order as the admin Categories list
  const menuGroups = useMemo(() => {
    if (searchResults || quickResults || category !== 'all') return null;
    const byCat = new Map<string, MenuItem[]>();
    for (const it of items) {
      if (!byCat.has(it.category)) byCat.set(it.category, []);
      byCat.get(it.category)!.push(it);
    }
    const groups: { key: string; label: string; emoji: string; items: MenuItem[] }[] = [];
    for (const c of categories) {
      if (c.key === 'all') continue;
      const list = byCat.get(c.key);
      if (list?.length) { groups.push({ key: c.key, label: c.label, emoji: c.emoji, items: list }); byCat.delete(c.key); }
    }
    byCat.forEach((list, key) => groups.push({ key, label: categoryLabels[key] || key, emoji: '🍽️', items: list })); // any left over
    return groups;
  }, [items, categories, searchResults, quickResults, category, categoryLabels]);

  return (
    <div className="page-wrapper">
      {splash !== 'gone' && <SplashLoader hiding={splash === 'hiding'} />}
      <ReferralCatcher />
      <InstallBanner />
      <Navbar />
      <CartDrawer />

      {/* Top: status, search, offers */}
      <section className="home-top">
        {savedArea && (
          <button type="button" className="home-location" onClick={() => router.push('/checkout')}>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true"><path d="M12 21s-7-6.5-7-12a7 7 0 0 1 14 0c0 5.5-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/></svg>
            <span>Delivering to <strong>{savedArea}</strong></span>
          </button>
        )}
        <div className="status-pills">
          {delivery && (
            delivery.available ? (
              <span className="status-pill open"><DeliveryScooter size={22} color="currentColor" />Open{delivery.hours ? ` · Delivery ${delivery.hours}` : ' · Delivering now'}</span>
            ) : (
              <span className="status-pill closed"><span className="status-scooter-off"><DeliveryScooter size={22} color="currentColor" /></span>Delivery closed · Take Away open</span>
            )
          )}
          <span className="status-pill"><span className="veg-mark" />100% Pure Veg</span>
          <span className="status-pill"><Icon name="clock" size={14} />30–45 min</span>
          <GoogleRating />
        </div>

        <div ref={dropdownRef} style={{ position: 'relative', width: '100%' }}>
          <form className="home-search" onSubmit={handleSearch} role="search">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#7A6040" strokeWidth="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            <input
              type="search"
              placeholder="Search paneer, naan, thali…"
              aria-label="Search the menu"
              role="combobox"
              aria-expanded={showSuggest && suggestions.length > 0}
              aria-controls="search-suggest-list"
              aria-autocomplete="list"
              aria-activedescendant={activeIdx >= 0 ? `sugg-${suggestions[activeIdx]?.id}` : undefined}
              autoComplete="off"
              enterKeyHint="search"
              value={search}
              onChange={e => { setSearch(e.target.value); setShowSuggest(true); }}
              onFocus={() => setShowSuggest(true)}
              onKeyDown={handleSearchKey}
            />
            {search && (
              <button type="button" className="home-search-clear" onClick={clearSearch} aria-label="Clear search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
              </button>
            )}
            {search && <button type="submit">Search</button>}
          </form>

          {showSuggest && search.trim() && (
            <ul className="search-suggestions" id="search-suggest-list" role="listbox" aria-label="Matching dishes">
              {suggestions.length === 0 && (
                <li className="search-suggestion-item" aria-disabled="true" style={{ cursor: 'default', color: 'var(--text-muted)' }}>
                  No dishes match &quot;{search}&quot;. Try another word, like paneer, naan or dal.
                </li>
              )}
              {suggestions.map((item, idx) => (
                <li 
                  key={item.id} 
                  id={`sugg-${item.id}`}
                  role="option"
                  aria-selected={idx === activeIdx}
                  className={`search-suggestion-item${idx === activeIdx ? ' active' : ''}`} 
                  onMouseDown={e => e.preventDefault()}
                  onMouseEnter={() => setActiveIdx(idx)}
                  onClick={() => handleSuggestionClick(item)}
                >
                  {firstImage(item.image)
                    ? <img className="search-suggestion-thumb" src={firstImage(item.image) as string} alt="" loading="lazy" onError={logoOnError} />
                    : <img className="search-suggestion-thumb img-logo-fallback" src={LOGO_SRC} alt="" />}
                  <span className="search-suggestion-name">{item.name}</span>
                  <span className="search-suggestion-price">₹{Number(item.price).toFixed(0)}</span>
                </li>
              ))}
              {suggestions.length > 0 && (
                <li role="option" aria-selected={false} className="search-suggestion-item search-see-all" onMouseDown={e => e.preventDefault()} onClick={showResults}>
                  See all results for &quot;{search}&quot;
                </li>
              )}
            </ul>
          )}
        </div>

        {quickChips.length > 0 && (
          <div className="quick-chips" role="group" aria-label="Quick filters">
            {quickChips.map(f => (
              <button
                key={f.key}
                type="button"
                className={`quick-chip${quick === f.key ? ' on' : ''}`}
                aria-pressed={quick === f.key}
                onClick={() => {
                  setQuick(q => (q === f.key ? '' : f.key));
                  setTimeout(() => menuRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
                }}
              >
                {f.label}
              </button>
            ))}
          </div>
        )}

        <OrderAgain onMessage={(m, t) => showToast(m, t)} />

        <div id="offers" style={{ scrollMarginTop: 90 }}>
          <OfferProgress subtotal={total} variant="dark" showWhenEmpty />
        </div>
      </section>

      {/* Marketing Promo Carousel */}
      {promoSlides.length > 0 && (
        <section className="section" style={{ paddingBottom: 0 }}>
          <div className="promo-slider-container">
            {promoSlides.map((slide, idx) => {
              const bgImage = slide.image_path 
                ? `${API.replace('/api', '')}/storage/${slide.image_path}` 
                : slide.image_url;
              const hasVideo = !!(slide.video_path || slide.video_url);
              const showMenuBtn = !!(slide.menu_item_id && items.some(i => i.id === slide.menu_item_id));
              // Video with no text → show only the video (no dark overlay, no empty text block)
              const hasText = !!(slide.tag || slide.title || slide.description || slide.price || showMenuBtn);
              return (
                <div 
                  key={slide.id} 
                  className={`promo-slide${activeSlide === idx ? ' active' : ''}${hasVideo && !hasText ? ' video-only' : ''}`}
                >
                  {/* background video: uploaded file first, else link (starts muted; 🔊 button if it has sound) */}
                  {(slide.video_path || slide.video_url) && (
                    <PromoVideo
                      src={slide.video_path ? `${API.replace('/api', '')}/storage/${slide.video_path}` : slide.video_url}
                      poster={bgImage}
                      active={activeSlide === idx}
                      hasSound={!!slide.video_sound}
                      soundOn={promoSound}
                      onToggleSound={() => setPromoSound(s => !s)}
                      loop={promoSlides.length <= 1}
                      onEnded={() => setActiveSlide(prev => (prev + 1) % promoSlides.length)}
                    />
                  )}
                  {/* background image fallback if video fails */}
                  {bgImage && (
                    <div 
                      className="promo-image-fallback" 
                      style={{ backgroundImage: `url(${bgImage})` }}
                    />
                  )}
                  
                  {hasText && <>
                  {/* sleek dark gradient overlay */}
                  <div className="promo-slide-overlay" />

                  {/* content text & buttons */}
                  <div className="promo-content">
                    {slide.tag && <span className="promo-tag">{slide.tag}</span>}
                    {slide.title && <h2 className="promo-title">{slide.title}</h2>}
                    {slide.description && <p className="promo-desc">{slide.description}</p>}
                    <div className="promo-actions">
                      {slide.price && <span className="promo-price">{slide.price}</span>}
                      {showMenuBtn && (
                        <button 
                          type="button" 
                          className="promo-btn"
                          onClick={() => handlePromoOrder(slide)}
                        >
                          ⚡ Order Now
                        </button>
                      )}
                    </div>
                  </div>
                  </>}
                </div>
              );
            })}

            {/* navigation dots */}
            <div className="promo-dots">
              {promoSlides.map((_, idx) => (
                <button 
                  key={idx} 
                  type="button" 
                  className={`promo-dot${activeSlide === idx ? ' active' : ''}`}
                  onClick={() => setActiveSlide(idx)}
                  aria-label={`Go to slide ${idx + 1}`}
                />
              ))}
            </div>
          </div>
        </section>
      )}

      {/* What's New cards (admin: Catalog → What's New Cards) */}
      <FeaturedCards />

      {/* Monthly / corporate plans (admin: Grow → Monthly Plans, shown only when switched on) */}
      <PlansSection />

      {/* Categories */}
      <section className="section">
        <div className="section-header">
          <h2 className="section-title">What would you like?</h2>
        </div>
        <div className="cat3d-wrap">
          <button type="button" className={`cat3d-arrow left${catEdge.left ? '' : ' off'}`} aria-label="Scroll categories left"
            onClick={() => catRowRef.current?.scrollBy({ left: -480, behavior: 'smooth' })}>‹</button>
          <div className="cat3d-row" ref={catRowRef} role="tablist" aria-label="Categories"
            // Fill row 1 left→right first, then row 2 (same order as the admin list)
            style={{ ['--cat-cols' as string]: Math.max(1, Math.ceil((catsReady ? categories.length : 10) / 2)) } as React.CSSProperties}>
            {!catsReady && Array.from({ length: 10 }).map((_, i) => (
              <span key={`sk${i}`} className="cat3d skeleton" aria-hidden="true">
                <span className="cat3d-plate" /><span className="cat3d-label" />
              </span>
            ))}
            {categories.map(c => {
              const isActive = category === c.key;
              // Admin photo first; otherwise a photo of one of this category's dishes
              const photo = c.image || catPhotos[c.key] || null;
              return (
                <button
                  key={c.key}
                  type="button"
                  role="tab"
                  aria-selected={isActive}
                  className={`cat3d${isActive ? ' active' : ''}`}
                  onClick={() => { setCategory(c.key); setSearchQuery(''); setSearch(''); }}
                >
                  <span className="cat3d-plate">
                    {c.key === 'all' && allSlides.length > 1 ? (
                      // Rotating photos of all categories (fades from one to the next)
                      allSlides.map((src, i) => (
                        <img key={src} src={src} alt="" loading={i < 2 ? 'eager' : 'lazy'}
                          className={`cat3d-slide${i === allSlide % allSlides.length ? ' on' : ''}`} />
                      ))
                    ) : photo
                      ? <img src={photo} alt="" loading="lazy" onError={logoOnError} />
                      // No photo uploaded → our logo (only then)
                      : <img src={LOGO_SRC} alt="" className="cat3d-logo" />}
                  </span>
                  <span className="cat3d-label">{c.label}</span>
                </button>
              );
            })}
          </div>
          <button type="button" className={`cat3d-arrow right${catEdge.right ? '' : ' off'}`} aria-label="Scroll categories right"
            onClick={() => catRowRef.current?.scrollBy({ left: 480, behavior: 'smooth' })}>›</button>
        </div>
      </section>

      {/* Timed sections (Admin → Timed Menus), only during their hours */}
      {category === 'all' && !searchQuery && timedSections
        .filter(sec => isOnNow({ availability: { from: sec.from, until: sec.until, label: sec.label, hide: false, now: true } }))
        .map(sec => {
          const list = sec.items.filter(i => !isHiddenNow(i));
          if (!list.length) return null;
          return (
            <section key={`ts${sec.id}`} className="section timed-section" style={{ paddingTop: 0 }}>
              <div className="section-header">
                <div>
                  <h2 className="section-title">{sec.emoji ? `${sec.emoji} ` : ''}{sec.title}</h2>
                  <div className="timed-sub"><span className="timed-badge">🕐 {sec.label}</span>{sec.subtitle ? <span>{sec.subtitle}</span> : null}</div>
                </div>
              </div>
              <div className="best-grid">
                {list.map(item => (
                  <BestCard key={item.id} item={item} onAdd={handleAddToCart} emoji={categoryEmoji[item.category] || '🍽️'} />
                ))}
              </div>
            </section>
          );
        })}

      {/* Featured */}
      {category === 'all' && !searchQuery && featured.length > 0 && (
        <section className="section" style={{ paddingTop: 0 }}>
          <div className="section-header">
            <h2 className="section-title">Bestsellers</h2>
          </div>
          <div className="best-grid">
            {featured.map(item => (
              <BestCard key={item.id} item={item} onAdd={handleAddToCart} emoji={categoryEmoji[item.category] || '🍽️'} />
            ))}
          </div>
        </section>
      )}

      {/* Menu Grid */}
      <section className="section" ref={menuRef} style={{ paddingTop: 0, scrollMarginTop: 80 }}>
        <div className="section-header">
          <h2 className="section-title">
            {quickDef
              ? `${quickDef.label}${searchQuery ? ` · "${searchQuery}"` : ''}`
              : searchQuery
              ? `Results for "${searchQuery}"`
              : category === 'all'
              ? 'Full Menu'
              : `${categoryEmoji[category] || ''} ${categories.find(c => c.key === category)?.label || category}`}
          </h2>
          <span style={{ display: 'flex', alignItems: 'center', gap: 10, color: 'var(--text-muted)', fontSize: '0.9rem' }}>
            {shownItems.length} {shownItems.length === 1 ? 'dish' : 'dishes'}
            {searchQuery && <button type="button" className="section-link" onClick={clearSearch}>Clear search</button>}
            {quickDef && <button type="button" className="section-link" onClick={() => setQuick('')}>Show all</button>}
          </span>
        </div>

        {loading && !searchQuery && !quickDef ? (
          <div className="menu-grid">
            {[...Array(6)].map((_, i) => (
              <div key={i} className="food-card">
                <div className="skeleton" style={{ height: 180 }} />
                <div style={{ padding: '1rem' }}>
                  <div className="skeleton" style={{ height: 16, marginBottom: 8, width: '60%' }} />
                  <div className="skeleton" style={{ height: 20, marginBottom: 8 }} />
                  <div className="skeleton" style={{ height: 14, marginBottom: 4 }} />
                  <div className="skeleton" style={{ height: 14, width: '70%' }} />
                </div>
              </div>
            ))}
          </div>
        ) : shownItems.length === 0 ? (
          <div className="empty-state">
            <div className="empty-state-icon">🍽️</div>
            <h3>{searchQuery ? `No dishes match "${searchQuery}"` : 'No dishes here yet'}</h3>
            <p>{searchQuery ? 'Check the spelling or try a simpler word, like paneer, naan or dal.' : 'Try another category.'}</p>
            {searchQuery && <button type="button" className="btn-secondary" style={{ marginTop: '1rem' }} onClick={clearSearch}>Show full menu</button>}
          </div>
        ) : (
          menuGroups ? (
            <div className="menu-groups">
              {menuGroups.map(g => (
                <div key={g.key} className="menu-group" id={`cat-${g.key}`}>
                  <h3 className="menu-group-title">
                    {g.label} <span>{g.items.length}</span>
                  </h3>
                  <div className="menu-grid">
                    {g.items.map((item, i) => (
                      <FoodCard key={item.id} item={item} onAdd={handleAddToCart} delay={Math.min(i, 6) * 60} categoryEmoji={categoryEmoji} categoryLabels={categoryLabels} />
                    ))}
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <div className="menu-grid">
              {shownItems.map((item, i) => (
                <FoodCard key={item.id} item={item} onAdd={handleAddToCart} delay={i * 60} categoryEmoji={categoryEmoji} categoryLabels={categoryLabels} />
              ))}
            </div>
          )
        )}
      </section>

      {toast && <Toast message={toast.msg} type={toast.type} />}

      <footer>
        <img src="/brand/logo.webp" alt="Swaad E Punjab" className="footer-logo" width={547} height={240} loading="lazy" onError={e => { (e.currentTarget as HTMLImageElement).style.display = 'none'; }} />
        <p>© 2026 <strong style={{ color: 'var(--primary)' }}>Swaad E Punjab</strong> — Dil se banaya, ghar tak pahunchaya 🧡</p>
      </footer>
    </div>
  );
}

function FoodCard({ item, onAdd, delay, categoryEmoji, categoryLabels }: { item: MenuItem; onAdd: (i: MenuItem) => void; delay: number; categoryEmoji: Record<string, string>; categoryLabels: Record<string, string> }) {
  const router = require('next/navigation').useRouter();
  const { state, dispatch } = useCart();
  const quantity = qtyInCart(state.items, item.id);

  const [imgIdx, setImgIdx] = useState(0);

  const getImagesList = (imageField: any): string[] => {
    if (!imageField) return [];
    if (Array.isArray(imageField)) {
      return imageField.filter(Boolean);
    }
    if (typeof imageField === 'string') {
      try {
        const decoded = JSON.parse(imageField);
        if (Array.isArray(decoded)) {
          return decoded.filter(Boolean);
        }
      } catch {}
      return [imageField];
    }
    return [];
  };

  const imagesList = getImagesList(item.image);
  const currentImage = imagesList[imgIdx] || null;

  return (
    <div 
      className={`food-card${isOnNow(item) ? '' : ' later'}`} 
      style={{ animationDelay: `${delay}ms`, cursor: 'pointer' }}
      onClick={() => router.push(itemPath(item))}
    >
      {/* Details Side (Left on mobile, bottom on desktop) */}
      <div className="food-card-body">
        <div className="food-card-top-meta">
          <div className="veg-badge-icon" title="100% Pure Veg">
            <span className="veg-badge-dot" />
          </div>
          {item.is_featured && <span className="featured-badge-inline">⭐ Special</span>}
          {item.is_spicy && <span className="dish-tag spicy" title="Spicy">🌶️</span>}
          {item.is_jain && <span className="dish-tag jain">Jain</span>}
        </div>

        <div className="food-card-name">{splitName(item.name)[0]}</div>
        {splitName(item.name)[1] && <div className="food-card-sub">{splitName(item.name)[1]}</div>}
        {item.quantity_label && <div className="qty-label">{item.quantity_label}</div>}

        <div className="food-card-price-row">
          <span className="food-card-price">₹{Number(item.price).toFixed(0)}</span>
          {item.rating && (
            <span className="food-card-rating">★ {item.rating}</span>
          )}
        </div>

        {item.description && (
          <div className="food-card-desc">{item.description}</div>
        )}
      </div>

      {/* Media & Action Side (Right on mobile, top on desktop) */}
      <div className="food-card-media-side">
        <div className="food-card-image-wrap">
          {currentImage ? (
            <img 
              src={currentImage.startsWith('http://') || currentImage.startsWith('https://') 
                ? currentImage 
                : `${API.replace('/api', '/storage')}/${currentImage}`} 
              alt={item.name} 
              className="food-card-image"
              onError={logoOnError}
            />
          ) : (
            <NoPhoto />
          )}

          {/* Multi-Photo Arrows on Card */}
          {imagesList.length > 1 && (
            <>
              <button
                type="button"
                onClick={(e) => {
                  e.stopPropagation();
                  setImgIdx((prev) => (prev - 1 + imagesList.length) % imagesList.length);
                }}
                className="food-card-img-nav-btn left"
              >
                ‹
              </button>
              <button
                type="button"
                onClick={(e) => {
                  e.stopPropagation();
                  setImgIdx((prev) => (prev + 1) % imagesList.length);
                }}
                className="food-card-img-nav-btn right"
              >
                ›
              </button>
            </>
          )}
        </div>

        {/* Floating Action Button */}
        <div className="food-card-action-wrap" onClick={(e) => e.stopPropagation()}>
          {!isOnNow(item) ? (
            <span className="later-pill" title="This dish is sold only at these hours">🕐 Available {item.availability?.label}</span>
          ) : quantity > 0 ? (
            <div className="quantity-control-card">
              <button 
                type="button" 
                onClick={(e) => {
                  e.stopPropagation();
                  dispatch({ type: 'DECREMENT', id: item.id });
                }}
                className="qty-control-btn"
                title="Quantity kam karein"
              >
                −
              </button>
              <span className="qty-control-val">{quantity}</span>
              <button 
                type="button" 
                onClick={(e) => {
                  e.stopPropagation();
                  dispatch({ type: 'INCREMENT', id: item.id, item });
                }}
                className="qty-control-btn"
                title="Quantity badhayein"
              >
                +
              </button>
            </div>
          ) : (
            <button 
              type="button"
              className="swiggy-add-btn" 
              onClick={(e) => {
                e.stopPropagation();
                onAdd(item);
              }} 
              title="Cart mein add karein"
            >
              ADD <span style={{ fontSize: '1rem', marginLeft: '2px', fontWeight: 900 }}>+</span>
            </button>
          )}
          {hasOptions(item) && <div className="has-opts-note">Customisable</div>}
        </div>
      </div>
    </div>
  );
}

function firstImage(imageField: any): string | null {
  let list: string[] = [];
  if (Array.isArray(imageField)) list = imageField.filter(Boolean);
  else if (typeof imageField === 'string' && imageField) {
    try { const d = JSON.parse(imageField); list = Array.isArray(d) ? d.filter(Boolean) : [imageField]; } catch { list = [imageField]; }
  }
  const img = list[0];
  if (!img) return null;
  return img.startsWith('http') ? img : `${API.replace('/api', '/storage')}/${img}`;
}

function BestCard({ item, onAdd, emoji }: { item: MenuItem; onAdd: (i: MenuItem) => void; emoji: string }) {
  const router = useRouter();
  const { state, dispatch } = useCart();
  const qty = qtyInCart(state.items, item.id);
  const img = firstImage(item.image);
  return (
    <div className="best-card" role="link" tabIndex={0} onClick={() => router.push(itemPath(item))} onKeyDown={e => { if (e.key === 'Enter') router.push(itemPath(item)); }}>
      <div className="best-card-img">
        {img ? <img src={img} alt={item.name} loading="lazy" onError={logoOnError} /> : <NoPhoto />}
        {item.rating ? <span className="best-card-rating">★ {Number(item.rating).toFixed(1)}</span> : null}
      </div>
      <div className="best-card-body">
        <div className="best-card-name">{item.name}</div>
        {item.quantity_label && <div className="qty-label">{item.quantity_label}</div>}
        <div className="best-card-row" onClick={e => e.stopPropagation()}>
          <span className="best-card-price">₹{Number(item.price).toFixed(0)}</span>
          {qty > 0 ? (
            <div className="quantity-control-card" style={{ minWidth: 84 }}>
              <button type="button" className="qty-control-btn" aria-label={`Remove one ${item.name}`} onClick={() => dispatch({ type: 'DECREMENT', id: item.id })}>−</button>
              <span className="qty-control-val">{qty}</span>
              <button type="button" className="qty-control-btn" aria-label={`Add one ${item.name}`} onClick={() => dispatch({ type: 'INCREMENT', id: item.id, item })}>+</button>
            </div>
          ) : (
            isOnNow(item) ? <button type="button" className="best-add" onClick={() => onAdd(item)}>ADD</button> : <span className="later-pill small">🕐 {item.availability?.label}</span>
          )}
        </div>
      </div>
    </div>
  );
}
