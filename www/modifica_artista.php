<?php
// Avvia o riprende la sessione così possiamo controllare se l'utente è loggato.
// Va sempre in cima prima di qualsiasi output HTML o header().
session_start();

// Controllo di sicurezza lato server: se l'utente non ha effettuato il login,
// lo rimando a login.php e blocco l'esecuzione del file.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Includo la classe Artista per usare i suoi metodi (getArtistaById e updateArtista)
// ed evitare di riscrivere la connessione e le query SQL.
require_once 'Artista.php';

$artistaRepo = new Artista();
$errore = '';
$artista = null;

// Caso 1: l'utente ha inviato il modulo di modifica (metodo POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recupero e converto l'ID a intero per sicurezza
    $id           = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $nome_arte    = trim($_POST['nome_arte'] ?? '');
    $nome         = trim($_POST['nome'] ?? '') ?: null;
    $cognome      = trim($_POST['cognome'] ?? '') ?: null;
    $anno_nascita = !empty($_POST['anno_nascita']) ? (int) $_POST['anno_nascita'] : null;
    $anno_debutto = !empty($_POST['anno_debutto']) ? (int) $_POST['anno_debutto'] : null;
    $provenienza  = trim($_POST['provenienza'] ?? '') ?: null;
    $bio          = trim($_POST['bio'] ?? '') ?: null;
    $link_foto    = trim($_POST['link_foto'] ?? '') ?: null;

    if ($id <= 0) {
        $errore = 'ID artista non valido.';
    } elseif ($nome_arte === '') {
        $errore = 'Il nome d\'arte è obbligatorio.';
    } else {
        // Creo un oggetto Artista con i nuovi dati da salvare
        $artistaModificato               = new Artista();
        $artistaModificato->id           = $id;
        $artistaModificato->nome_arte    = $nome_arte;
        $artistaModificato->nome         = $nome;
        $artistaModificato->cognome      = $cognome;
        $artistaModificato->anno_nascita = $anno_nascita;
        $artistaModificato->anno_debutto = $anno_debutto;
        $artistaModificato->provenienza  = $provenienza;
        $artistaModificato->bio          = $bio;
        $artistaModificato->link_foto    = $link_foto;

        // Eseguo l'aggiornamento tramite la classe Artista (creato_da resta invariato nel DB)
        if ($artistaRepo->updateArtista($artistaModificato)) {
            header('Location: index.php');
            exit;
        } else {
            $errore = 'Errore durante il salvataggio delle modifiche.';
        }
    }

    // Se c'è stato un errore, preparo un array con i dati appena inviati così non vanno persi nel form
    $artista = [
        'id'           => $id,
        'nome_arte'    => $nome_arte,
        'nome'         => $nome,
        'cognome'      => $cognome,
        'anno_nascita' => $anno_nascita,
        'anno_debutto' => $anno_debutto,
        'provenienza'  => $provenienza,
        'bio'          => $bio,
        'link_foto'    => $link_foto,
    ];
} else {
    // Caso 2: apertura normale della pagina (metodo GET) per caricare i dati attuali dell'artista
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    if ($id <= 0) {
        echo "ID artista non specificato.";
        exit;
    }

    // Recupero l'oggetto Artista dal database tramite il suo ID
    $objArtista = $artistaRepo->getArtistaById($id);

    if (!$objArtista) {
        echo "Artista non trovato.";
        exit;
    }

    // Converto le proprietà dell'oggetto in un array associativo comodo per compilare i campi del form
    $artista = [
        'id'           => $objArtista->id,
        'nome_arte'    => $objArtista->nome_arte,
        'nome'         => $objArtista->nome,
        'cognome'      => $objArtista->cognome,
        'anno_nascita' => $objArtista->anno_nascita,
        'anno_debutto' => $objArtista->anno_debutto,
        'provenienza'  => $objArtista->provenienza,
        'bio'          => $objArtista->bio,
        'link_foto'    => $objArtista->link_foto,
    ];
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifica artista</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="topbar">
            <div>
                <h1>Modifica artista</h1>
                <h2>Aggiorna i dati nel database</h2>
            </div>
            <button type="button" onclick="window.location.href='index.php'">Torna alla lista</button>
        </header>

        <!-- Mostro l'eventuale messaggio di errore in modo sicuro contro XSS -->
        <?php if ($errore !== ''): ?>
            <p class="errore"><?php echo htmlspecialchars($errore, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <!-- Form inviato in POST a modifica_artista.php -->
        <form class="form-box" action="modifica_artista.php" method="post">
            <!-- Campo nascosto per inviare l'ID del record da aggiornare nella clausola WHERE id = :id -->
            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) ($artista['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <label for="nome_arte">Nome d'arte:</label>
            <input type="text" id="nome_arte" name="nome_arte"
                   value="<?php echo htmlspecialchars((string) ($artista['nome_arte'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required>

            <label for="nome">Nome:</label>
            <input type="text" id="nome" name="nome"
                   value="<?php echo htmlspecialchars((string) ($artista['nome'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <label for="cognome">Cognome:</label>
            <input type="text" id="cognome" name="cognome"
                   value="<?php echo htmlspecialchars((string) ($artista['cognome'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <label for="anno_nascita">Anno di nascita:</label>
            <input type="number" id="anno_nascita" name="anno_nascita"
                   value="<?php echo htmlspecialchars((string) ($artista['anno_nascita'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <label for="anno_debutto">Anno di debutto:</label>
            <input type="number" id="anno_debutto" name="anno_debutto"
                   value="<?php echo htmlspecialchars((string) ($artista['anno_debutto'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <label for="provenienza">Provenienza:</label>
            <input type="text" id="provenienza" name="provenienza"
                   value="<?php echo htmlspecialchars((string) ($artista['provenienza'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <label for="bio">Bio:</label>
            <textarea id="bio" name="bio" rows="5"><?php echo htmlspecialchars((string) ($artista['bio'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>

            <label for="link_foto">Link foto:</label>
            <input type="url" id="link_foto" name="link_foto"
                   value="<?php echo htmlspecialchars((string) ($artista['link_foto'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <div class="form-actions">
                <button type="submit">Salva modifiche</button>
            </div>
        </form>
    </div>
</body>
</html>