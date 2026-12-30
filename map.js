(() => {
  'use strict'
  if (location.hash !== '#axlicz-map' || !window.axLiczMap) return
  const host = document.createElement('div')
  const root = host.attachShadow({mode:'closed'})
  document.body.append(host)
  root.innerHTML = '<style>aside{position:fixed;z-index:2147483646;bottom:12px;left:12px;right:12px;max-width:530px;background:#102b50;color:white;border-radius:10px;padding:12px 16px;font:14px/1.5 system-ui;box-shadow:0 6px 24px #0003}button{padding:7px 12px;color:#102b50;background:white;border:0;border-radius:5px;margin:6px;cursor:pointer}i{position:absolute;width:60px;height:60px;transform:translate(-50%,-50%);background:radial-gradient(#ed1422,#ffb30095 33%,#00c7cc50 58%,transparent 71%)}section{position:absolute;inset:0;pointer-events:none;z-index:2147483645;overflow:clip}</style>' +
    '<section aria-hidden="true"></section><aside><b>Mapa kliknięć · 7 dni</b> <span role="status">Pobieranie…</span><br><button aria-pressed="true">Ukryj punkty</button><button>Zamknij</button></aside>'
  const layer = root.querySelector('section'), status = root.querySelector('span')
  const [toggle, close] = root.querySelectorAll('button')
  const device = () => innerWidth < 600 ? 'mobile' : innerWidth < 1024 ? 'tablet' : 'desktop'
  const group = device()
  const controller = new AbortController()
  toggle.onclick = () => {
    layer.hidden = !layer.hidden
    toggle.textContent = layer.hidden ? 'Pokaż punkty' : 'Ukryj punkty'
    toggle.setAttribute('aria-pressed',String(!layer.hidden))
  }
  const resize = new ResizeObserver(() => {
    layer.style.height = '0'
    layer.style.height = document.documentElement.scrollHeight + 'px'
    if (device() !== group) {
      controller.abort()
      layer.replaceChildren()
      status.textContent = 'Zmieniono urządzenie. Odśwież widok.'
    }
  })
  resize.observe(document.body)
  close.onclick = () => {
    controller.abort()
    resize.disconnect()
    host.remove()
    history.replaceState(history.state,'',location.pathname + location.search)
  }
  const {endpoint,post,nonce} = window.axLiczMap
  fetch(endpoint,{method:'POST',credentials:'same-origin',signal:controller.signal,
    body:new URLSearchParams({action:'axlicz_heat',post,device:group,_ajax_nonce:nonce})})
    .then(r => r.json()).then(({success,data}) => {
      if (!success || !Array.isArray(data)) throw Error()
      const peak = Math.max(1,...data.map(p => p[2]))
      for (const [x,y,n] of data) {
        if (![x,y,n].every(Number.isInteger) || x<0 || y<0 || x>1000 || y>1000 || n<1) continue
        const dot = document.createElement('i')
        dot.style.left = Math.min(100,(x+10)/10) + '%'
        dot.style.top = Math.min(100,(y+2.5)/10) + '%'
        dot.style.opacity = String(0.35 + 0.65*n/peak)
        layer.append(dot)
      }
      status.textContent = data.length ? 'Najczęściej klikane obszary na obecnym układzie (do 300). Pozycje są przybliżone.' : 'Brak kliknięć dla tego urządzenia i układu.'
    }).catch(() => { if (!controller.signal.aborted) status.textContent='Mapa niedostępna. Sprawdź moduł i połączenie z Licz.' })
})()
