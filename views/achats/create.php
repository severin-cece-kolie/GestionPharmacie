<?php use App\Core\View; $form = new App\Core\Form($values, $errors) ?>
<?php if ($suppliers === [] || $products === []): ?><div class="notice notice-warning"><?= icon('exclamation-triangle') ?><p>Une livraison demande au moins un <a href="<?= h(url('fournisseurs')) ?>">fournisseur</a> et un <a href="<?= h(url('medicaments')) ?>">médicament</a> actifs.</p></div><?php endif ?>
<form id="achat" class="panel" method="post" action="<?= h(url('achats', ['action' => 'create'])) ?>"><?= csrfField() ?><input type="hidden" name="jeton" value="<?= h($values['jeton']) ?>">
  <div class="panel-body field-row"><?= $form->select('fournisseur_id', 'Fournisseur', $suppliers, ['required' => true], 'Choisir') ?><?= $form->input('numero_facture', 'Numéro de facture', 'text', ['maxlength' => 60]) ?><?= $form->input('date_achat', "Date de la livraison", 'date', ['required' => true]) ?></div>
  <?php if (isset($errors['lignes'])): ?><div class="panel-foot"><div class="notice notice-danger" role="alert"><p><?= h($errors['lignes']) ?></p></div></div><?php endif ?>
  <div class="table-wrap"><table class="cards"><thead><tr><th>Médicament</th><th>Numéro de lot</th><th>Expiration</th><th>Quantité</th><th>Prix d'achat unitaire</th><th></th></tr></thead>
  <tbody id="lignes"><?php foreach ($rows as $i => $row): ?><?= View::partial('achats/ligne', ['i' => $i, 'row' => $row, 'products' => $products]) ?><?php endforeach ?></tbody></table></div>
  <template id="ligne-modele"><?= View::partial('achats/ligne', ['i' => '__I__', 'row' => [], 'products' => $products]) ?></template>
  <div class="panel-foot"><button class="btn" type="button" id="ajouter-ligne"><?= icon('plus-lg') ?>Ajouter un médicament</button>
    <div class="total"><h2>Total</h2><output id="total-achat" class="num">0 GNF</output></div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Enregistrer la livraison</button><a class="btn" href="<?= h(url('achats')) ?>">Annuler</a></div></div>
</form>
