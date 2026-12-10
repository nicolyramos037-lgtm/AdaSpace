<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/PerfilUsuarioController.php";

$perfilController = new PerfilUsuarioController();
$csrfToken = $perfilController->csrfToken();
$perfilDados = $perfilController->buscarPerfil();

if ($perfilDados === null) {
    http_response_code(403);
    echo "Não foi possível carregar o perfil desta conta.";
    exit;
}

$areasPerfil = $perfilController->listarAreas();
$habilidadesPerfil = $perfilController->listarHabilidades();

$tituloSalvo = $perfilDados["titulo_profissional"];
$id_usuario = $perfilDados["id_usuario"];
$nome = $perfilDados["nome"];
$tipo = $perfilDados["tipo"];
$ehMentora = (int) ($perfilDados["eh_mentora"] ?? 0) === 1;

require_once __DIR__ . "/../../dao/PerfilDestaqueDAO.php";
$destaqueDAO = new PerfilDestaqueDAO();
$mensagem = $_SESSION["mensagem_perfil"] ?? $_SESSION["mensagem_destaque_perfil"] ?? "";
unset($_SESSION["mensagem_perfil"], $_SESSION["mensagem_destaque_perfil"]);
$rascunho = [];
$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $acao = $_POST["acao"] ?? "";
    $tokenRecebido = $_POST["csrf_token"] ?? "";

    if (
        !is_string($tokenRecebido) ||
        $tokenRecebido === "" ||
        !hash_equals($csrfToken, $tokenRecebido)
    ) {
        http_response_code(403);
        $erro =
            "Sua sessão do formulário expirou. Atualize a página e tente novamente.";
    } elseif (in_array($acao, ["publicar_destaque", "remover_destaque"], true)) {
        try {
            if ($acao === "publicar_destaque") {
                $rascunho = array_filter($_POST, "is_string");
                $erro = $destaqueDAO->publicar($id_usuario, $_POST) ?? "";
                $confirmacao = "Publicação adicionada ao perfil.";
            } else {
                $idDestaque = filter_var($_POST["id_destaque"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
                if ($idDestaque === false || !$destaqueDAO->remover($id_usuario, $idDestaque)) {
                    $erro = "A publicação não foi encontrada no seu perfil.";
                }
                $confirmacao = "Publicação removida.";
            }
        } catch (mysqli_sql_exception $falha) {
            error_log("Falha ao atualizar destaque do perfil: " . $falha->getCode());
            $erro = "Não foi possível atualizar a publicação. Tente novamente.";
        }
        if ($erro === "") {
            $_SESSION["mensagem_perfil"] = $confirmacao;
            header("Location: perfil.php", true, 303);
            exit;
        }
    } elseif ($acao === "perfil") {
        $resultadoPerfil = $perfilController->salvarPerfil(
            $_POST,
            $_FILES
        );

        if ($resultadoPerfil["sucesso"]) {
            $mensagem = $resultadoPerfil["mensagem"];
            $csrfToken = $perfilController->csrfToken();
            $perfilDados = $perfilController->buscarPerfil();
            $tituloSalvo = $perfilDados["titulo_profissional"] ?? "";
            $areasPerfil = $perfilController->listarAreas();
            $habilidadesPerfil = $perfilController->listarHabilidades();

            if ($perfilDados !== null) {
                $nome = $perfilDados["nome"];
                $tipo = $perfilDados["tipo"];
                $id_usuario = $perfilDados["id_usuario"];
            }
        } else {
            $erro = $resultadoPerfil["mensagem"];
            $areasEnviadas = $_POST["areas"] ?? [];
            if (is_array($areasEnviadas)) {
                foreach ($areasPerfil as &$areaPerfil) {
                    $areaPerfil["selecionada"] = in_array((string) $areaPerfil["id_area"], $areasEnviadas, true);
                }
                unset($areaPerfil);
            }


            foreach (
                [
                    "nome",
                    "titulo_profissional",
                    "localizacao",
                    "descricao_curta",
                    "interesses_pessoais",
                    "sobre",
                    "formacao",
                    "experiencia",
                    "linkedin_url",
                    "github_url",
                    "portfolio_url"
                ] as $campoPerfil
            ) {
                if (
                    isset($_POST[$campoPerfil]) &&
                    is_string($_POST[$campoPerfil])
                ) {
                    $perfilDados[$campoPerfil] =
                        trim($_POST[$campoPerfil]);
                }
            }

            if (isset($_POST["nome"]) && is_string($_POST["nome"])) {
                $nome = trim($_POST["nome"]);
            }
        }

    } elseif ($erro === "") {
        http_response_code(400);
        $erro = "A ação solicitada não é válida.";
    }
}

function escaparPerfilInterativo($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function imagemPerfilSegura($caminho)
{
    if (
        is_string($caminho) &&
        preg_match(
            '#\A/ProjetoConectaTI/ConectaTI/public/uploads/perfil/[a-f0-9]{40}\.(?:jpg|png|webp)\z#',
            $caminho
        )
    ) {
        return $caminho;
    }

    return "";
}

function urlPerfilSegura($url)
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

$destaques = $destaqueDAO->listar($id_usuario);
$areasSelecionadas = array_filter($areasPerfil, static function ($area) {
    return (int) $area["selecionada"] === 1;
});
$municipios = PerfilUsuarioController::municipios();
$localSalvo = $perfilDados["localizacao"];
preg_match('/^(.*?)\s*[-–]\s*([A-Z]{2})$/u', $localSalvo, $partesLocal);
$ufPerfil = $partesLocal[2] ?? "";
$cidadePerfil = $partesLocal[1] ?? "";
if ($erro !== "" && ($_POST["acao"] ?? "") === "perfil") {
    $ufPerfil = is_string($_POST["uf"] ?? null) ? $_POST["uf"] : $ufPerfil;
    $cidadePerfil = is_string($_POST["cidade"] ?? null) ? $_POST["cidade"] : $cidadePerfil;
}
$interessesPessoais = preg_split('/\R/', trim($perfilDados["interesses_pessoais"]), -1, PREG_SPLIT_NO_EMPTY);
$formacaoBreve = mb_strlen(trim($perfilDados["formacao"])) <= 80 &&
    !str_contains(trim($perfilDados["formacao"]), "\n");
$fotoPerfil = imagemPerfilSegura($perfilDados["foto_perfil"] ?? "");
$fotoContaMenu = $fotoPerfil;
$capaPerfil = imagemPerfilSegura($perfilDados["imagem_capa"] ?? "");
$habilidadesTexto = implode("\n", $habilidadesPerfil);
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["acao"] ?? "") === "perfil" &&
    isset($_POST["habilidades_texto"]) &&
    is_string($_POST["habilidades_texto"])
) {
    $habilidadesTexto = $_POST["habilidades_texto"];
}
$iniciaisPerfil = "";
$partesNome = preg_split('/\s+/', trim($nome));
foreach (array_slice($partesNome, 0, 2) as $parteNome) {
    if ($parteNome !== "") {
        $iniciaisPerfil .= mb_strtoupper(
            mb_substr($parteNome, 0, 1, "UTF-8"),
            "UTF-8"
        );
    }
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
    <title>Meu Perfil - AdaSpace</title>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/perfil-interativo.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/perfil-interativo.css") ?>">
    <script
        src="/ProjetoConectaTI/ConectaTI/public/js/perfil-interativo.js?v=<?= (int) filemtime(__DIR__ . "/../../public/js/perfil-interativo.js") ?>"
        defer
    ></script>
</head>

<body
    class="app-shell profile-page profile-journal profile-community profile-editorial"
    data-profile-editor-open="<?= (
        ($_GET["editar"] ?? "") === "1" ||
        ($_SERVER["REQUEST_METHOD"] === "POST" &&
        ($_POST["acao"] ?? "") === "perfil" && $erro !== "")
    ) ? "true" : "false" ?>"
    data-module="perfil" data-page="perfil"
>
    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="app-content profile-workspace" id="adaspace-content" tabindex="-1">
        <?php if ($mensagem !== ""): ?>
            <p class="profile-feedback profile-feedback--success" role="status" aria-live="polite">
                <?= escaparPerfilInterativo($mensagem) ?>
            </p>
        <?php endif; ?>

        <?php if ($erro !== ""): ?>
            <p class="profile-feedback profile-feedback--error" role="alert" aria-live="assertive">
                <?= escaparPerfilInterativo($erro) ?>
            </p>
        <?php endif; ?>

        <?php
        $escapar = "escaparPerfilInterativo";
        $editavel = true;
        require __DIR__ . "/_cabecalho.php";
        ?>

        <?php
        $filtros = [
            "todas" => ["Publicações", []],
            "projetos" => ["Projetos", ["projeto"]],
            "conquistas" => ["Conquistas", ["conquista"]],
            "compartilhamentos" => ["Compartilhamentos", ["empresa", "compartilhamento", "outro"]]
        ];
        $filtroPedido = $_GET["publicacoes"] ?? "";
        $filtro = is_string($filtroPedido) && isset($filtros[$filtroPedido]) ? $filtroPedido : "todas";
        $categoriasFiltro = $filtros[$filtro][1];
        $publicacoes = $destaques === null || $categoriasFiltro === []
            ? $destaques
            : array_filter($destaques, static fn ($item) => in_array($item["categoria"], $categoriasFiltro, true));
        $emDestaque = $filtro === "todas" ? array_slice(array_filter(
            $destaques ?? [],
            static fn ($item) => $item["categoria"] !== "publicacao"
        ), 0, 3) : [];
        $linksPerfil = array_filter([
            "GitHub" => $perfilDados["github_url"],
            "Portfólio / Projetos" => $perfilDados["portfolio_url"],
            "LinkedIn" => $perfilDados["linkedin_url"]
        ], "urlPerfilSegura");
        ?>

        <div class="profile-journal__body">
            <div class="profile-journal__main">
                <nav class="profile-community__filters" aria-label="Publicações do perfil">
                    <?php foreach ($filtros as $chave => [$rotulo, $categorias]): ?>
                        <?php $total = $categorias === [] ? count($destaques ?? []) : count(array_filter(
                            $destaques ?? [],
                            static fn ($item) => in_array($item["categoria"], $categorias, true)
                        )); ?>
                        <a href="?publicacoes=<?= $chave ?>"<?= $filtro === $chave ? ' aria-current="page"' : "" ?>>
                            <?= $rotulo ?><?= $total > 0 ? " (" . $total . ")" : "" ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <?php $destaques = $publicacoes; ?>
                <?php require __DIR__ . "/_destaques.php"; ?>
            </div>

            <?php require __DIR__ . "/_informacoes.php"; ?>
        </div>

        <?php if ($tipo === "USUARIA"): ?>
            <section class="profile-professional-callout">
                <div>
                    <p class="profile-eyebrow">Próximo passo</p>
                    <h2>Sua trajetória profissional</h2>
                    <p>
                        Já atua com tecnologia? Conheça a solicitação para
                        apresentar seu perfil profissional à comunidade AdaSpace.
                    </p>
                </div>
                <a
                    class="profile-button profile-button--secondary"
                    href="/ProjetoConectaTI/ConectaTI/views/profissionais/solicitar.php"
                >
                    Solicitar perfil profissional
                </a>
            </section>
        <?php endif; ?>

        <p class="profile-back-link">
            <a href="/ProjetoConectaTI/ConectaTI/views/inicio/inicio.php">
                ← Voltar para o início
            </a>
        </p>
    </main>

    <?php require __DIR__ . "/_editor.php"; ?>
</body>

</html>