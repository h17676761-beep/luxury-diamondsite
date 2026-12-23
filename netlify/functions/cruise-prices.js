// Netlify Function: server-side proxy to the VoyagePort reseller API.
// Keeps credentials on the server. The browser only calls this function.
//
// Required environment variables (set in Netlify > Site settings > Environment variables):
//   VOYAGEPORT_EMAIL     agency login email
//   VOYAGEPORT_PASSWORD  agency login password
//
// Auth follows the MyTrip plugin: HTTP Basic with email:password against
// https://reseller.voyageport.com. Only the endpoints below are allowed.

const BASE_URL = "https://reseller.voyageport.com";
const ALLOWED_ENDPOINTS = new Set([
  "availability/get-boats",
  "product/min-price",
  "product/cabins",
]);

const json = (status, body) => ({
  statusCode: status,
  headers: {
    "Content-Type": "application/json",
    "Cache-Control": "no-store",
  },
  body: JSON.stringify(body),
});

exports.handler = async (event) => {
  if (event.httpMethod !== "POST") {
    return json(405, { error: "Use POST." });
  }

  const email = process.env.VOYAGEPORT_EMAIL;
  const password = process.env.VOYAGEPORT_PASSWORD;
  if (!email || !password) {
    return json(500, { error: "Server is missing VoyagePort credentials." });
  }

  let payload;
  try {
    payload = JSON.parse(event.body || "{}");
  } catch {
    return json(400, { error: "Body must be JSON." });
  }

  const endpoint = String(payload.endpoint || "").replace(/^\/+/, "");
  if (!ALLOWED_ENDPOINTS.has(endpoint)) {
    return json(400, { error: "Endpoint not allowed." });
  }

  const auth = Buffer.from(`${email}:${password}`).toString("base64");

  try {
    const res = await fetch(`${BASE_URL}/${endpoint}`, {
      method: "POST",
      headers: {
        Authorization: `Basic ${auth}`,
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify(payload.body || {}),
    });

    const text = await res.text();
    let data;
    try {
      data = JSON.parse(text);
    } catch {
      data = { raw: text.slice(0, 2000) };
    }

    return json(res.ok ? 200 : res.status, data);
  } catch (err) {
    return json(502, { error: "Could not reach VoyagePort." });
  }
};
