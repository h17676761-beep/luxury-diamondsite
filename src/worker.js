// Cloudflare Worker: serves the static site and proxies live cruise data from VoyagePort (MyTrip API).
// Secrets (Settings > Variables and Secrets, mark each as Secret):
//   VOYAGEPORT_EMAIL, VOYAGEPORT_PASSWORD, VOYAGEPORT_API_KEY

const BASE_URL = "https://reseller.voyageport.com";
const ALLOWED = new Set(["availability/search", "availability/get-boats", "product/min-price", "product/cabins"]);

const json = (status, body, extra = {}) =>
  new Response(JSON.stringify(body), {
    status,
    headers: { "Content-Type": "application/json", "Cache-Control": "no-store", ...extra },
  });

// Same token encoding the plugin uses: bin2hex(base64_encode(api_key)).
function hashedToken(key) {
  const b64 = btoa(key);
  return [...b64].map(c => c.charCodeAt(0).toString(16).padStart(2, "0")).join("");
}

function missingSecrets(env) {
  if (!env.VOYAGEPORT_EMAIL || !env.VOYAGEPORT_PASSWORD || !env.VOYAGEPORT_API_KEY) {
    return "Server is missing VoyagePort credentials (email, password or API key).";
  }
  return null;
}

async function callVoyagePort(env, endpoint, body) {
  const headers = {
    Authorization: `Basic ${btoa(`${env.VOYAGEPORT_EMAIL}:${env.VOYAGEPORT_PASSWORD}`)}`,
    Token: hashedToken(env.VOYAGEPORT_API_KEY),
    "REQUEST-TYPE": "SEARCH",
    "Content-Type": "application/json",
    Accept: "application/json",
  };
  const res = await fetch(`${BASE_URL}/${endpoint}`, {
    method: "POST",
    headers,
    body: JSON.stringify(body ?? {}),
  });
  const text = await res.text();
  let data;
  try { data = JSON.parse(text); } catch { data = { raw: text.slice(0, 2000) }; }
  return { ok: res.ok, status: res.status, data };
}

// POST /api/cruise-prices  { endpoint, body }  - availability search, pass-through (allow-listed endpoints only)
async function cruisePrices(request, env) {
  const missing = missingSecrets(env);
  if (missing) return json(500, { error: missing });
  let payload;
  try { payload = await request.json(); } catch { return json(400, { error: "Body must be JSON." }); }
  const endpoint = String(payload.endpoint || "").replace(/^\/+/, "");
  if (!ALLOWED.has(endpoint)) return json(400, { error: "Endpoint not allowed." });
  try {
    const r = await callVoyagePort(env, endpoint, payload.body);
    return json(r.ok ? 200 : r.status, r.data);
  } catch {
    return json(502, { error: "Could not reach VoyagePort." });
  }
}

// GET /api/live-cruises  - all cruises with current from-prices, cached 10 minutes at the edge
async function liveCruises(request, env, ctx) {
  const cache = caches.default;
  const cacheKey = new Request(new URL("/api/live-cruises", request.url).toString());
  const hit = await cache.match(cacheKey);
  if (hit) return hit;

  const missing = missingSecrets(env);
  if (missing) return json(500, { error: missing });

  try {
    const boatsRes = await callVoyagePort(env, "availability/get-boats", []);
    if (!boatsRes.ok) return json(boatsRes.status, { error: "VoyagePort returned an error.", detail: boatsRes.data });
    const d = boatsRes.data;
    const boats = (d.boats || d.data?.boats || (Array.isArray(d) ? d : [])).slice(0, 30);

    const cruises = await Promise.all(boats.map(async b => {
      const id = String(b.id ?? b.boat_id ?? "");
      let minPrice = null;
      if (id) {
        try {
          const mp = await callVoyagePort(env, "product/min-price", { boat_id: id });
          const v = mp.data?.min_price ?? mp.data?.data?.min_price ?? mp.data?.price_from;
          if (mp.ok && v) minPrice = Number(v);
        } catch { /* leave price empty */ }
      }
      return {
        id,
        name: b.name ?? b.boat_name ?? "Cruise",
        description: b.description ?? "",
        min_price: minPrice,
      };
    }));

    const res = json(200, { cruises, updated_at: new Date().toISOString() }, {
      "Cache-Control": "public, max-age=600",
    });
    ctx.waitUntil(cache.put(cacheKey, res.clone()));
    return res;
  } catch {
    return json(502, { error: "Could not reach VoyagePort." });
  }
}

export default {
  async fetch(request, env, ctx) {
    const url = new URL(request.url);
    if (url.pathname === "/api/cruise-prices") {
      if (request.method !== "POST") return json(405, { error: "Use POST." });
      return cruisePrices(request, env);
    }
    if (url.pathname === "/api/live-cruises") {
      if (request.method !== "GET") return json(405, { error: "Use GET." });
      return liveCruises(request, env, ctx);
    }
    return env.ASSETS.fetch(request);
  },
};
