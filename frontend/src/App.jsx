import { useEffect, useState } from 'react';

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
  const [connectionStatus, setConnectionStatus] = useState('Checking backend...');

  useEffect(() => {
    const controller = new AbortController();
    fetch(`${API_URL.replace(/\/api\/v1$/, '')}/health`, { signal: controller.signal })
      .then(async (response) => {
        if (!response.ok) throw new Error('Backend health check failed');
        await response.json();
        setConnectionStatus('Backend connected');
      })
      .catch((error) => {
        if (error.name !== 'AbortError') setConnectionStatus('Backend unavailable');
      });
    return () => controller.abort();
  }, []);

  async function submit(event) {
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
          <nav aria-label="Primary navigation" className="flex items-center gap-5 text-sm font-medium text-slate-600">
            <a href="#overview" className="hover:text-brand">Overview</a>
            <a href="#how-it-works" className="hover:text-brand">How it works</a>
            <a href="#platform" className="hover:text-brand">Platform</a>
            <a href={`${API_URL.replace(/\/api\/v1$/, '')}/docs`} className="hidden border border-slate-300 px-3 py-2 text-slate-700 hover:border-brand hover:text-brand sm:inline-flex">API docs</a>
          </nav>
        </div>
      </header>
      <div className="border-b border-slate-200 bg-slate-50">
        <div className="mx-auto max-w-6xl px-5 py-2 text-xs text-slate-600">
          API status: <span className={connectionStatus === 'Backend connected' ? 'font-medium text-emerald-700' : 'font-medium'}>{connectionStatus}</span>
        </div>
      </div>

      <main>
        <section id="overview" className="mx-auto grid max-w-6xl gap-12 px-5 py-16 md:grid-cols-[1fr_420px] md:items-center md:py-20">
          <div>
            <p className="mb-4 text-sm font-semibold uppercase tracking-[0.18em] text-brand">Service platform</p>
            <h1 className="max-w-xl text-4xl font-semibold leading-tight tracking-tight text-ink md:text-5xl">
              Trusted help, organized from request to completion.
            </h1>
            <p className="mt-5 max-w-lg text-lg leading-8 text-slate-600">
              Connect clients and technicians through structured requests, quotations and bookings.
            </p>
          </div>

          <div className="border border-slate-200 bg-white p-6 shadow-sm md:p-8">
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
          </div>
        </section>

        <section id="how-it-works" className="border-y border-slate-200 bg-white">
          <div className="mx-auto max-w-6xl px-5 py-14">
            <p className="text-sm font-semibold uppercase tracking-[0.18em] text-brand">How it works</p>
            <h2 className="mt-3 text-3xl font-semibold tracking-tight text-ink">One clear service workflow</h2>
            <div className="mt-8 grid gap-px overflow-hidden border border-slate-200 bg-slate-200 md:grid-cols-3">
              {[
                ['01', 'Request', 'Describe the work and choose an approved technician.'],
                ['02', 'Quote', 'Review the technician quotation and agree on the scope.'],
                ['03', 'Complete', 'Confirm the booking and manage completion and review.'],
              ].map(([number, title, copy]) => (
                <article key={number} className="bg-white p-6">
                  <span className="text-sm font-semibold text-brand">{number}</span>
                  <h3 className="mt-4 text-lg font-semibold">{title}</h3>
                  <p className="mt-2 text-sm leading-6 text-slate-600">{copy}</p>
                </article>
              ))}
            </div>
          </div>
        </section>

        <section id="platform" className="mx-auto max-w-6xl px-5 py-14">
          <div className="grid gap-8 md:grid-cols-3">
            {[
              ['Client workspace', 'Create service requests, compare quotations and track bookings.'],
              ['Technician workspace', 'Manage applications, availability, requests and quotations.'],
              ['Administration', 'Review technicians, manage accounts and maintain service sectors.'],
            ].map(([title, copy]) => (
              <article key={title} className="border-t-2 border-slate-300 pt-5">
                <h2 className="text-lg font-semibold">{title}</h2>
                <p className="mt-3 text-sm leading-6 text-slate-600">{copy}</p>
              </article>
            ))}
          </div>
        </section>
      </main>
    </div>
  );
}
