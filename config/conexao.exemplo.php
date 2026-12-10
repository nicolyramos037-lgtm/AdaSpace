<?php

$host = "localhost";
$usuario = "root";
$senha = "";
$banco = "ada space";

try {
    $conexao = new mysqli($host, $usuario, $senha, $banco);
    if ($conexao->connect_errno || !$conexao->set_charset("utf8mb4")) {
        throw new RuntimeException("Falha ao inicializar a conexão MySQLi.");
    }
} catch (mysqli_sql_exception | RuntimeException $erro) {
    error_log("Falha na conexão com o banco AdaSpace (código " . $erro->getCode() . ").");
    if (PHP_SAPI === "cli") {
        fwrite(STDERR, "Banco de dados indisponível." . PHP_EOL);
        exit(1);
    }
    http_response_code(503);
    exit("Banco de dados indisponível. Tente novamente mais tarde.");
}
