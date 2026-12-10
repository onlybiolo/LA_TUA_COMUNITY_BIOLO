<?php
//avvio la sessione o la riprendo
session_start();

//svuoto l'array session
$_SESSION = [];

//distruggo la session
session_destroy();

header("Location: index.php");
exit();
?>