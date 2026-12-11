<?php
// Avvia o riprende la sessione per leggere i dati dell'utente loggato.
// Deve stare prima di qualsiasi output o header().
session_start();

// Controllo di sicurezza lato server: solo gli utenti autenticati possono votare.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Accetto solo richieste POST: un link GET non deve poter cambiare un voto.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

require_once 'Valutazioni_artista.php';

// Leggo e converto a intero i dati inviati dal form.
$artistaId = (int) ($_POST['artista_id'] ?? 0);
$voto      = (int) ($_POST['voto'] ?? 0);

// L'id dell'utente viene dalla sessione, non dal form: nessuno può votare al posto di un altro.
$utenteId = (int) $_SESSION['user_id'];

// Eseguo il voto solo se i dati sono validi (voto ammesso: 1 oppure -1).
if ($artistaId > 0 && in_array($voto, [1, -1], true)) {
    $valRepo = new Valutazioni_artista();
    // vota() inserisce, cambia o rimuove il voto a seconda dello stato attuale.
    $valRepo->vota($artistaId, $utenteId, $voto);
}

// In ogni caso torno alla home.
header('Location: index.php');
exit;