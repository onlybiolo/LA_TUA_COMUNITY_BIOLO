<?php
// Avvia la sessione: se l'utente è già loggato, lo rimanda alla home
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'Utente.php';

$errore = '';
$successo = '';
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $conferma_password = $_POST['conferma_password'] ?? '';

    if ($username === '' || $email === '' || $password === '' || $conferma_password === '') {
        $errore = 'Compila tutti i campi';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errore = 'Inserisci un indirizzo email valido';
    } elseif ($password !== $conferma_password) {
        $errore = 'Le password non coincidono';
    } elseif (strlen($password) < 4) {
        $errore = 'La password deve avere almeno 4 caratteri';
    } else {
        $utenteRepo = new Utente();

        if ($utenteRepo->getUtenteByUsernameOrEmail($username, $email) !== null) {
            $errore = 'Username o email già utilizzati';
        } elseif ($utenteRepo->registraUtente($username, $email, $password)) {
            $successo = 'Registrazione avvenuta con successo! Ora puoi accedere.';
            $username = '';
            $email = '';
        } else {
            $errore = 'Errore durante la registrazione nel database';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrazione</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

    <header class="topbar">
        <div>
            <h1>Entra nella community</h1>
            <h2>Crea il tuo account</h2>
        </div>

        <button type="button" onclick="window.location.href='index.php'">
            Torna alla home
        </button>
    </header>

    <?php if ($errore !== ''): ?>
        <div class="error">
            <?php echo htmlspecialchars($errore, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if ($successo !== ''): ?>
        <div class="success">
            <?php echo htmlspecialchars($successo, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form class="form-box" action="registrati.php" method="post">

        <label for="username">Username:</label>
        <input type="text" id="username" name="username"
               value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"
               placeholder="Scegli uno username" required>

        <label for="email">Email:</label>
        <input type="email" id="email" name="email"
               value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
               placeholder="La tua email" required>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password"
               placeholder="Scegli una password" required>

        <label for="conferma_password">Conferma password:</label>
        <input type="password" id="conferma_password"
               name="conferma_password"
               placeholder="Ripeti la password" required>

        <div class="form-actions">
            <button type="submit">Registrati</button>
        </div>

    </form>

    <p>Hai già un account? <a href="login.php">Accedi</a></p>

</div>

</body>
</html>