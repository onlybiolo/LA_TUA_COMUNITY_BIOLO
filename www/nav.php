<?php
// Verifica se l'utente è autenticato controllando user_id nella sessione.
$isLoggedIn = isset($_SESSION['user_id']);
$paginaCorrente = basename($_SERVER['PHP_SELF'] ?? '');
?>
<nav class="nav-bar" aria-label="Navigazione principale">
    <div class="nav-links">
        <a href="index.php" class="<?php echo $paginaCorrente === 'index.php' ? 'active' : ''; ?>">
            Home
        </a>

        <?php if ($isLoggedIn): ?>
            <a href="aggiungi_artista.php" class="<?php echo $paginaCorrente === 'aggiungi_artista.php' ? 'active' : ''; ?>">
                + Aggiungi artista
            </a>
        <?php else: ?>
            <a href="login.php" class="<?php echo $paginaCorrente === 'login.php' ? 'active' : ''; ?>">
                Accedi
            </a>
            <a href="registrati.php" class="<?php echo $paginaCorrente === 'registrati.php' ? 'active' : ''; ?>">
                Registrati
            </a>
        <?php endif; ?>
    </div>

    <div class="nav-session">
        <?php if ($isLoggedIn): ?>
            <span class="nav-user">
                Utente: <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'Loggato', ENT_QUOTES, 'UTF-8'); ?></strong>
            </span>
            <a href="logout.php" class="nav-logout">Logout</a>
        <?php else: ?>
            <span class="nav-guest">Modalità ospite</span>
        <?php endif; ?>
    </div>
</nav>