<?php use App\Models\Vente; $form = new App\Core\Form($values, $errors) ?>
<div class="narrow stack">
  <dl class="figures"><div><dt>Total</dt><dd class="num"><?= h(formatMoney($sale['total_net'])) ?></dd></div><div><dt>Déjà payé</dt><dd class="num"><?= h(formatMoney($sale['montant_paye'])) ?></dd></div><div><dt>Reste</dt><dd class="num"><?= h(formatMoney($sale['reste'])) ?></dd></div></dl>
  <section class="panel"><div class="panel-head"><h2>Vente <?= h(Vente::numero($sale['id'])) ?>, <?= h($sale['client_nom']) ?></h2></div>
    <form class="panel-body" method="post" action="<?= h(url('ventes', ['action' => 'regler', 'id' => $sale['id']])) ?>"><?= csrfField() ?>
      <div class="field-row"><?= $form->money('montant_complementaire', 'Montant', ['required' => true]) ?><?= $form->select('mode', 'Mode de paiement', Vente::MODES, ['required' => true]) ?></div>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Encaisser</button><a class="btn" href="<?= h(url('ventes', ['action' => 'show', 'id' => $sale['id']])) ?>">Annuler</a></div>
    </form></section>
</div>
