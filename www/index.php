<?php
// Avvia o riprende la sessione per sapere se c'è un utente autenticato.
// Va sempre in cima prima di qualsiasi tag HTML.
session_start();

// Includo la classe Artista una sola volta per caricare i dati dal database.
require_once 'Artista.php';
require_once 'Valutazioni_artista.php';

$artistaRepo = new Artista();
$artisti = $artistaRepo->getArtisti();

$isLoggato = isset($_SESSION['user_id']);
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$usernameLoggato = (string) ($_SESSION['username'] ?? '');

$valRepo = new Valutazioni_artista();
$riepiloghi = $valRepo->getRiepiloghiMappa($isLoggato ? $currentUserId : null);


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
            <p>Benvenuto, <?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?>!</p>
        <?php else: ?>
            <p>Modalità ospite: <a href="login.php">accedi</a> per aggiungere, modificare o eliminare artisti.</p>
        <?php endif; ?>
    </div>

    <div class="container">
        <header class="topbar">
            <div>
                <h1>SoundCloud Trappers Underground Cave</h1>
                <h2>Tutti gli artisti presenti nella nostra community</h2>
            </div>
        </header>

        <?php require_once 'nav.php'; ?>

        <!-- Griglia con tutte le card degli artisti -->
        <ul class="grid">
            <?php foreach ($artisti as $artista): ?>
                <?php
                    $idArtista = (int) ($artista->id ?? 0);
                    $creatoDa = $artista->etichettaAutore();
                    $puoGestire = $isLoggato && $artista->puoGestire($currentUserId, $usernameLoggato);
                    $r = $riepiloghi[$idArtista] ?? ['like_count' => 0, 'dislike_count' => 0, 'voto_utente' => null];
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
                        <div class="pulsanti-valutazione">
                            <form action="vota_artista.php" method="post">
                                <input type="hidden" name="artista_id" value="<?php echo $idArtista; ?>">
                                <input type="hidden" name="voto" value="1">
                                <button type="submit"
                                        class="like-button <?php echo $r['voto_utente'] === 1 ? 'active' : ''; ?>"
                                        <?php if (!$isLoggato): ?>disabled title="Devi essere loggato per votare"<?php endif; ?>>
                                    Like (<?php echo (int) $r['like_count']; ?>)
                                </button>
                            </form>

                            <form action="vota_artista.php" method="post">
                                <input type="hidden" name="artista_id" value="<?php echo $idArtista; ?>">
                                <input type="hidden" name="voto" value="-1">
                                <button type="submit"
                                        class="dislike-button <?php echo $r['voto_utente'] === -1 ? 'active' : ''; ?>"
                                        <?php if (!$isLoggato): ?>disabled title="Devi essere loggato per votare"<?php endif; ?>>
                                    Dislike (<?php echo (int) $r['dislike_count']; ?>)
                                </button>
                            </form>
                        </div>
                        <span class="origin">
                            <?php echo htmlspecialchars($artista->provenienza ?: '—', ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>

                    <!-- Dati anagrafici e anni -->
                    <div class="meta-grid">
                        <div class="meta-cell">
                            <span>Nome</span>
                            <strong>
                                <?php echo htmlspecialchars($artista->nomeCompleto(), ENT_QUOTES, 'UTF-8'); ?>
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
                        <span>Creato da: <strong><?php echo htmlspecialchars($creatoDa, ENT_QUOTES, 'UTF-8'); ?></strong></span>
                        <span><?php echo htmlspecialchars($artista->data_inserimento ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>

                    <!-- Pulsanti Modifica ed Elimina -->
                    <div class="update-buttons">
                        <button type="button" class="update-button"
                                <?php if (!$puoGestire): ?>
                                    disabled title="Puoi modificare solo gli artisti creati da te"
                                <?php else: ?>
                                    onclick="window.location.href='modifica_artista.php?id=<?php echo $idArtista; ?>'"
                                <?php endif; ?>>
                            Modifica
                        </button>

                        <button type="button" class="delete-button"
                                <?php if (!$puoGestire): ?>
                                    disabled title="Puoi eliminare solo gli artisti creati da te"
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