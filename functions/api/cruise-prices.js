// Cloudflare Pages Function: server-side proxy to the VoyagePort reseller API.
// Set these as environment variables (Settings > Variables and Secrets), marked as secret for the password:
//   VOYAGEPORT_EMAIL, VOYAGEPORT_PASSWORD
const BASE_URL = "https://reseller.voyageport.com";
const ALLOWED = new Set(["availability/get-boats", "product/min-price", "product/cabins"]);

const json = (status, body) =>
  new Response(JSON.stringify(body), {
    status,
    headers: { "Content-Type": "application/json", "Cache-Control": "no-store" },
  });

export async function onRequestPost({ request, env }) {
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
