<?php
require_once 'Utente.php';
$u = new Utente();
$utente = $u->getUtenteByEmail('eros.posta.chiocciola.com@gmail.com');
var_dump($utente);
if ($utente) {
    var_dump($utente->verificaPassword('password'));
}