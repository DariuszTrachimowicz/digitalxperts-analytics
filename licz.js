(() => {
  'use strict'
  const c = window.axLiczConfig
  if (!c || window.axLiczLoaded || !window.crypto?.randomUUID) return
  window.axLiczLoaded = true
  const prefix = 'axlicz:' + c.key
  const decision = prefix + (c.insights ? ':consent-v2' : ':consent')
  const read = (key, local = false) => {
    try { return JSON.parse((local ? localStorage : sessionStorage).getItem(key)) } catch { return null }
  }
  function store(key, value, local = false) {
    try {
      const storage = local ? localStorage : sessionStorage
      if (value === null) storage.removeItem(key)
      else storage.setItem(key, JSON.stringify(value))
    } catch { /* The choice applies to this page only. */ }
  }
  if (location.hash === '#licz-bez-pomiaru') store(prefix + ':skip', true)
  if (location.hash === '#licz-bez-pomiaru' || read(prefix + ':skip')) {
    store(prefix, null)
    return
  }
  let controller, view, session, seq = 0, first = true, expiry
  const id = () => crypto.randomUUID()
  function allowed() {
    if (navigator.doNotTrack === '1' || navigator.globalPrivacyControl) return false
    if (c.mode === 'complianz') return document.cookie.split(';').some(s => s.trim() === 'cmplz_statistics=allow')
    if (c.mode !== 'digital') return true
    const cfg = window.dxconsent, readCookie = window.dxzg_get_cookie
    if (!cfg || cfg.disable_cookiebanner || cfg.digitalDisabled?.includes('statistics') ||
        typeof readCookie !== 'function' || !cfg.current_policy_id) return false
    return readCookie('policy_id') === String(cfg.current_policy_id) && readCookie('statistics') === 'allow'
  }
  function stop() {
    controller?.abort()
    controller = session = null
    store(prefix, null)
    if (window.jQuery) window.jQuery(document.body).off('added_to_cart.axlicz')
  }
  async function transmit(url,signal,data) {
    const body = JSON.stringify(data)
    for (let attempt = 0; attempt < 2 && !signal.aborted; attempt++) {
      if (!allowed()) return stop()
      const timeout = new AbortController()
      const abort = () => timeout.abort()
      signal.addEventListener('abort', abort, {once:true})
      const timer = setTimeout(abort, 5000)
      try {
        const res = await fetch(url, {method:'POST', headers:{'Content-Type':'application/json'},
          credentials:'omit', referrerPolicy:'no-referrer', redirect:'error', body, keepalive:true, signal:timeout.signal})
        if (res.status < 500) return res
      } catch { /* Retry once with unchanged event IDs. */ }
      finally { clearTimeout(timer); signal.removeEventListener('abort', abort) }
      if (!attempt && !signal.aborted) await new Promise(resolve => {
        const retry = setTimeout(resolve, 750)
        signal.addEventListener('abort', () => {clearTimeout(retry); resolve()}, {once:true})
      })
    }
  }
  const blocked = 'form,input,textarea,select,[contenteditable],[data-private],[data-axa-private],iframe,video,audio,canvas,.woocommerce-checkout,.woocommerce-order,.woocommerce-mini-cart,.wc-block-mini-cart,#axlicz-choice,#axlicz-tools,.dxzg-cookiebanner,.cmplz-cookiebanner'
  function modules(cfg, parent) {
    if (!cfg || parent.aborted || !allowed() || !['home','blog','product','shop','other'].includes(c.page)) return
    const poll = !session.asked && session.pages > (cfg.survey?.pages ?? 0) && cfg.survey
    if (!poll && !cfg.layout && !cfg.days) return
    const panel = document.createElement('aside')
    panel.id = 'axlicz-tools'
    const theme = getComputedStyle(document.body)
    panel.style.setProperty('--axlicz-text',theme.color)
    for (const root of [document.body,document.documentElement]) {
      const bg = getComputedStyle(root).backgroundColor
      if (bg.startsWith('rgb(')) {
        panel.style.setProperty('--axlicz-surface',bg)
        break
      }
    }
    panel.dataset.private = ''
    panel.setAttribute('aria-label','Dobrowolne badanie strony')
    function section(text,tag='div') {
      const area = document.createElement(tag)
      const title = document.createElement('p')
      title.textContent = text
      area.append(title)
      panel.append(area)
      return area
    }
    function button(area, label, action) {
      const b = document.createElement('button')
      b.type = 'button'
      b.textContent = label
      b.onclick = action
      area.append(b)
      return b
    }
    const life = new AbortController()
    const signal = life.signal
    const end = () => life.abort()
    parent.addEventListener('abort', end, {once:true})
    window.addEventListener('pagehide', end, {once:true,signal})
    signal.addEventListener('abort', () => {panel.remove();clearTimeout(delay);clearTimeout(expire)})
    const expire = setTimeout(end, 1800000)
    const delay = poll && setTimeout(() => {
      if (!allowed()) return stop()
      // An interrupted prompt is still pending until a score or explicit skip.
      const area = section(poll.title,'dialog')
      area.className = 'ax-poll'
      const title = area.firstElementChild
      title.id = 'axlicz-question'
      area.setAttribute('aria-labelledby',title.id)
      title.tabIndex = -1
      title.autofocus = true
      const head = document.createElement('div')
      head.className = 'ax-head'
      const heading = document.createElement('span')
      heading.textContent = 'Twoja opinia'
      head.append(heading)
      area.prepend(head)
      const dismiss = () => {
        if (!allowed()) return stop()
        session.asked = true
        delete session.pendingPoll
        store(prefix,session)
        area.close()
        area.remove()
      }
      const skip = button(head,'Pomiń',dismiss)
      area.addEventListener('cancel',e => {
        e.preventDefault()
        skip.focus()
      })
      signal.addEventListener('abort',() => {if (area.open) area.close()},{once:true})
      const scores = document.createElement('div')
      scores.className = 'ax-scores'
      scores.setAttribute('role','group')
      scores.setAttribute('aria-labelledby',title.id)
      const labels = poll.q >= 3
        ? [poll.low,'Ocena 2','Ocena 3','Ocena 4',poll.high]
        : poll.q === 0
        ? ['Bardzo trudno','Trudno','Ani trudno, ani łatwo','Łatwo','Bardzo łatwo']
        : ['Bardzo źle','Źle','Przeciętnie','Dobrze','Bardzo dobrze']
      labels.forEach((label,i) => {
        const score = i+1
        const choice = button(scores,String(score),() => {
          dismiss()
          emit('rating',{q:poll.q,score})
        })
        choice.setAttribute('aria-label',score+' – '+label)
      })
      const ends = document.createElement('div')
      ends.className = 'ax-ends'
      for (const text of [labels[0],labels[4]]) {
        const span = document.createElement('span')
        span.textContent = text
        ends.append(span)
      }
      area.append(scores,ends)
      area.showModal()
      session.pendingPoll = poll.q
      store(prefix,session)
    },session.pendingPoll === poll?.q ? 0 : poll.delay*1000)
    function invite(text, label, run) {
      const area = section(text)
      const cancel = new AbortController()
      const withdraw = () => {cancel.abort();area.remove()}
      signal.addEventListener('abort',withdraw,{once:true})
      const startButton = button(area,label,() => {
        if (!allowed()) return stop()
        startButton.remove()
        close.textContent = label==='Włącz mapę' ? 'Wycofaj zgodę na mapę' : 'Wycofaj zgodę na nagranie'
        run(cancel.signal,withdraw)
      })
      const close = button(area,'Nie teraz',withdraw)
    }
    if (cfg.layout) invite('Licz · Zgoda na mapę kliknięć, przewijania i widoczności tej strony. Bez treści pól.', 'Włącz mapę', signal => heatmap(cfg.layout,signal))
    if (cfg.days) invite('Licz · Zgoda na nagranie ruchu, kliknięć i układu tej strony. Do 3 minut, bez tekstu i pól. Przechowamy je przez '+cfg.days+(cfg.days===1?' dzień.':' dni.'),'Włącz nagranie', (signal,finish) => capture(signal,finish))
    document.body.append(panel)
  }

  const height = () => Math.max(innerHeight,document.documentElement.scrollHeight)
  const scale = (pos,max) => Math.min(1000,Math.max(0,Math.round(1000*pos/max)))
  const kinds = ['','h1','h2','h3','p','a','button','section','article','header','img','li','nav','footer','main','aside','table','summary','details']
  function boxes(map) {
    const data = [], h=height()
    for (const node of document.querySelectorAll(kinds.slice(1).join(','))) {
      if (node.closest(blocked)) continue
      const r=node.getBoundingClientRect()
      if (r.width<2 || r.height<2 || r.width>100000 || r.height>100000) continue
      const k=kinds.indexOf(node.localName)
      if (k<1) continue
      if (map) {
        const x=scale(r.left,innerWidth), y=scale(r.top+scrollY,h)
        const right=scale(r.right,innerWidth), bottom=scale(r.bottom+scrollY,h)
        if (x<right && y<bottom) data.push([Math.min(k,6),x,y,right,bottom])
      } else {
        const x=Math.round(r.left), y=Math.round(r.top+scrollY)
        if (x>=-8192 && x<=100000 && y>=-8192 && y<=100000)
          data.push([k,x,y,Math.round(r.width),Math.round(r.height)])
      }
      if (data.length===(map?64:180)) break
    }
    return data
  }
  function heatmap(v,signal) {
    const opts = {signal,passive:true}
    const report = (name,props) => emit(name,{v,w:innerWidth,...props},signal)
    report('layout',{boxes:boxes(true)})
    document.addEventListener('click',e => {
      if (e.target.closest?.(blocked) || !e.detail) return
      report('heat',{x:scale(e.clientX,innerWidth),y:scale(e.pageY,height())})
    },opts)
    let since=performance.now()
    const tick=setInterval(() => {
      const now=performance.now(),ms=Math.min(5000,Math.round(now-since))
      since=now
      const from=scale(scrollY,height()),to=scale(scrollY+innerHeight,height())
      if (!document.hidden && ms>0 && to>from) report('visible',{from,to,ms})
    },4000)
    document.addEventListener('visibilitychange',() => {since=performance.now()},opts)
    signal.addEventListener('abort',() => clearInterval(tick))
  }
  function capture(signal,finish) {
    const lib = document.createElement('script')
    lib.referrerPolicy = 'no-referrer'
    lib.src = c.recorder
    lib.onerror = finish
    lib.onload = () => {
      if (signal.aborted || !allowed()) return finish()
      const clip=id(), sid=session.sid, begin=performance.now()
      let frames=[], part=0, busy=false, end, lastLayout=0
      function add(...values) {
        const t=Math.round(performance.now()-begin)
        if (!signal.aborted && frames.length<300 && t<=180000) frames.push([t,...values])
      }
      function layout() {
        add(0,innerWidth,innerHeight,Math.min(100000,height()),Math.max(0,Math.round(scrollY)),boxes(false))
      }
      function point(kind,pos) {
        const x=Math.round(pos.x),y=Math.round(pos.y)
        const node=document.elementFromPoint(x,y)
        if (node && !node.closest(blocked) && x>=0 && y>=0 && x<=8192 && y<=8192) add(kind,x,y)
      }
      async function flush() {
        if (busy || !frames.length || signal.aborted) return
        if (!allowed() || session?.sid!==sid) return finish()
        busy=true
        const batch=frames
        frames=[]
        const res=await transmit(c.endpoint.replace(/collect$/, 'replay'),signal,
          {schema_version:3,consent:'wp-replay-v1',project_key:c.key,sid,clip,part,frames:batch})
        busy=false
        if (!res?.ok || ++part>=100) finish()
      }
      const timer=setInterval(flush,2000)
      const limit=setTimeout(finish,180000)
      signal.addEventListener('abort',() => {clearInterval(timer);clearTimeout(limit);end?.();frames=[]})
      try {
        const rr=window.rrwebRecord
        const record=rr.record||rr.default||rr
        layout()
        end=record({
          maskAllInputs:true,maskTextSelector:'*',blockSelector:blocked,inlineStylesheet:false,inlineImages:false,
          recordCanvas:false,collectFonts:false,recordCrossOriginIframes:false,recordDOM:true,
          sampling:{mousemove:100,mousemoveCallback:100,scroll:120},
          emit(event) {
            if (event.type!==3 || signal.aborted) return
            const d=event.data
            if (d.source===1 || d.source===6) for (const p of d.positions) point(1,p)
            if (d.source===2 && [2,7].includes(d.type)) point(2,d)
            if (d.source===3) add(3,Math.max(0,Math.round(scrollX)),Math.max(0,Math.round(scrollY)))
            if (d.source===4 && performance.now()-lastLayout>1200) {
              lastLayout=performance.now()
              if (frames.length<80) layout()
            }
          }
        })
      } catch { finish() }
    }
    document.head.append(lib)
    signal.addEventListener('abort',() => lib.remove())
  }
  const insights = c.insights && ['home','blog','product','shop','other'].includes(c.page)
  function measure(signal) {
    const opts = {signal, passive:true}
    const article = c.post && document.querySelector('.entry-content,.wp-block-post-content,main article,article')
    const seen = new Set()
    let last = 0, failed = false
    function depth() {
      if (!article || document.hidden) return
      const box = article.getBoundingClientRect()
      if (box.height < 1 || box.bottom < 0 || box.top >= innerHeight) return
      const reached = Math.min(100, Math.floor(100 * (innerHeight - box.top) / box.height))
      const step = Math.floor(reached / 25) * 25
      if (step > last) { last = step; emit('wp_read',{depth:step}) }
    }
    const selector = 'a[href],button,[data-axa-kind],[data-product-sku],img'
    function describe(node) {
      if (!node || node.closest(blocked)) return
      const link = node.closest('a[href]')
      const marked = node.closest('[data-axa-kind]')?.dataset.axaKind
      const kind = ['banner','product','button','image','link'].includes(marked) ? marked :
        node.closest('[data-product-sku],.product,.wc-block-grid__product') ? 'product' :
        node.closest('.banner,[role=banner] a img') ? 'banner' :
        node.closest('button,.button,.wp-block-button') ? 'button' :
        node.matches('img') || link?.querySelector('img') ? 'image' : 'link'
      const shop = !!link && /^https?:$/.test(link.protocol) && (link.hasAttribute('data-axa-shop') ||
        (!!c.shop && link.hostname !== location.hostname && link.hostname.replace(/^www[.]/,'') === c.shop.replace(/^www[.]/,'')))
      return {kind,shop}
    }
    function visible(item) {
      const key = item.kind + item.shop
      if (!seen.has(key)) { seen.add(key); emit('wp_seen',item) }
    }
    if (window.IntersectionObserver) {
      const observer = new IntersectionObserver(entries => {
        if (signal.aborted || document.hidden) return
        for (const entry of entries) if (entry.isIntersecting && entry.intersectionRatio > 0) {
          const item = describe(entry.target)
          if (item) visible(item)
          observer.unobserve(entry.target)
        }
      })
      for (const el of document.querySelectorAll(selector)) if (!el.closest(blocked)) observer.observe(el)
      signal.addEventListener('abort', () => observer.disconnect())
    }
    let clicks = []
    function hit(e) {
      if (e.type==='auxclick' && e.button!==1 || e.target.closest?.(blocked)) return
      const item = describe(e.target.closest?.(selector))
      if (item) {
        visible(item)
        emit('wp_hit',item)
        const now = performance.now()
        clicks = clicks.filter(p => now-p.t<=2000 && Math.hypot(p.x-e.clientX,p.y-e.clientY)<=40)
        clicks.push({t:now,x:e.clientX,y:e.clientY})
        if (clicks.length===3) { emit('wp_burst'); clicks=[] }
      }
    }
    document.addEventListener('click',hit,opts)
    document.addEventListener('auxclick',hit,opts)
    window.addEventListener('error',() => {
      if (!failed) { failed=true; emit('wp_fault') }
    },opts)
    if (article) {
      for (const type of ['scroll','resize','load']) window.addEventListener(type,depth,opts)
      document.addEventListener('visibilitychange',depth,opts)
      depth()
    }
  }
  async function emit(name, props = {}, mapSignal) {
    if (!controller) return
    if (!allowed()) return stop()
    const now = Date.now()
    const events = []
    function add(type, properties = {}, key = id()) {
      if (insights && type==='page_view') properties={post:c.post || 0}
      events.push({name:type, event_id:key, session_id:session.sid, view_id:view, seq:++seq,
        occurred_at:new Date(now).toISOString(), page_key:c.page, properties,
        device:innerWidth < 600 ? 'mobile' : innerWidth < 1024 ? 'tablet' : 'desktop'})
    }
    if (!session || now - session.last >= 1800000 || now < session.last) {
      if (mapSignal || name==='rating') return
      session = {sid:id()}
      view = id()
      if (name !== 'page_view') add('page_view')
    }
    if (name==='page_view' && ['home','blog','product','shop','other'].includes(c.page)) {
      const reload = performance.getEntriesByType('navigation')[0]?.type==='reload'
      if (!session.pages) session.pages = 1
      else if (!reload) session.pages++
    }
    session.last = now
    store(prefix, session)
    add(name, props)
    if (name === 'page_view') {
      const action = {product:'wp_product',cart:'wp_cart',checkout:'wp_checkout'}[c.page]
      if (action) add(action)
      if (first && c.added) add('wp_add')
      if (first && c.paid) add('wp_paid', {}, c.paid)
    }
    const signal=mapSignal || controller.signal
    const res=await transmit(c.endpoint,signal,{schema_version:insights?8:7,tracker_version:insights?'0.5.0':'0.2.2',
      consent:mapSignal?'wp-map-v1':'wp-statistics-v1',project_key:c.key,events})
    if (signal.aborted) return
    if (res?.status===403 && !mapSignal) return stop()
    if (res?.ok && name==='page_view') {
      const result=await res.json().catch(() => null)
      if (!signal.aborted && view===events[0].view_id) {
        if (insights && result?.modules) measure(signal)
        modules(result?.modules,signal)
      }
    }
  }
  function start(yes) {
    if (yes !== true || !allowed()) { first = false; stop(); return }
    if (controller) return
    controller = new AbortController()
    const opts = {signal:controller.signal, passive:true}
    session = read(prefix)
    if (!session?.sid || !Number.isFinite(session.last)) session = null
    if (session && window.opener) {
      try {
        if (JSON.parse(window.opener.sessionStorage.getItem(prefix))?.sid === session.sid) session = null
      } catch { session = null }
    }
    view = id()
    emit('page_view')
    first = false
    document.addEventListener('click', e => {
      const el = e.target.closest?.('a[href], [data-axa-id]')
      if (!el || el.closest('form,[data-private],[data-axa-private],.woocommerce-checkout,.woocommerce-order,#axlicz-choice')) return
      const href = el.getAttribute('href') || ''
      const action = /^tel:/i.test(href) ? 'phone' : /^mailto:/i.test(href) ? 'email' : el.dataset.axaId
      if (['phone','email','contact','offer','more'].includes(action)) emit('click',{id:action})
    }, opts)
    if (c.woo) {
      let last = 0
      const added = () => {
        if (performance.now() - last < 100 && last) return
        last = performance.now()
        emit('wp_add')
      }
      document.addEventListener('wc-blocks_added_to_cart', added, opts)
      if (window.jQuery) window.jQuery(document.body).on('added_to_cart.axlicz', added)
    }
  }
  if (c.mode === 'custom') {
    window.liczConsent = start
    start(window.axLiczGranted === true)
    return
  }
  if (c.mode === 'digital' || c.mode === 'complianz') {
    const digital = c.mode === 'digital'
    const sync = () => start(allowed())
    if (digital) {
      document.addEventListener('dxzg_fire_categories', sync)
      document.addEventListener('dxzg_track_status', sync)
      document.addEventListener('dxzg_revoke', () => start(false))
    } else {
      document.addEventListener('cmplz_status_change', e => {
        if (e.detail?.category === 'statistics') start(e.detail.value === 'allow')
      })
      document.addEventListener('cmplz_revoke', () => start(false))
    }
    window.addEventListener('pageshow', sync)
    window.addEventListener('focus', sync)
    document.addEventListener('visibilitychange', sync)
    window.cookieStore?.addEventListener('change', () => { if (controller && !allowed()) stop() })
    if (!digital || window.dxzg_get_cookie) sync()
    return
  }
  if (c.mode !== 'banner') return
  const box = document.createElement('section')
  box.id = 'axlicz-choice'
  box.setAttribute('aria-label','Statystyki Licz')
  box.innerHTML = '<div><strong>Statystyki odwiedzin</strong><p>Za Twoją zgodą Licz (DigitalXperts Analytics) zapisze typ strony, urządzenie i wybrane działania' +
    (c.insights ? ', numer wpisu, przewijanie, widoczność i kliknięcia elementów, przejścia do sklepu oraz wystąpienie błędu skryptu' : '') +
    (c.woo ? ', w tym etapy zakupów' : '') +
    '. Używamy identyfikatora sesji w tej karcie. Wybór zapamiętamy na 30 dni. Zgodę możesz wycofać w każdej chwili.</p>' +
    '<button type="button" value="no">Odmawiam</button><button type="button" value="yes">Zgadzam się</button><button type="button" value="withdraw">Wycofaj zgodę</button></div>' +
    '<button type="button" value="toggle" aria-expanded="false">Ustawienia prywatności</button>'
  if (c.privacy) {
    const link = document.createElement('a')
    link.href = c.privacy
    link.textContent = 'Polityka prywatności'
    box.querySelector('p').append(' ',link)
  }
  document.body.append(box)
  const panel = box.firstElementChild, toggle = box.lastElementChild
  function show(open) {
    panel.hidden = !open
    toggle.setAttribute('aria-expanded', String(open))
    panel.querySelector('[value=withdraw]').hidden = !controller
    panel.querySelector('[value=no]').hidden = !!controller
    panel.querySelector('[value=yes]').textContent = controller ? 'Zachowaj zgodę' : 'Zgadzam się'
  }
  function apply(choice) {
    clearTimeout(expiry)
    const valid = choice?.until > Date.now() && typeof choice.yes === 'boolean'
    start(valid && choice.yes)
    show(!valid)
    if (valid) expiry = setTimeout(() => apply(choice), Math.min(2147483647, choice.until - Date.now() + 1))
  }
  box.addEventListener('click', e => {
    if (e.target.tagName !== 'BUTTON') return
    if (e.target === toggle) {
      show(panel.hidden)
      if (!panel.hidden) panel.querySelector('button:not([hidden])').focus()
    } else {
      const choice = {yes:e.target.value === 'yes', until:Date.now() + 2592000000}
      store(decision, choice, true)
      apply(choice)
      toggle.focus()
    }
  })
  box.addEventListener('keydown', e => {
    if (e.key === 'Escape') {show(false); toggle.focus()}
  })
  window.addEventListener('storage', e => {if (!e.key || e.key === decision) apply(read(decision, true))})
  window.addEventListener('pageshow', e => {if (e.persisted) apply(read(decision, true))})
  apply(read(decision, true))
})()
