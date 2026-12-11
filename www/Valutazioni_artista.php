<?php
// Classe Valutazioni_artista: rappresenta un record della tabella "valutazioni_artista",
// elabora lo stato del voto e gestisce lettura, inserimento, cambio e rimozione tramite PDO.
class Valutazioni_artista {
    public ?int $id = null;
    public ?int $artista_id = null;
    public ?int $utente_id = null;
    public ?int $voto = null; // 1 = pollice su, -1 = pollice giù
    public ?string $data_valutazione = null;

    private string $host;
    private string $db;
    private string $user;
    private string $pass;

    public function __construct(array $dati = []) {
        $this->host = getenv('DB_HOST') ?: 'db';
        $this->db   = getenv('MYSQL_DATABASE') ?: 'comunity';
        $this->user = getenv('MYSQL_USER') ?: 'user';
        $this->pass = getenv('MYSQL_PASSWORD') ?: 'password';

        if (empty($dati)) {
            return;
        }

        $this->id               = isset($dati['id']) && $dati['id'] !== '' ? (int) $dati['id'] : null;
        $this->artista_id       = isset($dati['artista_id']) && $dati['artista_id'] !== '' ? (int) $dati['artista_id'] : null;
        $this->utente_id        = isset($dati['utente_id']) && $dati['utente_id'] !== '' ? (int) $dati['utente_id'] : null;
        $this->voto             = isset($dati['voto']) && $dati['voto'] !== '' ? (int) $dati['voto'] : null;
        $this->data_valutazione = isset($dati['data_valutazione']) ? (string) $dati['data_valutazione'] : null;
    }

    public function isPositivo(): bool {
        return $this->voto === 1;
    }

    public function isNegativo(): bool {
        return $this->voto === -1;
    }

    public function etichettaVoto(): string {
        if ($this->voto === 1) {
            return 'Pollice su';
        }
        if ($this->voto === -1) {
            return 'Pollice giù';
        }
        return 'Nessun voto';
    }

    private function connect(): PDO {
        return new PDO(
            "mysql:host={$this->host};dbname={$this->db};charset=utf8mb4",
            $this->user,
            $this->pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    // Recupera il voto dell'utente su un determinato artista (o null se non presente)
    public function getVotoUtente(int $artistaId, int $utenteId): ?Valutazioni_artista {
        try {
            $pdo = $this->connect();
            $sql = "SELECT id, artista_id, utente_id, voto, data_valutazione
                    FROM valutazioni_artista
                    WHERE artista_id = :artista_id AND utente_id = :utente_id
                    LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':artista_id' => $artistaId,
                ':utente_id'  => $utenteId,
            ]);
            $riga = $stmt->fetch(PDO::FETCH_ASSOC);

            return $riga ? new Valutazioni_artista($riga) : null;
        } catch (Exception $e) {
            return null;
        }
    }

    public function vota(int $artistaId, int $utenteId, int $voto): bool {
        if ($artistaId <= 0 || $utenteId <= 0 || !in_array($voto, [1, -1], true)) {
            return false;
        }

        try {
            $pdo = $this->connect();
            $pdo->beginTransaction();

            // Verifico che l'artista esista prima di operare
            $checkArtista = $pdo->prepare("SELECT id FROM artista WHERE id = :id LIMIT 1");
            $checkArtista->execute([':id' => $artistaId]);
            if (!$checkArtista->fetchColumn()) {
                $pdo->rollBack();
                return false;
            }

            // Leggo il voto esistente con LO STESSO $pdo (FOR UPDATE blocca la riga fino al commit)
            $sel = $pdo->prepare(
                "SELECT id, voto FROM valutazioni_artista
                 WHERE artista_id = :a AND utente_id = :u
                 LIMIT 1 FOR UPDATE"
            );
            $sel->execute([':a' => $artistaId, ':u' => $utenteId]);
            $riga = $sel->fetch(PDO::FETCH_ASSOC);

            if ($riga) {
                if ((int) $riga['voto'] === $voto) {
                    // Stesso voto già presente -> rimuovo il voto
                    $stmt = $pdo->prepare("DELETE FROM valutazioni_artista WHERE id = :id");
                    $ok = $stmt->execute([':id' => $riga['id']]);
                } else {
                    // Voto opposto -> aggiorno il voto esistente
                    $stmt = $pdo->prepare("UPDATE valutazioni_artista SET voto = :voto WHERE id = :id");
                    $ok = $stmt->execute([':voto' => $voto, ':id' => $riga['id']]);
                }
            } else {
                // Nessun voto precedente -> inserisco nuovo record
                $stmt = $pdo->prepare(
                    "INSERT INTO valutazioni_artista (artista_id, utente_id, voto)
                     VALUES (:a, :u, :voto)"
                );
                $ok = $stmt->execute([':a' => $artistaId, ':u' => $utenteId, ':voto' => $voto]);
            }

            if (!$ok) {
                $pdo->rollBack();
                return false;
            }

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return false;
        }
    }

    // Restituisce un array indicizzato per artista_id con like, dislike e voto dell'utente loggato
    public function getRiepiloghiMappa(?int $utenteId = null): array {
        try {
            $pdo = $this->connect();

            if ($utenteId !== null && $utenteId > 0) {
                $sql = "SELECT
                            artista_id,
                            SUM(CASE WHEN voto = 1 THEN 1 ELSE 0 END) AS like_count,
                            SUM(CASE WHEN voto = -1 THEN 1 ELSE 0 END) AS dislike_count,
                            MAX(CASE WHEN utente_id = :utente_id THEN voto ELSE NULL END) AS voto_utente
                        FROM valutazioni_artista
                        GROUP BY artista_id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':utente_id' => $utenteId]);
            } else {
                $sql = "SELECT
                            artista_id,
                            SUM(CASE WHEN voto = 1 THEN 1 ELSE 0 END) AS like_count,
                            SUM(CASE WHEN voto = -1 THEN 1 ELSE 0 END) AS dislike_count,
                            NULL AS voto_utente
                        FROM valutazioni_artista
                        GROUP BY artista_id";
                $stmt = $pdo->query($sql);
            }

            $mappa = [];
            while ($riga = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $aid = (int) $riga['artista_id'];
                $votoUtente = isset($riga['voto_utente']) && $riga['voto_utente'] !== null
                    ? (int) $riga['voto_utente']
                    : null;

                $mappa[$aid] = [
                    'like_count'    => (int) ($riga['like_count'] ?? 0),
                    'dislike_count' => (int) ($riga['dislike_count'] ?? 0),
                    'voto_utente'   => $votoUtente,
                ];
            }

            return $mappa;
        } catch (Exception $e) {
            return [];
        }
    }
}