<?php require 'inc/app.php'; cap('Inici'); ?>
<section class="hero"><div class="neu" aria-hidden="true"></div><div class="container"><h1 class="col-lg-8">Benvinguts a Nunice!</h1> 
<p class="lead">On tenim les millors pistes de gel de Barcelona. Tria la teva hora, posa’t els patins i gaudeix.</p><a class="btn btn-nunice" href="activitats.php">Reserva ara</a></div></section>
<section class="franja">
<div class="container d-flex flex-wrap gap-3 justify-content-between align-items-center">
<h2 class="h4 m-0">Vols vindre a patinar pel teu compte?</h2><a class="btn btn-nunice" href="visita.php">Descobreix com</a></div></section>
<section class="banner">
  <img src="uploads/foto-inici.png" alt="Persones patinant sobre gel">
</section>
<section class="container pt-2 pb-5"><h2>Activitats destacades</h2><p>Surt de la rutina diària i desconnecta a les nostres pistes de gel!</p>
<?php targetes(array_slice((new ActivitatDAO)->tots(), 0, 3)); ?></section>
<section class="container"><div class="row g-4 align-items-center"><div class="col-md-5"><?= imatge('uploads/pistahieloinicio.jpg', 'Pista de gel', 'rounded-4') ?></div>
<div class="col-md-7"><h2>Vols saber com són les nostres pistes de gel autèntic?</h2><a class="btn btn-nunice" href="pistes.php">Veure les pistes</a></div></div></section>
<?php peu();
