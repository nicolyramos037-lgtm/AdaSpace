<?php

session_start();
require_once __DIR__ . "/../../config/csrf.php";
require_once __DIR__ . "/../../dao/PerfilSocialDAO.php";

$visitante = (int) ($_SESSION["id_usuario"] ?? 0);
if (!$visitante) {
    header("Location: ../login/login.php");
    exit;
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit;
}
validarFormularioCsrf("perfil_social");

$acao = $_POST["acao"] ?? null;
$id = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
$texto = $_POST["comentario"] ?? "";
if (!is_string($acao) || !$id || !is_string($texto)) {
    http_response_code(400);
    exit("Dados inválidos.");
}
$texto = trim($texto);
if ($acao === "comentar" && ($texto === "" || mb_strlen($texto) > 500)) {
    http_response_code(422);
    exit("Escreva um comentário de até 500 caracteres.");
}

$social = new PerfilSocialDAO();
if (!$social->usuarioAtivo($visitante)) {
    http_response_code(403);
    exit("Conta indisponível.");
}
if (in_array($acao, ["curtir", "descurtir", "comentar", "compartilhar"], true)) {
    $dono = $social->atualizarPublicacao($id, $visitante, $acao, $texto);
    if ($dono === null) {
        http_response_code(404);
        exit("Publicação indisponível.");
    }
    if ($acao === "comentar") $_SESSION["perfil_comentario_aberto"] = $id;
    $destino = ($dono === $visitante ? "perfil.php" : "publico.php?id=" . $dono) . "#publicacao-" . $id;
    if (($_POST["retorno"] ?? "") === "comunidade") {
        require_once __DIR__ . "/../../dao/PerfilDestaqueDAO.php";
        $categoria = $_POST["categoria_feed"] ?? "";
        $busca = $_POST["busca_feed"] ?? "";
        $pagina = filter_var($_POST["pagina_feed"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 10000]]);
        $destino = "../duvidas/duvidas.php?" . http_build_query([
            "tipo" => is_string($categoria) && isset(PerfilDestaqueDAO::CATEGORIAS[$categoria]) ? $categoria : "",
            "q" => is_string($busca) ? mb_substr($busca, 0, 100) : "",
            "pagina" => $pagina ?: 1
        ]) . "#publicacao-" . $id;
    }
} elseif ($social->atualizarConexao($id, $visitante, $acao)) {
    if (($_POST["retorno"] ?? "") === "conexoes") {
        $tipo = $_POST["tipo_rede"] ?? null;
        $busca = $_POST["busca_rede"] ?? null;
        $pagina = filter_var($_POST["pagina_rede"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 10000]]);
        $destino = "conexoes.php?" . http_build_query([
            "painel" => ($_POST["painel_rede"] ?? "") === "1" ? "1" : null,
            "tipo" => is_string($tipo) && isset(PerfilSocialDAO::FILTROS[$tipo]) ? $tipo : "pessoas",
            "busca" => is_string($busca) ? mb_substr($busca, 0, 100) : "",
            "pagina" => $pagina ?: 1
        ]);
    } elseif (($_POST["retorno"] ?? "") === "comunidade") {
        $destino = "../duvidas/duvidas.php";
    } else {
        $destino = ($_POST["retorno"] ?? "") === "meu_perfil" ? "perfil.php" : "publico.php?id=" . $id;
    }
} else {
    http_response_code(400);
    exit("Esta ação não está disponível.");
}
header("Location: " . $destino, true, 303);
