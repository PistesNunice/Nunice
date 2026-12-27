<?php // CAPA DE PERSISTÈNCIA: patró DAO amb consultes preparades
class DAO {
    private static ?PDO $pdo = null;
    public static function db(): PDO {
        return self::$pdo ??= new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    }
    protected function q(string $sql, array $p = []): PDOStatement {
        $s = self::db()->prepare($sql); $s->execute($p); return $s;
    }
    protected string $taula, $pk;
    public function tots(): array { return $this->q("SELECT * FROM {$this->taula} ORDER BY {$this->pk}")->fetchAll(); }
    public function un(int $id): ?array { return $this->q("SELECT * FROM {$this->taula} WHERE {$this->pk}=?", [$id])->fetch() ?: null; }
    // Els noms de columna sempre venen del nostre codi, mai de l'usuari
    public function desar(array $d, int $id = 0): int {
        $c = array_keys($d);
        if ($id) { $this->q("UPDATE {$this->taula} SET ".implode('=?,', $c)."=? WHERE {$this->pk}=?", [...array_values($d), $id]); return $id; }
        $this->q("INSERT INTO {$this->taula} (".implode(',', $c).") VALUES (".rtrim(str_repeat('?,', count($c)), ',').")", array_values($d));
        return (int) self::db()->lastInsertId();
    }
    public function esborrar(int $id): void { $this->q("DELETE FROM {$this->taula} WHERE {$this->pk}=?", [$id]); }
}
class UsuariDAO extends DAO {
    protected string $taula = 'Usuaris', $pk = 'ID_Usuari';
    public function altresAdmins(int $id): int { return (int) $this->q("SELECT COUNT(*) FROM Usuaris WHERE Rol IN ('admin','administrador') AND ID_Usuari<>?", [$id])->fetchColumn(); }
    public function perLogin(string $u): ?array { return $this->q('SELECT * FROM Usuaris WHERE Email=? OR Nom=? LIMIT 1', [$u, $u])->fetch() ?: null; }
}
class PistaDAO extends DAO {
    protected string $taula = 'Pistes', $pk = 'ID_Pista';
    public function bloquejar(int $id): void { $this->q('SELECT ID_Pista FROM Pistes WHERE ID_Pista=? FOR UPDATE', [$id]); }
}
class ActivitatDAO extends DAO {
    protected string $taula = 'Activitats', $pk = 'ID_Activitat';
public function filtrar(string $cerca, string $categoria): array {

    $sql = "SELECT * FROM Activitats WHERE 1=1";
    $params = [];

    // Filtro por nombre o descripción
    if ($cerca !== '') {
        $sql .= " AND (Nom LIKE ? OR Descripcio LIKE ?)";
        $params[] = "%$cerca%";
        $params[] = "%$cerca%";
    }

    // Filtro por categoría
    if ($categoria === 'lliure') {
        $sql .= " AND Nom LIKE ?";
        $params[] = 'Patinatge lliure%';

    } elseif ($categoria === 'aprenentatge') {
        $sql .= " AND Nom IN (?, ?)";
        $params[] = 'Iniciació al patinatge';
        $params[] = 'Perfeccionament';

    } elseif ($categoria === 'jocs') {
        $sql .= " AND Nom = ?";
        $params[] = 'Jocs sobre gel';
    }

    $sql .= " ORDER BY ID_Activitat";

    return $this->q($sql, $params)->fetchAll();
}
    public function horaris(int $id): array {
        return $this->q("SELECT DATE_FORMAT(Hora_Inici,'%Y-%m-%d %H:%i') FROM Horaris_Activitats WHERE ID_Activitat=? ORDER BY Hora_Inici", [$id])->fetchAll(PDO::FETCH_COLUMN);
    }
    public function desarHoraris(int $id, array $hores): void {
        $this->q('DELETE FROM Horaris_Activitats WHERE ID_Activitat=?', [$id]);
        foreach ($hores as $h) $this->q('INSERT INTO Horaris_Activitats VALUES (?,?)', [$id, $h]);
    }
}
class ReservaDAO extends DAO {
    protected string $taula = 'Reserves', $pk = 'ID_Reserva';
    public function esborrarDUsuari(int $id): void { $this->q('DELETE FROM Reserves WHERE ID_Usuari=?', [$id]); }
    public function llista(?int $usuari = null): array { // consulta de 4 taules
        return $this->q('SELECT r.*, u.Nom AS Usuari, a.Nom AS Activitat, p.Nom AS Pista FROM Reserves r
            JOIN Usuaris u USING(ID_Usuari) JOIN Activitats a ON a.ID_Activitat=r.ID_Activitat
            JOIN Pistes p ON p.ID_Pista=r.ID_Pista'.($usuari ? ' WHERE r.ID_Usuari=?' : '').' ORDER BY r.Hora_Inici', $usuari ? [$usuari] : [])->fetchAll();
    }
    public function ocupades(string $camp, int $id, string $hora, int $excloure): int {
        $camp = $camp === 'pista' ? 'ID_Pista' : 'ID_Activitat';
        return (int) $this->q("SELECT COALESCE(SUM(Num_Persones),0) FROM Reserves WHERE $camp=? AND Hora_Inici=? AND ID_Reserva<>?", [$id, $hora, $excloure])->fetchColumn();
    }
}
