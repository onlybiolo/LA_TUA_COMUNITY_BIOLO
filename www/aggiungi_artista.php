<?php
// Avvia o riprende la sessione per poter leggere i dati dell'utente loggato ($_SESSION).
// Deve stare sempre prima di qualsiasi output HTML.
session_start();

// Controllo di sicurezza lato server: se l'utente non è loggato, lo rimando a login.php
// e fermo lo script con exit. Non basta disabilitare il pulsante in index.php!
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Includo la classe Artista per usare il suo metodo addArtista() ed evitare duplicati di codice.
require_once 'Artista.php';

$errore = '';

// Controllo se il form è stato inviato con metodo POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recupero e ripulisco i campi del form:
    // - nome_arte è obbligatorio (trim toglie spazi all'inizio/fine)
    // - i campi facoltativi diventano null se lasciati vuoti, così nel DB restano NULL e non stringa vuota
    $nome_arte    = trim($_POST['nome_arte'] ?? '');
    $nome         = trim($_POST['nome'] ?? '') ?: null;
    $cognome      = trim($_POST['cognome'] ?? '') ?: null;
    $anno_nascita = !empty($_POST['anno_nascita']) ? (int) $_POST['anno_nascita'] : null;
    $anno_debutto = !empty($_POST['anno_debutto']) ? (int) $_POST['anno_debutto'] : null;
    $provenienza  = trim($_POST['provenienza'] ?? '') ?: null;
    $bio          = trim($_POST['bio'] ?? '') ?: null;
    $link_foto    = trim($_POST['link_foto'] ?? '') ?: null;

    // Controllo lato server che il nome d'arte non sia vuoto (anche se c'è "required" nell'HTML).
    if ($nome_arte === '') {
        $errore = 'Il nome d\'arte è obbligatorio.';
    } else {
        // Creo un nuovo oggetto Artista e gli assegno tutti i campi del form.
        $nuovoArtista               = new Artista();
        $nuovoArtista->nome_arte    = $nome_arte;
        $nuovoArtista->nome         = $nome;
        $nuovoArtista->cognome      = $cognome;
        $nuovoArtista->anno_nascita = $anno_nascita;
        $nuovoArtista->anno_debutto = $anno_debutto;
        $nuovoArtista->provenienza  = $provenienza;
        $nuovoArtista->bio          = $bio;
        $nuovoArtista->link_foto    = $link_foto;

        // Salvo l'ID dell'utente autenticato dalla sessione: così tracciamo chi ha aggiunto l'artista.
        // Lo prendo da $_SESSION e non dal form, così nessuno può fingere di essere un altro utente.
        $nuovoArtista->creato_da    = (int) $_SESSION['user_id'];

        $artistaRepo = new Artista();

        // Chiamo addArtista(): se restituisce true reindirizzo alla home (index.php).
        if ($artistaRepo->addArtista($nuovoArtista)) {
            header('Location: index.php');
            exit;
        } else {
            $errore = 'Errore durante il salvataggio del nuovo artista.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aggiungi artista</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="topbar">
            <div>
                <h1>Aggiungi un nuovo artista</h1>
                <h2>
                    Inserisci un nuovo profilo nel database
                    <!-- Mostro chi sta aggiungendo l'artista per chiarezza all'utente -->
                    (autore: <?php echo htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>)
                </h2>
            </div>
            <button type="button" onclick="window.location.href='index.php'">Torna alla lista degli artisti</button>
        </header>

        <!-- Se c'è un errore di validazione o salvataggio, lo mostro in modo sicuro con htmlspecialchars -->
        <?php if ($errore !== ''): ?>
            <p class="errore"><?php echo htmlspecialchars($errore, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <form class="form-box" action="aggiungi_artista.php" method="post">
            <label for="nome_arte">Nome d'arte:</label>
            <input type="text" id="nome_arte" name="nome_arte" required>

            <label for="nome">Nome:</label>
            <input type="text" id="nome" name="nome">

            <label for="cognome">Cognome:</label>
            <input type="text" id="cognome" name="cognome">

            <label for="anno_nascita">Anno di nascita:</label>
            <input type="number" id="anno_nascita" name="anno_nascita">

            <label for="anno_debutto">Anno di debutto:</label>
            <input type="number" id="anno_debutto" name="anno_debutto">

            <label for="provenienza">Provenienza:</label>
            <input type="text" id="provenienza" name="provenienza">

            <label for="bio">Bio:</label>
            <textarea id="bio" name="bio" rows="5"></textarea>

            <label for="link_foto">Link foto:</label>
            <input type="url" id="link_foto" name="link_foto">

            <div class="form-actions">
                <button type="submit">Aggiungi artista</button>
            </div>
        </form>
    </div>
</body>
</html>