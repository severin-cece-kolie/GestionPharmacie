<?php use App\Models\Vente; $form = new App\Core\Form($values, $errors); $addClient = $user->can('clients.gerer') ?>
<?php if (isset($errors['panier'])): ?><div class="notice notice-danger" role="alert"><?= icon('exclamation-triangle') ?><p><?= h($errors['panier']) ?></p></div><?php endif ?>
<form id="caisse" class="till" method="post" action="<?= h(url('ventes', ['action' => 'create'])) ?>" data-panier="<?= h(json_encode($cart)) ?>">
  <?= csrfField() ?><input type="hidden" name="jeton" value="<?= h($values['jeton']) ?>"><input type="hidden" name="total_affiche">
  <section class="till-shelf" aria-labelledby="etape-1">
    <h2 class="step" id="etape-1"><b>1</b>Choisissez les médicaments</h2>
    <span class="search-box"><?= icon('search') ?><input id="recherche" type="search" aria-label="Chercher un médicament" placeholder="Tapez un nom" autocomplete="off" enterkeyhint="search"></span>
    <div class="shelf" id="resultats" aria-label="Médicaments en vente"></div>
  </section>
  <div class="till-side stack">
    <section class="panel" aria-labelledby="etape-2"><div class="panel-head"><h2 class="step" id="etape-2"><b>2</b>Vérifiez les quantités</h2></div>
      <p class="till-empty" id="panier-vide">Le panier est vide. Touchez une boîte pour l'ajouter.</p>
      <ul class="basket" id="panier"></ul>
      <div class="panel-foot total"><span>Total</span><output id="total" class="num">0 GNF</output></div>
    </section>
    <section class="panel" id="paiement" aria-labelledby="etape-3"><div class="panel-head"><h2 class="step" id="etape-3"><b>3</b>Client et paiement</h2></div><div class="panel-body">
      <div class="with-button"><?= $form->select('client_id', 'Client', $clients, ['required' => true], 'Choisir un client') ?>
        <?php if ($addClient): ?><button class="btn" type="button" data-open="nouveau-client"><?= icon('person-plus') ?>Nouveau</button><?php endif ?></div>
      <?php if ($clients === []): ?><p class="help">Pour les clients de passage, créez une fiche « Client comptoir ».</p><?php endif ?>
      <fieldset class="field choice"><legend>Le client paie</legend><div>
        <label><input type="radio" name="_choix" value="tout" checked><span>Tout</span></label>
        <label><input type="radio" name="_choix" value="partie"><span>Une partie</span></label>
        <label><input type="radio" name="_choix" value="rien"><span>Plus tard</span></label></div></fieldset>
      <div id="montant" hidden><?= $form->money('montant_paye', 'Combien paie-t-il maintenant ?', ['required' => true]) ?></div>
      <p class="help" id="reste" aria-live="polite"></p>
      <div id="reglement"><?= $form->select('mode', 'Comment ?', Vente::MODES, ['required' => true]) ?>
        <div class="field" id="monnaie-bloc"><label for="recu">Billets reçus <span class="optional">pour calculer la monnaie</span></label><span class="input-suffix"><input id="recu" type="text" inputmode="decimal" autocomplete="off"><span>GNF</span></span><p class="change" id="monnaie" aria-live="polite"></p></div></div>
      <button class="btn btn-primary btn-big" type="submit"><?= icon('check-circle') ?>Enregistrer la vente</button>
    </div></section>
  </div>
  <div class="till-bar"><span><span id="barre-articles">Panier vide</span><strong id="barre-total" class="num">0 GNF</strong></span><a class="btn btn-primary" href="#etape-2">Voir le panier</a></div>
</form>
<?php if ($addClient): ?>
<dialog id="nouveau-client" aria-labelledby="nouveau-client-titre"><form method="post" action="<?= h(url('clients', ['action' => 'rapide'])) ?>" data-client><?= csrfField() ?>
  <h2 id="nouveau-client-titre">Nouveau client</h2><p class="muted">Votre panier est conservé.</p>
  <div class="field"><label for="nc-nom">Nom</label><input id="nc-nom" name="nom" type="text" required maxlength="100" autocomplete="off"></div>
  <div class="field"><label for="nc-tel">Téléphone</label><input id="nc-tel" name="telephone" type="tel" required maxlength="30" autocomplete="off"></div>
  <p class="field-error" role="alert" data-error hidden></p>
  <div class="form-actions"><button class="btn" type="button" data-close>Annuler</button><button class="btn btn-primary" type="submit">Ajouter le client</button></div></form></dialog>
<?php endif ?>
<noscript><div class="notice notice-warning"><p>La caisse a besoin de JavaScript. Activez-le dans le navigateur.</p></div></noscript>
