(function () {
  'use strict';
  const root = document.documentElement;
  const $ = (selector, scope) => (scope || document).querySelector(selector);
  const $$ = (selector, scope) => Array.from((scope || document).querySelectorAll(selector));
  const store = (key, value) => { try { localStorage.setItem(key, value); } catch (e) { /* ignore */ } };

  /* Menu et theme */
  const fold = $('[data-nav-toggle]'), drawer = $('[data-drawer]');
  function setMenu(open) {
    document.body.classList.toggle('nav-open', open);
    if (drawer) drawer.setAttribute('aria-expanded', String(open));
    if (open) $('.nav a').focus({ preventScroll: true });
  }
  if (drawer) drawer.addEventListener('click', () => setMenu(!document.body.classList.contains('nav-open')));
  if (fold) {
    fold.setAttribute('aria-expanded', String(root.dataset.nav !== 'compact'));
    fold.addEventListener('click', () => {
      const compact = root.dataset.nav !== 'compact';
      if (compact) root.dataset.nav = 'compact'; else delete root.dataset.nav;
      fold.setAttribute('aria-expanded', String(!compact));
      store('gp-nav', compact ? 'compact' : 'large');
    });
  }
  document.addEventListener('click', (event) => {
    if (document.body.classList.contains('nav-open') && !event.target.closest('.nav, [data-drawer]')) setMenu(false);
    $$('.menu[open]').forEach((menu) => { if (!menu.contains(event.target)) menu.open = false; });
  });
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    setMenu(false); $$('.menu[open]').forEach((menu) => { menu.open = false; $('summary', menu).focus(); });
  });
  // Une liste de filtre s'applique des qu'on choisit.
  $$('.filters select').forEach((select) => select.addEventListener('change', () => select.form.requestSubmit()));
  $$('[data-theme-toggle]').forEach((button) => button.addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    store('gp-theme', root.dataset.theme);
  }));

  // Telephone : les filtres secondaires attendent derriere un bouton.
  $$('.filters').forEach((form) => {
    const extra = $$('label:not(.grow)', form);
    if (!$('.grow', form) || !extra.length) return;
    if (extra.some((label) => $('input, select', label).value)) { form.classList.add('open'); return; }
    const more = document.createElement('button');
    more.type = 'button'; more.className = 'btn more'; more.textContent = 'Plus de filtres';
    more.addEventListener('click', () => { form.classList.add('open'); $('input, select', extra[0]).focus(); });
    $('.grow', form).after(more);
  });
  // Mot de passe : verifier ce qu'on a tape.
  $$('input[type=password]').forEach((input) => {
    const wrap = document.createElement('span'), show = document.createElement('button');
    wrap.className = 'reveal'; show.type = 'button'; show.textContent = 'Voir'; show.setAttribute('aria-label', 'Voir le mot de passe');
    show.addEventListener('click', () => {
      const hidden = input.type === 'password';
      input.type = hidden ? 'text' : 'password'; show.textContent = hidden ? 'Cacher' : 'Voir';
      show.setAttribute('aria-label', hidden ? 'Cacher le mot de passe' : 'Voir le mot de passe');
    });
    const focused = document.activeElement === input;
    input.replaceWith(wrap); wrap.append(input, show); if (focused) input.focus();
    input.form.addEventListener('submit', () => { input.type = 'password'; });
  });

  /* Tableaux : intitules de colonne repris dans la vue mobile */
  function labelCells(table) {
    const heads = $$('thead th', table).map((th) => th.textContent.trim());
    $$('tbody tr', table).forEach((tr) => Array.from(tr.children).forEach((td, i) => {
      td.dataset.label = heads[i] || '';
      td.toggleAttribute('data-vide', td.textContent.trim() === '–');
    }));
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
    const search = $('#recherche'), results = $('#resultats'), basket = $('#panier');
    const paid = $('[name=montant_paye]', pos), given = $('#recu');
    const cart = new Map(JSON.parse(pos.dataset.panier).map((item) => [item.id, item]));
    const choice = (value) => $('[name=_choix][value=' + value + ']', pos), chosen = () => $('[name=_choix]:checked', pos).value;
    let timer = 0, controller = null, shown = [];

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
      const how = chosen();
      if (how === 'tout') paid.value = decimal(sum); else if (how === 'rien') paid.value = '0';
      const paidCents = parse(paid.value), tooMuch = paidCents !== null && paidCents > sum;
      paid.setCustomValidity(paidCents === null ? 'Saisissez un montant.' : tooMuch ? 'Ce montant dépasse le total.' : '');
      $('#montant').hidden = how !== 'partie'; $('#reglement').hidden = how === 'rien';
      const cash = $('[name=mode]', pos).value === 'especes';
      $('#monnaie-bloc').hidden = !cash;
      $('#reste').textContent = paidCents === null || !cart.size ? '' : tooMuch ? 'Ce montant dépasse le total.' : sum > paidCents ? 'Le client devra encore ' + money(sum - paidCents) + '.' : '';
      const givenCents = parse(given.value);
      $('#monnaie').textContent = !cash || givenCents === null || paidCents === null ? '' : givenCents >= paidCents ? 'Rendez ' + money(givenCents - paidCents) : 'Il manque ' + money(paidCents - givenCents);
      const count = Array.from(cart.values()).reduce((n, i) => n + i.quantite, 0);
      $('#barre-articles').textContent = count ? count + (count > 1 ? ' articles' : ' article') : 'Panier vide';
      $('#barre-total').textContent = money(sum);
      $('#panier-vide').hidden = cart.size > 0;
      $('button[type=submit]', pos).disabled = cart.size === 0;
      marks();
    }
    function marks() {
      shown.forEach(({ item, badge }) => { const inCart = cart.get(item.id); badge.hidden = !inCart; badge.textContent = inCart ? '×' + inCart.quantite : ''; });
    }
    function setQuantity(item, value, input, line) {
      item.quantite = Math.max(1, Math.min(item.stock, parseInt(value, 10) || 1));
      input.value = item.quantite; line.textContent = money(item.prix * item.quantite); refresh();
    }
    function draw() {
      basket.replaceChildren(...Array.from(cart.values()).map((item) => {
        const input = node('input', { type: 'number', name: 'quantites[' + item.id + ']', min: 1, max: item.stock, value: item.quantite, inputmode: 'numeric', 'aria-label': 'Quantité de ' + item.nom });
        const line = node('span', { class: 'line num' }, money(item.prix * item.quantite));
        const minus = node('button', { type: 'button', 'aria-label': 'Un de moins' }, '−'), plus = node('button', { type: 'button', 'aria-label': 'Un de plus' }, '+');
        const remove = node('button', { type: 'button', class: 'btn btn-row danger remove', 'aria-label': 'Retirer ' + item.nom }, 'Retirer');
        minus.addEventListener('click', () => setQuantity(item, item.quantite - 1, input, line));
        plus.addEventListener('click', () => setQuantity(item, item.quantite + 1, input, line));
        input.addEventListener('change', () => setQuantity(item, input.value, input, line));
        remove.addEventListener('click', () => { cart.delete(item.id); draw(); });
        return node('li', {}, node('input', { type: 'hidden', name: 'medicaments[]', value: item.id }),
          node('div', {}, node('strong', {}, item.nom), node('div', { class: 'muted small' }, money(item.prix) + ' la boîte')), line, node('span', { class: 'stepper' }, minus, input, plus), remove);
      }));
      refresh();
    }
    function add(item) {
      const current = cart.get(item.id);
      if (current) current.quantite = Math.min(item.stock, current.quantite + 1); else cart.set(item.id, Object.assign({ quantite: 1 }, item));
      draw();
      if (search.value) { search.value = ''; find(); if (matchMedia('(hover: hover)').matches) search.focus(); }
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
        shown = items.map((item) => {
          // « Paracetamol 500 mg » : le dosage passe sous le nom, comme sur une boite.
          const cut = /^(.*?\D)\s(\d.*)$/.exec(item.nom);
          const badge = node('span', { class: 'box-count' });
          const button = node('button', { type: 'button', class: 'box' + (item.bientot ? ' box-soon' : '') },
            node('span', { class: 'box-name' }, cut ? cut[1] : item.nom, ...(cut ? [' ', node('span', {}, cut[2])] : [])),
            node('span', { class: 'box-info' }, item.stock + ' en stock' + (item.bientot ? ', périme le ' + item.expiration : '')),
            node('span', { class: 'box-price num' }, money(item.prix)), badge);
          button.addEventListener('click', () => add(item));
          return { item, badge, button };
        });
        results.replaceChildren(...(shown.length ? shown.map((s) => s.button) : [node('p', {}, search.value.trim() ? 'Aucun médicament en stock ne porte ce nom. Vérifiez l’orthographe.' : 'Aucun médicament en stock. Enregistrez d’abord une livraison.')]));
        marks();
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
      const move = { ArrowDown: 'nextElementSibling', ArrowRight: 'nextElementSibling', ArrowUp: 'previousElementSibling', ArrowLeft: 'previousElementSibling' }[event.key];
      if (move) { event.preventDefault(); (document.activeElement[move] || search).focus(); }
    });
    paid.addEventListener('input', refresh); given.addEventListener('input', refresh);
    $('[name=mode]', pos).addEventListener('change', refresh);
    $$('[name=_choix]', pos).forEach((radio) => radio.addEventListener('change', () => {
      if (chosen() === 'partie') { paid.value = ''; $('#montant').hidden = false; paid.focus(); }
      refresh();
    }));
    // Formulaire refuse par le serveur : on retrouve le choix d'apres le montant.
    const before = parse(paid.value);
    if (before !== null && cart.size) choice(before === 0 ? 'rien' : before === total() ? 'tout' : 'partie').checked = true;
    draw(); find();

    // Le rappel du panier s'efface quand l'etape 2 ou 3 est a l'ecran.
    const bar = $('.till-bar'), visible = new Set();
    const watcher = new IntersectionObserver((entries) => {
      entries.forEach((e) => { if (e.isIntersecting) visible.add(e.target); else visible.delete(e.target); });
      bar.classList.toggle('off', visible.size > 0);
    }, { rootMargin: '0px 0px -160px 0px' });
    [$('#total'), $('#paiement')].forEach((element) => watcher.observe(element));

    const quick = $('[data-client]');
    if (quick) quick.addEventListener('submit', async (event) => {
      event.preventDefault();
      const problem = $('[data-error]', quick), button = $('[type=submit]', quick);
      problem.hidden = true; button.disabled = true;
      try {
        const response = await fetch(quick.action, { method: 'POST', body: new FormData(quick), headers: { Accept: 'application/json' } });
        if (response.redirected) { location.reload(); return; }
        const answer = await response.json();
        if (!response.ok) throw new Error(answer.erreur);
        const select = $('[name=client_id]', pos);
        select.append(new Option(answer.nom, answer.id, true, true));
        quick.closest('dialog').close(); quick.reset();
      } catch (error) {
        problem.textContent = error instanceof SyntaxError || error instanceof TypeError ? 'Le client n’a pas été ajouté. Vérifiez la connexion, puis réessayez.' : error.message;
        problem.hidden = false;
      }
      button.disabled = false;
    });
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
