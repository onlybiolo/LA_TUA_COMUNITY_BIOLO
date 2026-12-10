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

// Recupero l'ID dall'URL ($_GET['id']) e lo converto a intero con (int).
// Se non è passato o non è un numero valido, (int) restituirà 0.
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Verifico che l'ID sia maggiore di zero (gli ID auto-increment nel DB partono da 1).
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Includo la classe Artista per usare il suo metodo deleteArtista().
require_once 'Artista.php';

try {
    // Creo l'istanza della classe e chiedo l'eliminazione del record con quell'ID.
    // All'interno di deleteArtista() viene già usato un prepared statement (:id).
    $artistaRepo = new Artista();
    $eliminato = $artistaRepo->deleteArtista($id);

    if ($eliminato) {
        // Eliminazione riuscita: torno alla pagina principale.
        header('Location: index.php');
        exit;
    } else {
        echo "Errore durante l'eliminazione dell'artista.";
    }
} catch (Exception $e) {
    // Intercetta eventuali eccezioni inattese senza interrompere bruscamente senza contesto.
    echo "Errore: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
?>