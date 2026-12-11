<?php
// Classe Artista: rappresenta il record della tabella "artista" (Modulo 8),
// elabora i dati dell'oggetto e gestisce le operazioni CRUD tramite PDO.
class Artista {
    // Attributi del record (colonne della tabella "artista")
    public ?int $id = null;
    public ?string $nome_arte = null;
    public ?string $nome = null;
    public ?string $cognome = null;
    public ?int $anno_nascita = null;
    public ?int $anno_debutto = null;
    public ?string $provenienza = null;
    public ?string $bio = null;
    public ?string $link_foto = null;
    public ?string $data_inserimento = null;
    public ?int $creato_da = null;

    // Campo extra ottenuto tramite LEFT JOIN sulla tabella "utenti"
    public ?string $autore_username = null;

    // Parametri di connessione al database MySQL (servizio Docker "db")
    private string $host = 'db';
    private string $db = 'comunity';
    private string $user = 'user';
    private string $pass = 'password';

    // Costruttore: prende in input l'array associativo restituito dalla query SQL
    // e costruisce l'oggetto Artista. Se $dati è vuoto, lascia i valori di default.
    public function __construct(array $dati = []) {
        if (empty($dati)) {
            return;
        }

        $this->id               = isset($dati['id']) && $dati['id'] !== '' ? (int) $dati['id'] : null;
        $this->nome_arte        = isset($dati['nome_arte']) ? (string) $dati['nome_arte'] : null;
        $this->nome             = isset($dati['nome']) && $dati['nome'] !== '' ? (string) $dati['nome'] : null;
        $this->cognome          = isset($dati['cognome']) && $dati['cognome'] !== '' ? (string) $dati['cognome'] : null;
        $this->anno_nascita     = isset($dati['anno_nascita']) && $dati['anno_nascita'] !== '' ? (int) $dati['anno_nascita'] : null;
        $this->anno_debutto     = isset($dati['anno_debutto']) && $dati['anno_debutto'] !== '' ? (int) $dati['anno_debutto'] : null;
        $this->provenienza      = isset($dati['provenienza']) && $dati['provenienza'] !== '' ? (string) $dati['provenienza'] : null;
        $this->bio              = isset($dati['bio']) && $dati['bio'] !== '' ? (string) $dati['bio'] : null;
        $this->link_foto        = isset($dati['link_foto']) && $dati['link_foto'] !== '' ? (string) $dati['link_foto'] : null;
        $this->data_inserimento = isset($dati['data_inserimento']) ? (string) $dati['data_inserimento'] : null;
        $this->creato_da        = isset($dati['creato_da']) && $dati['creato_da'] !== '' ? (int) $dati['creato_da'] : null;
        $this->autore_username  = isset($dati['autore_username']) && $dati['autore_username'] !== '' ? (string) $dati['autore_username'] : null;
    }

    // Elabora nome e cognome restituendo una stringa leggibile
    public function nomeCompleto(): string {
        $completo = trim(($this->nome ?? '') . ' ' . ($this->cognome ?? ''));
        return $completo !== '' ? $completo : '—';
    }

    // Elabora il nome/identificativo dell'autore per la visualizzazione
    public function etichettaAutore(): string {
        if (!empty($this->autore_username)) {
            return $this->autore_username;
        }
        if ($this->creato_da !== null) {
            return 'Utente #' . $this->creato_da;
        }
        return 'Anonimo';
    }

    // Elabora anno di nascita e anno di debutto in una stringa sintetica
    public function riepilogoAnni(): string {
        $parti = [];
        if ($this->anno_nascita !== null) {
            $parti[] = 'Nato: ' . $this->anno_nascita;
        }
        if ($this->anno_debutto !== null) {
            $parti[] = 'Debutto: ' . $this->anno_debutto;
        }
        return !empty($parti) ? implode(' · ', $parti) : 'Anni non disponibili';
    }

    // Elabora se l'utente corrente può modificare o eliminare questo record
    public function puoGestire(int $userId, string $username = ''): bool {
        if ($userId <= 0) {
            return false;
        }
        if (strtoupper(trim($username)) === 'ROOT') {
            return true;
        }
        return $this->creato_da !== null && $this->creato_da === $userId;
    }

    // Crea la connessione PDO verso il database MySQL
    private function connect(): PDO {
        return new PDO(
            "mysql:host={$this->host};dbname={$this->db};charset=utf8mb4",
            $this->user,
            $this->pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    // Recupera tutti i record e li trasforma in oggetti Artista tramite il costruttore
    public function getArtisti(): array {
        try {
            $pdo = $this->connect();
            $sql = "SELECT
                        a.*,
                        u.username AS autore_username
                    FROM artista a
                    LEFT JOIN utenti u ON a.creato_da = u.id
                    ORDER BY a.id DESC";
            $stmt = $pdo->query($sql);
            $righe = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $lista = [];
            foreach ($righe as $riga) {
                $lista[] = new Artista($riga);
            }
            return $lista;
        } catch (Exception $e) {
            return [];
        }
    }

    // Recupera un singolo record tramite ID e restituisce un oggetto Artista (o null)
    public function getArtistaById(int $id): ?Artista {
        try {
            $pdo = $this->connect();
            $sql = "SELECT
                        a.*,
                        u.username AS autore_username
                    FROM artista a
                    LEFT JOIN utenti u ON a.creato_da = u.id
                    WHERE a.id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            $riga = $stmt->fetch(PDO::FETCH_ASSOC);

            return $riga ? new Artista($riga) : null;
        } catch (Exception $e) {
            return null;
        }
    }

    // Inserisce un nuovo record a partire da un oggetto Artista
    public function addArtista(Artista $artista): bool {
        try {
            $pdo = $this->connect();
            $sql = "INSERT INTO artista (
                        nome_arte, nome, cognome, anno_nascita, anno_debutto,
                        provenienza, bio, link_foto, creato_da
                    ) VALUES (
                        :nome_arte, :nome, :cognome, :anno_nascita, :anno_debutto,
                        :provenienza, :bio, :link_foto, :creato_da
                    )";
            $stmt = $pdo->prepare($sql);

            return $stmt->execute([
                ':nome_arte'    => $artista->nome_arte,
                ':nome'         => $artista->nome,
                ':cognome'      => $artista->cognome,
                ':anno_nascita' => $artista->anno_nascita,
                ':anno_debutto' => $artista->anno_debutto,
                ':provenienza'  => $artista->provenienza,
                ':bio'          => $artista->bio,
                ':link_foto'    => $artista->link_foto,
                ':creato_da'    => $artista->creato_da,
            ]);
        } catch (Exception $e) {
            return false;
        }
    }

    // Aggiorna un record esistente a partire da un oggetto Artista
    public function updateArtista(Artista $artista): bool {
        try {
            $pdo = $this->connect();
            $sql = "UPDATE artista
                    SET nome_arte = :nome_arte,
                        nome = :nome,
                        cognome = :cognome,
                        anno_nascita = :anno_nascita,
                        anno_debutto = :anno_debutto,
                        provenienza = :provenienza,
                        bio = :bio,
                        link_foto = :link_foto
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);

            return $stmt->execute([
                ':id'           => $artista->id,
                ':nome_arte'    => $artista->nome_arte,
                ':nome'         => $artista->nome,
                ':cognome'      => $artista->cognome,
                ':anno_nascita' => $artista->anno_nascita,
                ':anno_debutto' => $artista->anno_debutto,
                ':provenienza'  => $artista->provenienza,
                ':bio'          => $artista->bio,
                ':link_foto'    => $artista->link_foto,
            ]);
        } catch (Exception $e) {
            return false;
        }
    }

    // Elimina un record tramite ID
    public function deleteArtista(int $id): bool {
        try {
            $pdo = $this->connect();
            $stmt = $pdo->prepare("DELETE FROM artista WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (Exception $e) {
            return false;
        }
    }
}