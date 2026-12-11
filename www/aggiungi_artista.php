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
$annoCorrente = (int) date('Y');

// Valori del form da mostrare nell'HTML: partono vuoti, poi in caso di errore
// mantengono i campi validi e svuotano solo quelli non validi.
$valori = [
    'nome_arte'    => '',
    'nome'         => '',
    'cognome'      => '',
    'anno_nascita' => '',
    'anno_debutto' => '',
    'provenienza'  => '',
    'bio'          => '',
    'link_foto'    => '',
];

// Controllo se il form è stato inviato con metodo POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Leggo i valori inviati dal form mantenendo quelli testuali/bio utili
    $nome_arteRaw    = trim($_POST['nome_arte'] ?? '');
    $nomeRaw         = trim($_POST['nome'] ?? '');
    $cognomeRaw      = trim($_POST['cognome'] ?? '');
    $annoNascitaRaw  = trim($_POST['anno_nascita'] ?? '');
    $annoDebuttoRaw  = trim($_POST['anno_debutto'] ?? '');
    $provenienzaRaw  = trim($_POST['provenienza'] ?? '');
    $bioRaw          = trim($_POST['bio'] ?? '');
    $linkFotoRaw     = trim($_POST['link_foto'] ?? '');

    // Di base conservo tutto ciò che l'utente ha scritto
    $valori = [
        'nome_arte'    => $nome_arteRaw,
        'nome'         => $nomeRaw,
        'cognome'      => $cognomeRaw,
        'anno_nascita' => $annoNascitaRaw,
        'anno_debutto' => $annoDebuttoRaw,
        'provenienza'  => $provenienzaRaw,
        'bio'          => $bioRaw,
        'link_foto'    => $linkFotoRaw,
    ];

    $erroriCampi = [];

    // 1. Nome d'arte obbligatorio
    if ($nome_arteRaw === '') {
        $erroriCampi[] = "Il nome d'arte è obbligatorio.";
        $valori['nome_arte'] = '';
    }

    // 2. Validazione anno di nascita (se compilato): svuoto solo questo campo se non è valido
    $anno_nascita = null;
    if ($annoNascitaRaw !== '') {
        $annoParsed = filter_var($annoNascitaRaw, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1900, 'max_range' => $annoCorrente]
        ]);
        if ($annoParsed === false) {
            $erroriCampi[] = "Anno di nascita non valido (inserisci un anno tra 1900 e {$annoCorrente}).";
            $valori['anno_nascita'] = ''; // svuoto solo il campo sbagliato
        } else {
            $anno_nascita = $annoParsed;
        }
    }

    // 3. Validazione anno di debutto (se compilato): svuoto solo questo campo se non è valido
    $anno_debutto = null;
    if ($annoDebuttoRaw !== '') {
        $debuttoParsed = filter_var($annoDebuttoRaw, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1900, 'max_range' => $annoCorrente]
        ]);
        if ($debuttoParsed === false) {
            $erroriCampi[] = "Anno di debutto non valido (inserisci un anno tra 1900 e {$annoCorrente}).";
            $valori['anno_debutto'] = ''; // svuoto solo il campo sbagliato
        } else {
            $anno_debutto = $debuttoParsed;
        }
    }

    // 4. Validazione link foto (se compilato): svuoto solo questo campo se non è un URL valido
    $link_foto = null;
    if ($linkFotoRaw !== '') {
        $scheme = strtolower((string) parse_url($linkFotoRaw, PHP_URL_SCHEME));
        if (!filter_var($linkFotoRaw, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
            $erroriCampi[] = "Link foto non valido (deve iniziare con http:// o https://).";
            $valori['link_foto'] = ''; // svuoto solo il campo sbagliato
        } else {
            $link_foto = $linkFotoRaw;
        }
    }

    // Converto i campi opzionali vuoti in null per il database
    $nome        = $nomeRaw !== '' ? $nomeRaw : null;
    $cognome     = $cognomeRaw !== '' ? $cognomeRaw : null;
    $provenienza = $provenienzaRaw !== '' ? $provenienzaRaw : null;
    $bio         = $bioRaw !== '' ? $bioRaw : null;

    if (!empty($erroriCampi)) {
        // Mostro tutti gli errori trovati lasciando intatti gli altri campi
        $errore = implode(' ', $erroriCampi);
    } else {
        // Tutti i campi sono validi: creo l'oggetto Artista e salvo
        $nuovoArtista               = new Artista();
        $nuovoArtista->nome_arte    = $nome_arteRaw;
        $nuovoArtista->nome         = $nome;
        $nuovoArtista->cognome      = $cognome;
        $nuovoArtista->anno_nascita = $anno_nascita;
        $nuovoArtista->anno_debutto = $anno_debutto;
        $nuovoArtista->provenienza  = $provenienza;
        $nuovoArtista->bio          = $bio;
        $nuovoArtista->link_foto    = $link_foto;
        $nuovoArtista->creato_da    = (int) $_SESSION['user_id'];

        $artistaRepo = new Artista();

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
            <input type="text" id="nome_arte" name="nome_arte"
                   value="<?php echo htmlspecialchars($valori['nome_arte'], ENT_QUOTES, 'UTF-8'); ?>" required>

            <label for="nome">Nome:</label>
            <input type="text" id="nome" name="nome"
                   value="<?php echo htmlspecialchars($valori['nome'], ENT_QUOTES, 'UTF-8'); ?>">

            <label for="cognome">Cognome:</label>
            <input type="text" id="cognome" name="cognome"
                   value="<?php echo htmlspecialchars($valori['cognome'], ENT_QUOTES, 'UTF-8'); ?>">

            <label for="anno_nascita">Anno di nascita:</label>
            <input type="number" id="anno_nascita" name="anno_nascita"
                   value="<?php echo htmlspecialchars($valori['anno_nascita'], ENT_QUOTES, 'UTF-8'); ?>">

            <label for="anno_debutto">Anno di debutto:</label>
            <input type="number" id="anno_debutto" name="anno_debutto"
                   value="<?php echo htmlspecialchars($valori['anno_debutto'], ENT_QUOTES, 'UTF-8'); ?>">

            <label for="provenienza">Provenienza:</label>
            <input type="text" id="provenienza" name="provenienza"
                   value="<?php echo htmlspecialchars($valori['provenienza'], ENT_QUOTES, 'UTF-8'); ?>">

            <label for="bio">Bio:</label>
            <textarea id="bio" name="bio" rows="5"><?php echo htmlspecialchars($valori['bio'], ENT_QUOTES, 'UTF-8'); ?></textarea>

            <label for="link_foto">Link foto:</label>
            <input type="url" id="link_foto" name="link_foto"
                   value="<?php echo htmlspecialchars($valori['link_foto'], ENT_QUOTES, 'UTF-8'); ?>">

            <div class="form-actions">
                <button type="submit">Aggiungi artista</button>
            </div>
        </form>
    </div>
</body>
</html>