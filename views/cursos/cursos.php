
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

$catalogo = "/ProjetoConectaTI/ConectaTI/views/conteudos/conteudos.php?formato=curso";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    header("Location: " . $catalogo, true, 307);
    exit;
}

header("Location: " . $catalogo);
exit;
