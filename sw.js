// Keeps the app opening instantly and working offline; fresh data always wins when online.
const C="lionstext-v4";
self.addEventListener("install",e=>{self.skipWaiting();
  e.waitUntil(caches.open(C).then(c=>c.addAll(["./","index.html","crest.png","icon-192.png"]).catch(()=>{})));});
self.addEventListener("activate",e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==C).map(x=>caches.delete(x)))).then(()=>self.clients.claim()));});
self.addEventListener("fetch",e=>{
  const r=e.request;if(r.method!=="GET"||new URL(r.url).origin!==location.origin)return;
  // Pages (navigations) go through untouched, exactly as the browser asked for them.
  if(r.mode==="navigate"){e.respondWith(fetch(r).catch(()=>caches.match("index.html")||caches.match("./")));return;}
  // Data files are always fetched live, never from the stored copy unless offline.
  if(/\.json(\?|$)/.test(r.url)){e.respondWith(fetch(new Request(r.url,{cache:"no-store"})).catch(()=>caches.match(r)));return;}
  e.respondWith(fetch(r).then(res=>{const cp=res.clone();caches.open(C).then(c=>c.put(r,cp));return res;}).catch(()=>caches.match(r)));});
