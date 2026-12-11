<?php
// Avvia o riprende la sessione per verificare che l'utente sia autenticato.
// Deve stare sempre prima di qualsiasi output HTML o header().
session_start();

// Controllo di sicurezza lato server: se non c'è user_id nella sessione,
// l'utente non è loggato e viene rimandato a login.php.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'Artista.php';
$artistaRepo = new Artista();

// Recupero l'ID dell'artista da GET o POST e lo converto a intero.
$idArtista = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($idArtista <= 0 && isset($_POST['id'])) {
    $idArtista = (int) $_POST['id'];
}

if ($idArtista <= 0) {
    header('Location: index.php');
    exit;
}

// Controllo di proprietà lato server tramite metodo dell'oggetto Artista
$artista = $artistaRepo->getArtistaById($idArtista);
$currentUserId = (int) $_SESSION['user_id'];
$usernameLoggato = (string) ($_SESSION['username'] ?? '');

if (!$artista || !$artista->puoGestire($currentUserId, $usernameLoggato)) {
    header('Location: index.php');
    exit;
}

try {
    // Elimina il record tramite prepared statement dentro deleteArtista().
    $eliminato = $artistaRepo->deleteArtista($idArtista);

    if ($eliminato) {
        header('Location: index.php');
        exit;
    } else {
        echo "Errore durante l'eliminazione dell'artista.";
    }
} catch (Exception $e) {
    echo "Errore: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
?>