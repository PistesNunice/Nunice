<?php require 'inc/app.php'; $u = exigirLogin(); $res = new ReservaDAO; $acts = new ActivitatDAO;
$r = isset($_GET['editar']) ? $res->un((int)$_GET['editar']) : null;
if ($r && $r['ID_Usuari'] != $u['ID_Usuari'] && !esAdmin()) anar('compte.php', 'No tens permís.', 'danger');
$a = $acts->un((int)($r['ID_Activitat'] ?? $_GET['activitat'] ?? 0)) ?? anar('activitats.php', 'Tria una activitat.', 'warning');
accio(function () use ($u, $a, $r) {
    reservar((int)($r['ID_Usuari'] ?? $u['ID_Usuari']), (int)$a['ID_Activitat'], net('hora'), (int)net('persones'), (int)($r['ID_Reserva'] ?? 0));
    anar('compte.php', 'Reserva confirmada! Vine 15 minuts abans, porta guants (o lloga’ls) i gaudeix.');
});
cap('Reserva'); $n = (int)($r['Num_Persones'] ?? 1); ?>
<div class="container py-4"><h1>Reserva d’activitat</h1><form method="post" class="row g-4"><?= csrf() ?>
<div class="col-md-7"><h2 class="h4"><?= e($a['Nom']) ?></h2><?= camp('persones', 'Persones (1 a 10)', $n, 'number', "id='persones' min='1' max='10' data-preu='".(float)$a['Preu']."' required") ?>
<fieldset class="mb-3"><legend class="fs-6">Tria el dia i l’hora</legend>
<?php $i = 0; foreach (perDies(futurs($acts->horaris($a['ID_Activitat']))) as $dia => $hores) {
 $actual = substr($r['Hora_Inici'] ?? '', 0, 16);
 $obert = ($actual ? str_starts_with($actual, "$dia ") : $i === 0) ? 'open' : '';
 echo "<details class='dia' $obert><summary>".nomDia($dia)."</summary><div class='hores'>";
 foreach ($hores as $h) { $v = "$dia $h"; $on = $v === $actual ? 'checked' : ''; $i++;
  echo "<input class='btn-check' type='radio' name='hora' id='h$i' value='$v' data-text='".nomDia($dia)." a les $h' required $on><label class='btn' for='h$i'>$h</label>"; }
 echo '</div></details>'; }
if (!$i) echo '<p>No hi ha horaris disponibles.</p>'; ?></fieldset>
</div>
<div class="col-md-5"><div class="caixa"><h2 class="h4">Resum</h2><p><?= euros((float)$a['Preu']) ?> € per persona</p><p class="fs-3">Total: <span id="total"><?= euros($n * (float)$a['Preu']) ?></span> €</p>
<p id="triat" class="fw-semibold">Encara no has triat cap hora</p>
<button class="btn btn-nunice w-100">Reservar</button></div></div></form></div>
<?php peu();
