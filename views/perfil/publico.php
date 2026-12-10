<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/PerfilUsuarioController.php";

$idUsuario = filter_var(
    $_GET["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if ($idUsuario === false) {
    http_response_code(400);
    echo "Perfil não encontrado.";
    exit;
}

$perfilController = new PerfilUsuarioController();
$perfil = $perfilController->buscarDadosPublicos($idUsuario);

if ($perfil === null) {
    http_response_code(404);
    echo "Este perfil público não está disponível.";
    exit;
}

require_once __DIR__ . "/../../dao/PerfilSocialDAO.php";

if ($perfil["tipo"] === "EMPRESA") {
    $socialDAO = new PerfilSocialDAO();
    $empresaPublica = $socialDAO->empresaPublica((int) $idUsuario);
    if ($empresaPublica === null) {
        http_response_code(404);
        exit("Este perfil público não está disponível.");
    }
    $perfil["nome"] = $empresaPublica["nome_fantasia"];
    $perfil["sobre"] = $perfil["sobre"] ?: $empresaPublica["descricao"];
}

$foto = $perfilController->imagemPublicaSegura(
    $perfil["foto_perfil"] ?? ""
);
$capa = $perfilController->imagemPublicaSegura(
    $perfil["imagem_capa"] ?? ""
);
$areas = array_values(
    array_filter(
        $perfilController->listarAreasPublicas($idUsuario),
        static function ($area) {
            return (int) $area["selecionada"] === 1;
        }
    )
);
require_once __DIR__ . "/../../dao/PerfilDestaqueDAO.php";
$destaques = (new PerfilDestaqueDAO())->listar($idUsuario);
$interessesPessoais = preg_split('/\R/', trim($perfil["interesses_pessoais"]), -1, PREG_SPLIT_NO_EMPTY);
$habilidades = $perfilController->listarHabilidadesPublicas($idUsuario);

$iniciais = "";
foreach (
    array_slice(
        preg_split('/\s+/', trim((string) $perfil["nome"])),
        0,
        2
    ) as $parte
) {
    if ($parte !== "") {
        $iniciais .= mb_strtoupper(
            mb_substr($parte, 0, 1, "UTF-8"),
            "UTF-8"
        );
    }
}

function escaparPerfilPublico($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function urlWebValidaPerfilPublico($url)
{
    if (
        !is_string($url) ||
        filter_var($url, FILTER_VALIDATE_URL) === false
    ) {
        return false;
    }

    return in_array(
        strtolower((string) parse_url($url, PHP_URL_SCHEME)),
        ["http", "https"],
        true
    );
}

?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title>Perfil público - AdaSpace</title>
    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>"
    >
    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/perfil-interativo.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/perfil-interativo.css") ?>"
    >
    <script src="/ProjetoConectaTI/ConectaTI/public/js/perfil-interativo.js?v=<?= (int) filemtime(__DIR__ . "/../../public/js/perfil-interativo.js") ?>" defer></script>
</head>

<body class="app-shell profile-journal profile-community profile-editorial" data-module="perfil" data-page="publico">
    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="app-content profile-workspace" id="adaspace-content" tabindex="-1">
        <?php
        $perfilDados = $perfil;
        $escapar = "escaparPerfilPublico";
        $editavel = false;
        $fotoPerfil = $foto;
        $capaPerfil = $capa;
        $iniciaisPerfil = $iniciais;
        $habilidadesPerfil = $habilidades;
        $areasSelecionadas = $areas;
        $formacaoBreve = mb_strlen(trim($perfil["formacao"])) <= 80 &&
            !str_contains(trim($perfil["formacao"]), "\n");
        $ehMentora = $perfil["tipo"] === "PROFISSIONAL" &&
            (new PerfilSocialDAO())->tipoConexao((int) $idUsuario) === "seguir";
        $linksPerfil = array_filter([
            "GitHub" => $perfil["github_url"],
            "Portfólio / Projetos" => $perfil["portfolio_url"],
            "LinkedIn" => $perfil["linkedin_url"]
        ], "urlWebValidaPerfilPublico");
        $emDestaque = array_slice(array_filter(
            $destaques ?? [],
            static fn ($item) => $item["categoria"] !== "publicacao"
        ), 0, 3);
        require __DIR__ . "/_cabecalho.php";
        ?>

        <div class="profile-journal__body">
            <div class="profile-journal__main">
                <?php require __DIR__ . "/_destaques.php"; ?>
                <?php if (empty($destaques)): ?>
                    <p class="profile-empty profile-community__feed-empty">Nenhuma publicação disponível.</p>
                <?php endif; ?>
            </div>
            <?php require __DIR__ . "/_informacoes.php"; ?>
        </div>

        <p class="profile-back-link">
            <a href="/ProjetoConectaTI/ConectaTI/views/duvidas/duvidas.php">
                ← Voltar para as dúvidas
            </a>
        </p>
    </main>
</body>
</html>
