<?php use App\Models\Vente; $form = new App\Core\Form($values, $errors) ?>
<?php if (isset($errors['panier'])): ?><div class="notice notice-danger" role="alert"><?= icon('exclamation-triangle') ?><p><?= h($errors['panier']) ?></p></div><?php endif ?>
<?php if ($clients === []): ?><div class="notice notice-warning"><?= icon('people') ?><p>Une vente doit être rattachée à un client. <a href="<?= h(url('clients', ['action' => 'create'])) ?>">Ajoutez un premier client</a>, par exemple « Client comptoir ».</p></div><?php endif ?>
<form id="caisse" class="cols" method="post" action="<?= h(url('ventes', ['action' => 'create'])) ?>" data-panier="<?= h(json_encode($cart)) ?>">
  <?= csrfField() ?><input type="hidden" name="jeton" value="<?= h($values['jeton']) ?>"><input type="hidden" name="total_affiche">
  <div class="c7 stack">
    <section class="panel">
      <div class="panel-body"><label class="sr-only" for="recherche">Chercher un médicament</label><span class="search-box"><?= icon('search') ?><input id="recherche" type="search" placeholder="Nom du médicament, puis Entrée" autocomplete="off" autofocus></span></div>
      <div class="results" id="resultats" aria-label="Résultats"></div>
    </section>
    <section class="panel"><div class="panel-head"><h2>Panier</h2></div>
      <div class="empty" id="panier-vide"><?= icon('cart3') ?><p><strong>Le panier est vide</strong>Cherchez un médicament ci-dessus pour l'ajouter.</p></div>
      <table class="cards" hidden><thead><tr><th>Médicament</th><th>Quantité</th><th class="right">Total</th><th></th></tr></thead><tbody id="panier"></tbody></table>
    </section>
  </div>
  <section class="panel c5"><div class="panel-body">
    <div class="total"><h2>Total</h2><output id="total" class="num">0 GNF</output></div><br>
    <?= $form->select('client_id', 'Client', $clients, ['required' => true], 'Choisir un client') ?>
    <div class="field-row"><?= $form->select('mode', 'Mode de paiement', Vente::MODES, ['required' => true]) ?>
    <?= $form->money('montant_paye', 'Montant payé', ['required' => true]) ?></div>
    <p class="help" id="reste" aria-live="polite"></p>
    <div class="field"><label for="recu">Somme reçue <span class="optional">pour calculer la monnaie</span></label><span class="input-suffix"><input id="recu" type="text" inputmode="decimal" autocomplete="off"><span>GNF</span></span><p class="help" id="monnaie" aria-live="polite"></p></div>
    <div class="form-actions"><button class="btn btn-primary" type="submit"><?= icon('check-circle') ?>Enregistrer la vente</button><a class="btn" href="<?= h(url('ventes')) ?>">Annuler</a></div>
  </div></section>
</form>
<noscript><div class="notice notice-warning"><p>La caisse a besoin de JavaScript. Activez-le dans le navigateur.</p></div></noscript>
