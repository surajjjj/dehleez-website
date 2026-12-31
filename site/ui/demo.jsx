/* Preview build: the same website and admin panel, with a store in the page instead of a server. */
import React, { useEffect, useReducer, useRef } from 'react';
import { createRoot } from 'react-dom/client';
import { Site } from './site.jsx';
import { Admin } from './admin.jsx';
import { A, env, go, iso, useRoute } from './shared.jsx';
import seed from '../app/seed.json';
env.demo = true;
const D = n => { const d = new Date(); d.setDate(d.getDate() + n); return iso(d); }, c = x => JSON.parse(JSON.stringify(x));
const db = { users: [{ id: 1, name: 'Demo Owner', email: 'demo@example.com', role: 'owner', active: 1, last_login: '' }], media: [], mail_log: [], activity: [], user: null, settings: { ...c(seed.settings), site: { url: 'https://your-domain.example' } } };
const base = { properties: { views: 0 }, enquiries: { notes: [], follow_up: '' }, visits: { notes: [], note_to_guest: '' }, posts: {} };
seed.properties.forEach(p => { p.scene = p.scene || {}; }); seed.enquiries.forEach(e => { e.plan = e.plan || []; });
for (const t of Object.keys(base)) db[t] = seed[t].map((r, i) => ({ ...c(base[t]), ...c(r), id: i + 1, sample: 1, created: D(-(r.ago || 0)), ...('in' in r ? { date: D(r.in) } : {}), ...('follow_in' in r ? { follow_up: D(r.follow_in) } : {}), token: 'demo' + (i + 1) }));
let bump = () => {}, nid = 100;
const bad = (m, code = 400) => { const e = new Error(m); e.code = code; throw e; };
const days = () => { const v = db.settings.visits, o = []; for (let i = v.lead_days; i <= v.max_days; i++) { const date = D(i), w = new Date(date + 'T00:00').getDay(); if (!v.days.includes(w) || v.blocked.includes(date)) continue; const slots = v.slots.filter(s => db.visits.filter(x => x.date === date && x.slot === s && ['requested', 'confirmed', 'new_time'].includes(x.status)).length < v.per_slot); if (slots.length) o.push({ date, slots }); } return o; };
const siteData = () => ({ ...db.settings, properties: db.properties.filter(p => p.published), posts: db.posts.filter(p => p.published), days: days() });
const mail = (to_email, subject) => to_email && db.mail_log.unshift({ id: ++nid, to_email, subject, status: 'not sent', error: 'Preview does not send real email', created: D(0) });
const can = ['properties', 'enquiries', 'visits', 'posts', 'content', 'settings', 'users'];
const visit = t => db.visits.find(v => v.token === t) || bad('This visit link is not valid.', 404);
const H = {
  site: siteData, days, me: () => ({ user: db.user && { ...db.user, can }, setup: false, brand: db.settings.brand, look: db.settings.look, cover: db.settings.home.slides[2].image }),
  login: () => { db.user = db.users[0]; }, logout: () => { db.user = null; }, forgot: () => ({ mail: false }), reset: () => bad('Preview has no reset links.'), password: () => ({}), seen: b => { const p = db.properties.find(x => x.id === b.id); if (p) p.views++; },
  boot: () => ({ ...db, user: { ...db.user, can }, mail_ready: !!(db.settings.smtp.host && db.settings.smtp.from_email) }),
  enquire: b => { db.enquiries.unshift({ ...b, id: ++nid, stage: 'new', notes: [], follow_up: '', property_id: b.property_id || 0, budget: b.budget || '', plan: b.plan || [], city: b.city || '', created: D(0) }); mail(b.email, 'We have your message'); },
  book: b => { if (!days().some(x => x.date === b.date && x.slots.includes(b.slot))) bad('That time was just taken. Pick another one.', 409); const v = { ...b, id: ++nid, people: +b.people, status: 'requested', notes: [], note_to_guest: '', created: D(0), token: 'v' + nid }; db.visits.push(v); mail(b.email, 'Visit request'); return { token: v.token }; },
  visit: b => { const v = visit(b.token), p = db.properties.find(x => x.id === v.property_id); return { ...v, note: v.note_to_guest, property: p && { ...p, photo: p.photos[0]?.src } }; },
  visit_reply: b => { visit(b.token).status = b.do === 'accept' ? 'confirmed' : 'cancelled'; return H.visit(b); },
  save: b => { const l = db[b.table], r = b.row, i = l.findIndex(x => x.id === r.id); if ('title' in r && !r.title) bad('Enter a title.'); if (r.title && !r.slug) r.slug = r.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '-' + ++nid; if (i < 0) { const n = { ...base[b.table], photos: [], tags: [], distances: [], utilities: [], papers: [], story: '', summary: '', ...r, id: ++nid, created: D(0), sample: 0 }; ['properties'].includes(b.table) ? l.push(n) : l.unshift(n); return n; } return l[i] = { ...l[i], ...r }; },
  delete: b => { db[b.table] = db[b.table].filter(x => !b.ids.includes(x.id)); }, order: b => { db.properties.sort((a, z) => b.ids.indexOf(a.id) - b.ids.indexOf(z.id)); },
  visit_save: b => { const v = db.visits.find(x => x.id === b.id); if (b.notes) v.notes = b.notes; if (b.status) { v.status = b.status; v.note_to_guest = b.note_to_guest || ''; if (b.status === 'new_time') { v.date = b.date; v.slot = b.slot; } if (b.tell_guest) mail(v.email, 'Visit update'); } return v; },
  setting: b => { const v = b.value; if (b.key === 'smtp') { v.has_pass = v.has_pass || !!v.pass; delete v.pass; } return db.settings[b.key] = v; },
  smtp_test: () => bad('Preview cannot send email. This works on the live hosting.'),
  user_save: b => { const { password, ...u } = b; if (u.id) return Object.assign(db.users.find(x => x.id === u.id), u); u.id = ++nid; db.users.push(u); return u; }, user_delete: b => { db.users = db.users.filter(x => x.id !== b.id); },
  clear_sample: () => { for (const t of Object.keys(base)) db[t] = db[t].filter(x => !x.sample); }, backup: () => ({ settings: db.settings, properties: db.properties, enquiries: db.enquiries, visits: db.visits, posts: db.posts }), media: () => db.media,
  upload: (b, f) => { const m = { id: ++nid, src: URL.createObjectURL(f), name: f.name, type: f.type.startsWith('image') ? 'image' : /glb$/.test(f.name) ? 'glb' : f.type.split('/')[1], created: D(0) }; db.media.unshift(m); return m; },
};
env.call = async (n, b, f) => { await new Promise(r => setTimeout(r, 120)); const r = c((n === 'upload' ? H.upload(b, f) : H[n](b && c(b))) ?? { ok: true }); if (!['days', 'me', 'boot', 'media', 'visit', 'seen'].includes(n)) bump(); return r; };
function App() {
  const [n, f] = useReducer(x => x + 1, 0), { path } = useRoute(), adm = path.startsWith('/admin'); bump = f;
  const data = React.useMemo(() => c(siteData()), [n]);
  return <>{adm ? <Admin /> : <Site data={data} />}{!adm && <A className="pv" to="/admin">Admin panel</A>}</>;
}
window.__go = go;
createRoot(document.getElementById('root')).render(<App />);
