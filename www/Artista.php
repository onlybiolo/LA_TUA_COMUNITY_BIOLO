<?php
// Classe Artista: centralizza la connessione PDO e le query CRUD sulla tabella "artista"
// così non devi ripetere le stesse query in ogni pagina PHP.
class Artista {
    // Colonne della tabella "artista"
    public $id;
    public $nome_arte;
    public $nome;
    public $cognome;
    public $anno_nascita;
    public $anno_debutto;
    public $provenienza;
    public $bio;
    public $link_foto;
    public $data_inserimento;
    public $creato_da;        // ID numerico dell'utente (chiave esterna verso utenti.id)

    // Campo extra ricavato dalla JOIN con la tabella "utenti" (non è una colonna di "artista")
    public $autore_username;

    // Parametri di connessione al database MySQL (nel tuo caso il servizio Docker "db")
    private $host = 'db';
    private $db = 'comunity';
    private $user = 'user';
    private $pass = 'password';

    // Crea e restituisce una connessione PDO configurata con charset utf8mb4
    // e modalità eccezioni attiva (così gli errori SQL finiscono nei blocchi catch).
    private function connect() {
        return new PDO(
            "mysql:host={$this->host};dbname={$this->db};charset=utf8mb4",
            $this->user,
            $this->pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    // Recupera tutti gli artisti unendo la tabella "utenti" per ottenere lo username di chi li ha creati.
    // Uso LEFT JOIN (e non INNER JOIN) così se un artista avesse creato_da = NULL verrebbe comunque mostrato.
    public function getArtisti() {
        try {
            $pdo = $this->connect();
            $sql = "SELECT
                        a.*,
                        u.username AS autore_username
                    FROM artista a
                    LEFT JOIN utenti u ON a.creato_da = u.id
                    ORDER BY a.id DESC";
            $stmt = $pdo->query($sql);

            // Converte ogni riga del risultato in un oggetto della classe Artista
            return $stmt->fetchAll(PDO::FETCH_CLASS, 'Artista');
        } catch (Exception $e) {
            echo "Errore di connessione: " . $e->getMessage();
            return [];
        }
    }

    // Recupera un singolo artista tramite il suo ID (utile ad esempio in modifica_artista.php).
    // Usa un prepared statement (:id) per prevenire SQL injection.
    public function getArtistaById($id) {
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
            $stmt->setFetchMode(PDO::FETCH_CLASS, 'Artista');

            // fetch() restituisce l'oggetto oppure false; con "?: null" uniformo a null se non trovato
            return $stmt->fetch() ?: null;
        } catch (Exception $e) {
            echo "Errore di connessione: " . $e->getMessage();
            return null;
        }
    }

    // Inserisce un nuovo artista nel database, includendo l'ID dell'utente che lo sta aggiungendo ($artista->creato_da).
    public function addArtista(Artista $artista) {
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
                ':creato_da'    => $artista->creato_da
            ]);
        } catch (Exception $e) {
            echo "Errore di connessione: " . $e->getMessage();
            return false;
        }
    }

    // Aggiorna i dati di un artista esistente tramite il suo ID.
    // Non sovrascrivo creato_da qui, così resta salvato chi ha creato originariamente la scheda.
    public function updateArtista(Artista $artista) {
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
                ':link_foto'    => $artista->link_foto
            ]);
        } catch (Exception $e) {
            echo "Errore di connessione: " . $e->getMessage();
            return false;
        }
    }

    // Elimina un artista dal database tramite il suo ID.
    public function deleteArtista($id) {
        try {
            $pdo = $this->connect();
            $stmt = $pdo->prepare("DELETE FROM artista WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (Exception $e) {
            echo "Errore di connessione: " . $e->getMessage();
            return false;
        }
    }
}
?>