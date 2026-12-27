<?php require 'inc/app.php'; $dao = new ActivitatDAO;
$a = isset($_GET['id']) ? $dao->un((int)$_GET['id']) : null;
cap($a['Nom'] ?? 'Activitats');
if (!$a):

    $cerca = $_GET['cerca'] ?? '';
    $categoria = $_GET['categoria'] ?? '';

    $tots = $dao->filtrar($cerca, $categoria);

?>
<section class="hero"><div class="container"><h1>Activitats</h1></div></section>
<div class="container py-4">

    <form method="GET" action="activitats.php" class="row g-3 mb-4">

        <!-- Buscador -->
        <div class="col-md-5">
            <input
                type="text"
                name="cerca"
                class="form-control"
                placeholder="Buscar activitat..."
                value="<?= e($cerca) ?>"
            >
        </div>

        <!-- Categorías -->
        <div class="col-md-5">
            <select name="categoria" class="form-select">

                <option value="">Totes les activitats</option>

                <option value="lliure"
                    <?= $categoria === 'lliure' ? 'selected' : '' ?>>
                    Patinatge lliure
                </option>

                <option value="aprenentatge"
                    <?= $categoria === 'aprenentatge' ? 'selected' : '' ?>>
                    Aprenentatge
                </option>

                <option value="jocs"
                    <?= $categoria === 'jocs' ? 'selected' : '' ?>>
                    Jocs sobre gel
                </option>

            </select>
        </div>

        <!-- Botón -->
        <div class="col-md-2">
            <button type="submit" class="btn btn-nunice w-100">
                Filtrar
            </button>
        </div>

    </form>

    <?php targetes($tots) ?>

</div>
<?php else: $p = (new PistaDAO)->un($a['ID_Pista']); ?>
<div class="container py-4"><h1><?= e($a['Nom']) ?></h1><?= imatge($a['Imatge_Activitat'], $a['Nom'], 'gran rounded-4') ?>
<div class="row g-4 mt-1"><div class="col-md-7"><p class="lead"><?= e($a['Descripcio']) ?></p><h2 class="h4">Horaris</h2>
<ul><?php foreach (perDies(futurs($dao->horaris($a['ID_Activitat']))) as $dia => $hores) echo '<li><strong>'.nomDia($dia).':</strong> '.e(implode(', ', $hores)).'</li>'; ?></ul>
<a class="btn btn-nunice" href="reserva.php?activitat=<?= $a['ID_Activitat'] ?>">Reservar</a></div>
<div class="col-md-5"><div class="caixa"><h2 class="h4">Ubicació: <a href="pistes.php?id=<?= $p['ID_Pista'] ?>"><?= e($p['Nom']) ?></a></h2><p class="m-0">Aforament: <?= (int)$a['Capacitat_Maxima'] ?> persones</p><p class="m-0">Preu: <?= euros((float)$a['Preu']) ?> € per persona</p></div></div></div></div>
<?php endif; peu();
