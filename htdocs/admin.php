<?php require 'inc/app.php'; exigirLogin(); if (!esAdmin()) anar('index.php', 'Només per a administradors.', 'danger');
$DAOS = ['activitat' => new ActivitatDAO, 'pista' => new PistaDAO, 'reserva' => new ReservaDAO, 'usuari' => new UsuariDAO];
accio(function () use ($DAOS) {
    $t = net('tipus'); $id = (int)net('id'); cal(isset($DAOS[$t]), 'Operació no vàlida.');
    if (net('op') === 'rol') {
        $rol = net('rol');
        cal($t === 'usuari' && in_array($rol, ['usuari', 'admin'], true), 'Rol no vàlid.');
        cal($id !== (int)$_SESSION['uid'], 'No pots canviar el teu propi rol.');
        $DAOS['usuari']->desar(['Rol' => $rol], $id);
    } elseif (net('op') === 'esborrar') {
        cal(!($t === 'usuari' && $id === (int)$_SESSION['uid']), 'No et pots eliminar a tu.');
        $DAOS[$t]->esborrar($id);
    } elseif ($t === 'pista') desarPista($id);
    elseif ($t === 'activitat') desarActivitat($id);
    else cal(false, 'Operació no vàlida.');
    anar("admin.php?tab=$t", 'Operació feta correctament.');
});
function boto(string $t, int $id): string {
    return "<form method='post' class='d-inline' data-confirm='Segur que ho vols eliminar?'>".csrf()."<input type='hidden' name='op' value='esborrar'><input type='hidden' name='tipus' value='$t'><input type='hidden' name='id' value='$id'><button class='btn btn-sm btn-outline-danger'>Eliminar</button></form>";
}
function triaRol(array $u): string {
    $admin = in_array($u['Rol'], ['admin', 'administrador'], true);
    return "<form method='post' class='d-inline-flex gap-2 me-2'>".csrf()."<input type='hidden' name='op' value='rol'><input type='hidden' name='tipus' value='usuari'><input type='hidden' name='id' value='{$u['ID_Usuari']}'><select class='form-select form-select-sm' name='rol' aria-label='Rol'><option value='usuari'>Usuari</option><option value='admin'".($admin ? ' selected' : '').">Administrador</option></select><button class='btn btn-sm btn-outline-primary'>Desar</button></form>";
}
cap('Administració'); $f = $_GET['form'] ?? ''; $id = (int)($_GET['id'] ?? 0); ?>
<section class="hero"><div class="container"><h1>Panell d’administració</h1></div></section>
<div class="container py-4">
<?php $APARTATS = ['activitat' => 'Activitats', 'pista' => 'Pistes', 'usuari' => 'Usuaris', 'reserva' => 'Reserves'];
$tab = $_GET['tab'] ?? $_GET['form'] ?? 'activitat'; if (!isset($APARTATS[$tab])) $tab = 'activitat'; ?>
<ul class="nav nav-pills apartats justify-content-center gap-2 my-4">
<?php foreach ($APARTATS as $k => $nom) echo "<li class='nav-item'><a class='nav-link".($k === $tab ? " active' aria-current='page" : '')."' href='admin.php?tab=$k'>$nom</a></li>"; ?>
</ul>
<?php if ($tab === 'activitat' || $tab === 'pista'): ?><p><a class="btn btn-nunice" href="?form=<?= $tab ?>">Crear <?= $tab ?></a></p><?php endif ?>
<?php if ($f === 'activitat' || $f === 'pista'): $x = $id ? $DAOS[$f]->un($id) : []; ?>
<form method="post" enctype="multipart/form-data" class="caixa col-lg-7 mb-4"><?= csrf() ?><input type="hidden" name="tipus" value="<?= $f ?>"><input type="hidden" name="id" value="<?= $id ?>">
<h2><?= $id ? 'Editar' : 'Crear' ?> <?= $f ?></h2>
<?php echo camp('nom', 'Nom', $x['Nom'] ?? '');
if ($f === 'pista') echo camp('capacitat', 'Capacitat', $x['Capacitat'] ?? '', 'number', "min='1' required").camp('obre', 'Obertura', substr($x['Hora_Obertura'] ?? '', 0, 5), 'time').camp('tanca', 'Tancament', substr($x['Hora_Tancament'] ?? '', 0, 5), 'time').camp('ubicacio', 'Ubicació (adreça)', $x['Ubicacio'] ?? '');
else { echo camp('capacitat', 'Capacitat màxima', $x['Capacitat_Maxima'] ?? '', 'number', "min='1' required");
 echo camp('preu', 'Preu per persona (€)', $x['Preu'] ?? '', 'number', "min='0' max='9999' step='0.01' required");
 echo "<label class='form-label w-100'>Dies i hores (un dia per línia, ex: 27/12/2026 18:00, 20:00)<textarea class='form-control' name='horaris' rows='5' required>".e($id ? textHoraris($DAOS[$f]->horaris($id)) : '')."</textarea></label>";
 echo "<label class='form-label w-100'>Descripció<textarea class='form-control' name='descripcio'>".e($x['Descripcio'] ?? '')."</textarea></label><label class='form-label w-100'>Pista<select class='form-select' name='pista' required>";
 foreach ($DAOS['pista']->tots() as $p) echo "<option value='{$p['ID_Pista']}'".(($x['ID_Pista'] ?? 0) == $p['ID_Pista'] ? ' selected' : '').">".e($p['Nom'])."</option>"; echo '</select></label>'; }
echo camp('imatge', 'Imatge', '', 'file', "accept='image/jpeg,image/png,image/webp'"); ?><button class="btn btn-nunice">Desar</button></form>
<?php endif;
$PK = ['activitat' => 'ID_Activitat', 'pista' => 'ID_Pista', 'usuari' => 'ID_Usuari'];
if (isset($PK[$tab])) { $t = $tab; $pk = $PK[$t];
  echo "<h2 class='h3 mt-4'>".$APARTATS[$t]."</h2><table class='table align-middle'>";
  foreach ($DAOS[$t]->tots() as $x) echo '<tr><td>'.e($x['Nom']).'</td><td class="text-end">'.($t === 'usuari' ? triaRol($x) : '').($t !== 'usuari' ? "<a class='btn btn-sm btn-outline-primary' href='?form=$t&id={$x[$pk]}'>Editar</a> " : '').boto($t, $x[$pk]).'</td></tr>';
  echo '</table>';
} ?>
<?php if ($tab === 'reserva'): ?>
<h2 class="h3 mt-4">Reserves</h2><div class="table-responsive"><table class="table"><tr><th>Usuari</th><th>Activitat</th><th>Pista</th><th>Hora</th><th>Persones</th><th></th></tr>
<?php foreach ($DAOS['reserva']->llista() as $r) echo '<tr><td>'.e($r['Usuari']).'</td><td>'.e($r['Activitat']).'</td><td>'.e($r['Pista']).'</td><td>'.date('d/m/Y H:i', strtotime($r['Hora_Inici'])).'</td><td>'.(int)$r['Num_Persones']."</td><td><a class='btn btn-sm btn-outline-primary' href='reserva.php?editar={$r['ID_Reserva']}'>Editar</a> ".boto('reserva', $r['ID_Reserva']).'</td></tr>'; ?>
</table></div>
<?php endif ?>
</div>
<?php peu();
