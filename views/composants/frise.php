<?php
/** @var array<string,array{lots:int,unites:int}> $timeline */
$steps = [
    'expire' => ['Périmés, à retirer', 'e1', 'expire'],
    'j30' => ['Sous 30 jours', 'e2', ''],
    'j90' => ['1 à 3 mois', 'e3', ''],
    'j180' => ['3 à 6 mois', 'e4', ''],
    'au_dela' => ['Plus de 6 mois', 'e5', ''],
];
$total = max(1, array_sum(array_column($timeline, 'unites')));
$href = $user->can('stocks.voir') ? url('stocks') : url('produits_expires');
?>
<ul class="expiry">
  <?php foreach ($steps as $key => [$label, $class]): $step = $timeline[$key]; ?>
  <li class="<?= $class ?> w<?= max(1, (int) round(5 * $step['unites'] / $total)) ?><?= $step['unites'] === 0 ? ' none' : '' ?>">
    <a href="<?= h($key === 'expire' ? url('produits_expires') : $href) ?>"><i></i><b class="num"><?= h(formatNumber($step['unites'])) ?></b><span><?= h($label) ?></span></a>
  </li>
  <?php endforeach ?>
</ul>
