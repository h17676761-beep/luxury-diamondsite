// Cloudflare Worker: serves the static site and the cruise price API.
// Secrets (Settings > Variables and Secrets): VOYAGEPORT_EMAIL, VOYAGEPORT_PASSWORD (mark password as secret).

const BASE_URL = "https://reseller.voyageport.com";
const ALLOWED = new Set(["availability/search", "availability/get-boats", "product/min-price", "product/cabins"]);

const json = (status, body) =>
  new Response(JSON.stringify(body), {
    status,
    headers: { "Content-Type": "application/json", "Cache-Control": "no-store" },
  });

async function cruisePrices(request, env) {
  if (!env.VOYAGEPORT_EMAIL || !env.VOYAGEPORT_PASSWORD) {
    return json(500, { error: "Server is missing VoyagePort credentials." });
  }
  let payload;
  try {
    payload = await request.json();
  } catch {
    return json(400, { error: "Body must be JSON." });
  }
  const endpoint = String(payload.endpoint || "").replace(/^\/+/, "");
  if (!ALLOWED.has(endpoint)) return json(400, { error: "Endpoint not allowed." });

  const auth = btoa(`${env.VOYAGEPORT_EMAIL}:${env.VOYAGEPORT_PASSWORD}`);
  try {
    const res = await fetch(`${BASE_URL}/${endpoint}`, {
      method: "POST",
      headers: { Authorization: `Basic ${auth}`, "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify(payload.body || {}),
    });
    const text = await res.text();
    let data;
    try { data = JSON.parse(text); } catch { data = { raw: text.slice(0, 2000) }; }
    return json(res.ok ? 200 : res.status, data);
  } catch {
    return json(502, { error: "Could not reach VoyagePort." });
  }
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    if (url.pathname === "/api/cruise-prices") {
      if (request.method !== "POST") return json(405, { error: "Use POST." });
      return cruisePrices(request, env);
    }
    return env.ASSETS.fetch(request);
  },
};
