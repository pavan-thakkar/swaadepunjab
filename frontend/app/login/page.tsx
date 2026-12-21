'use client';

import { useState, useEffect, useRef } from 'react';
import { useCart } from '../context/CartContext';
import { useRouter } from 'next/navigation';
import Navbar from '../components/Navbar';
import CartDrawer from '../components/CartDrawer';
import Script from 'next/script';

import { auth } from '../firebase';
import { RecaptchaVerifier, signInWithPhoneNumber, ConfirmationResult } from 'firebase/auth';

const API = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';
// Real Google OAuth Web Client ID (set NEXT_PUBLIC_GOOGLE_CLIENT_ID in .env.local / .env.production)
const GOOGLE_CLIENT_ID = process.env.NEXT_PUBLIC_GOOGLE_CLIENT_ID || '';
const SHOW_MOCK_GOOGLE = !GOOGLE_CLIENT_ID && process.env.NODE_ENV !== 'production';

type Method = 'phone' | 'email';
type Options = { phone: boolean; email: boolean; google: boolean };

// Firebase error codes → plain words for customers
function firebaseMessage(err: any): string {
  const code: string = err?.code || '';
  const map: Record<string, string> = {
    'auth/invalid-phone-number': 'This mobile number is not valid. Please check it.',
    'auth/missing-phone-number': 'Please enter your mobile number.',
    'auth/too-many-requests': 'Too many tries from this device. Please wait a few minutes and try again.',
    'auth/quota-exceeded': 'SMS limit reached for now. Please log in with email or Google.',
    'auth/billing-not-enabled': 'Mobile OTP is not ready yet. Please log in with email or Google.',
    'auth/operation-not-allowed': 'Mobile OTP is not ready yet. Please log in with email or Google.',
    'auth/unauthorized-domain': 'Mobile OTP is not ready yet. Please log in with email or Google.',
    'auth/captcha-check-failed': 'Security check failed. Please refresh the page and try again.',
    'auth/invalid-app-credential': 'Security check failed. Please refresh the page and try again.',
    'auth/invalid-verification-code': 'Wrong code. Please check the SMS and try again.',
    'auth/missing-verification-code': 'Please enter the 6-digit code.',
    'auth/code-expired': 'This code has expired. Tap “Resend code”.',
    'auth/session-expired': 'This code has expired. Tap “Resend code”.',
    'auth/network-request-failed': 'No internet connection. Please check and try again.',
  };
  return map[code] || 'Something went wrong. Please try again.';
}

export default function LoginPage() {
  const { loginUser } = useCart();
  const router = useRouter();

  const [options, setOptions] = useState<Options>({ phone: true, email: true, google: !!GOOGLE_CLIENT_ID });
  const [method, setMethod] = useState<Method>('phone');
  const [phone, setPhone] = useState(''); // 10 digits, +91 shown in front
  const [email, setEmail] = useState('');
  const [name, setName] = useState('');
  const [otpSent, setOtpSent] = useState(false);
  const [otpCode, setOtpCode] = useState('');
  const [devOtp, setDevOtp] = useState(''); // local testing only
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [toast, setToast] = useState<string | null>(null);
  const [resendIn, setResendIn] = useState(0);
  const [confirmationResult, setConfirmationResult] = useState<ConfirmationResult | null>(null);
  const otpRef = useRef<HTMLInputElement>(null);

  const goNext = () => {
    const redirectParam = new URLSearchParams(window.location.search).get('redirect');
    router.push(redirectParam || '/');
  };

  // Already logged in → go on
  useEffect(() => {
    if (typeof window !== 'undefined' && (localStorage.getItem('user_phone') || localStorage.getItem('user_email'))) {
      goNext();
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  // Which login options the admin switched on
  useEffect(() => {
    fetch(`${API}/auth/options`, { cache: 'no-store' })
      .then(r => (r.ok ? r.json() : null))
      .then(d => {
        if (!d) return;
        const o: Options = { phone: d.phone !== false, email: d.email !== false, google: d.google !== false && !!GOOGLE_CLIENT_ID };
        setOptions(o);
        setMethod(m => (o[m] ? m : o.phone ? 'phone' : 'email'));
      })
      .catch(() => {});
  }, []);

  // Resend countdown
  useEffect(() => {
    if (resendIn <= 0) return;
    const t = setTimeout(() => setResendIn(s => s - 1), 1000);
    return () => clearTimeout(t);
  }, [resendIn]);

  useEffect(() => {
    if (otpSent) setTimeout(() => otpRef.current?.focus(), 50);
  }, [otpSent]);

  useEffect(() => {
    if (toast) {
      const t = setTimeout(() => setToast(null), 3500);
      return () => clearTimeout(t);
    }
  }, [toast]);

  // Invisible reCAPTCHA (recreated each time to avoid "already rendered" errors)
  const initRecaptcha = () => {
    document.getElementById('recaptcha-container')?.remove();
    const div = document.createElement('div');
    div.id = 'recaptcha-container';
    document.body.appendChild(div);
    try {
      return new RecaptchaVerifier(auth, 'recaptcha-container', { size: 'invisible', callback: () => {} });
    } catch (err) {
      console.error('reCAPTCHA init error:', err);
      return null;
    }
  };

  const phoneValid = /^[6-9]\d{9}$/.test(phone);
  const emailValid = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.trim());
  const shownTo = method === 'phone' ? `+91 ${phone.slice(0, 5)} ${phone.slice(5)}` : email.trim().toLowerCase();

  // STEP 1: send the code
  const sendCode = async (e?: React.FormEvent) => {
    e?.preventDefault();
    setError(null);
    if (method === 'phone' && !phoneValid) { setError('Enter your 10-digit mobile number.'); return; }
    if (method === 'email' && !emailValid) { setError('Enter a valid email address.'); return; }

    setLoading(true);
    try {
      if (method === 'phone') {
        const verifier = initRecaptcha();
        if (!verifier) throw { code: 'auth/captcha-check-failed' };
        const res = await signInWithPhoneNumber(auth, `+91${phone}`, verifier);
        setConfirmationResult(res);
      } else {
        const res = await fetch(`${API}/otp/send`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({ identifier: email.trim().toLowerCase() }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) { setError(data.message || 'Could not send the code. Please try again.'); return; }
        if (data.otp) setDevOtp(data.otp);
      }
      setOtpCode('');
      setOtpSent(true);
      setResendIn(30);
      setToast(method === 'phone' ? '📩 Code sent by SMS' : '📩 Code sent to your email');
    } catch (err: any) {
      console.error('Send code error:', err?.code || err);
      setError(method === 'phone' ? firebaseMessage(err) : 'Connection problem. Please try again.');
    } finally {
      setLoading(false);
    }
  };

  // STEP 2: check the code
  const verifyCode = async (e?: React.FormEvent, codeArg?: string) => {
    e?.preventDefault();
    const code = (codeArg ?? otpCode).trim();
    setError(null);
    if (code.length !== 6) { setError('Enter the 6-digit code.'); return; }
    if (loading) return;

    setLoading(true);
    try {
      if (method === 'phone') {
        if (!confirmationResult) { setError('This code has expired. Tap “Resend code”.'); return; }
        const cred = await confirmationResult.confirm(code);
        const idToken = await cred.user.getIdToken();
        const res = await fetch(`${API}/auth/firebase`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({ id_token: idToken }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) { setError(data.message || 'Login failed. Please try again.'); return; }
        loginUser(data.phone || `+91${phone}`, null, name.trim() || data.name || 'Customer', data.token);
      } else {
        const res = await fetch(`${API}/otp/verify`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({ identifier: email.trim().toLowerCase(), code }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) { setError(data.message === 'Invalid or expired OTP verification code.' ? 'Wrong or expired code. Please check and try again.' : (data.message || 'Login failed.')); return; }
        loginUser(null, email.trim().toLowerCase(), name.trim() || data.name || 'Customer', data.token);
      }
      setToast('✅ Logged in');
      setTimeout(goNext, 400);
    } catch (err: any) {
      console.error('Verify error:', err?.code || err);
      setError(method === 'phone' ? firebaseMessage(err) : 'Connection problem. Please try again.');
    } finally {
      setLoading(false);
    }
  };

  // Google
  const handleGoogleCredentialResponse = async (response: any) => {
    setLoading(true);
    setError(null);
    try {
      const res = await fetch(`${API}/auth/google`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ credential: response.credential }),
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) { setError(data.message || 'Google login failed. Please try again.'); return; }
      loginUser(null, data.email, data.name || 'Customer', data.token);
      setToast('✅ Logged in with Google');
      setTimeout(goNext, 400);
    } catch {
      setError('Google login failed. Please try again.');
    } finally {
      setLoading(false);
    }
  };

  const initGoogleSignIn = () => {
    try {
      const g = (window as any).google;
      const el = document.getElementById('google-signin-btn');
      if (!GOOGLE_CLIENT_ID || !g || !el) return;
      const width = Math.max(220, Math.min(400, el.clientWidth || window.innerWidth - 80));
      g.accounts.id.initialize({ client_id: GOOGLE_CLIENT_ID, callback: handleGoogleCredentialResponse });
      g.accounts.id.renderButton(el, { theme: 'outline', size: 'large', shape: 'pill', text: 'continue_with', width });
    } catch (err) {
      console.warn('Google sign-in init error:', err);
    }
  };

  useEffect(() => {
    if (!otpSent && options.google) initGoogleSignIn();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [otpSent, options.google]);

  // Local testing without a Google client id
  const handleMockGoogleLogin = () => {
    const b64 = (s: string) => btoa(unescape(encodeURIComponent(s))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    const mockEmail = email.includes('@') ? email.trim() : 'mockuser@gmail.com';
    handleGoogleCredentialResponse({ credential: `${b64('{"alg":"HS256","typ":"JWT"}')}.${b64(JSON.stringify({ email: mockEmail, name: name.trim() || 'Mock Google User', sub: 'mock' }))}.mock` });
  };

  const nothingOn = !options.phone && !options.email && !options.google;
  const otpMethods = (['phone', 'email'] as Method[]).filter(m => options[m]);

  return (
    <div className="page-wrapper">
      <Navbar />
      <CartDrawer />
      {options.google && GOOGLE_CLIENT_ID && (
        <Script src="https://accounts.google.com/gsi/client" onLoad={initGoogleSignIn} strategy="afterInteractive" />
      )}

      <div className="login-shell">
        <div className="tracking-card login-card">
          <div style={{ textAlign: 'center', marginBottom: '1.5rem' }}>
            <img src="/brand/logo.webp" alt="Swaad E Punjab" className="login-logo" width={547} height={240} onError={e => { (e.currentTarget as HTMLImageElement).style.display = 'none'; }} />
            <h1 style={{ fontSize: '1.6rem', fontWeight: 900, color: 'var(--text)', margin: 0 }}>{otpSent ? 'Enter the code' : 'Login'}</h1>
            <p style={{ color: 'var(--text-muted)', fontSize: '0.9rem', marginTop: '0.35rem' }}>
              {otpSent
                ? <>We sent a 6-digit code to <strong style={{ color: 'var(--text)' }}>{shownTo}</strong></>
                : 'Log in to order faster and see your past orders.'}
            </p>
          </div>

          {nothingOn && (
            <div className="login-error">Online login is closed right now. Please call the restaurant.</div>
          )}

          {!otpSent && !nothingOn && (
            <>
              {otpMethods.length > 0 && (
                <form onSubmit={sendCode} style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
                  {otpMethods.length > 1 && (
                    <div className="segmented" role="tablist" aria-label="Login with" style={{ gridTemplateColumns: 'repeat(2, minmax(0,1fr))' }}>
                      {otpMethods.map(m => (
                        <button key={m} type="button" role="tab" aria-selected={method === m}
                          className={`payment-option service-type-btn login-tab${method === m ? ' selected' : ''}`}
                          onClick={() => { setMethod(m); setError(null); }}>
                          {m === 'phone' ? '📱 Mobile' : '✉️ Email'}
                        </button>
                      ))}
                    </div>
                  )}

                  {method === 'phone' ? (
                    <div className="form-group">
                      <label className="form-label" htmlFor="login-phone" style={{ fontWeight: 700 }}>Mobile number</label>
                      <div className="login-phone">
                        <span className="login-cc">🇮🇳 +91</span>
                        <input id="login-phone" type="tel" inputMode="numeric" autoComplete="tel-national" maxLength={10}
                          className="form-input" placeholder="98765 43210" value={phone}
                          onChange={e => { setPhone(e.target.value.replace(/\D/g, '').replace(/^91(?=\d{10}$)/, '').slice(0, 10)); setError(null); }} />
                      </div>
                      <small className="login-hint">We’ll send a 6-digit code by SMS.</small>
                    </div>
                  ) : (
                    <div className="form-group">
                      <label className="form-label" htmlFor="login-email" style={{ fontWeight: 700 }}>Email address</label>
                      <input id="login-email" type="email" inputMode="email" autoComplete="email" className="form-input"
                        placeholder="you@example.com" value={email} style={{ width: '100%' }}
                        onChange={e => { setEmail(e.target.value); setError(null); }} />
                      <small className="login-hint">We’ll email you a 6-digit code. Check spam if you don’t see it.</small>
                    </div>
                  )}

                  <div className="form-group">
                    <label className="form-label" htmlFor="login-name" style={{ fontWeight: 700 }}>Your name <span style={{ fontWeight: 500, color: 'var(--text-muted)' }}>(optional)</span></label>
                    <input id="login-name" type="text" autoComplete="name" className="form-input" placeholder="e.g. Rahul"
                      value={name} onChange={e => setName(e.target.value)} style={{ width: '100%' }} />
                  </div>

                  {error && <div className="login-error" role="alert">{error}</div>}

                  <button type="submit" className="btn-primary login-btn" disabled={loading}>
                    {loading ? 'Sending…' : 'Send code'}
                  </button>
                </form>
              )}

              {options.google && (
                <>
                  {otpMethods.length > 0 && (
                    <div className="login-or"><span>or</span></div>
                  )}
                  {otpMethods.length === 0 && error && <div className="login-error" role="alert">{error}</div>}
                  <div id="google-signin-btn" style={{ width: '100%', display: 'flex', justifyContent: 'center', minHeight: 44 }} />
                </>
              )}
              {SHOW_MOCK_GOOGLE && (
                <button type="button" onClick={handleMockGoogleLogin} className="btn-secondary login-btn" style={{ marginTop: 10 }}>
                  🌐 Google (local test)
                </button>
              )}
            </>
          )}

          {otpSent && (
            <form onSubmit={verifyCode} style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
              <input ref={otpRef} type="text" inputMode="numeric" autoComplete="one-time-code" maxLength={6}
                aria-label="6-digit code" className="form-input login-otp" placeholder="••••••" value={otpCode}
                onChange={e => {
                  const v = e.target.value.replace(/\D/g, '').slice(0, 6);
                  setOtpCode(v);
                  setError(null);
                  if (v.length === 6) verifyCode(undefined, v); // log in as soon as all 6 digits are in
                }} />

              {devOtp && (
                <div className="login-dev">🛠️ Local test code: <b>{devOtp}</b></div>
              )}

              {error && <div className="login-error" role="alert">{error}</div>}

              <button type="submit" className="btn-primary login-btn" disabled={loading || otpCode.length !== 6}>
                {loading ? 'Checking…' : 'Verify & log in'}
              </button>

              <div className="login-links">
                <button type="button" onClick={() => { setOtpSent(false); setError(null); setDevOtp(''); }}>
                  ← Change {method === 'phone' ? 'number' : 'email'}
                </button>
                <button type="button" disabled={resendIn > 0 || loading} onClick={() => sendCode()}>
                  {resendIn > 0 ? `Resend code in ${resendIn}s` : 'Resend code'}
                </button>
              </div>
            </form>
          )}
        </div>
      </div>

      {toast && <div className="login-toast">{toast}</div>}
    </div>
  );
}
