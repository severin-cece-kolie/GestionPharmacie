// Tout est dechiffre ici, dans le navigateur. Le site ne connait ni le mot de passe ni les chiffres.
const $ = (id) => document.getElementById(id)
const node = (tag, text, cls) => { const e = document.createElement(tag); if (text !== undefined) e.textContent = text; if (cls) e.className = cls; return e }
const hex = (bytes) => Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('')
const unhex = (text) => Uint8Array.from(text.match(/../g) || [], (b) => parseInt(b, 16))
const unbase64 = (text) => Uint8Array.from(atob(text), (c) => c.charCodeAt(0))
const number = (n) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(n))
const money = (n) => number(n) + ' GNF'
const date = (iso) => iso.slice(0, 10).split('-').reverse().join('/')
const plural = (n, one, many) => number(n) + ' ' + (Number(n) > 1 ? many : one)
class Refus extends Error {}

let keys = null, data = null

async function api(headers) {
  let response
  try { response = await fetch('/api/espace', { headers, cache: 'no-store' }) } catch { throw new Refus('Pas de connexion Internet. Vérifiez le réseau, puis réessayez.') }
  if (response.status === 404) throw new Refus('Le PC de la pharmacie n’a encore rien envoyé.')
  if (response.status === 401) throw new Refus('Mot de passe incorrect. Vérifiez les majuscules et les espaces.')
  if (response.status === 429) throw new Refus('Trop d’essais. Attendez une minute, puis recommencez.')
  if (!response.ok) throw new Refus('Le site ne répond pas correctement. Réessayez dans quelques minutes.')
  return response.json()
}

async function derive(password) {
  const { sel, tours } = await api({})
  const material = await crypto.subtle.importKey('raw', new TextEncoder().encode(password), 'PBKDF2', false, ['deriveBits'])
  const bits = new Uint8Array(await crypto.subtle.deriveBits({ name: 'PBKDF2', hash: 'SHA-256', salt: unhex(sel), iterations: tours }, material, 512))
  return { cle: hex(bits.slice(0, 32)), lecture: hex(bits.slice(32)) }
}

async function load() {
  const answer = await api({ 'X-Lecture': keys.lecture })
  const key = await crypto.subtle.importKey('raw', unhex(keys.cle), 'AES-GCM', false, ['decrypt'])
  const plain = await crypto.subtle.decrypt({ name: 'AES-GCM', iv: unbase64(answer.iv) }, key, unbase64(answer.donnees))
  const stream = new Blob([plain]).stream().pipeThrough(new DecompressionStream('gzip'))
  data = JSON.parse(await new Response(stream).text())
  data.envoye_le = answer.envoye_le
  show()
}

const rows = (target, list) => target.replaceChildren(...list.map(([label, value]) => { const d = node('div'); d.append(node('dt', label), node('dd', value)); return d }))

function show() {
  const sent = new Date(data.envoye_le), old = Date.now() - sent > 24 * 3600e3
  $('nom').textContent = data.pharmacie
  $('fraicheur').textContent = (old ? 'Attention, chiffres anciens : reçus le ' : 'Chiffres reçus le ') + sent.toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' })
  $('fraicheur').className = old ? 'vieux' : ''
  const now = new Date(), today = [now.getFullYear(), now.getMonth() + 1, now.getDate()].map((n) => String(n).padStart(2, '0')).join('-')
  $('titre-jour').textContent = data.date === today ? 'Aujourd’hui' : 'Journée du ' + date(data.date)
  rows($('jour'), [['Argent reçu', money(data.jour.recu)], ['Ventes enregistrées', number(data.jour.ventes)], ['Montant des ventes', money(data.jour.montant)], ['Pas encore payé', money(data.jour.reste)]])
  rows($('mois'), [['Argent reçu', money(data.mois.recu)], ['Ventes enregistrées', number(data.mois.ventes)], ['Montant des ventes', money(data.mois.montant)], ['Dépenses', money(data.mois.depenses)], ['Bénéfice net' + (data.mois.partiel ? ' (partiel)' : ''), money(data.mois.benefice)]])
  const low = data.stock.filter((m) => m[2] <= m[3]).length
  const alerts = []
  if (data.peremption.perimees > 0) alerts.push(['rouge', plural(data.peremption.perimees, 'boîte périmée', 'boîtes périmées') + ' à sortir du rayon'])
  if (low > 0) alerts.push(['orange', plural(low, 'médicament presque épuisé', 'médicaments presque épuisés')])
  if (data.peremption.sous_30_jours > 0) alerts.push(['orange', plural(data.peremption.sous_30_jours, 'boîte périme', 'boîtes périment') + ' dans moins de 30 jours'])
  if (data.dettes.ventes > 0) alerts.push(['', money(data.dettes.montant) + ' à encaisser sur ' + plural(data.dettes.ventes, 'vente', 'ventes')])
  $('alertes').replaceChildren(...(alerts.length ? alerts : [['', 'Tout va bien : rien de périmé, rien d’épuisé, rien à encaisser.']]).map(([cls, text]) => node('li', text, cls)))
  chart(); stock()
}

function chart() {
  const svg = (tag, attributes, text) => { const e = document.createElementNS('http://www.w3.org/2000/svg', tag); for (const k in attributes) e.setAttribute(k, attributes[k]); if (text) e.textContent = text; return e }
  const max = Math.max(...data.jours.map((d) => Number(d[1]))), W = 560, H = 170, slot = W / data.jours.length
  const root = svg('svg', { viewBox: `0 0 ${W} ${H + 24}`, role: 'img', 'aria-label': 'Montant des ventes par jour. ' + data.jours.map((d) => date(d[0]) + ' : ' + money(d[1])).join(', ') })
  root.append(svg('line', { x1: 0, x2: W, y1: H, y2: H }))
  data.jours.forEach((d, i) => {
    const h = max > 0 ? Number(d[1]) / max * (H - 8) : 0
    const bar = svg('rect', { x: i * slot + 5, y: H - h, width: slot - 10, height: h, rx: Math.min(4, h / 2) })
    bar.append(svg('title', {}, date(d[0]) + ' : ' + money(d[1])))
    root.append(bar)
    if (i % 3 === 1) root.append(svg('text', { x: (i + .5) * slot, y: H + 18, 'text-anchor': 'middle' }, date(d[0]).slice(0, 5)))
  })
  const best = data.jours.reduce((a, b) => Number(b[1]) > Number(a[1]) ? b : a)
  $('graphique').replaceChildren(root, node('p', max > 0 ? 'Meilleure journée : ' + date(best[0]) + ', ' + money(best[1]) + '.' : 'Aucune vente sur ces 14 jours.'))
}

const plain = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()
function stock() {
  const wanted = plain($('chercher').value.trim())
  const found = data.stock.filter((m) => plain(m[0]).includes(wanted) && (!$('faible').checked || m[2] <= m[3]))
  const items = found.slice(0, 100).map(([name, price, quantity, limit, expiry]) => {
    const li = node('li'); li.append(node('strong', name), node('b', quantity > 0 ? number(quantity) + ' en stock' : 'Épuisé', quantity <= limit ? 'bas' : ''), node('span', money(price)), node('span', expiry ? 'périme le ' + date(expiry) : '')); return li
  })
  if (!items.length) items.push(node('li', 'Aucun médicament trouvé.'))
  if (found.length > 100) items.push(node('li', 'Et ' + number(found.length - 100) + ' autres : précisez le nom.'))
  $('stock').replaceChildren(...items)
}

function open(yes) { $('entree').hidden = yes; $('espace').hidden = !yes; document.body.className = yes ? '' : 'ferme' }
function close(message) { keys = data = null; sessionStorage.removeItem('gp'); open(false); $('erreur').hidden = !message; $('erreur').textContent = message || ''; $('mdp').focus() }

$('ouvrir').addEventListener('submit', async (event) => {
  event.preventDefault()
  const button = event.submitter || $('ouvrir').querySelector('button')
  button.disabled = true; button.textContent = 'Ouverture…'; $('erreur').hidden = true
  try {
    keys = await derive($('mdp').value); await load()
    sessionStorage.setItem('gp', JSON.stringify(keys)); $('mdp').value = ''; $('mdp').type = 'password'; $('voir').checked = false; open(true)
  } catch (error) { close(error instanceof Refus ? error.message : 'Ce navigateur ne peut pas ouvrir la page. Mettez-le à jour, puis réessayez.') }
  button.disabled = false; button.textContent = 'Ouvrir'
})
$('voir').addEventListener('change', () => { $('mdp').type = $('voir').checked ? 'text' : 'password' })
$('actualiser').addEventListener('click', async () => {
  const button = $('actualiser'); button.disabled = true
  try { await load() } catch (error) {
    if (error.message.startsWith('Mot de passe incorrect')) close('Le mot de passe a changé. Saisissez le nouveau.')
    else { $('fraicheur').textContent = error instanceof Refus ? error.message : 'Actualisation impossible.'; $('fraicheur').className = 'vieux' }
  }
  button.disabled = false
})
$('quitter').addEventListener('click', () => close(''))
$('chercher').addEventListener('input', stock); $('faible').addEventListener('change', stock)

// Page rechargee : on reste ouvert jusqu'a la fermeture de l'onglet.
try { keys = JSON.parse(sessionStorage.getItem('gp')) } catch { keys = null }
if (keys) load().then(() => open(true)).catch((error) => close(error instanceof Refus ? error.message : 'Saisissez à nouveau le mot de passe.'))
