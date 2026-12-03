'use client';

import { useState, useEffect, useRef } from 'react';
import { useParams, useRouter } from 'next/navigation';
import { useCart, MenuItem, qtyInCart, hasOptions, isOnNow, isHiddenNow } from '../../context/CartContext';
import Navbar from '../../components/Navbar';
import CartDrawer from '../../components/CartDrawer';
import Toast from '../../components/Toast';
import Link from 'next/link';
import { itemPath } from '../../lib/itemPath';
import NoPhoto, { logoOnError } from '../../components/NoPhoto';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';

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

export default function ItemDetailPage() {
  const router = useRouter();
  const [id, setId] = useState<string>('');

  useEffect(() => {
    // Next.js static export + Apache rewrite serves /item/1 for all items, 
    // causing useParams() to wrongly return '1'. 
    // We must extract the real ID from the URL.
    const parts = window.location.pathname.split('/');
    if (parts[1] === 'item' && parts[2]) {
      setId(parts[2]);
    }
  }, []);

  const { state, dispatch } = useCart();
  const [item, setItem] = useState<MenuItem | null>(null);
  const quantity = item ? qtyInCart(state.items, item.id) : 0;
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [toast, setToast] = useState<string | null>(null);
  const [activeImageIdx, setActiveImageIdx] = useState(0);
  const touchStartX = useRef<number | null>(null);
  const [suggestions, setSuggestions] = useState<MenuItem[]>([]);

  const [reviews, setReviews] = useState<any[]>([]);
  const [reviewLoading, setReviewLoading] = useState(true);

  const [categoryEmoji, setCategoryEmoji] = useState<Record<string, string>>(DEFAULT_CATEGORY_EMOJI);
  const [categoryLabels, setCategoryLabels] = useState<Record<string, string>>(DEFAULT_CATEGORY_LABELS);

  useEffect(() => {
    const fetchCategories = async () => {
      try {
        const res = await fetch(`${API}/categories`);
        const json = await res.json();
        const list = json.data || [];
        if (list.length > 0) {
          const emojiMap: Record<string, string> = {};
          const labelMap: Record<string, string> = {};
          list.forEach((c: any) => {
            emojiMap[c.slug] = c.emoji || '🍽️';
            labelMap[c.slug] = c.name;
          });
          setCategoryEmoji(emojiMap);
          setCategoryLabels(labelMap);
        }
      } catch (e) {
        console.error("Error fetching categories:", e);
      }
    };
    fetchCategories();
  }, []);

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

  const imagesList = getImagesList(item?.image);

  useEffect(() => {
    const fetchItem = async () => {
      setError(''); // Clear any previous errors
      try {
        // New links use the dish name (/item/paneer-tikka), old links the number (/item/548)
        const isNumber = /^\d+$/.test(id);
        const res = await fetch(isNumber ? `${API}/menu/${id}` : `${API}/menu/slug/${encodeURIComponent(id)}`, { cache: 'no-store' });
        if (!res.ok) {
          setError('Dish not found in our kitchen!');
          return;
        }
        const data = await res.json();
        setItem(data.data);
        // Old number link → show the pretty name in the address bar instead
        try {
          const pretty = itemPath(data.data);
          if (isNumber && pretty !== `/item/${id}/` && typeof window !== 'undefined') {
            window.history.replaceState(window.history.state, '', pretty);
          }
        } catch {}
      } catch (err) {
        setError('Connection error. Is the backend kitchen active?');
      } finally {
        setLoading(false);
      }
    };

    if (id) {
      fetchItem();
    }
  }, [id]);

  useEffect(() => {
    window.scrollTo(0, 0);
  }, [id]);

  useEffect(() => {
    if (!item) return;
    const fetchSuggestions = async () => {
      // Don't suggest what's already in the cart
      const inCart = Array.from(new Set(state.items.map(i => i.menu_item_id)));
      try {
        const res = await fetch(`${API}/menu/${item.id}/pairs?exclude=${inCart.join(',')}`, { cache: 'no-store' });
        if (res.ok) {
          const json = await res.json();
          if (Array.isArray(json.data)) { setSuggestions(json.data.filter((i: MenuItem) => !isHiddenNow(i))); return; }
        }
      } catch {}
      // Fallback (older server): popular dishes from other categories, never variants of this dish
      try {
        const res = await fetch(`${API}/menu`);
        if (!res.ok) return;
        const json = await res.json();
        const base = (n: string) => n.toLowerCase().split(/\s+(?:with|and|\+)\s+|[,(]/)[0].trim();
        const all: MenuItem[] = json.data || [];
        setSuggestions(all
          .filter(i => i.id !== item.id && i.is_available && !isHiddenNow(i) && !inCart.includes(i.id) && i.category !== item.category && base(i.name) !== base(item.name))
          .slice(0, 4));
      } catch (err) {
        console.error("Error fetching suggestions:", err);
      }
    };
    fetchSuggestions();
  }, [item]);

  const handleAddToSuggestionsCart = (suggestedItem: MenuItem) => {
    dispatch({ type: 'ADD', item: suggestedItem });
    if (hasOptions(suggestedItem)) return;
    setToast(`${suggestedItem.name} added to cart! 🛒`);
    setTimeout(() => setToast(null), 2500);
  };

  const fetchReviews = async () => {
    try {
      const res = await fetch(`${API}/menu/${item?.id ?? id}/reviews`, { cache: 'no-store' });
      if (res.ok) {
        const json = await res.json();
        setReviews(json.data || []);
      }
    } catch (e) {
      console.error("Error fetching reviews:", e);
    } finally {
      setReviewLoading(false);
    }
  };

  useEffect(() => {
    if (item) {
      fetchReviews();
    }
  }, [item]);



  const handleAddToCart = () => {
    if (!item) return;
    dispatch({ type: 'ADD', item });
    if (hasOptions(item)) return;
    setToast(`${item.name} added to cart! 🛒`);
    setTimeout(() => setToast(null), 2500);
  };

  return (
    <div className="page-wrapper">
      <Navbar />
      <CartDrawer />

      <div className="item-page" style={{ padding: '2rem 1.5rem', maxWidth: '850px', margin: '0 auto' }}>
        {/* Back Link */}
        <Link href="/" className="item-back" aria-label="Back to menu">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
          <span>Back to menu</span>
        </Link>

        {loading && (
          <div style={{ textAlign: 'center', padding: '6rem 0', color: 'var(--text-muted)' }}>
            <div style={{ fontSize: '3rem', marginBottom: '1rem', animation: 'spin 2s linear infinite' }}>⏳</div>
            <p style={{ fontWeight: 600 }}>Fetching dish details...</p>
          </div>
        )}

        {error && (
          <div className="empty-state" style={{ padding: '4rem 2rem' }}>
            <div className="empty-state-icon" style={{ fontSize: '4rem' }}>😕</div>
            <h3 style={{ fontSize: '1.5rem', fontWeight: 850, marginTop: '1rem' }}>Oops! Item Not Found</h3>
            <p style={{ color: 'var(--text-muted)', marginTop: '0.5rem' }}>{error}</p>
            <Link href="/" className="btn-primary" style={{ marginTop: '2rem', display: 'inline-flex' }}>
              Explore Menu
            </Link>
          </div>
        )}

        {item && !loading && (
          <>
            <div style={{ 
              display: 'flex', 
              flexDirection: 'column', 
            background: 'var(--bg-card)', 
            borderRadius: 'var(--radius)', 
            boxShadow: 'var(--shadow)', 
            overflow: 'hidden', 
            border: '1px solid var(--border)' 
          }}>
            {/* Header / Media Banner with Carousel */}
            <div className="item-media" style={{ 
              position: 'relative', 
              height: '380px', 
              background: 'var(--bg-elevated)', 
              borderBottom: '1px solid var(--border)',
              overflow: 'hidden'
            }}>
              {imagesList.length > 0 ? (
                <div
                  style={{ width: '100%', height: '100%', position: 'relative', userSelect: 'none' }}
                  onTouchStart={(e) => { touchStartX.current = e.touches[0].clientX; }}
                  onTouchEnd={(e) => {
                    if (touchStartX.current === null) return;
                    const diff = touchStartX.current - e.changedTouches[0].clientX;
                    if (Math.abs(diff) > 40) {
                      if (diff > 0) {
                        setActiveImageIdx(prev => (prev + 1) % imagesList.length);
                      } else {
                        setActiveImageIdx(prev => (prev - 1 + imagesList.length) % imagesList.length);
                      }
                    }
                    touchStartX.current = null;
                  }}
                  onMouseDown={(e) => { touchStartX.current = e.clientX; }}
                  onMouseUp={(e) => {
                    if (touchStartX.current === null) return;
                    const diff = touchStartX.current - e.clientX;
                    if (Math.abs(diff) > 50) {
                      if (diff > 0) {
                        setActiveImageIdx(prev => (prev + 1) % imagesList.length);
                      } else {
                        setActiveImageIdx(prev => (prev - 1 + imagesList.length) % imagesList.length);
                      }
                    }
                    touchStartX.current = null;
                  }}
                >
                  {/* Slide Images */}
                  {imagesList.map((imgSrc, idx) => (
                    <div
                      key={idx}
                      className="sp-ph"
                      style={{
                        position: 'absolute',
                        top: 0,
                        left: 0,
                        width: '100%',
                        height: '100%',
                        opacity: activeImageIdx === idx ? 1 : 0,
                        transition: 'opacity 0.35s ease-in-out',
                        pointerEvents: activeImageIdx === idx ? 'auto' : 'none'
                      }}
                    >
                      <img
                        src={imgSrc.startsWith('http://') || imgSrc.startsWith('https://')
                          ? imgSrc
                          : `${API.replace('/api', '/storage')}/${imgSrc}`}
                        alt={`${item.name} ${idx + 1}`}
                        style={{ width: '100%', height: '100%', objectFit: 'cover', display: 'block' }}
                        draggable={false}
                      />
                    </div>
                  ))}

                  {/* Dot Indicators */}
                  {imagesList.length > 1 && (
                    <div style={{
                      position: 'absolute',
                      bottom: '14px',
                      left: '50%',
                      transform: 'translateX(-50%)',
                      display: 'flex',
                      gap: '7px',
                      zIndex: 10
                    }}>
                      {imagesList.map((_, idx) => (
                        <button
                          key={idx}
                          onClick={() => setActiveImageIdx(idx)}
                          style={{
                            width: activeImageIdx === idx ? '22px' : '8px',
                            height: '8px',
                            borderRadius: '4px',
                            background: activeImageIdx === idx ? 'var(--primary)' : 'rgba(255,255,255,0.65)',
                            border: 'none',
                            padding: 0,
                            cursor: 'pointer',
                            transition: 'all 0.25s ease',
                            boxShadow: '0 1px 4px rgba(0,0,0,0.3)'
                          }}
                        />
                      ))}
                    </div>
                  )}
                </div>
              ) : (
                <NoPhoto />
              )}

            </div>

            {/* Content Details */}
            <div className="item-content" style={{ padding: '2.5rem' }}>
              <div style={{ display: 'flex', gap: 8, alignItems: 'center', flexWrap: 'wrap', marginBottom: 10 }}>
                <span className="veg-mark" title="100% Pure Veg" />
                {item.is_featured && <span style={{ background: '#FDECEC', color: '#9F1D1D', fontSize: 11, fontWeight: 800, padding: '3px 8px', borderRadius: 999 }}>BEST SELLER</span>}
                <span style={{ background: '#FFF1E0', color: '#8A3B00', fontSize: 11, fontWeight: 800, padding: '3px 8px', borderRadius: 999, textTransform: 'uppercase' }}>{categoryLabels[item.category] || item.category}</span>
              </div>

              <h1 style={{ 
                fontSize: '2.25rem', 
                fontWeight: 900, 
                color: 'var(--text)', 
                lineHeight: 1.2, 
                marginBottom: '1rem' 
              }}>
                {item.name}
              </h1>
              {item.quantity_label && (
                <div className="qty-label qty-label-lg" style={{ marginTop: '-0.5rem', marginBottom: '1rem' }}>⚖️ {item.quantity_label}</div>
              )}

              {/* Stats / Ratings Row */}
              <div style={{ display: 'flex', gap: '1.5rem', alignItems: 'center', marginBottom: '1.5rem', flexWrap: 'wrap' }}>
                <span style={{ 
                  background: '#15803D', 
                  color: '#FFFFFF', 
                  fontWeight: 800, 
                  fontSize: '0.85rem', 
                  padding: '3px 8px', 
                  borderRadius: '6px', 
                  display: 'flex', 
                  alignItems: 'center', 
                  gap: '4px' 
                }}>
                  ★ {Number(item.rating).toFixed(1)}
                </span>
                {reviews.length > 0 && <span style={{ color: 'var(--text-muted)', fontSize: '0.9rem' }}>{reviews.length} {reviews.length === 1 ? 'review' : 'reviews'}</span>}
                
                <span style={{ color: 'var(--text-muted)', fontSize: '0.9rem', display: 'flex', alignItems: 'center', gap: '6px' }}>
                  ⏱️ Prep Time: <strong>{item.prep_time} mins</strong>
                </span>

                <span style={{ 
                  color: item.is_available ? 'var(--success)' : 'var(--danger)', 
                  fontSize: '0.9rem', 
                  fontWeight: 700,
                  display: 'flex',
                  alignItems: 'center',
                  gap: '6px'
                }}>
                  ● {item.is_available ? 'Available in Kitchen' : 'Sold Out'}
                </span>
              </div>

              {/* Divider */}
              <div style={{ height: '1px', background: 'var(--border)', margin: '1.5rem 0' }} />

              {/* Description */}
              <div style={{ marginBottom: '2.5rem' }}>
                <h3 style={{ fontSize: '1.1rem', fontWeight: 800, marginBottom: '0.75rem', color: 'var(--text)' }}>
                  Dish Description
                </h3>
                <p style={{ color: 'var(--text-muted)', lineHeight: '1.7', fontSize: '1.05rem' }}>
                  {item.description || "Indulge in our authentic, hand-crafted Punjabi recipe, prepared fresh with premium traditional ingredients."}
                </p>
              </div>

              {/* Footer / Buy Action */}
              <div className="item-buy-bar" style={{ 
                display: 'flex', 
                justifyContent: 'space-between', 
                alignItems: 'center', 
                background: 'var(--bg-elevated)', 
                padding: '1.5rem 2rem', 
                borderRadius: 'var(--radius-sm)',
                border: '1px solid var(--border)',
                flexWrap: 'wrap',
                gap: '1rem'
              }}>
                <div>
                  <div style={{ fontSize: '0.85rem', color: 'var(--text-muted)', fontWeight: 600 }}>Total Price</div>
                  <div style={{ fontSize: '2rem', fontWeight: 900, color: 'var(--text)' }}>
                    ₹{Number(item.price).toFixed(0)}
                  </div>
                </div>

                {item.is_available && !isOnNow(item) ? (
                  <div className="later-box">
                    <strong>🕐 Available {item.availability?.label}</strong>
                    <span>This dish is served only at these hours. Please come back then!</span>
                  </div>
                ) : quantity > 0 ? (
                  <div className="quantity-control-card large" style={{ height: '48px', minWidth: '130px', padding: '6px 16px' }}>
                    <button 
                      type="button" 
                      onClick={() => dispatch({ type: 'DECREMENT', id: item.id })}
                      className="qty-control-btn"
                      style={{ fontSize: '1.4rem' }}
                      title="Quantity kam karein"
                    >
                      −
                    </button>
                    <span className="qty-control-val" style={{ fontSize: '1.1rem' }}>{quantity}</span>
                    <button 
                      type="button" 
                      onClick={() => dispatch({ type: 'INCREMENT', id: item.id, item })}
                      className="qty-control-btn"
                      style={{ fontSize: '1.4rem' }}
                      title="Quantity badhayein"
                    >
                      +
                    </button>
                  </div>
                ) : (
                  <button 
                    onClick={handleAddToCart}
                    disabled={!item.is_available}
                    className="btn-primary" 
                    style={{ 
                      padding: '14px 32px', 
                      fontSize: '1.05rem', 
                      fontWeight: 800,
                      display: 'flex',
                      alignItems: 'center',
                      gap: '10px',
                      opacity: item.is_available ? 1 : 0.6,
                      cursor: item.is_available ? 'pointer' : 'not-allowed'
                    }}
                  >
                    {item.is_available ? `Add item · ₹${Number(item.price).toFixed(0)}` : 'Sold out'}
                  </button>
                )}
              </div>
            </div>
          </div>

          {/* Reviews Section */}
          <div style={{
            background: 'var(--bg-card)',
            borderRadius: 'var(--radius)',
            boxShadow: 'var(--shadow)',
            border: '1px solid var(--border)',
            padding: '2.5rem',
            marginTop: '2rem'
          }}>
            <h2 style={{ fontSize: '1.5rem', fontWeight: 800, color: 'var(--text)', marginBottom: '1.5rem' }}>
              💬 Customer Reviews ({reviews.length})
            </h2>

            {reviewLoading ? (
              <p style={{ color: 'var(--text-muted)' }}>Loading reviews...</p>
            ) : reviews.length === 0 ? (
              <div style={{ padding: '2.5rem 0', textAlign: 'center', color: 'var(--text-muted)' }}>
                <span style={{ fontSize: '2.5rem', display: 'block', marginBottom: '0.5rem' }}>🍲</span>
                No reviews yet. Place an order to write a review!
              </div>
            ) : (
              <div style={{ display: 'flex', flexDirection: 'column', gap: '1.25rem', maxHeight: '400px', overflowY: 'auto', paddingRight: '8px' }}>
                {reviews.map(r => (
                  <div key={r.id} style={{
                    borderBottom: '1px solid var(--border)',
                    paddingBottom: '1rem'
                  }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '0.25rem' }}>
                      <strong style={{ color: 'var(--text)', fontSize: '0.95rem' }}>{r.customer_name}</strong>
                      <span style={{ color: '#E6A817', fontWeight: 700, fontSize: '0.85rem' }}>
                        {'★'.repeat(r.rating)}{'☆'.repeat(5 - r.rating)}
                      </span>
                    </div>
                    <p style={{ color: 'var(--text-muted)', fontSize: '0.92rem', lineHeight: '1.5' }}>{r.comment}</p>
                    <span style={{ fontSize: '0.75rem', color: 'var(--text-dim)', marginTop: '4px', display: 'block' }}>
                      {new Date(r.created_at).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })}
                    </span>
                    {r.admin_reply && (
                      <div style={{
                        marginTop: '0.75rem',
                        padding: '0.75rem 1rem',
                        background: 'rgba(230, 168, 23, 0.05)',
                        borderLeft: '3px solid var(--primary)',
                        borderRadius: '0 8px 8px 0',
                        fontSize: '0.88rem'
                      }}>
                        <div style={{ fontWeight: 700, color: 'var(--primary-dark)', display: 'flex', alignItems: 'center', gap: '4px', marginBottom: '2px' }}>
                          🧑‍🍳 Swaad E Punjab <span style={{ fontSize: '0.72rem', fontWeight: 600, color: 'var(--text-muted)' }}> (Admin Response)</span>
                        </div>
                        <p style={{ color: 'var(--text)', margin: 0, lineHeight: '1.4' }}>{r.admin_reply}</p>
                      </div>
                    )}
                  </div>
                ))}
              </div>
            )}
          </div>

            {/* Suggestions Section */}
            {suggestions.length > 0 && (
              <div style={{ marginTop: '4rem' }}>
                <h2 style={{ 
                  fontSize: '1.75rem', 
                  fontWeight: 900, 
                  color: 'var(--text)', 
                  marginBottom: '1.5rem',
                  display: 'flex',
                  alignItems: 'center',
                  gap: '8px'
                }}>
                  Goes well with
                </h2>
                <div className="menu-grid" style={{ 
                  display: 'grid', 
                  gridTemplateColumns: 'repeat(auto-fill, minmax(250px, 1fr))', 
                  gap: '2rem' 
                }}>
                  {suggestions.map((suggested) => (
                    <SuggestedFoodCard 
                      key={suggested.id}
                      item={suggested}
                      onAdd={handleAddToSuggestionsCart}
                      categoryEmoji={categoryEmoji}
                      categoryLabels={categoryLabels}
                    />
                  ))}
                </div>
              </div>
            )}
          </>
        )}
      </div>

      {toast && <Toast message={toast} type="success" />}
    </div>
  );
}

function SuggestedFoodCard({ item, onAdd, categoryEmoji, categoryLabels }: { item: MenuItem; onAdd: (i: MenuItem) => void; categoryEmoji: Record<string, string>; categoryLabels: Record<string, string> }) {
  const router = useRouter();
  const { state, dispatch } = useCart();
  const quantity = qtyInCart(state.items, item.id);

  const getFirstImage = (imageField: any) => {
    if (!imageField) return null;
    if (Array.isArray(imageField)) {
      return imageField[0] || null;
    }
    if (typeof imageField === 'string') {
      try {
        const decoded = JSON.parse(imageField);
        if (Array.isArray(decoded)) {
          return decoded[0] || null;
        }
      } catch {}
      return imageField;
    }
    return null;
  };

  const displayImage = getFirstImage(item.image);

  return (
    <div 
      className={`food-card${isOnNow(item) ? '' : ' later'}`} 
      style={{ cursor: 'pointer', height: '100%' }}
      onClick={() => router.push(itemPath(item))}
    >
      {/* Details Side */}
      <div className="food-card-body">
        <div className="food-card-top-meta">
          <div className="veg-badge-icon" title="100% Pure Veg">
            <span className="veg-badge-dot" />
          </div>
          {(item as any).reason
            ? <span className="pair-reason">{(item as any).reason}</span>
            : item.is_featured && <span className="featured-badge-inline">⭐ Special</span>}
        </div>

        <div className="food-card-name">{item.name}</div>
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

      {/* Media & Action Side */}
      <div className="food-card-media-side">
        <div className="food-card-image-wrap">
          {displayImage ? (
            <img 
              src={displayImage.startsWith('http://') || displayImage.startsWith('https://') 
                ? displayImage 
                : `${API.replace('/api', '/storage')}/${displayImage}`} 
              alt={item.name} 
              className="food-card-image"
              onError={logoOnError}
            />
          ) : (
            <NoPhoto />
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
        </div>
      </div>
    </div>
  );
}
