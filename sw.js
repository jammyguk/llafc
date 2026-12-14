// Keeps the app's pictures and data fresh. Page loads are left entirely to the browser.
const C="lionstext-v5";
self.addEventListener("install",e=>{self.skipWaiting();});
self.addEventListener("activate",e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.map(x=>caches.delete(x)))).then(()=>self.clients.claim()));});
self.addEventListener("fetch",e=>{
  const r=e.request;
  if(r.method!=="GET"||r.mode==="navigate"||new URL(r.url).origin!==location.origin)return;
  // Data files are always fetched live.
  if(/\.json(\?|$)/.test(r.url))e.respondWith(fetch(new Request(r.url,{cache:"no-store"})));
});
