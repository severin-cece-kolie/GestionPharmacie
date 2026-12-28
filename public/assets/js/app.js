(function () {
  'use strict';
  const root = document.documentElement;
  const $ = (selector, scope) => (scope || document).querySelector(selector);
  const $$ = (selector, scope) => Array.from((scope || document).querySelectorAll(selector));
  const store = (key, value) => { try { localStorage.setItem(key, value); } catch (e) { /* ignore */ } };

  /* Menu et theme */
  const small = matchMedia('(max-width: 999px)');
  const toggle = $('[data-nav-toggle]');
  function setMenu(open) {
    document.body.classList.toggle('nav-open', open);
    if (toggle) toggle.setAttribute('aria-expanded', String(open));
  }
  if (toggle) {
    toggle.setAttribute('aria-expanded', String(!small.matches && root.dataset.nav !== 'compact'));
    toggle.addEventListener('click', () => {
      if (small.matches) { setMenu(!document.body.classList.contains('nav-open')); return; }
      const compact = root.dataset.nav !== 'compact';
      if (compact) root.dataset.nav = 'compact'; else delete root.dataset.nav;
      toggle.setAttribute('aria-expanded', String(!compact));
      store('gp-nav', compact ? 'compact' : 'large');
    });
  }
  document.addEventListener('click', (event) => {
    if (document.body.classList.contains('nav-open') && !event.target.closest('.nav, [data-nav-toggle]')) setMenu(false);
  });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setMenu(false); });
  $$('[data-theme-toggle]').forEach((button) => button.addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    store('gp-theme', root.dataset.theme);
  }));

  /* Tableaux : intitules de colonne repris dans la vue mobile */
  function labelCells(table) {
    const heads = $$('thead th', table).map((th) => th.textContent.trim());
    $$('tbody tr', table).forEach((tr) => Array.from(tr.children).forEach((td, i) => { td.dataset.label = heads[i] || ''; }));
  }
  $$('table.cards').forEach(labelCells);

  /* Notifications : les succes se ferment seuls, les erreurs restent */
  $$('.toast').forEach((toast) => {
    $('button', toast).addEventListener('click', () => toast.remove());
    if (toast.classList.contains('toast-success')) setTimeout(() => toast.remove(), 6000);
  });

  /* Dialogues */
  $$('[data-open]').forEach((button) => button.addEventListener('click', () => document.getElementById(button.dataset.open).showModal()));
  $$('dialog [data-close]').forEach((button) => button.addEventListener('click', () => button.closest('dialog').close()));

  const confirmBox = $('#confirm');
  let pending = null;
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.method.toLowerCase() !== 'post') return;
    if (form.dataset.confirm && !form.dataset.confirmed && confirmBox) {
      event.preventDefault();
      pending = form;
      $('[data-text]', confirmBox).textContent = form.dataset.confirm;
      $('[data-yes]', confirmBox).textContent = form.dataset.confirmLabel || 'Confirmer';
      confirmBox.showModal();
      return;
    }
    if (event.defaultPrevented) return;
    if (form.dataset.sent) { event.preventDefault(); return; }
    form.dataset.sent = '1';
    const button = event.submitter || $('button[type=submit]', form);
    if (button) button.setAttribute('aria-busy', 'true');
  });
  if (confirmBox) $('[data-yes]', confirmBox).addEventListener('click', () => {
    confirmBox.close();
    if (pending) { pending.dataset.confirmed = '1'; pending.requestSubmit(); }
  });
  // Retour arriere du navigateur : le formulaire redevient utilisable.
  addEventListener('pageshow', () => $$('form[data-sent]').forEach((form) => {
    delete form.dataset.sent;
    $$('[aria-busy]', form).forEach((b) => b.removeAttribute('aria-busy'));
  }));
  $$('[data-print]').forEach((button) => button.addEventListener('click', () => window.print()));

  /* Graphique : info-bulle au survol et au clavier */
  $$('.chart').forEach((chart) => {
    const tip = document.createElement('div');
    tip.className = 'tip'; tip.hidden = true; chart.append(tip);
    chart.scrollLeft = chart.scrollWidth; // petit ecran : jours les plus recents d'abord
    $$('g[data-tip]', chart).forEach((group) => {
      const show = () => {
        const box = chart.getBoundingClientRect(), mark = $('.col', group).getBoundingClientRect();
        tip.textContent = group.dataset.tip; tip.hidden = false;
        const half = tip.offsetWidth / 2;
        tip.style.left = Math.min(Math.max(mark.left + mark.width / 2 - box.left, half + 4), box.width - half - 4) + chart.scrollLeft + 'px';
        tip.style.top = Math.max(mark.top - box.top - 8, tip.offsetHeight) + 'px';
      };
      const hide = () => { tip.hidden = true; };
      group.addEventListener('pointerenter', show); group.addEventListener('pointerleave', hide);
      group.addEventListener('focus', show); group.addEventListener('blur', hide);
    });
  });

  /* Montants, toujours en centimes entiers */
  function money(cents) {
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: cents % 100 ? 2 : 0, maximumFractionDigits: 2 }).format(cents / 100).replace(/\u202f/g, '\u00a0') + '\u00a0GNF';
  }
  function decimal(cents) { return Math.floor(cents / 100) + (cents % 100 ? ',' + String(cents % 100).padStart(2, '0') : ''); }
  function parse(text) {
    const m = /^(\d{1,12})(?:[.,](\d{1,2}))?$/.exec(text.replace(/\s/g, ''));
    return m ? parseInt(m[1], 10) * 100 + parseInt((m[2] || '0').padEnd(2, '0'), 10) : null;
  }

  /* Caisse */
  const pos = $('#caisse');
  if (pos) {
    const search = $('#recherche'), results = $('#resultats'), body = $('#panier'), table = body.closest('table');
    const paid = $('[name=montant_paye]', pos), given = $('#recu');
    const cart = new Map(JSON.parse(pos.dataset.panier).map((item) => [item.id, item]));
    let paidTouched = paid.value !== '', timer = 0, controller = null;

    const node = (tag, attrs, ...children) => {
      const el = document.createElement(tag);
      Object.entries(attrs || {}).forEach(([k, v]) => el.setAttribute(k, v));
      el.append(...children); return el;
    };
    const total = () => Array.from(cart.values()).reduce((sum, i) => sum + i.prix * i.quantite, 0);

    function refresh() {
      const sum = total();
      $('#total').textContent = money(sum);
      $('[name=total_affiche]', pos).value = decimal(sum);
      if (!paidTouched) paid.value = cart.size ? decimal(sum) : '';
      const paidCents = parse(paid.value);
      const due = $('#reste'), tooMuch = paidCents !== null && paidCents > sum;
      paid.setCustomValidity(paidCents === null ? 'Saisissez un montant.' : tooMuch ? 'Le montant payé dépasse le total.' : '');
      due.textContent = paidCents === null ? '' : tooMuch ? 'Le montant payé dépasse le total. Pour rendre la monnaie, utilisez « Somme reçue ».' : sum - paidCents > 0 ? 'Reste à payer : ' + money(sum - paidCents) : '';
      const givenCents = parse(given.value);
      $('#monnaie').textContent = givenCents === null || paidCents === null ? '' : givenCents >= paidCents ? 'À rendre : ' + money(givenCents - paidCents) : 'Il manque ' + money(paidCents - givenCents);
      table.hidden = cart.size === 0; $('#panier-vide').hidden = cart.size > 0;
      $('button[type=submit]', pos).disabled = cart.size === 0;
    }
    function setQuantity(item, value, input, line) {
      item.quantite = Math.max(1, Math.min(item.stock, parseInt(value, 10) || 1));
      input.value = item.quantite; line.textContent = money(item.prix * item.quantite); refresh();
    }
    function draw() {
      body.replaceChildren(...Array.from(cart.values()).map((item) => {
        const input = node('input', { type: 'number', name: 'quantites[' + item.id + ']', min: 1, max: item.stock, value: item.quantite, 'aria-label': 'Quantité de ' + item.nom });
        const line = node('strong', {}, money(item.prix * item.quantite));
        const minus = node('button', { type: 'button', 'aria-label': 'Retirer un' }, '−'), plus = node('button', { type: 'button', 'aria-label': 'Ajouter un' }, '+');
        const remove = node('button', { type: 'button', class: 'btn', 'aria-label': 'Retirer ' + item.nom }, 'Retirer');
        minus.addEventListener('click', () => setQuantity(item, item.quantite - 1, input, line));
        plus.addEventListener('click', () => setQuantity(item, item.quantite + 1, input, line));
        input.addEventListener('change', () => setQuantity(item, input.value, input, line));
        remove.addEventListener('click', () => { cart.delete(item.id); draw(); search.focus(); });
        const name = node('div', {}, node('strong', {}, item.nom), node('div', { class: 'muted small' }, money(item.prix) + ' l’unité, ' + item.stock + ' en stock'));
        return node('tr', {}, node('td', {}, node('input', { type: 'hidden', name: 'medicaments[]', value: item.id }), name),
          node('td', {}, node('span', { class: 'stepper' }, minus, input, plus)), node('td', { class: 'right nowrap' }, line), node('td', { class: 'right' }, remove));
      }));
      labelCells(table); refresh();
    }
    function add(item) {
      const current = cart.get(item.id);
      if (current) current.quantite = Math.min(item.stock, current.quantite + 1); else cart.set(item.id, Object.assign({ quantite: 1 }, item));
      draw(); search.value = ''; find(); search.focus();
    }
    async function find() {
      if (controller) controller.abort();
      controller = new AbortController();
      results.setAttribute('aria-busy', 'true');
      try {
        const response = await fetch('index.php?page=ventes&action=recherche&q=' + encodeURIComponent(search.value.trim()), { signal: controller.signal, headers: { Accept: 'application/json' } });
        if (response.redirected) { location.reload(); return; }
        if (!response.ok) throw new Error(response.status);
        const items = await response.json();
        results.replaceChildren(...(items.length ? items.map((item) => {
          const button = node('button', { type: 'button' }, node('span', {}, node('strong', {}, item.nom), node('span', { class: 'muted' }, item.stock + ' en stock, expire le ' + item.expiration)), node('span', { class: 'nowrap num' }, money(item.prix)));
          button.addEventListener('click', () => add(item)); return button;
        }) : [node('p', {}, 'Aucun médicament vendable ne correspond. Vérifiez le nom ou le stock.')]));
      } catch (error) {
        if (error.name !== 'AbortError') results.replaceChildren(node('p', {}, 'La recherche ne répond pas. Vérifiez la connexion au serveur, puis réessayez.'));
        else return;
      }
      results.removeAttribute('aria-busy');
    }
    search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(find, 180); });
    search.addEventListener('keydown', (event) => {
      if (event.key === 'Enter') { event.preventDefault(); if (!results.hasAttribute('aria-busy')) { const first = $('button', results); if (first && search.value.trim()) first.click(); } }
      if (event.key === 'ArrowDown') { const first = $('button', results); if (first) { event.preventDefault(); first.focus(); } }
    });
    results.addEventListener('keydown', (event) => {
      const move = { ArrowDown: 'nextElementSibling', ArrowUp: 'previousElementSibling' }[event.key];
      if (move) { event.preventDefault(); (document.activeElement[move] || search).focus(); }
    });
    paid.addEventListener('input', () => { paidTouched = paid.value !== ''; refresh(); });
    given.addEventListener('input', refresh);
    draw(); find();
  }

  /* Achat : ajout et retrait de lignes */
  const purchase = $('#achat');
  if (purchase) {
    const lines = $('#lignes'), template = $('#ligne-modele');
    let index = lines.children.length;
    const sum = () => {
      let cents = 0;
      $$('tr', lines).forEach((tr) => { cents += (parse($('[name$="[prix_achat]"]', tr).value) || 0) * (parseInt($('[name$="[quantite]"]', tr).value, 10) || 0); });
      $('#total-achat').textContent = money(cents);
    };
    $('#ajouter-ligne').addEventListener('click', () => {
      const holder = document.createElement('tbody');
      holder.innerHTML = template.innerHTML.replaceAll('__I__', String(index++));
      lines.append(holder.firstElementChild); labelCells(lines.closest('table')); $('select', lines.lastElementChild).focus();
    });
    lines.addEventListener('click', (event) => {
      const button = event.target.closest('[data-remove]');
      if (button && lines.children.length > 1) { button.closest('tr').remove(); sum(); }
    });
    lines.addEventListener('input', sum); sum();
  }
})();
