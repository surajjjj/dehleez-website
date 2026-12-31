import React, { useEffect, useMemo, useRef, useState } from 'react';
import { PiHeart, PiHeartFill, PiWhatsappLogo, PiPhone, PiList, PiX, PiCaretLeft, PiCaretRight, PiMapPin, PiCheckCircleFill, PiClock, PiMinusCircle, PiQuestion, PiImages, PiShareNetwork, PiFilePdf, PiInstagramLogo, PiFacebookLogo, PiYoutubeLogo, PiEnvelopeSimple, PiCube } from 'react-icons/pi';
import { Viewer } from './view3d.jsx';
import { readPlan, A, Img, Text, api, applyLook, area, at, cls, day, env, go, longDay, mapLink, money, tel, url, useDialog, useRoute, useSaved, useTitle, wa } from './shared.jsx';

const S = React.createContext(null);
const use = () => React.useContext(S);
const kindOf = (d, id) => d.options.kinds.find(k => k.id === id) || { one: '', many: '' };
const STATUS = { reserved: 'Reserved', sold: 'Sold' };

export function Site({ data }) {
  const [d, setD] = useState(data);
  const [saved, setSaved] = useSaved('shortlist', []);
  const { path, query, full } = useRoute();
  const first = useRef(true);
  useEffect(() => { setD(data); }, [data]);
  useEffect(() => { applyLook(d.look); }, [d]);
  useEffect(() => { if (first.current) { first.current = false; return; } scrollTo(0, 0); document.getElementById('main')?.focus({ preventScroll: true }); }, [path]);
  const seg = path.split('/').slice(1);
  const refreshDays = () => api('days').then(days => setD(x => ({ ...x, days }))).catch(() => {});
  const toggle = id => setSaved(saved.includes(id) ? saved.filter(x => x !== id) : [...saved, id]);
  let page, over = false;
  const prop = seg[0] === 'property' && d.properties.find(p => p.slug === seg[1]);
  const post = seg[0] === 'journal' && seg[1] && d.posts.find(p => p.slug === seg[1]);
  const extra = seg.length === 1 && d.pages.find(p => p.slug === seg[0]);
  if (path === '/') { page = <Home />; over = true; }
  else if (path === '/properties') page = <Listings query={query} />;
  else if (prop) page = <Property key={prop.id} p={prop} query={query} />;
  else if (path === '/shortlist') page = <Shortlist />;
  else if (path === '/about') page = <About />;
  else if (path === '/journal') page = <Journal />;
  else if (post) page = <Post p={post} />;
  else if (path === '/contact') page = <Contact query={query} />;
  else if (seg[0] === 'visit' && seg[1]) page = <Visit token={seg[1]} />;
  else if (extra) page = <Plain title={extra.title} body={extra.body} />;
  else page = <NotFound />;
  return <S.Provider value={{ ...d, saved, toggle, refreshDays }}>
    <div className="site">
      <a className="skip" href="#main" onClick={e => { e.preventDefault(); document.getElementById('main').focus(); }}>Skip to content</a>
      <Header over={over} path={path} />
      <main id="main" tabIndex={-1}>{page}</main>
      <Footer />
      {!prop && path !== '/contact' && <a className="wafab" href={wa(d.contact.whatsapp, `Hello, I am looking for a place outside the city.`)} target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><PiWhatsappLogo /></a>}
    </div>
  </S.Provider>;
}

function Brand({ light }) {
  const { brand, look } = use(), logo = light ? look.logo_light || look.logo : look.logo;
  return <A to="/" className="brand" aria-label={brand.name + ', home'}>{logo ? <img src={at(logo, 480)} alt="" /> : brand.name}</A>;
}
const NAV = [['/properties', 'Properties'], ['/about', 'About'], ['/journal', 'Journal'], ['/contact', 'Contact']];
function Header({ over, path }) {
  const { saved, contact } = use(), [solid, setSolid] = useState(false), [open, setOpen] = useState(false);
  useEffect(() => { const f = () => setSolid(scrollY > innerHeight * .75); f(); addEventListener('scroll', f, { passive: true }); return () => removeEventListener('scroll', f); }, []);
  const clear = over && !solid;
  return <><header className={cls('top', clear && 'clear', over && 'over')}>
    <div className="wrap">
      <Brand light={clear} />
      <nav aria-label="Main">{NAV.map(([t, n]) => <A key={t} to={t} aria-current={path.startsWith(t) || (t === '/properties' && path.startsWith('/property')) ? 'page' : undefined}>{n}</A>)}</nav>
      <A to="/shortlist" className="short" aria-label={`Shortlist, ${saved.length} saved`}>{saved.length ? <PiHeartFill /> : <PiHeart />}<span>Shortlist{saved.length ? ` (${saved.length})` : ''}</span></A>
      <a className="call" href={tel(contact.phone)}>{contact.phone}</a>
      <button className="burger" onClick={() => setOpen(true)} aria-label="Open menu"><PiList /></button>
    </div></header>
    {open && <Menu close={() => setOpen(false)} />}</>;
}
function Menu({ close }) {
  const { contact } = use(), ref = useRef(); useDialog(ref, close);
  return <div className="menu" role="dialog" aria-modal="true" aria-label="Menu" ref={ref} tabIndex={-1}>
    <div className="wrap"><Brand light /><button onClick={close} aria-label="Close menu"><PiX /></button></div>
    <nav>{[['/', 'Home'], ...NAV, ['/shortlist', 'Shortlist']].map(([t, n]) => <A key={t} to={t} onClick={close}>{n}</A>)}</nav>
    <p><a href={tel(contact.phone)}>{contact.phone}</a><br />{contact.hours}</p></div>;
}
function Footer() {
  const { brand, contact, pages, options } = use();
  return <footer className="foot"><div className="wrap">
    <div className="fsell"><Sell /></div>
    <div className="fcols">
      <div><Brand light /><p>{brand.tagline}</p></div>
      <div><h2>Properties</h2>{options.kinds.map(k => <A key={k.id} to={'/properties?kind=' + k.id}>{k.many}</A>)}<A to="/shortlist">Shortlist</A></div>
      <div><h2>Company</h2><A to="/about">About</A><A to="/journal">Journal</A><A to="/contact?about=sell">Sell your land</A></div>
      <div><h2>Talk to us</h2><a href={tel(contact.phone)}>{contact.phone}</a><a href={'mailto:' + contact.email}>{contact.email}</a><p>{contact.address}</p><p>{contact.hours}</p>
        <div className="soc">{[['instagram', PiInstagramLogo], ['facebook', PiFacebookLogo], ['youtube', PiYoutubeLogo]].map(([k, I]) => contact[k] && <a key={k} href={contact[k]} target="_blank" rel="noopener" aria-label={k}><I /></a>)}</div></div>
    </div>
    <div className="fend"><span>© {new Date().getFullYear()} {brand.name}</span>{pages.map(p => <A key={p.slug} to={'/' + p.slug}>{p.title}</A>)}</div>
  </div></footer>;
}
function Sell() { const { home } = use(); return <><h2>{home.sell_title}</h2><p>{home.sell_text}</p><A className="btn" to="/contact?about=sell">Tell us about it</A></>; }

/* ---------- home ---------- */
function Hero() {
  const { home } = use(), sl = home.slides, n = sl.length;
  const [v, setV] = useState(Math.min(home.start || 0, n - 1)), [all, setAll] = useState(false), near = Math.round(v), raf = useRef();
  useEffect(() => { const t = setTimeout(() => setAll(true), 900); return () => clearTimeout(t); }, []);
  const glide = to => { cancelAnimationFrame(raf.current); if (matchMedia('(prefers-reduced-motion: reduce)').matches) return setV(to); const from = v, t0 = performance.now(); const f = t => { const k = Math.min(1, (t - t0) / 900), e = k * k * (3 - 2 * k); setV(from + (to - from) * e); if (k < 1) raf.current = requestAnimationFrame(f); }; raf.current = requestAnimationFrame(f); };
  const start = Math.min(home.start || 0, n - 1);
  return <section className="hero" aria-label="A day at the river">
    {home.hero_video ? <video src={url(home.hero_video)} autoPlay muted loop playsInline poster={at(sl[start].image, 2000)} /> :
      sl.map((s, i) => (all || i === start) && <Img key={i} src={s.image} eager alt={i === near ? 'A cottage beside a river in a mountain valley at ' + s.time : ''} style={{ opacity: i === 0 ? 1 : Math.max(0, Math.min(1, v - i + 1)), zIndex: i }} />)}
    <div className="shade" />
    <div className="wrap"><h1 key={near}>{sl[near].line}</h1><p>{home.intro}</p>
      {!home.hero_video && n > 1 && <div className="dial">
        <input type="range" min="0" max={n - 1} step="0.01" value={v} onChange={e => { cancelAnimationFrame(raf.current); setV(+e.target.value); }} onKeyDown={e => { const t = { ArrowRight: 1, ArrowUp: 1, ArrowLeft: -1, ArrowDown: -1 }[e.key]; if (t) { e.preventDefault(); glide(Math.max(0, Math.min(n - 1, near + t))); } }} aria-label="Time of day" aria-valuetext={sl[near].time} />
        <div className="stops">{sl.map((s, i) => <button key={i} onClick={() => glide(i)} aria-pressed={i === near}>{s.time}</button>)}</div></div>}
    </div></section>;
}
function Finder() {
  const { properties, options } = use(), [k, setK] = useState(''), [b, setB] = useState(''), [t, setT] = useState('');
  const n = filter(properties, { kind: k, budget: b, tag: t, open: 1 }).length;
  return <section className="finder"><div className="wrap"><p>
    I am looking for <Pick label="Type" v={k} set={setK} o={[['', 'any place'], ...options.kinds.map(x => [x.id, x.id === 'land' ? 'land' : 'a ' + x.one.toLowerCase()])]} />{' '}
    <Pick label="Budget" v={b} set={setB} o={[['', 'at any price'], ...options.budgets.map(x => [String(x), 'under ' + money(x)])]} />{' '}
    near <Pick label="Surroundings" v={t} set={setT} o={[['', 'anything green'], ...options.tags.map(x => [x.id, x.name.toLowerCase()])]} />
  </p><A className="btn" to={'/properties?' + new URLSearchParams(Object.entries({ kind: k, budget: b, tag: t }).filter(x => x[1]))}>{n ? `Show ${n} ${n === 1 ? 'place' : 'places'}` : 'See all places'}</A></div></section>;
}
const Pick = ({ v, set, o, label }) => <span className="pick"><span aria-hidden="true">{(o.find(x => x[0] === v) || o[0])[1]}</span><select aria-label={label} value={v} onChange={e => set(e.target.value)}>{o.map(([a, n]) => <option key={a} value={a}>{n}</option>)}</select></span>;

function Home() {
  const d = use(), { home, brand, seo } = d; useTitle(seo.title || brand.name);
  const feat = d.properties.filter(p => p.featured && p.status !== 'sold').slice(0, 5);
  const [tag, setTag] = useState(0), tags = d.options.tags;
  const next = d.days?.[0];
  return <><Hero /><Finder />
    <section className="wrap feat"><div className="sechead"><h2>{home.featured_title}</h2><p>{home.featured_text}</p></div>
      <div className="mosaic">{feat.map((p, i) => <Card key={p.id} p={p} big={i === 0} />)}</div>
      <A className="more" to="/properties">See all {d.properties.length} properties</A></section>
    {home.land_before && home.land_after && <Compare />}
    <Land3D />
    <section className="wrap outside"><div><h2>{home.tags_title}</h2><ul>{tags.map((t, i) => <li key={t.id}><A to={'/properties?tag=' + t.id} className={i === tag ? 'on' : ''} onMouseEnter={() => setTag(i)} onFocus={() => setTag(i)}>{t.name}<small>{d.properties.filter(p => p.tags.includes(t.id)).length} places</small></A></li>)}</ul></div>
      <div className="pic">{tags.map((t, i) => <Img key={t.id} src={t.image} sizes="(max-width:800px) 100vw, 50vw" style={{ opacity: i === tag ? 1 : 0 }} />)}</div></section>
    <section className="how"><div className="wrap"><div className="sechead"><h2>{home.visit_title}</h2>{next && <p>Next open visit: {longDay(next.date)}, {next.slots[0]}.</p>}</div>
      <ol>{home.steps.map((s, i) => <li key={i}><h3>{s.title}</h3><p>{s.text}</p></li>)}</ol><A className="btn" to="/properties">Choose a place to visit</A></div></section>
    {d.testimonials.length > 0 && <section className="wrap words"><h2>From people who bought</h2><div>{d.testimonials.map((t, i) => <figure key={i}><blockquote>{t.text}</blockquote><figcaption>{t.name}{t.detail && <span>{t.detail}</span>}</figcaption></figure>)}</div></section>}
    {d.posts.length > 0 && <section className="wrap jr"><div className="sechead"><h2>Before you buy</h2></div><Posts list={d.posts.slice(0, 3)} /></section>}
    <section className="wrap faq"><h2>Common questions</h2><div>{d.faqs.map((f, i) => <details key={i}><summary>{f.q}</summary><p>{f.a}</p></details>)}</div></section></>;
}
function Compare() {
  const { home } = use(), [x, setX] = useState(34), box = useRef(), drag = useRef(false);
  const move = e => { const r = box.current.getBoundingClientRect(); setX(Math.max(0, Math.min(100, (e.clientX - r.left) / r.width * 100))); };
  return <section className="cmp"><div className="wrap sechead"><h2>{home.land_title}</h2><p>{home.land_text}</p></div>
    <div className="cmpbox" ref={box} onPointerDown={e => { drag.current = true; e.currentTarget.setPointerCapture(e.pointerId); move(e); }} onPointerMove={e => drag.current && move(e)} onPointerUp={() => drag.current = false} onPointerCancel={() => drag.current = false}>
      <Img src={home.land_after} alt="The same meadow with two cottages" />
      <div className="cut" style={{ clipPath: `inset(0 ${100 - x}% 0 0)` }}><Img src={home.land_before} alt="An empty riverside meadow" /></div>
      <span className="lab l" style={{ opacity: x > 14 ? 1 : 0 }}>Today</span><span className="lab r" style={{ opacity: x < 86 ? 1 : 0 }}>With two cottages</span>
      <div className="bar" style={{ left: x + '%' }}><button role="slider" aria-label="Compare empty land with cottages" aria-valuemin={0} aria-valuemax={100} aria-valuenow={Math.round(x)} onKeyDown={e => { const s = { ArrowLeft: -5, ArrowRight: 5 }[e.key]; if (s) { e.preventDefault(); setX(v => Math.max(0, Math.min(100, v + s))); } }}><PiCaretLeft /><PiCaretRight /></button></div>
    </div></section>;
}

/* ---------- cards and lists ---------- */
function Save({ id, title }) { const { saved, toggle } = use(), on = saved.includes(id); return <button className={cls('save', on && 'on')} aria-pressed={on} aria-label={(on ? 'Remove from shortlist: ' : 'Add to shortlist: ') + title} onClick={() => toggle(id)}>{on ? <PiHeartFill /> : <PiHeart />}</button>; }
const facts = p => [area(p), p.beds > 0 && `${p.beds} ${p.beds === 1 ? 'bedroom' : 'bedrooms'}`, p.built_area > 0 && `${p.built_area.toLocaleString('en-IN')} sq ft`].filter(Boolean);
function Card({ p, big }) {
  const d = use();
  return <article className={cls('card', big && 'big', p.status === 'sold' && 'sold')}>
    <A to={'/property/' + p.slug} className="ph" tabIndex={-1} aria-hidden="true"><Img src={p.photos[0]?.src} sizes={big ? '(max-width:800px) 100vw, 58vw' : '(max-width:800px) 100vw, 40vw'} />{STATUS[p.status] && <span className="badge">{STATUS[p.status]}</span>}{!!p.scene?.on && <span className="d3"><PiCube />3D</span>}</A>
    <Save id={p.id} title={p.title} />
    <div className="tx"><h3><A to={'/property/' + p.slug}>{p.title}</A></h3><p className="pl">{kindOf(d, p.kind).one}, {p.place}</p><p className="fx">{facts(p).map(f => <span key={f}>{f}</span>)}</p><p className="pr">{money(p.price)}{p.price_note && <small>{p.price_note}</small>}</p></div></article>;
}
export function filter(list, f) {
  const s = (f.q || '').toLowerCase().trim();
  let r = list.filter(p => (!f.kind || p.kind === f.kind) && (!f.budget || (p.price > 0 && p.price <= +f.budget)) && (!f.tag || p.tags.includes(f.tag)) && (!f.open || p.status !== 'sold') && (!s || (p.title + ' ' + p.place + ' ' + p.state + ' ' + p.summary).toLowerCase().includes(s)));
  if (f.sort === 'low') r = [...r].sort((a, b) => (a.price || 1e15) - (b.price || 1e15)); if (f.sort === 'high') r = [...r].sort((a, b) => b.price - a.price); if (f.sort === 'new') r = [...r].sort((a, b) => b.id - a.id);
  return r;
}
function Listings({ query }) {
  const d = use(); useTitle('Properties, ' + d.brand.name);
  const f = Object.fromEntries(['q', 'kind', 'budget', 'tag', 'open', 'sort'].map(k => [k, query.get(k) || '']));
  const set = (k, v) => { const n = Object.fromEntries(Object.entries({ ...f, [k]: v }).filter(x => x[1])); go('/properties' + (Object.keys(n).length ? '?' + new URLSearchParams(n) : ''), true); };
  const list = filter(d.properties, f), any = f.q || f.kind || f.budget || f.tag || f.open;
  return <div className="wrap list"><h1>{f.kind ? kindOf(d, f.kind).many : 'All properties'}</h1>
    <div className="filters" role="search">
      <div className="kinds">{[{ id: '', many: 'All' }, ...d.options.kinds].map(k => <button key={k.id} aria-pressed={f.kind === k.id} onClick={() => set('kind', k.id)}>{k.many}</button>)}</div>
      <label>Search<input type="search" placeholder="Place or name" value={f.q} onChange={e => set('q', e.target.value)} /></label>
      <label>Budget<select value={f.budget} onChange={e => set('budget', e.target.value)}><option value="">Any price</option>{d.options.budgets.map(b => <option key={b} value={b}>Under {money(b)}</option>)}</select></label>
      <label>Surroundings<select value={f.tag} onChange={e => set('tag', e.target.value)}><option value="">Any</option>{d.options.tags.map(t => <option key={t.id} value={t.id}>{t.name}</option>)}</select></label>
      <label>Sort by<select value={f.sort} onChange={e => set('sort', e.target.value)}><option value="">Our picks</option><option value="low">Price, low to high</option><option value="high">Price, high to low</option><option value="new">Newest</option></select></label>
      <label className="tick"><input type="checkbox" checked={!!f.open} onChange={e => set('open', e.target.checked ? '1' : '')} />Hide sold</label></div>
    <p className="count" aria-live="polite">{list.length} {list.length === 1 ? 'place' : 'places'}{any && <button onClick={() => go('/properties', true)}>Clear filters</button>}</p>
    {list.length ? <div className="grid">{list.map(p => <Card key={p.id} p={p} />)}</div> : <div className="none"><h2>Nothing matches yet</h2><p>Tell us what you want and we will look for it.</p><A className="btn" to="/contact">Send us your wish list</A></div>}</div>;
}

/* ---------- property ---------- */
const PAPER = { yes: [PiCheckCircleFill, 'Available'], progress: [PiClock, 'In progress'], no: [PiMinusCircle, 'Not available'], ask: [PiQuestion, 'Ask us'] };
function Land3D() {
  const d = use(), { home } = d, l = d.properties.filter(p => p.scene?.on && p.status !== 'sold'), p = l.find(x => x.id === home.plot_id) || l.find(x => x.kind === 'land') || l[0], [open, setOpen] = useState(false);
  if (!p) return null;
  return <section className="d3sec"><Img src={p.scene.poster || p.photos[0]?.src} alt={'3D view of ' + p.title} sizes="(max-width:760px) 180vw, 100vw" /><div className="wrap"><h2>{home.plot_title || 'Build on it before you buy it'}</h2><p>{home.plot_text || 'Turn the land around, walk on it, place a cottage, then go inside and furnish it.'}</p><div className="row"><button className="btn" onClick={() => setOpen(true)}><PiCube />Open the plot in 3D</button><A to={'/property/' + p.slug}>{p.title}</A></div></div>{open && <Viewer p={p} rate={d.options.build_rate} close={() => setOpen(false)} />}</section>;
}
function Property({ p, query }) {
  const d = use(), shared = useMemo(() => readPlan(query?.get('plan')), []), sc = p.scene?.on ? p.scene : null, [v3, setV3] = useState(sc && shared.length ? 'plot' : ''), [box, setBox] = useState(-1), [copied, setCopied] = useState(false), ph = p.photos, k = kindOf(d, p.kind); useTitle(`${p.title}, ${p.place}`);
  useEffect(() => { api('seen', { id: p.id }).catch(() => {}); }, [p.id]);
  const share = async () => { const u = location.href; if (navigator.share) { try { await navigator.share({ title: p.title, url: u }); } catch {} } else { try { await navigator.clipboard.writeText(u); setCopied(true); setTimeout(() => setCopied(false), 2000); } catch {} } };
  const like = d.properties.filter(x => x.id !== p.id && x.status !== 'sold').sort((a, b) => score(b) - score(a)).slice(0, 3);
  function score(x) { return (x.kind === p.kind ? 2 : 0) + x.tags.filter(t => p.tags.includes(t)).length + (Math.abs(x.price - p.price) < p.price * .4 ? 1 : 0); }
  const msg = `Hello, I am interested in "${p.title}" (${p.place}).`, sold = p.status === 'sold';
  const yt = (p.video || '').match(/(?:youtu\.be\/|v=|shorts\/|embed\/)([\w-]{11})/);
  return <div className="prop">
    <div className="wrap gal" data-n={Math.min(3, ph.length)}>{ph.slice(0, 3).map((x, i) => <button key={i} onClick={() => setBox(i)} aria-label={`Open photo ${i + 1} of ${ph.length}: ${x.alt || p.title}`}><Img src={x.src} alt={x.alt} eager={i === 0} sizes={i ? '33vw' : '(max-width:800px) 100vw, 66vw'} /></button>)}
      {sc && <button className="go3" onClick={() => setV3('plot')}><PiCube />View in 3D</button>}{ph.length > 1 && <button className="allph" onClick={() => setBox(0)}><PiImages />All {ph.length} photos</button>}</div>
    <div className="wrap cols"><div className="body">
      <div className="ttl"><div><h1>{p.title}</h1><p className="pl"><PiMapPin />{p.place}, {p.state}</p></div><div className="acts"><Save id={p.id} title={p.title} /><button onClick={share} aria-label="Share this property"><PiShareNetwork /></button><span role="status">{copied ? 'Link copied' : ''}</span></div></div>
      <p className="price">{money(p.price)}{p.price_note && <small>{p.price_note}</small>}{STATUS[p.status] && <span className="badge">{STATUS[p.status]}</span>}</p>
      <dl className="facts">{[['Type', k.one], ['Land', area(p)], ['Built area', p.built_area ? p.built_area.toLocaleString('en-IN') + ' sq ft' : ''], ['Bedrooms', p.beds || ''], ['Bathrooms', p.baths || '']].filter(x => x[1]).map(([a, b]) => <div key={a}><dt>{a}</dt><dd>{b}</dd></div>)}</dl>
      <div className="story"><p className="lead">{p.summary}</p><Text>{p.story}</Text></div>
      {sc && <section><h2>The land in 3D</h2><p>Turn it around, walk on it, place your own cottage, go inside and furnish it.</p><button className="d3box" onClick={() => setV3('plot')}><Img src={sc.poster || ph[0]?.src} alt="" sizes="(max-width:1020px) 100vw, 60vw" /><span className="btn"><PiCube />Open in 3D</span></button>{(sc.model || sc.panos?.length > 0) && <div className="d3more">{sc.model && <button className="btn ghost" onClick={() => setV3('model')}>See the drone scan</button>}{(sc.panos || []).map((x, i) => <button key={i} className="btn ghost" onClick={() => setV3('pano' + i)}>{x.title || '360 photo'}</button>)}</div>}</section>}
      {p.distances.length > 0 && <section><h2>Getting there</h2><ul className="dist">{p.distances.map((x, i) => <li key={i}><span>{x.to}</span><b>{x.time}</b></li>)}</ul></section>}
      {p.utilities.length > 0 && <section><h2>Road, water and power</h2><dl className="util">{p.utilities.map((x, i) => <div key={i}><dt>{x.label}</dt><dd>{x.detail}</dd></div>)}</dl></section>}
      {(p.papers.length > 0 || p.who_can_buy) && <section><h2>State of the papers</h2><ul className="papers">{p.papers.map((x, i) => { const [I, t] = PAPER[x.status] || PAPER.ask; return <li key={i} className={x.status}><I /><span>{x.label}{x.note && <small>{x.note}</small>}</span><b>{t}</b></li>; })}</ul>{p.who_can_buy && <div className="who"><h3>Who can buy this</h3><p>{p.who_can_buy}</p></div>}</section>}
      {p.video && <section><h2>Video</h2>{yt ? <iframe title={'Video of ' + p.title} src={`https://www.youtube-nocookie.com/embed/${yt[1]}`} loading="lazy" allowFullScreen /> : <video src={url(p.video)} controls preload="metadata" />}</section>}
      {p.lat !== 0 && <section><h2>Where it is</h2><p>{p.exact_location ? 'The marker shows the property.' : 'The map shows the area. We share the exact point when your visit is confirmed.'}</p>
        {!env.demo && <iframe className="map" title={'Map of ' + p.place} src={`https://www.google.com/maps?q=${p.lat},${p.lng}&z=${p.exact_location ? 15 : 12}&output=embed`} loading="lazy" referrerPolicy="no-referrer-when-downgrade" />}
        <a className="btn ghost" href={mapLink(p)} target="_blank" rel="noopener"><PiMapPin />Open in Google Maps</a></section>}
      {p.brochure && <a className="btn ghost" href={url(p.brochure)} target="_blank" rel="noopener"><PiFilePdf />Download brochure</a>}
    </div>
    <aside id="plan">{sold ? <div className="plan"><h2>This one is sold</h2><p>Tell us what you liked about it and we will look for something close.</p><A className="btn" to="/contact">Write to us</A></div> : <Plan p={p} msg={msg} />}</aside></div>
    {like.length > 0 && <section className="wrap like"><h2>You may also like</h2><div className="grid">{like.map(x => <Card key={x.id} p={x} />)}</div></section>}
    {!sold && <div className="mbar"><b>{money(p.price)}</b><a href={wa(d.contact.whatsapp, msg)} target="_blank" rel="noopener" aria-label="WhatsApp"><PiWhatsappLogo /></a><button className="btn" onClick={() => document.getElementById('plan').scrollIntoView({ behavior: 'smooth' })}>Plan a visit</button></div>}
    {v3 && <Viewer p={p} plan={shared} start={v3} rate={d.options.build_rate} close={() => setV3('')} />}
    {box >= 0 && <Lightbox ph={ph} i={box} set={setBox} />}</div>;
}
function Lightbox({ ph, i, set }) {
  const ref = useRef(), x0 = useRef(0); useDialog(ref, () => set(-1)); const mv = s => set((i + s + ph.length) % ph.length);
  return <div className="light" role="dialog" aria-modal="true" aria-label="Photos" ref={ref} tabIndex={-1} onKeyDown={e => { if (e.key === 'ArrowRight') mv(1); if (e.key === 'ArrowLeft') mv(-1); }} onTouchStart={e => x0.current = e.touches[0].clientX} onTouchEnd={e => { const dx = e.changedTouches[0].clientX - x0.current; if (Math.abs(dx) > 50) mv(dx < 0 ? 1 : -1); }}>
    <img src={at(ph[i].src, 2000)} alt={ph[i].alt} /><p>{i + 1} of {ph.length}{(ph[i].caption || ph[i].alt) && ': ' + (ph[i].caption || ph[i].alt)}</p>
    <button className="x" onClick={() => set(-1)} aria-label="Close photos"><PiX /></button>{ph.length > 1 && <><button className="p" onClick={() => mv(-1)} aria-label="Previous photo"><PiCaretLeft /></button><button className="n" onClick={() => mv(1)} aria-label="Next photo"><PiCaretRight /></button></>}</div>;
}
function useForm(init) {
  const [f, setF] = useState(init), [st, setSt] = useState(''), [err, setErr] = useState('');
  const bind = k => ({ name: k, value: f[k], onChange: e => setF({ ...f, [k]: e.target.value }) });
  const send = async (name, body, ok) => { setSt('busy'); setErr(''); try { const r = await api(name, body); setSt('done'); ok && ok(r); } catch (e) { setErr(e.message); setSt(''); return e; } };
  return { f, setF, bind, send, st, err };
}
const Trap = ({ bind }) => <input className="trap" tabIndex={-1} autoComplete="off" aria-hidden="true" {...bind('website')} />;
function Plan({ p, msg }) {
  const d = use(), days = d.days || [], [date, setDate] = useState(days[0]?.date || ''), cur = days.find(x => x.date === date), [slot, setSlot] = useState(''), [ask, setAsk] = useState(false);
  const { f, bind, send, st, err } = useForm({ name: '', phone: '', email: '', people: '2', message: '', website: '' });
  const [tok, setTok] = useState('');
  if (st === 'done') return <div className="plan ok" role="status"><PiCheckCircleFill /><h2>{ask ? 'Message sent' : 'Visit requested'}</h2><p>{ask ? 'We will call you soon.' : `You asked for ${longDay(date)}, ${slot}. Please wait for our confirmation before you travel.`}</p>{tok && <A className="btn" to={'/visit/' + tok}>See your visit</A>}</div>;
  const submit = async e => { e.preventDefault(); if (ask) return send('enquire', { ...f, type: 'property', property_id: p.id, source: 'Property page' }); const x = await send('book', { ...f, property_id: p.id, date, slot }, r => setTok(r.token)); if (x) { if (x.code === 409) setSlot(''); d.refreshDays(); } };
  return <form className="plan" onSubmit={submit}>
    <div className="tabs"><button type="button" aria-pressed={!ask} onClick={() => setAsk(false)}>Plan a visit</button><button type="button" aria-pressed={ask} onClick={() => setAsk(true)}>Ask a question</button></div>
    {!ask && (days.length ? <><fieldset className="days"><legend>Day</legend><div>{days.slice(0, 21).map(x => <label key={x.date}><input type="radio" name="date" checked={date === x.date} onChange={() => { setDate(x.date); setSlot(''); }} /><span><small>{day(x.date, { weekday: 'short' })}</small><b>{day(x.date, { day: 'numeric' })}</b><small>{day(x.date, { month: 'short' })}</small></span></label>)}</div></fieldset>
      <fieldset className="slots"><legend>Time</legend><div>{(cur?.slots || []).map(s => <label key={s}><input type="radio" name="slot" required checked={slot === s} onChange={() => setSlot(s)} /><span>{s}</span></label>)}</div></fieldset></> : <p>No open days right now. Ask us and we will arrange one.</p>)}
    <label>Your name<input required autoComplete="name" maxLength={80} {...bind('name')} /></label>
    <label>Phone<input required type="tel" autoComplete="tel" inputMode="tel" maxLength={25} {...bind('phone')} /></label>
    <label>Email{!ask && <small> for your confirmation</small>}<input type="email" autoComplete="email" maxLength={120} {...bind('email')} /></label>
    {!ask && <label>People coming<select {...bind('people')}>{[1, 2, 3, 4, 5, 6, 7, 8].map(n => <option key={n}>{n}</option>)}</select></label>}
    <label>{ask ? 'Your question' : 'Anything we should know?'}<textarea rows={ask ? 4 : 2} required={ask} maxLength={2000} {...bind('message')} /></label><Trap bind={bind} />
    {err && <p className="err" role="alert">{err}</p>}
    <button className="btn" disabled={st === 'busy' || (!ask && !days.length)}>{st === 'busy' ? 'Sending' : ask ? 'Send question' : 'Request this visit'}</button>
    <div className="alt"><a href={wa(d.contact.whatsapp, msg)} target="_blank" rel="noopener"><PiWhatsappLogo />WhatsApp</a><a href={tel(d.contact.phone)}><PiPhone />Call</a></div></form>;
}

/* ---------- other pages ---------- */
function Shortlist() {
  const d = use(); useTitle('Your shortlist'); const list = d.saved.map(id => d.properties.find(p => p.id === id)).filter(Boolean);
  if (!list.length) return <div className="wrap none tall"><h1>Your shortlist is empty</h1><p>Tap the heart on any property to keep it here and compare.</p><A className="btn" to="/properties">See properties</A></div>;
  const rows = [['Price', p => money(p.price)], ['Type', p => kindOf(d, p.kind).one], ['Land', area], ['Built area', p => p.built_area ? p.built_area.toLocaleString('en-IN') + ' sq ft' : 'Open land'], ['Bedrooms', p => p.beds || 'None'], ['Place', p => p.place], ['Outside', p => p.tags.map(t => d.options.tags.find(x => x.id === t)?.name).filter(Boolean).join(', ')], ['First distance', p => p.distances[0] ? `${p.distances[0].to}: ${p.distances[0].time}` : ''], ['Road', p => p.utilities.find(u => /road/i.test(u.label))?.detail || ''], ['Water', p => p.utilities.find(u => /water/i.test(u.label))?.detail || ''], ['Papers available', p => `${p.papers.filter(x => x.status === 'yes').length} of ${p.papers.length}`], ['Status', p => STATUS[p.status] || 'Available']];
  return <div className="wrap sl"><h1>Your shortlist</h1><div className="scroll" tabIndex={0} role="region" aria-label="Comparison"><table><thead><tr><td />{list.map(p => <th key={p.id} scope="col"><A to={'/property/' + p.slug}><Img src={p.photos[0]?.src} sizes="280px" />{p.title}</A><button onClick={() => d.toggle(p.id)}>Remove</button></th>)}</tr></thead><tbody>{rows.map(([n, f]) => <tr key={n}><th scope="row">{n}</th>{list.map(p => <td key={p.id}>{f(p)}</td>)}</tr>)}</tbody></table></div>
    <a className="btn" href={wa(d.contact.whatsapp, 'Hello, I would like to visit: ' + list.map(p => p.title).join('; '))} target="_blank" rel="noopener"><PiWhatsappLogo />Send this list on WhatsApp</a></div>;
}
function About() { const { about, brand } = use(); useTitle('About, ' + brand.name); return <div className="ab"><div className="wrap"><h1>{about.title}</h1><p className="lead">{about.intro}</p></div><Img src={about.image} eager className="wide" /><div className="wrap prose"><Text>{about.body}</Text><A className="btn" to="/contact">Talk to us</A></div></div>; }
const Posts = ({ list }) => <div className="posts">{list.map(p => <article key={p.id}><A to={'/journal/' + p.slug} tabIndex={-1} aria-hidden="true"><Img src={p.cover} sizes="(max-width:800px) 100vw, 33vw" /></A><h3><A to={'/journal/' + p.slug}>{p.title}</A></h3><p>{p.excerpt}</p></article>)}</div>;
function Journal() { const { posts, brand } = use(); useTitle('Journal, ' + brand.name); return <div className="wrap list"><h1>Journal</h1>{posts.length ? <Posts list={posts} /> : <p>The first article is on its way.</p>}</div>; }
function Post({ p }) { useTitle(p.title); return <article className="post"><div className="wrap prose"><h1>{p.title}</h1><p className="when">{day(p.date, { day: 'numeric', month: 'long', year: 'numeric' })}</p></div>{p.cover && <Img src={p.cover} eager className="wide" />}<div className="wrap prose"><Text>{p.body}</Text><A className="btn" to="/properties">See properties</A></div></article>; }
function Plain({ title, body }) { useTitle(title); return <div className="wrap prose pg"><h1>{title}</h1><Text>{body}</Text></div>; }
function NotFound() { useTitle('Page not found'); return <div className="wrap none tall"><h1>This page is not here</h1><p>The property may have been sold or the link may be old.</p><A className="btn" to="/properties">See all properties</A></div>; }
function Contact({ query }) {
  const d = use(), c = d.contact, sell = query.get('about') === 'sell'; useTitle('Contact, ' + d.brand.name);
  const { f, bind, send, st, err, setF } = useForm({ type: sell ? 'sell' : 'general', name: '', phone: '', email: '', city: '', budget: '', message: '', website: '' });
  useEffect(() => { setF(x => ({ ...x, type: sell ? 'sell' : 'general' })); }, [sell]); const selling = f.type === 'sell';
  return <div className="wrap contact"><div><h1>{selling ? d.home.sell_title : 'Tell us what you want to wake up to'}</h1><p className="lead">{selling ? d.home.sell_text : 'A river, an orchard, a place for your parents. Write a few lines and we will call you back.'}</p>
    <ul><li><PiPhone /><a href={tel(c.phone)}>{c.phone}</a></li><li><PiWhatsappLogo /><a href={wa(c.whatsapp, 'Hello')} target="_blank" rel="noopener">Chat on WhatsApp</a></li><li><PiEnvelopeSimple /><a href={'mailto:' + c.email}>{c.email}</a></li><li><PiMapPin /><span>{c.address}</span></li><li><PiClock /><span>{c.hours}</span></li></ul></div>
    {st === 'done' ? <div className="plan ok" role="status"><PiCheckCircleFill /><h2>Message sent</h2><p>Thank you, {f.name}. We will call you on {f.phone}.</p></div> :
      <form className="plan" onSubmit={e => { e.preventDefault(); send('enquire', { ...f, source: selling ? 'Sell your land' : 'Contact page' }); }}>
        <div className="tabs"><button type="button" aria-pressed={!selling} onClick={() => setF({ ...f, type: 'general' })}>I want to buy</button><button type="button" aria-pressed={selling} onClick={() => setF({ ...f, type: 'sell' })}>I want to sell</button></div>
        <label>Your name<input required autoComplete="name" maxLength={80} {...bind('name')} /></label><label>Phone<input required type="tel" autoComplete="tel" maxLength={25} {...bind('phone')} /></label><label>Email<input type="email" autoComplete="email" maxLength={120} {...bind('email')} /></label>
        <label>{selling ? 'Where is the land?' : 'Your city'}<input maxLength={80} {...bind('city')} /></label>{!selling && <label>Budget<select {...bind('budget')}><option value="">Not decided</option>{d.options.budgets.map(b => <option key={b}>Under {money(b)}</option>)}<option>Above {money(d.options.budgets.at(-1))}</option></select></label>}
        <label>{selling ? 'Size, road and price you expect' : 'What are you looking for?'}<textarea rows={4} required maxLength={3000} {...bind('message')} /></label><Trap bind={bind} />{err && <p className="err" role="alert">{err}</p>}<button className="btn" disabled={st === 'busy'}>{st === 'busy' ? 'Sending' : 'Send message'}</button></form>}</div>;
}
const VS = { requested: ['We are checking this time', 'Please wait for our confirmation before you travel.'], confirmed: ['Your visit is confirmed', 'We will meet you there.'], new_time: ['We suggested a new time', 'Accept it below, or cancel and pick another day.'], cancelled: ['This visit is cancelled', 'You can pick another day on the property page.'], done: ['Thank you for visiting', 'Call us with any questions.'], no_show: ['We missed you', 'You can pick another day on the property page.'] };
function Visit({ token }) {
  const d = use(), [v, setV] = useState(null), [err, setErr] = useState(''), [busy, setBusy] = useState(false), [sure, setSure] = useState(false); useTitle('Your visit');
  useEffect(() => { api('visit', { token }).then(setV, e => setErr(e.message)); }, [token]);
  const act = async a => { setBusy(true); setErr(''); try { setV(await api('visit_reply', { token, do: a })); setSure(false); d.refreshDays(); } catch (e) { setErr(e.message); } setBusy(false); };
  if (!v) return <div className="wrap none tall"><h1>{err ? 'We could not open this visit' : 'Opening your visit'}</h1><p>{err || 'One moment.'}</p>{err && <a className="btn" href={tel(d.contact.phone)}>Call {d.contact.phone}</a>}</div>;
  const [t, s] = VS[v.status], live = ['requested', 'confirmed', 'new_time'].includes(v.status);
  return <div className="wrap vis"><div><h1>{t}</h1><p className="lead">{s}</p>{v.note && <blockquote>{v.note}</blockquote>}
    <dl className="facts"><div><dt>Day</dt><dd>{longDay(v.date)}</dd></div><div><dt>Time</dt><dd>{v.slot}</dd></div><div><dt>People</dt><dd>{v.people}</dd></div></dl>{err && <p className="err" role="alert">{err}</p>}
    <div className="row">{v.status === 'new_time' && <button className="btn" disabled={busy} onClick={() => act('accept')}>Accept this time</button>}{v.status === 'confirmed' && v.property?.lat !== 0 && <a className="btn" href={mapLink(v.property)} target="_blank" rel="noopener"><PiMapPin />Get directions</a>}
      {live && (sure ? <><button className="btn ghost" disabled={busy} onClick={() => act('cancel')}>Yes, cancel the visit</button><button className="lnk" onClick={() => setSure(false)}>Keep it</button></> : <button className="lnk" onClick={() => setSure(true)}>Cancel this visit</button>)}</div></div>
    {v.property && <A to={'/property/' + v.property.slug} className="vp"><Img src={v.property.photo} sizes="50vw" /><b>{v.property.title}</b><span>{v.property.place}</span></A>}</div>;
}
