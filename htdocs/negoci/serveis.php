<?php // CAPA DE NEGOCI: validació, sanejament i regles
function cal(bool $ok, string $msg): void { if (!$ok) throw new DomainException($msg); }
function net(string $k): string { return trim(strip_tags((string)($_POST[$k] ?? ''))); }

date_default_timezone_set('Europe/Madrid');
function nomDia(string $d): string { // 2026-12-27 -> 27 de desembre
    $mesos = ['de gener','de febrer','de març','d’abril','de maig','de juny','de juliol','d’agost','de setembre','d’octubre','de novembre','de desembre'];
    $t = strtotime($d);
    return date('j', $t).' '.$mesos[date('n', $t) - 1];
}
function perDies(array $horaris): array { // ['2026-12-27' => ['18:00', '20:00']]
    $dies = [];
    foreach ($horaris as $h) $dies[substr($h, 0, 10)][] = substr($h, 11, 5);
    return $dies;
}
function futurs(array $horaris): array {
    $ara = date('Y-m-d H:i');
    return array_values(array_filter($horaris, fn($h) => $h > $ara));
}
function textHoraris(array $horaris): string { // per al formulari d'administració
    $linies = [];
    foreach (perDies($horaris) as $dia => $hores) $linies[] = date('d/m/Y', strtotime($dia)).' '.implode(', ', $hores);
    return implode("\n", $linies);
}
function llegirHoraris(string $text, array $pista): array {
    $res = [];
    foreach (array_filter(array_map('trim', explode("\n", $text))) as $linia) {
        cal((bool)preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4})\s+(.+)$~', $linia, $m) && checkdate((int)$m[2], (int)$m[1], (int)$m[3]), 'Línia no vàlida: '.$linia);
        foreach (array_filter(array_map('trim', explode(',', $m[4]))) as $h) {
            cal(preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h) && $h >= substr($pista['Hora_Obertura'],0,5) && $h < substr($pista['Hora_Tancament'],0,5), 'Hora no vàlida o fora de l’obertura de la pista: '.$h);
            $res[] = sprintf('%04d-%02d-%02d %s', $m[3], $m[2], $m[1], $h);
        }
    }
    $res = array_values(array_unique($res));
    cal(count($res) > 0, 'Afegeix almenys un dia amb una hora.');
    return $res;
}
function desarUsuari(int $id = 0): int {
    $dao = new UsuariDAO; $nom = net('nom'); $email = strtolower(net('email')); $pass = (string)($_POST['pass'] ?? '');
    cal((bool)preg_match('/^[\p{L} ]{3,50}$/u', $nom), 'El nom ha de tenir entre 3 i 50 lletres.');
    cal((bool)filter_var($email, FILTER_VALIDATE_EMAIL), 'El correu no és vàlid.');
    foreach ([$nom, $email] as $v) { $u = $dao->perLogin($v); cal(!$u || $u['ID_Usuari'] == $id, 'Aquest nom o correu ja està registrat.'); }
    $d = ['Nom' => $nom, 'Email' => $email];
    if (!$id || $pass !== '') {
        cal((bool)preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,50}$/', $pass), 'La contrasenya necessita 8-50 caràcters, majúscula, minúscula i número.');
        $d['Contrasenya'] = password_hash($pass, PASSWORD_DEFAULT);
    }
    if (!$id) $d['Rol'] = 'usuari'; // tothom comença com a usuari
    return $dao->desar($d, $id);
}
function esborrarCompte(array $u): void {
    $dao = new UsuariDAO; $id = (int)$u['ID_Usuari'];
    cal(!in_array($u['Rol'], ['admin', 'administrador'], true) || $dao->altresAdmins($id) > 0, 'Ets l’únic administrador: dona aquest rol a un altre usuari abans d’esborrar el compte.');
    $db = DAO::db(); $db->beginTransaction();
    try { (new ReservaDAO)->esborrarDUsuari($id); $dao->esborrar($id); $db->commit(); }
    catch (Throwable $e) { $db->rollBack(); throw $e; }
}
function reservar(int $usuari, int $idAct, string $hora, int $n, int $idRes = 0): int {
    $acts = new ActivitatDAO; $pistes = new PistaDAO; $res = new ReservaDAO;
    $a = $acts->un($idAct);
    cal($a !== null, 'L’activitat no existeix.');
    cal(in_array($hora, $acts->horaris($idAct), true), 'Tria un horari disponible.');
    cal($hora > date('Y-m-d H:i'), 'Aquest horari ja ha passat.');
    cal($n >= 1 && $n <= 10, 'Les persones han de ser entre 1 i 10.');
    $db = DAO::db(); $db->beginTransaction();
    try {
        $idP = (int)$a['ID_Pista']; $pistes->bloquejar($idP); // evita dues reserves simultànies
        $lliures = min($a['Capacitat_Maxima'] - $res->ocupades('activitat', $idAct, $hora, $idRes),
                       $pistes->un($idP)['Capacitat'] - $res->ocupades('pista', $idP, $hora, $idRes));
        cal($n <= $lliures, 'No queden prou places. Disponibles: '.max(0, $lliures).'.');
        $id = $res->desar(['Tipus_Reserva' => stripos($a['Nom'], 'lliure') !== false ? 'pista' : 'activitat', 'Num_Persones' => $n,
            'Hora_Inici' => $hora, 'ID_Usuari' => $usuari, 'ID_Activitat' => $idAct, 'ID_Pista' => $idP], $idRes);
        $db->commit(); return $id;
    } catch (Throwable $e) { $db->rollBack(); throw $e; }
}
function pujarImatge(): ?string {
    $f = $_FILES['imatge'] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    cal($f['error'] === 0 && $f['size'] <= 2000000, 'La imatge ha de pesar menys de 2 MB.');
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][@getimagesize($f['tmp_name'])[2] ?? 0] ?? null;
    cal($ext !== null, 'Només JPG, PNG o WEBP.');
    $ruta = 'uploads/'.bin2hex(random_bytes(8)).'.'.$ext;
    cal(move_uploaded_file($f['tmp_name'], $ruta), 'No s’ha pogut desar la imatge.');
    return $ruta;
}
function desarPista(int $id): void {
    $d = ['Nom' => net('nom'), 'Capacitat' => (int)net('capacitat'), 'Hora_Obertura' => net('obre'), 'Hora_Tancament' => net('tanca'), 'Ubicacio' => net('ubicacio')];
    cal(mb_strlen($d['Nom']) >= 3 && $d['Capacitat'] > 0, 'Cal un nom i una capacitat positiva.');
    cal($d['Hora_Obertura'] !== '' && $d['Hora_Obertura'] < $d['Hora_Tancament'], 'L’obertura ha de ser abans del tancament.');
    if ($img = pujarImatge()) $d['Imatge_Pista'] = $img;
    (new PistaDAO)->desar($d, $id);
}
function euros(float $n): string { // 15 -> 15 · 12.5 -> 12,50
    return number_format($n, floor($n) == $n ? 0 : 2, ',', '.');
}
function desarActivitat(int $id): void {
    $p = (new PistaDAO)->un((int)net('pista'));
    cal($p !== null, 'La pista no existeix.');
    $d = ['Nom' => net('nom'), 'Descripcio' => net('descripcio'), 'Capacitat_Maxima' => (int)net('capacitat'), 'ID_Pista' => $p['ID_Pista']];
    $preu = str_replace(',', '.', net('preu'));
    cal(is_numeric($preu) && $preu >= 0 && $preu <= 9999, 'Revisa el preu.');
    $d['Preu'] = round((float)$preu, 2);
    cal(mb_strlen($d['Nom']) >= 3 && $d['Capacitat_Maxima'] > 0 && $d['Capacitat_Maxima'] <= $p['Capacitat'], 'Revisa el nom i la capacitat (no pot superar la de la pista).');
    $hores = llegirHoraris(net('horaris'), $p);
    if ($img = pujarImatge()) $d['Imatge_Activitat'] = $img;
    $dao = new ActivitatDAO; $db = DAO::db(); $db->beginTransaction();
    try { $dao->desarHoraris($dao->desar($d, $id), $hores); $db->commit(); }
    catch (Throwable $e) { $db->rollBack(); throw $e; }
}
