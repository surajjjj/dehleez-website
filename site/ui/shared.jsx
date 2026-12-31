import React, { useEffect, useRef, useState, useSyncExternalStore } from 'react';

/* The live site talks to /api. The preview build swaps in a store that lives in the page. */
export const env = { demo: false, call: null, note: () => {} };
export async function api(name, body, file) {
  if (env.call) return env.call(name, body, file);
  const get = body === undefined && !file;
  const o = get ? {} : { method: 'POST', headers: { 'X-Site': '1' } };
  if (file) { o.body = new FormData(); o.body.append('file', file); }
  else if (!get) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(body); }
  let r, j;
  try { r = await fetch('/api/' + name, { credentials: 'same-origin', ...o }); j = await r.json(); }
  catch { throw new Error(r && r.status === 413 ? 'This file is larger than the server allows.' : 'No connection to the server. Check your internet and try again.'); }
  if (!r.ok) { const e = new Error(j.error || 'Something went wrong.'); e.code = r.status; throw e; }
  return j;
}

const subs = new Set();
let mem = '/';
const read = () => env.demo ? mem : location.pathname + location.search;
export function go(to, replace) {
  if (env.demo) { mem = to; try { history[replace ? 'replaceState' : 'pushState']({ to }, ''); } catch {} }
  else history[replace ? 'replaceState' : 'pushState'](null, '', to);
  subs.forEach(f => f());
}
addEventListener('popstate', e => { if (env.demo) mem = e.state?.to || '/'; subs.forEach(f => f()); });
export function useRoute() {
  const full = useSyncExternalStore(f => (subs.add(f), () => subs.delete(f)), read);
  const [path, qs = ''] = full.split('?');
  return { path: path.replace(/\/+$/, '') || '/', query: new URLSearchParams(qs), full };
}
export function A({ to, onClick, ...p }) {
  return <a href={env.demo ? '#' + to : to} onClick={e => { onClick && onClick(e); if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return; e.preventDefault(); go(to); }} {...p} />;
}
export const url = s => !s ? '' : env.demo && s.startsWith('/') ? s.slice(1) : s;
export const at = (s, w) => url((s || '').replace(/-2000\.webp$/, `-${env.demo ? (/hero|land|plot/.test(s) ? 2000 : 1000) : w}.webp`));
export function Img({ src, alt = '', sizes = '100vw', eager, className, style }) {
  if (!src) return <span className={'noimg ' + (className || '')} style={style}>No photo yet</span>;
  const multi = !env.demo && /-2000\.webp$/.test(src);
  return <img src={at(src, 1000)} srcSet={multi ? `${at(src, 480)} 480w, ${at(src, 1000)} 1000w, ${at(src, 2000)} 2000w` : undefined} sizes={multi ? sizes : undefined} alt={alt} loading={eager ? 'eager' : 'lazy'} decoding="async" className={className} style={style} draggable="false" />;
}

const trim = (n, d) => String(+n.toFixed(d));
export const money = n => !n || n <= 0 ? 'Price on request' : n >= 1e7 ? `₹${trim(n / 1e7, 2)} crore` : n >= 1e5 ? `₹${trim(n / 1e5, 1)} lakh` : '₹' + Number(n).toLocaleString('en-IN');
export const parse = d => { const [y, m, x] = String(d).slice(0, 10).split('-').map(Number); return new Date(y, m - 1, x); };
export const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
export const day = (d, o = { weekday: 'short', day: 'numeric', month: 'short' }) => d ? parse(d).toLocaleDateString('en-IN', o) : '';
export const longDay = d => day(d, { weekday: 'long', day: 'numeric', month: 'long' });
export const cls = (...a) => a.filter(Boolean).join(' ');
export const area = p => p.land_area ? `${trim(p.land_area, 2)} ${p.land_unit}` : '';
export const wa = (num, text) => `https://wa.me/${String(num || '').replace(/\D/g, '')}?text=${encodeURIComponent(text)}`;
export const tel = n => 'tel:' + String(n || '').replace(/[^\d+]/g, '');
export const mapLink = p => `https://www.google.com/maps?q=${p.lat},${p.lng}`;

/* The 3D engine is loaded only when someone opens a plot. */
let eng;
export const engine = () => eng ||= window.PlotEngine ? Promise.resolve(window.PlotEngine) : new Promise((ok, no) => { const s = document.createElement('script'); s.src = env.demo ? 'plot3d.js' : '/assets/plot3d.js'; s.onload = () => ok(window.PlotEngine); s.onerror = () => { eng = null; s.remove(); no(new Error('The 3D view could not load. Check your internet and try again.')); }; document.head.append(s); });
const KEYS = ['cottage', 'aframe', 'farmhouse', 'pool', 'garden', 'gazebo', 'parking', 'tree'];
const PIECES = ['sofa', 'armchair', 'coffee', 'tv', 'bed', 'single', 'side', 'wardrobe', 'dining', 'kitchen', 'stove', 'shelf', 'desk', 'rug', 'lamp', 'plant', 'art', 'tub', 'basin', 'toilet'];
export const packPlan = l => l.map(i => [KEYS.indexOf(i.type), i.x, i.z, i.r, ...(i.s || i.f ? [i.s || 0] : []), ...(i.f ? [i.f.map(f => [PIECES.indexOf(f.t), f.x, f.z, f.r, f.c].join(',')).join('!') || 'e'] : [])].join('_')).join('~');
export const readPlan = s => String(s || '').split('~').slice(0, 24).map(x => { const p = x.split('_'), [k, a, b, r, st] = p.map(Number); if (p.length < 4 || ![k, a, b, r].every(Number.isFinite) || !KEYS[k]) return null; const o = { type: KEYS[k], x: a, z: b, r }; if (st === 1 || st === 2) o.s = st; if (p[5]) o.f = p[5].split('!').slice(0, 40).map(q => q.split(',').map(Number)).filter(q => q.length === 5 && q.every(Number.isFinite) && PIECES[q[0]]).map(([t, x, z, r, c]) => ({ t: PIECES[t], x, z, r, c: c >= 0 && c < 6 ? c | 0 : 0 })); return o; }).filter(Boolean);
export const UNIT = { nali: 200.67, acre: 4046.86, bigha: 0, guntha: 101.17, 'sq yd': .83613, 'sq ft': .092903 };

export function applyLook(l) {
  if (!l) return;
  const s = document.documentElement.style, [r, g, b] = [1, 3, 5].map(i => parseInt(l.accent.slice(i, i + 2), 16));
  s.setProperty('--ink', l.ink); s.setProperty('--accent', l.accent); s.setProperty('--river', l.river);
  s.setProperty('--on-accent', (r * 299 + g * 587 + b * 114) / 1000 > 140 ? '#0c1f20' : '#ffffff');
}
export function useTitle(t) { useEffect(() => { document.title = t; }, [t]); }
export function Text({ children }) {
  return String(children || '').trim().split(/\n{2,}/).map((b, i) => {
    if (b.startsWith('## ')) return <h2 key={i}>{b.slice(3)}</h2>;
    const l = b.split('\n');
    if (l.every(x => x.startsWith('- '))) return <ul key={i}>{l.map((x, k) => <li key={k}>{x.slice(2)}</li>)}</ul>;
    return <p key={i}>{b}</p>;
  });
}
export function useSaved(key, init) {
  const [v, set] = useState(() => { try { return JSON.parse(localStorage.getItem(key)) ?? init; } catch { return init; } });
  return [v, n => { set(n); try { localStorage.setItem(key, JSON.stringify(n)); } catch {} }];
}
/* Keyboard focus stays inside an open dialog and returns to where it was. */
const open = [];
export function useDialog(ref, close) {
  const shut = useRef(close); shut.current = close;
  useEffect(() => {
    const was = document.activeElement, el = ref.current;
    const items = () => [...el.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select,textarea,[tabindex="0"]')].filter(x => x.offsetParent !== null);
    (el.querySelector('[data-first]') || el).focus();
    document.body.style.overflow = 'hidden';
    open.push(el);
    const k = e => {
      if (open.at(-1) !== el) return;
      if (e.key === 'Escape') { e.stopPropagation(); shut.current(); }
      if (e.key === 'Tab') { const f = items(); if (!f.length) return; if (e.shiftKey && (document.activeElement === f[0] || document.activeElement === el)) { e.preventDefault(); f[f.length - 1].focus(); } else if (!e.shiftKey && (document.activeElement === f[f.length - 1] || !el.contains(document.activeElement))) { e.preventDefault(); f[0].focus(); } }
    };
    document.addEventListener('keydown', k);
    return () => { document.removeEventListener('keydown', k); open.splice(open.indexOf(el), 1); if (!open.length) document.body.style.overflow = ''; was && was.focus && was.focus(); };
  }, []);
}
