import { useState } from 'react';

const API_URL = (import.meta.env.VITE_API_URL || 'http://localhost:3000/api/v1').replace(/\/$/, '');

function Field({ label, type = 'text', ...props }) {
  return (
    <label className="block">
      <span className="mb-2 block text-sm font-medium text-slate-700">{label}</span>
      <input {...props} type={type} className="h-11 w-full border border-slate-300 bg-white px-3 text-sm text-slate-900 outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/15" />
    </label>
  );
}

export default function App() {
  const [mode, setMode] = useState('login');
  const [status, setStatus] = useState('');
  const [loading, setLoading] = useState(false);

  async function submit(event) {
    event.preventEvent?.();
    event.preventDefault();
    setLoading(true);
    setStatus('');
    const form = new FormData(event.currentTarget);
    const body = Object.fromEntries(form.entries());
    const endpoint = mode === 'login' ? 'auth/login' : 'auth/register-client';
    try {
      const response = await fetch(`${API_URL}/${endpoint}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.message || 'Request failed');
      setStatus(mode === 'login' ? 'Signed in successfully.' : 'Account registered successfully.');
    } catch (error) {
      setStatus(error.message);
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="min-h-screen bg-[#f6f7f9] text-slate-900">
      <header className="border-b border-slate-200 bg-white">
        <div className="mx-auto flex max-w-6xl items-center justify-between px-5 py-4">
          <a href="/" className="text-lg font-semibold tracking-tight">TrustFix</a>
          <a href={`${API_URL.replace(/\/api\/v1$/, '')}/docs`} className="text-sm font-medium text-slate-600 hover:text-brand">API documentation</a>
        </div>
      </header>

      <main className="mx-auto grid max-w-6xl gap-12 px-5 py-16 md:grid-cols-[1fr_420px] md:items-center md:py-24">
        <section>
          <p className="mb-4 text-sm font-semibold uppercase tracking-[0.18em] text-brand">Service platform</p>
          <h1 className="max-w-xl text-4xl font-semibold leading-tight tracking-tight text-ink md:text-5xl">
            Trusted help, organized from request to completion.
          </h1>
          <p className="mt-5 max-w-lg text-lg leading-8 text-slate-600">
            Connect clients and technicians through structured requests, quotations and bookings.
          </p>
        </section>

        <section className="border border-slate-200 bg-white p-6 shadow-sm md:p-8">
          <div className="mb-7 grid grid-cols-2 border-b border-slate-200">
            {['login', 'register'].map((item) => (
              <button key={item} type="button" onClick={() => { setMode(item); setStatus(''); }} className={`pb-3 text-sm font-semibold capitalize ${mode === item ? 'border-b-2 border-brand text-brand' : 'text-slate-500'}`}>
                {item}
              </button>
            ))}
          </div>

          <h2 className="text-xl font-semibold">{mode === 'login' ? 'Sign in to TrustFix' : 'Create a client account'}</h2>
          <form onSubmit={submit} className="mt-6 space-y-4">
            {mode === 'register' && <Field label="Full name" name="name" required />}
            <Field label="Email address" name="email" type="email" required />
            {mode === 'register' && <Field label="Phone (optional)" name="phone" />}
            <Field label="Password" name="password" type="password" minLength={8} required />
            {mode === 'register' && <Field label="Confirm password" name="password_confirmation" type="password" minLength={8} required />}
            <button disabled={loading} className="h-11 w-full bg-brand text-sm font-semibold text-white hover:bg-[#1948bd] disabled:opacity-60">
              {loading ? 'Please wait' : mode === 'login' ? 'Sign in' : 'Create account'}
            </button>
          </form>
          {status && <p className="mt-4 text-sm text-slate-600" role="status">{status}</p>}
        </section>
      </main>
    </div>
  );
}
