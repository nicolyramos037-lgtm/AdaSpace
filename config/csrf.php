<?php

function validarFormularioCsrf(string $formulario): string
{
    $_SESSION["csrf_formularios"][$formulario] ??= bin2hex(random_bytes(32));
    $token = $_SESSION["csrf_formularios"][$formulario];

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $recebido = $_POST["csrf_token"] ?? null;
        if (!is_string($recebido) || !hash_equals($token, $recebido)) {
            http_response_code(403);
            exit("Sessão do formulário inválida. Volte à página e tente novamente.");
        }
    }

    return $token;
}
