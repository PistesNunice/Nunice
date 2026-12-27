<?php require 'inc/app.php'; cap('La teva visita');
$lliure = 'activitats.php'; foreach ((new ActivitatDAO)->tots() as $a) if (stripos($a['Nom'], 'lliure') !== false) $lliure = 'reserva.php?activitat='.$a['ID_Activitat']; ?>
<section class="hero"><div class="container"><h1>La teva visita</h1><p class="lead">No saps ben bé què vols fer? Aquí descobriràs totes les opcions.</p></div></section>
<div class="container">
<style>
.tira{overflow:hidden;container-type:inline-size}
.tira-banda{display:flex;width:max-content;animation:desplaca 25s linear infinite}
.tira img{width:40cqw;height:220px;object-fit:cover;flex:none}
@keyframes desplaca{from{transform:translateX(-50%)}to{transform:translateX(0)}}
@media (max-width:576px){.tira img{width:75cqw;height:160px}}
@media (prefers-reduced-motion:reduce){.tira-banda{animation:none}}
</style>
<div class="tira rounded-4 my-4"><div class="tira-banda">
<?php for ($i = 0; $i < 6; $i++) echo "<img src='uploads/carrusel".($i % 3 + 1).".jpg' alt='".($i < 3 ? 'Patinatge a Nunice, foto '.($i + 1) : '')."'>"; ?>
</div></div>
<?php foreach ([['Pel teu compte', 'Escull una hora i llança’t a l’aventura a una de les nostres pistes!', 'Patinatge lliure', $lliure],
 ['D’una forma més original', 'Apunta’t a una activitat i gaudeix d’una experiència molt original!', 'Activitats', 'activitats.php'],
 ['Millorar les teves habilitats', 'Les classes per a principiants t’ajuden a endinsar-te al món del patinatge.', 'Veure classes', 'activitats.php']] as $i => [$t, $d, $b, $u]): ?>
<div class="row g-4 py-4 align-items-center <?= $i % 2 ? 'flex-md-row-reverse' : '' ?>">
<div class="col-md-6"><?= imatge('uploads/latevavisita'.($i + 1).'.jpg', $t, 'gran rounded-4') ?></div>
<div class="col-md-6"><h2><?= $t ?></h2><p><?= $d ?></p><a class="btn btn-nunice" href="<?= $u ?>"><?= $b ?></a></div>
</div>
<?php endforeach ?>
</div>
<?php peu();
