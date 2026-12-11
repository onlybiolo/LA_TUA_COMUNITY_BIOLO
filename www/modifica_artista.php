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

require_once 'Artista.php';

$artistaRepo = new Artista();
$errore = '';
$artistaForm = new Artista();

// Recupero l'ID sia da POST (quando salvi il form) sia da GET (quando apri la pagina)
$idRichiesto = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$currentUserId = (int) $_SESSION['user_id'];
$usernameLoggato = (string) ($_SESSION['username'] ?? '');

// Controllo di proprietà lato server: solo l'autore del record o ROOT può modificare
$artistaCheck = $idRichiesto > 0 ? $artistaRepo->getArtistaById($idRichiesto) : null;

if (!$artistaCheck || !$artistaCheck->puoGestire($currentUserId, $usernameLoggato)) {
    header('Location: index.php');
    exit;
}

// Caso 1: l'utente ha inviato il modulo di modifica (metodo POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id           = $idRichiesto;
    $nome_arte    = trim($_POST['nome_arte'] ?? '');
    $nome         = trim($_POST['nome'] ?? '') ?: null;
    $cognome      = trim($_POST['cognome'] ?? '') ?: null;
    $anno_nascita = !empty($_POST['anno_nascita']) ? (int) $_POST['anno_nascita'] : null;
    $anno_debutto = !empty($_POST['anno_debutto']) ? (int) $_POST['anno_debutto'] : null;
    $provenienza  = trim($_POST['provenienza'] ?? '') ?: null;
    $bio          = trim($_POST['bio'] ?? '') ?: null;
    $link_foto    = trim($_POST['link_foto'] ?? '') ?: null;

    $artistaForm = new Artista([
        'id'           => $id,
        'nome_arte'    => $nome_arte,
        'nome'         => $nome,
        'cognome'      => $cognome,
        'anno_nascita' => $anno_nascita,
        'anno_debutto' => $anno_debutto,
        'provenienza'  => $provenienza,
        'bio'          => $bio,
        'link_foto'    => $link_foto,
    ]);

    if ($id <= 0) {
        $errore = 'ID artista non valido.';
    } elseif ($nome_arte === '') {
        $errore = 'Il nome d\'arte è obbligatorio.';
    } else {
        if ($artistaRepo->updateArtista($artistaForm)) {
            header('Location: index.php');
            exit;
        } else {
            $errore = 'Errore durante il salvataggio delle modifiche.';
        }
    }
} else {
    // Caso 2: apertura normale della pagina (metodo GET)
    $artistaForm = $artistaCheck;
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

        <?php if (file_exists('nav.php')) { require_once 'nav.php'; } ?>

        <?php if ($errore !== ''): ?>
            <p class="errore"><?php echo htmlspecialchars($errore, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <form class="form-box" action="modifica_artista.php" method="post">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) ($artistaForm->id ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <label for="nome_arte">Nome d'arte:</label>
            <input type="text" id="nome_arte" name="nome_arte"
                   value="<?php echo htmlspecialchars((string) ($artistaForm->nome_arte ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required>

            <label for="nome">Nome:</label>
            <input type="text" id="nome" name="nome"
                   value="<?php echo htmlspecialchars((string) ($artistaForm->nome ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <label for="cognome">Cognome:</label>
            <input type="text" id="cognome" name="cognome"
                   value="<?php echo htmlspecialchars((string) ($artistaForm->cognome ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <label for="anno_nascita">Anno di nascita:</label>
            <input type="number" id="anno_nascita" name="anno_nascita"
                   value="<?php echo htmlspecialchars((string) ($artistaForm->anno_nascita ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <label for="anno_debutto">Anno di debutto:</label>
            <input type="number" id="anno_debutto" name="anno_debutto"
                   value="<?php echo htmlspecialchars((string) ($artistaForm->anno_debutto ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <label for="provenienza">Provenienza:</label>
            <input type="text" id="provenienza" name="provenienza"
                   value="<?php echo htmlspecialchars((string) ($artistaForm->provenienza ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <label for="bio">Bio:</label>
            <textarea id="bio" name="bio" rows="5"><?php echo htmlspecialchars((string) ($artistaForm->bio ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>

            <label for="link_foto">Link foto:</label>
            <input type="url" id="link_foto" name="link_foto"
                   value="<?php echo htmlspecialchars((string) ($artistaForm->link_foto ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

            <div class="form-actions">
                <button type="submit">Salva modifiche</button>
            </div>
        </form>
    </div>
</body>
</html>