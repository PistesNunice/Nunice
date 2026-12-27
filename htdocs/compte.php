<?php require 'inc/app.php'; $dao = new UsuariDAO; $res = new ReservaDAO; $u = usuari();
accio(function () use ($dao, $res, $u) {
    $op = net('op');
	if ($op === 'login') {
    $x = $dao->perLogin(net('usuari'));

    cal($x && password_verify($_POST['pass'] ?? '', $x['Contrasenya']), 'Usuari o contrasenya incorrectes.');

    session_regenerate_id(true);
    $_SESSION['uid'] = $x['ID_Usuari'];

    // Recuperar la pàgina que volia visitar abans d'iniciar sessió
    $destinacio = $_SESSION['despres_login'] ?? 'compte.php';

    unset($_SESSION['despres_login']);

    anar($destinacio, 'Hola de nou!');
	}
    if ($op === 'registre') { $id = desarUsuari(); session_regenerate_id(true); $_SESSION['uid'] = $id; anar('compte.php', 'Compte creat.'); }
    cal($u !== null, 'Inicia sessió.');
    if ($op === 'sortir') { $_SESSION = []; session_regenerate_id(true); anar('index.php', 'Sessió tancada.'); }
    if ($op === 'esborrar_compte') { esborrarCompte($u); $_SESSION = []; session_regenerate_id(true); anar('index.php', 'El teu compte s’ha esborrat.'); }
    if ($op === 'perfil') { desarUsuari($u['ID_Usuari']); anar('compte.php', 'Dades actualitzades.'); }
    if ($op === 'cancel') {
        $r = $res->un((int)net('id')); cal($r && ($r['ID_Usuari'] == $u['ID_Usuari'] || esAdmin()), 'No tens permís.');
        $res->esborrar($r['ID_Reserva']); anar('compte.php', 'Reserva cancel·lada.');
    }
});
cap('El meu compte'); $pw = "minlength='8' maxlength='50' pattern='(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+' title='Majúscula, minúscula i número'"; ?>
<?php if ($u): ?><section class="hero"><div class="container"><h1>Benvingut/da, <?= e($u['Nom']) ?></h1></div></section><?php endif ?>
<div class="container py-4">
<?php if (!$u): $reg = ($_POST['op'] ?? '') === 'registre'; ?>
<div class="row align-items-center g-4"><div class="col-md-6">
<div class="acces">

  <h1 class="h2 mt-2">El teu compte</h1>
  <ul class="nav nav-pills nav-justified my-3">
    <li class="nav-item"><button type="button" class="nav-link <?= $reg ? '' : 'active' ?>" data-bs-toggle="pill" data-bs-target="#login">Inicia sessió</button></li>
    <li class="nav-item"><button type="button" class="nav-link <?= $reg ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#registre">Crea un compte</button></li>
  </ul>
  <div class="tab-content">
    <form method="post" id="login" class="tab-pane <?= $reg ? '' : 'show active' ?>"><?= csrf() ?><input type="hidden" name="op" value="login">
      <?= camp('usuari', 'Usuari o correu') . camp('pass', 'Contrasenya', '', 'password') ?>
      <button class="btn btn-nunice w-100">Entrar</button>
    </form>
    <form method="post" id="registre" class="tab-pane <?= $reg ? 'show active' : '' ?>"><?= csrf() ?><input type="hidden" name="op" value="registre">
      <?= camp('nom', 'Nom', '', 'text', "required minlength='3' maxlength='50'") . camp('email', 'Correu', '', 'email') . camp('pass', 'Contrasenya', '', 'password', "required $pw") ?>
      <button class="btn btn-nunice w-100">Registrar-me</button>
    </form>
  </div>
</div>
</div>
<div class="col-md-6 text-center">
  <svg class="patinadora" viewBox="0 0 240 220" aria-hidden="true">
    <ellipse cx="120" cy="200" rx="110" ry="12" fill="#91c4f2" opacity=".4"/>
    <g fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-width="12">
      <path d="M115 125L135 155L125 185M115 125L75 145L40 135" stroke="#0c0d4d"/>
      <path d="M140 75L115 125" stroke="#a14d9f" stroke-width="22"/>
      <path d="M137 85L175 100L200 85M137 85L100 90L75 70" stroke="#a14d9f"/>
      <path d="M108 195H147M30 120L42 153" stroke="#91c4f2" stroke-width="5"/>
    </g>
    <circle cx="153" cy="48" r="19" fill="#f2c7a5"/>
    <path d="M134 47Q138 20 162 30Q172 36 171 45Z" fill="#0c0d4d"/>
  </svg>
</div></div>
    
<?php else: ?><h2 class="h3 mt-4">Les meves reserves</h2>
<?php $meves = $res->llista($u['ID_Usuari']); if (!$meves) echo "<p>Encara no tens reserves. <a href='activitats.php'>Tria una activitat</a>.</p>"; ?>
<div class="row g-3"><?php foreach ($meves as $r): ?><div class="col-md-4"><div class="caixa"><h3><?= e($r['Activitat']) ?></h3>
<p><?= e($r['Pista']) ?>, <?= nomDia($r['Hora_Inici']) ?>, <?= substr($r['Hora_Inici'],11,5) ?> h, <?= (int)$r['Num_Persones'] ?> persones</p><a class="btn btn-sm btn-outline-primary" href="reserva.php?editar=<?= $r['ID_Reserva'] ?>">Modificar</a>
<form method="post" class="d-inline" data-confirm="Cancel·lar la reserva?"><?= csrf() ?><input type="hidden" name="op" value="cancel"><input type="hidden" name="id" value="<?= $r['ID_Reserva'] ?>"><button class="btn btn-sm btn-outline-danger">Cancel·lar</button></form></div></div><?php endforeach ?></div>
<form method="post" class="col-md-6 mt-5"><?= csrf() ?><input type="hidden" name="op" value="perfil"><h2 class="h3">Dades personals</h2>
<?= camp('nom', 'Nom', $u['Nom']) . camp('email', 'Correu', $u['Email'], 'email') . camp('pass', 'Nova contrasenya (opcional)', '', 'password', $pw) ?><button class="btn btn-nunice">Desar</button></form>
<div class="d-flex flex-wrap gap-2 mt-4">
<form method="post"><?= csrf() ?><input type="hidden" name="op" value="sortir"><button class="btn btn-outline-primary">Tancar sessió</button></form>
<form method="post" data-confirm="Segur que vols esborrar el teu compte? També s’esborraran les teves reserves i no es podrà desfer."><?= csrf() ?><input type="hidden" name="op" value="esborrar_compte"><button class="btn btn-danger">Esborrar el compte</button></form>
</div>
<?php endif ?></div>
<?php peu();
