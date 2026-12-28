<?php
/** Ventes par jour. @var array<string,array{ca:string,ventes:int}> $daily */
$width = 720; $height = 210; $left = 52; $bottom = 24; $top = 8;
$max = max(array_map(static fn (array $d): float => (float) $d['ca'], $daily));
$step = 1.0;
if ($max > 0) {
    $power = 10 ** floor(log10($max / 4));
    foreach ([1, 2, 2.5, 5, 10] as $factor) {
        if ($factor * $power * 4 >= $max) {
            $step = $factor * $power;
            break;
        }
    }
}
$plot = $height - $bottom - $top;
$slot = ($width - $left) / count($daily);
$bar = min(26, max(1, $slot - 2));
$short = static fn (float $v): string => $v >= 1e6 ? str_replace('.', ',', (string) round($v / 1e6, 2)) . ' M' : ($v >= 1e3 ? str_replace('.', ',', (string) round($v / 1e3, 1)) . ' k' : (string) round($v, 1));
$every = (int) ceil(count($daily) / 8);
$index = 0;
?>
<div class="chart">
  <svg viewBox="0 0 <?= $width ?> <?= $height ?>" role="group" aria-label="Chiffre d'affaires par jour, en GNF">
    <?php for ($i = 0; $i <= 4; $i++): $y = $top + $plot - $plot * $i / 4; ?>
    <line class="grid" x1="<?= $left ?>" x2="<?= $width ?>" y1="<?= round($y, 1) ?>" y2="<?= round($y, 1) ?>"/>
    <?php if ($max > 0 || $i === 0): ?><text x="<?= $left - 8 ?>" y="<?= round($y + 4, 1) ?>" text-anchor="end"><?= h($i === 0 ? '0' : $short($step * $i)) ?></text><?php endif ?>
    <?php endfor ?>
    <?php foreach ($daily as $day => $d):
        $x = $left + $slot * $index + ($slot - $bar) / 2;
        $size = $max > 0 ? $plot * (float) $d['ca'] / ($step * 4) : 0;
        $r = min(4, $size, $bar / 2);
        $base = $top + $plot;
        $tip = formatDateValue($day) . "\n" . formatMoney($d['ca']) . "\n" . $d['ventes'] . ' vente' . ($d['ventes'] > 1 ? 's' : '');
    ?>
    <g tabindex="<?= count($daily) <= 31 ? 0 : -1 ?>" data-tip="<?= h($tip) ?>" role="img" aria-label="<?= h(str_replace("\n", ', ', $tip)) ?>">
      <rect class="hit" x="<?= round($left + $slot * $index, 2) ?>" y="<?= $top ?>" width="<?= round($slot, 2) ?>" height="<?= $plot ?>"/>
      <path class="col" d="M<?= round($x, 2) ?> <?= $base ?>v<?= round(-($size - $r), 2) ?>q0 <?= round(-$r, 2) ?> <?= round($r, 2) ?> <?= round(-$r, 2) ?>h<?= round($bar - 2 * $r, 2) ?>q<?= round($r, 2) ?> 0 <?= round($r, 2) ?> <?= round($r, 2) ?>v<?= round($size - $r, 2) ?>z"/>
    </g>
    <?php if ($index % $every === 0): ?><text x="<?= round($left + $slot * ($index + .5), 1) ?>" y="<?= $height - 6 ?>" text-anchor="middle"><?= h(date('d/m', strtotime($day))) ?></text><?php endif ?>
    <?php $index++; endforeach ?>
  </svg>
</div>
<details class="data"><summary>Voir les chiffres en tableau</summary>
  <table><thead><tr><th>Jour</th><th class="right">Ventes</th><th class="right">Chiffre d'affaires</th></tr></thead><tbody>
  <?php foreach ($daily as $day => $d): ?><tr><td><?= h(formatDateValue($day)) ?></td><td class="right"><?= h($d['ventes']) ?></td><td class="right"><?= h(formatMoney($d['ca'])) ?></td></tr><?php endforeach ?>
  </tbody></table>
</details>
