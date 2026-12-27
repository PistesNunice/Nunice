<?php require 'inc/app.php'; $dao = new PistaDAO;
function llocMapa(string $u): string {
    if (preg_match('/!3d(-?[\d.]+)!4d(-?[\d.]+)/', $u, $m) || preg_match('/@(-?[\d.]+),(-?[\d.]+)/', $u, $m)) return "$m[1],$m[2]";
    if (preg_match('~/place/([^/?]+)|[?&](?:q|query)=([^&]+)~', $u, $m)) return urldecode($m[2] ?? $m[1]);
    return $u;
}
$TEXTOS = ['polar' => 'Una pista gran i lluminosa, amb llums blaves i blanques, flocs de neu gegants i animals polars que creen un ambient màgic.',
 'aurora' => 'Envoltada de decoracions de colors i llums que canvien constantment. Perfecta per a una experiència divertida.',
 'glaciar' => 'Una pista més petita i tranquil·la, decorada amb muntanyes nevades i figures de pingüins.'];
$una = isset($_GET['id']) ? $dao->un((int)$_GET['id']) : null;
cap($una['Nom'] ?? 'Pistes'); ?>
<?php if (!$una): ?><section class="hero"><div class="container"><h1>Les nostres pistes</h1></div></section><?php endif ?>
<div class="container py-4"><?php if ($una): ?><h1><?= e($una['Nom']) ?></h1><?php endif ?>
<?php foreach ($una ? [$una] : $dao->tots() as $i => $p):
  $text = ''; foreach ($TEXTOS as $k => $t) if (stripos($p['Nom'], $k) !== false) $text = $t; ?>
<div class="row g-4 py-4 align-items-center <?= $i % 2 ? 'flex-md-row-reverse' : '' ?>">
<div class="<?= $una ? 'col-12' : 'col-md-6' ?>"><?= imatge($p['Imatge_Pista'], $p['Nom'], 'gran rounded-4') ?></div>
<div class="<?= $una ? 'col-md-6' : 'col-md-6' ?>"><?php if (!$una) echo '<h2>'.e($p['Nom']).'</h2>'; ?><p><?= e($text) ?></p>
<p><strong>Capacitat:</strong> <?= (int)$p['Capacitat'] ?> persones<br><strong>Horari:</strong> <?= substr($p['Hora_Obertura'],0,5) ?> – <?= substr($p['Hora_Tancament'],0,5) ?><br><strong>Ubicació:</strong> <?= str_starts_with($p['Ubicacio'], 'https://') ? "<a href='".e($p['Ubicacio'])."' target='_blank' rel='noopener'>Veure a Google Maps</a>" : e($p['Ubicacio']) ?></p>
<?php if (!$una) echo "<a class='btn btn-nunice' href='pistes.php?id={$p['ID_Pista']}'>Més informació</a>"; ?></div>
<?php if ($una && $p['Ubicacio']): ?><div class="col-md-6"><iframe class="w-100 rounded-4" height="260" title="Mapa" loading="lazy" src="https://maps.google.com/maps?q=<?= urlencode(llocMapa($p['Ubicacio'])) ?>&output=embed"></iframe></div><?php endif ?>
</div><?php endforeach ?></div>
<?php peu();
