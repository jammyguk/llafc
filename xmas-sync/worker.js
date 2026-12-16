// Christmas Cup live-sync worker.
// Anyone can READ the event (GET /state). Only someone with the PIN can WRITE (PUT /state).
// Needs: a KV namespace bound as KV, and a secret named PIN.
const cors = {
  "Access-Control-Allow-Origin": "*",
  "Access-Control-Allow-Headers": "content-type,x-pin",
  "Access-Control-Allow-Methods": "GET,PUT,POST,OPTIONS",
  "Cache-Control": "no-store",
};
const send = (body, status = 200, extra = {}) =>
  new Response(body, { status, headers: { ...cors, "content-type": "application/json", ...extra } });

async function pinOk(req, env) {
  const given = (req.headers.get("x-pin") || "").trim();
  const real = String(env.PIN || "").trim();
  if (real && given === real) return true;
  await new Promise((r) => setTimeout(r, 400));
  return false;
}

export default {
  async fetch(req, env) {
    const url = new URL(req.url);
    if (req.method === "OPTIONS") return new Response(null, { status: 204, headers: cors });
    if (url.pathname === "/state" && req.method === "GET") {
      return send((await env.KV.get("state")) || "{}");
    }
    if (url.pathname === "/check" && req.method === "POST") {
      return (await pinOk(req, env)) ? send('{"ok":true}') : send('{"ok":false}', 401);
    }
    if (url.pathname === "/state" && req.method === "PUT") {
      if (!(await pinOk(req, env))) return send('{"ok":false}', 401);
      const text = await req.text();
      if (text.length > 200000) return send('{"ok":false}', 413);
      try { JSON.parse(text); } catch (e) { return send('{"ok":false}', 400); }
      await env.KV.put("state", text);
      return send('{"ok":true}');
    }
    return send('{"hello":"christmas cup"}');
  },
};
