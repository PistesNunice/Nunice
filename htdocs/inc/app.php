<?php // Inici comú: sessió, seguretat i plantilla (presentació)
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']); session_start();
require __DIR__.'/../config.php'; require __DIR__.'/../persistencia/dao.php'; require __DIR__.'/../negoci/serveis.php';
set_exception_handler(function ($e) { error_log($e); http_response_code(500); echo 'Hi ha hagut un error. Torna-ho a provar més tard.'; });
function e($t): string { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); } // contra XSS
function usuari(): ?array { return isset($_SESSION['uid']) ? (new UsuariDAO)->un($_SESSION['uid']) : null; }
function esAdmin(): bool { return in_array(usuari()['Rol'] ?? '', ['admin', 'administrador'], true); }
function anar(string $url, string $msg = '', string $tipus = 'success'): never {
    if ($msg) $_SESSION['flash'] = [$tipus, $msg]; header("Location: $url"); exit;
}
function exigirLogin(): array {
    $u = usuari();

    if ($u) return $u;

    $destinacio = $_SERVER['REQUEST_URI'] ?? 'index.php';

    if (!str_starts_with($destinacio, '/') || str_starts_with($destinacio, '//')) {
        $destinacio = 'index.php';
    }

    $_SESSION['despres_login'] = $destinacio;

    anar('compte.php', 'Inicia sessió per continuar.', 'warning');
}
function csrf(): string { $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">'; }
function accio(callable $f): void { // executa un POST i mostra el resultat
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) anar('index.php', 'La sessió ha caducat.', 'danger');
    try { $f(); }
    catch (DomainException $ex) { $_SESSION['flash'] = ['danger', $ex->getMessage()]; }
    catch (PDOException $ex) { error_log($ex); $_SESSION['flash'] = ['danger', $ex->getCode() === '23000' ? 'No es pot fer: hi ha dades relacionades o repetides.' : 'Error a la base de dades.']; }
}
function camp(string $nom, string $etiqueta, $valor = '', string $tipus = 'text', string $extra = 'required'): string {
    return "<label class='form-label w-100 mb-3'>$etiqueta<input class='form-control mt-1' type='$tipus' name='$nom' value='".e($valor)."' $extra></label>";
}
function imatge(?string $src, string $alt, string $cls = ''): string {
    return $src ? "<img class='foto $cls' src='".e($src)."' alt='".e($alt)."'>" : "<div class='foto gel $cls' role='img' aria-label='".e($alt)."'></div>";
}
function targetes(array $llista): void {
    if (!$llista) echo '<p>Encara no hi ha activitats.</p>';
    echo '<div class="row g-4">';
    foreach ($llista as $a) echo "<div class='col-md-4'><a class='targeta' href='activitats.php?id={$a['ID_Activitat']}'>".imatge($a['Imatge_Activitat'], $a['Nom'])."<div class='p-3'><h3>".e($a['Nom'])."</h3><p>".e($a['Descripcio'])."</p></div></a></div>";
    echo '</div>';
}
function cap(string $titol): void { ?>
<!doctype html><html lang="ca"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titol) ?> | Nunice</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Quattrocento:wght@400;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet"></head><body>
<nav class="navbar navbar-expand-md navbar-dark">
<div class="container">

    <a class="navbar-brand" href="index.php">
        <img src="assets/logo.png" alt="Logo Nunice" class="logo-header">
    </a>

    <button class="navbar-toggler" data-bs-toggle="collapse"
        data-bs-target="#menu" type="button" aria-controls="menu" aria-expanded="false" aria-label="Menú">
        <span class="navbar-toggler-icon"></span>
    </button>

<div class="collapse navbar-collapse" id="menu"><ul class="navbar-nav ms-auto">
<?php foreach (['index.php' => 'Inici', 'activitats.php' => 'Activitats', 'pistes.php' => 'Pistes', 'visita.php' => 'La teva visita', 'compte.php' => usuari() ? 'El meu compte' : 'Entra'] + (esAdmin() ? ['admin.php' => 'Administració'] : []) as $u => $t)
    echo "<li class='nav-item'><a class='nav-link".($u === 'compte.php' ? ' nav-compte' : '')."' href='$u'".($u === 'compte.php' ? " aria-label='$t' title='$t'><i class='bi bi-person-circle fs-2' aria-hidden='true'></i>" : ">$t")."</a></li>"; ?>
</ul></div></div></nav><main>
<?php if ($f = $_SESSION['flash'] ?? null) { unset($_SESSION['flash']); echo "<div class='container mt-3'><div class='alert alert-{$f[0]}' role='alert'>".e($f[1])."</div></div>"; }
}
function peu(): void { ?>
</main>

<footer class="footer-nunice">
    <div class="container">

        <div class="row gy-4 align-items-center">

            <!-- LOGO -->
            <div class="col-md-4 footer-marca text-center">
                <a href="index.php">
                    <img src="assets/logo.png"
                         alt="Logo Nunice"
                         class="logo-footer">
                </a>
            </div>

            <!-- CONTACTE -->
            <div class="col-md-4 footer-contacte">

                <h5>Contacte</h5>

                <div>
                    <div class="footer-contingut">
                        <p>
                            <i class="bi bi-envelope"></i>
                            <a href="mailto:Nunice@gmail.com">Nunice@gmail.com</a>
                        </p>

                        <p>
                            <i class="bi bi-instagram"></i>
                            <a href="#">@Nunice</a>
                        </p>

                        <p>
                            <i class="bi bi-telephone"></i>
                            <a href="tel:+34623142345">+34 623 14 23 45</a>
                        </p>
                    </div>
                </div>

            </div>

            <!-- NAVEGACIÓ -->
            <div class="col-md-4 footer-enllacos">

                <h5>Navegació</h5>

                <div>
                    <div class="footer-contingut">
                        <a href="index.php">Inici</a>
                        <a href="activitats.php">Activitats</a>
                        <a href="pistes.php">Pistes</a>
                        <a href="visita.php">La teva visita</a>
                        <a href="compte.php">El meu compte</a>
                    </div>
                </div>

            </div>

        </div>

        <!-- COPYRIGHT -->
        <div class="footer-inferior">
            <p>© <?= date('Y') ?> Nunice · Tots els drets reservats</p>
        </div>
    </div>
    <svg class="ninot" viewBox="0 0 60 80" aria-hidden="true">
  <circle cx="30" cy="60" r="18" fill="#fff"/>
  <circle cx="30" cy="32" r="13" fill="#fff"/>
  <path d="M19 41Q30 47 41 41" stroke="#a14d9f" stroke-width="5" fill="none"/>
  <path d="M18 22H42M23 22V8H37V22" stroke="#91c4f2" stroke-width="4" fill="#91c4f2"/>
  <g fill="#0c0d4d"><circle cx="25" cy="29" r="2"/><circle cx="35" cy="29" r="2"/><circle cx="30" cy="54" r="2"/><circle cx="30" cy="64" r="2"/></g>
  <path d="M30 33L42 36L30 37Z" fill="#f28c28"/>
</svg>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>

</body>
</html>
<?php }
