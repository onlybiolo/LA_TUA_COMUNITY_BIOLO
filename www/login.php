<?php
// Avvia o riprende la sessione utente
session_start();

// Se l'utente è già loggato, lo reindirizza alla home
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'Utente.php';

$errore = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errore = 'Inserisci email e password';
    } else {
        $utenteRepo = new Utente();
        $utente = $utenteRepo->getUtenteByEmail($email);

        if ($utente !== null && $utente->verificaPassword($password)) {
            $_SESSION['user_id'] = $utente->id;
            $_SESSION['username'] = $utente->username;

            header('Location: index.php');
            exit;
        } else {
            $errore = 'Email o password errati';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accedi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

    <header class="topbar">
        <div>
            <h1>Bentornato nella community</h1>
            <h2>Accedi al tuo account</h2>
        </div>

        <button type="button" onclick="window.location.href='index.php'">
            Torna alla home
        </button>
    </header>

    <?php if ($errore !== ''): ?>
        <p class="errore"><?= htmlspecialchars($errore, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="form-box" action="login.php" method="post">

        <label for="email">Email:</label>
        <input type="email" id="email" name="email"
               value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
               placeholder="La tua email" required>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password"
               placeholder="La tua password" required>

        <div class="form-actions">
            <button type="submit">Accedi</button>
        </div>

    </form>

    <p>Non hai ancora un account? <a href="registrati.php">Registrati</a></p>

</div>

</body>
</html>