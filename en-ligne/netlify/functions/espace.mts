import { createHash, timingSafeEqual } from "node:crypto"
import { getStore } from "@netlify/blobs"
import type { Config } from "@netlify/functions"

// Le site ne garde qu'un seul resume, chiffre par le PC de la pharmacie. Il ne peut pas le lire.
type Resume = { sel: string; tours: number; lecteur: string; iv: string; donnees: string; envoye_le: string }

const MAX = 3_000_000
const HEX64 = /^[a-f0-9]{64}$/

const json = (body: unknown, status = 200) =>
  Response.json(body, { status, headers: { "Cache-Control": "no-store", "X-Content-Type-Options": "nosniff" } })

/** Compare un secret recu a l'empreinte connue, en temps constant. */
const matches = (secret: string, fingerprint: string) =>
  HEX64.test(secret) &&
  HEX64.test(fingerprint) &&
  timingSafeEqual(createHash("sha256").update(secret).digest(), Buffer.from(fingerprint, "hex"))

const valid = (r: any): r is Resume =>
  r !== null && typeof r === "object" &&
  /^[a-f0-9]{32}$/.test(r.sel) && Number.isInteger(r.tours) && HEX64.test(r.lecteur) &&
  /^[A-Za-z0-9+/=]{16}$/.test(r.iv) && typeof r.donnees === "string" && /^[A-Za-z0-9+/]+=*$/.test(r.donnees) &&
  /^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/.test(r.envoye_le)

export default async (req: Request) => {
  const store = getStore({ name: "espace", consistency: "strong" })

  if (req.method === "POST") {
    const token = (req.headers.get("authorization") ?? "").replace(/^Bearer /, "")
    if (!matches(token, Netlify.env.get("EMPREINTE_ENVOI") ?? "")) return json({ erreur: "refuse" }, 401)
    const text = await req.text()
    if (text.length > MAX) return json({ erreur: "trop volumineux" }, 413)
    let body: unknown
    try { body = JSON.parse(text) } catch { return json({ erreur: "illisible" }, 400) }
    if (!valid(body)) return json({ erreur: "illisible" }, 400)
    const { sel, tours, lecteur, iv, donnees, envoye_le } = body
    await store.setJSON("resume", { sel, tours, lecteur, iv, donnees, envoye_le })
    return new Response(null, { status: 204 })
  }

  const resume = (await store.get("resume", { type: "json" })) as Resume | null
  if (resume === null) return json({ erreur: "vide" }, 404)
  const lecture = req.headers.get("x-lecture")
  // Sans mot de passe : juste de quoi le verifier.
  if (lecture === null) return json({ sel: resume.sel, tours: resume.tours })
  if (!matches(lecture, resume.lecteur)) return json({ erreur: "refuse" }, 401)
  return json({ iv: resume.iv, donnees: resume.donnees, envoye_le: resume.envoye_le })
}

export const config: Config = {
  path: "/api/espace",
  method: ["GET", "POST"],
  rateLimit: { action: "rate_limit", aggregateBy: ["ip", "domain"], windowSize: 60, windowLimit: 30 },
}
