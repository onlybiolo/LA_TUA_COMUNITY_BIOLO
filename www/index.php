<?php
// Avvia o riprende la sessione per sapere se c'è un utente autenticato.
// Va sempre in cima prima di qualsiasi tag HTML.
session_start();

// Includo la classe Artista una sola volta per caricare i dati dal database.
require_once 'Artista.php';

// Creo l'istanza del repository e recupero tutti gli artisti.
// Se in Artista::getArtisti() fai una LEFT JOIN con "utenti", potrai usare
// anche $artista->autore_username; in alternativa puoi usare $artista->creato_da.
$artistaRepo = new Artista();
$artisti = $artistaRepo->getArtisti();

// Variabile booleana comoda: vale true se l'utente ha effettuato il login, false se è ospite.
// Controllo user_id (impostato in login.php) così sappiamo che è un utente autenticato.
$isLoggato = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SoundCloud Trappers Underground Cave</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Box in alto con lo stato dell'utente -->
    <div class="box_sessione_utente">
        <?php if ($isLoggato && isset($_SESSION['username'])): ?>
            <!-- Utente loggato: mostro il suo username sanificato contro XSS -->
            <p>Benvenuto, <?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?>!</p>
        <?php else: ?>
            <!-- Utente non loggato: avviso che le azioni di modifica sono bloccate -->
            <p>Modalità ospite: <a href="login.php">accedi</a> per aggiungere, modificare o eliminare artisti.</p>
        <?php endif; ?>
    </div>

    <div class="container">
        <header class="topbar">
            <div>
                <h1>SoundCloud Trappers Underground Cave</h1>
                <h2>Tutti gli artisti presenti nella nostra community</h2>
            </div>

            <!-- Se $isLoggato è false, metto "disabled" così il pulsante non si può premere.
                 Uso title="..." per mostrare un suggerimento al passaggio del mouse. -->
            <button type="button"
                    <?php if (!$isLoggato): ?>
                        disabled title="Devi accedere per aggiungere un artista"
                    <?php else: ?>
                        onclick="window.location.href='aggiungi_artista.php'"
                    <?php endif; ?>>
                Aggiungi un nuovo artista
            </button>

            <!-- Se non è loggato mostro Registrazione e Login; se è loggato mostro Esci -->
            <?php if (!$isLoggato): ?>
                <button type="button" onclick="window.location.href='registrati.php'">
                    Pre-registrati
                </button>
                <button type="button" onclick="window.location.href='login.php'">
                    Accedi
                </button>
            <?php else: ?>
                <button type="button" onclick="window.location.href='logout.php'">
                    Esci
                </button>
            <?php endif; ?>
        </header>

        <!-- Griglia con tutte le card degli artisti -->
        <ul class="grid">
            <?php foreach ($artisti as $artista): ?>
                <?php
                    // Converto l'id a intero per sicurezza prima di inserirlo negli URL
                    $idArtista = (int) ($artista->id ?? 0);

                    // Recupero chi ha aggiunto l'artista: prima provo autore_username (dalla JOIN),
                    // poi creato_da (se hai salvato l'ID o il nome), altrimenti 'Anonimo'.
                    $creatoDa = $artista->autore_username ?? $artista->creato_da ?? 'Anonimo';
                ?>
                <li class="card">
                    <!-- Foto dell'artista -->
                    <div class="card-img">
                        <img src="<?php echo htmlspecialchars($artista->link_foto ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                             alt="Foto di <?php echo htmlspecialchars($artista->nome_arte ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <!-- Nome d'arte e provenienza -->
                    <div class="card-head">
                        <h3><?php echo htmlspecialchars($artista->nome_arte ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
                        <span class="origin">
                            <?php echo htmlspecialchars($artista->provenienza ?: '—', ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>

                    <!-- Dati anagrafici e anni -->
                    <div class="meta-grid">
                        <div class="meta-cell">
                            <span>Nome</span>
                            <strong>
                                <?php
                                    $nomeCompleto = trim(($artista->nome ?? '') . ' ' . ($artista->cognome ?? ''));
                                    echo htmlspecialchars($nomeCompleto ?: '—', ENT_QUOTES, 'UTF-8');
                                ?>
                            </strong>
                        </div>
                        <div class="meta-cell">
                            <span>Nato</span>
                            <strong>
                                <?php echo htmlspecialchars((string) ($artista->anno_nascita ?: '—'), ENT_QUOTES, 'UTF-8'); ?>
                            </strong>
                        </div>
                        <div class="meta-cell">
                            <span>Debutto</span>
                            <strong>
                                <?php echo htmlspecialchars((string) ($artista->anno_debutto ?: '—'), ENT_QUOTES, 'UTF-8'); ?>
                            </strong>
                        </div>
                    </div>

                    <!-- Biografia con a capo preservati in modo sicuro -->
                    <p class="bio">
                        <?php echo nl2br(htmlspecialchars($artista->bio ?? '', ENT_QUOTES, 'UTF-8')); ?>
                    </p>

                    <!-- Piede della card: mostra chi ha creato la scheda e la data di inserimento -->
                    <div class="card-foot">
                        <span>Creato da: <strong><?php echo htmlspecialchars((string) $creatoDa, ENT_QUOTES, 'UTF-8'); ?></strong></span>
                        <span><?php echo htmlspecialchars($artista->data_inserimento ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>

                    <!-- Pulsanti Modifica ed Elimina: disabilitati se l'utente non è loggato -->
                    <div class="update-buttons">
                        <button type="button" class="update-button"
                                <?php if (!$isLoggato): ?>
                                    disabled title="Devi accedere per modificare"
                                <?php else: ?>
                                    onclick="window.location.href='modifica_artista.php?id=<?php echo $idArtista; ?>'"
                                <?php endif; ?>>
                            Modifica
                        </button>

                        <button type="button" class="delete-button"
                                <?php if (!$isLoggato): ?>
                                    disabled title="Devi accedere per eliminare"
                                <?php else: ?>
                                    onclick="if (confirm('Sei sicuro di voler eliminare questo artista?')) { window.location.href='elimina_artista.php?id=<?php echo $idArtista; ?>'; }"
                                <?php endif; ?>>
                            Elimina
                        </button>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</body>
</html>