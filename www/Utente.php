<?php
// Classe Utente: rappresenta il record della tabella "utenti" (Modulo 8),
// elabora i dati dell'istanza e gestisce autenticazione e registrazione tramite PDO.
class Utente {
    // Attributi del record (colonne della tabella "utenti")
    public ?int $id = null;
    public ?string $username = null;
    public ?string $email = null;
    public ?string $password_hash = null;
    public ?string $data_registrazione = null;

    // Parametri di connessione al database MySQL (da ambiente Docker con fallback)
    private string $host;
    private string $db;
    private string $user;
    private string $pass;

    // Costruttore: prende in input l'array associativo restituito dalla query SQL
    // e costruisce l'oggetto Utente. Se $dati è vuoto, lascia i valori di default.
    public function __construct(array $dati = []) {
        $this->host = getenv('DB_HOST') ?: 'db';
        $this->db   = getenv('MYSQL_DATABASE') ?: 'comunity';
        $this->user = getenv('MYSQL_USER') ?: 'user';
        $this->pass = getenv('MYSQL_PASSWORD') ?: 'password';

        if (empty($dati)) {
            return;
        }

        $this->id                 = isset($dati['id']) && $dati['id'] !== '' ? (int) $dati['id'] : null;
        $this->username           = isset($dati['username']) ? (string) $dati['username'] : null;
        $this->email              = isset($dati['email']) ? (string) $dati['email'] : null;
        $this->password_hash      = isset($dati['password_hash']) ? (string) $dati['password_hash'] : null;
        $this->data_registrazione = isset($dati['data_registrazione']) ? (string) $dati['data_registrazione'] : null;
    }

    // Verifica la password inserita contro l'hash salvato nel database
    public function verificaPassword(string $password): bool {
        if ($this->password_hash === null || $this->password_hash === '') {
            return false;
        }
        return password_verify($password, $this->password_hash);
    }

    // Controlla se l'utente ha privilegi ROOT
    public function isRoot(): bool {
        return strtoupper(trim((string) $this->username)) === 'ROOT';
    }

    // Elabora una stringa leggibile per mostrare l'utente nella UI
    public function etichettaProfilo(): string {
        $nome = trim((string) $this->username);
        if ($nome === '') {
            return 'Ospite';
        }
        return $this->isRoot() ? $nome . ' (Admin)' : $nome;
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

    // Recupera un utente tramite email e restituisce un oggetto Utente (o null)
    public function getUtenteByEmail(string $email): ?Utente {
        try {
            $pdo = $this->connect();
            $sql = "SELECT id, username, email, password_hash, data_registrazione
                    FROM utenti
                    WHERE email = :email
                    LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':email' => $email]);
            $riga = $stmt->fetch(PDO::FETCH_ASSOC);

            return $riga ? new Utente($riga) : null;
        } catch (Exception $e) {
            return null;
        }
    }

    // Recupera un utente tramite username o email e restituisce un oggetto Utente (o null)
    public function getUtenteByUsernameOrEmail(string $username, string $email): ?Utente {
        try {
            $pdo = $this->connect();
            $sql = "SELECT id, username, email, password_hash, data_registrazione
                    FROM utenti
                    WHERE username = :username OR email = :email
                    LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':username' => $username,
                ':email'    => $email,
            ]);
            $riga = $stmt->fetch(PDO::FETCH_ASSOC);

            return $riga ? new Utente($riga) : null;
        } catch (Exception $e) {
            return null;
        }
    }

    // Registra un nuovo utente salvando l'hash sicuro della password.
    // Restituisce true se l'inserimento va a buon fine, false in caso di errore.
    public function registraUtente(string $username, string $email, string $password): bool {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo = $this->connect();
            $sql = "INSERT INTO utenti (username, email, password_hash)
                    VALUES (:username, :email, :password_hash)";
            $stmt = $pdo->prepare($sql);

            return $stmt->execute([
                ':username'      => $username,
                ':email'         => $email,
                ':password_hash' => $hash,
            ]);
        } catch (Exception $e) {
            return false;
        }
    }
}