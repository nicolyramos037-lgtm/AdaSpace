
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/CursoController.php";
require_once __DIR__ . "/../../controllers/FavoritoController.php";

$id_usuario = (int) $_SESSION["id_usuario"];
$id_curso = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id_curso || $id_curso <= 0) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/cursos/cursos.php");
    exit;
}

$cursoController = new CursoController();
$favoritoController = new FavoritoController();

$curso = $cursoController->buscarCursoPorUsuario(
    $id_curso,
    $id_usuario
);

if (!$curso) {
    http_response_code(404);
}

require_once __DIR__ . "/../../config/csrf.php";
$csrfTokenFormulario = validarFormularioCsrf("favoritos");

if ($_SERVER["REQUEST_METHOD"] === "POST" && $curso) {

    $acao = $_POST["acao"] ?? "";
    $idCursoPost = (int) ($_POST["id_curso"] ?? 0);

    if ($idCursoPost === (int) $curso["id_curso"]) {

        if ($acao === "adicionar") {
            $favoritoController->adicionarCurso(
                $id_usuario,
                $idCursoPost
            );

        } elseif ($acao === "remover") {
            $favoritoController->removerCurso(
                $id_usuario,
                $idCursoPost
            );
        }
    }

    header(
        "Location: /ProjetoConectaTI/ConectaTI/views/cursos/detalhes.php?id="
        . (int) $curso["id_curso"]
    );
    exit;
}

$cursosFavoritos = $favoritoController->listarCursos($id_usuario);

$idsFavoritos = [];

foreach ($cursosFavoritos as $cursoFavorito) {
    $idsFavoritos[] = (int) $cursoFavorito["id_curso"];
}

$favoritado = $curso
    && in_array((int) $curso["id_curso"], $idsFavoritos, true);

function e($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function formatarDataDetalhe($data): string
{
    if (empty($data)) {
        return "";
    }

    $timestamp = strtotime($data);

    return $timestamp ? date("d/m/Y", $timestamp) : "";
}

$linkCurso = trim((string) ($curso["link"] ?? ""));

$linkValido = filter_var(
    $linkCurso,
    FILTER_VALIDATE_URL
) && in_array(
    strtolower((string) parse_url($linkCurso, PHP_URL_SCHEME)),
    ["http", "https"],
    true
);

$gratuito = !empty($curso["gratuito"]);

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= $curso ? e($curso["titulo"]) . " - AdaSpace" : "Curso não encontrado - AdaSpace" ?>
    </title>

    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>"
    >

    <style>
        .detalhe-curso {
            max-width: 1050px;
            margin: 0 auto;
            padding: 35px 24px 60px;
        }

        .detalhe-voltar {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 25px;
            color: #654536;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
        }

        .detalhe-voltar:hover {
            color: #a66b50;
        }

        .detalhe-hero {
            position: relative;
            overflow: hidden;
            padding: 42px;
            border-radius: 22px;
            background: linear-gradient(120deg, #30211a, #654536);
            color: #fff;
        }

        .detalhe-eyebrow {
            display: inline-block;
            margin-bottom: 16px;
            color: #ead7c5;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .detalhe-hero h1 {
            max-width: 750px;
            margin: 0 0 14px;
            font-size: clamp(26px, 4vw, 38px);
            line-height: 1.2;
        }

        .detalhe-instituicao {
            color: #f1e2d4;
            font-size: 15px;
        }

        .detalhe-conteudo {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 290px;
            gap: 25px;
            margin-top: 25px;
            align-items: start;
        }

        .detalhe-secao,
        .detalhe-resumo {
            padding: 27px;
            border: 1px solid #f1e2d4;
            border-radius: 17px;
            background: #fff;
        }

        .detalhe-secao h2,
        .detalhe-resumo h2 {
            margin: 0 0 18px;
            color: #30211a;
            font-size: 20px;
        }

        .detalhe-descricao {
            color: #854731;
            font-size: 15px;
            line-height: 1.8;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .detalhe-resumo {
            position: sticky;
            top: 25px;
        }

        .detalhe-informacao {
            padding: 13px 0;
            border-bottom: 1px solid #f6ece0;
        }

        .detalhe-informacao:last-of-type {
            border-bottom: 0;
        }

        .detalhe-informacao span {
            display: block;
            margin-bottom: 5px;
            color: #a66b50;
            font-size: 12px;
        }

        .detalhe-informacao strong {
            color: #30211a;
            font-size: 14px;
        }

        .detalhe-gratuito {
            color: #26734a !important;
        }

        .detalhe-pago {
            color: #854731 !important;
        }

        .detalhe-acoes {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 24px;
        }

        .detalhe-botao {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            width: 100%;
            min-height: 46px;
            padding: 12px 16px;
            border: 0;
            border-radius: 10px;
            background: linear-gradient(110deg, #654536, #985337);
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            transition: transform .2s ease, opacity .2s ease;
        }

        .detalhe-botao:hover {
            transform: translateY(-2px);
            opacity: .92;
        }

        .detalhe-botao--favorito {
            border: 1px solid #ead7c5;
            background: #fff;
            color: #854731;
        }

        .detalhe-botao:focus-visible,
        .detalhe-voltar:focus-visible {
            outline: 3px solid rgba(166, 107, 80, .4);
            outline-offset: 3px;
        }

        .detalhe-indisponivel {
            padding: 12px;
            border-radius: 10px;
            background: #fbf6ee;
            color: #a66b50;
            font-size: 13px;
            line-height: 1.5;
            text-align: center;
        }

        .detalhe-erro {
            max-width: 650px;
            margin: 60px auto;
            padding: 35px;
            border: 1px solid #f1e2d4;
            border-radius: 18px;
            background: #fff;
            text-align: center;
        }

        .detalhe-erro h1 {
            color: #30211a;
        }

        .detalhe-erro p {
            color: #a66b50;
            line-height: 1.7;
        }

        @media (max-width: 760px) {
            .detalhe-conteudo {
                grid-template-columns: 1fr;
            }

            .detalhe-resumo {
                position: static;
            }

            .detalhe-hero {
                padding: 30px 24px;
            }
        }

        @media (max-width: 480px) {
            .detalhe-curso {
                padding: 22px 15px 40px;
            }

            .detalhe-secao,
            .detalhe-resumo {
                padding: 21px;
            }
        }
    </style>

</head>

<body class="app-shell" data-module="cursos" data-page="detalhes">

    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="app-content detalhe-curso" id="adaspace-content" tabindex="-1">

        <a
            href="/ProjetoConectaTI/ConectaTI/views/cursos/cursos.php"
            class="detalhe-voltar"
        >
            <span aria-hidden="true">←</span>
            Voltar ao catálogo
        </a>

        <?php if (!$curso): ?>

            <section class="detalhe-erro">

                <h1>Curso não encontrado</h1>

                <p>
                    Este curso não está disponível ou não está relacionado
                    às suas áreas de interesse.
                </p>

                <a
                    href="/ProjetoConectaTI/ConectaTI/views/cursos/cursos.php"
                    class="detalhe-botao"
                >
                    Voltar aos cursos
                </a>

            </section>

        <?php else: ?>

            <section class="detalhe-hero">

                <span class="detalhe-eyebrow">
                    DETALHES DO CURSO
                </span>

                <h1>
                    <?= e($curso["titulo"]) ?>
                </h1>

                <?php if (!empty($curso["instituicao"])): ?>

                    <p class="detalhe-instituicao">
                        Oferecido por <?= e($curso["instituicao"]) ?>
                    </p>

                <?php endif; ?>

            </section>

            <div class="detalhe-conteudo">

                <section class="detalhe-secao">

                    <h2>Sobre o curso</h2>

                    <div class="detalhe-descricao">
                        <?= !empty($curso["descricao"])
                            ? e($curso["descricao"])
                            : "Não há uma descrição cadastrada para este curso."
                        ?>
                    </div>

                </section>

                <aside class="detalhe-resumo">

                    <h2>Informações</h2>

                    <div class="detalhe-informacao">

                        <span>Instituição</span>

                        <strong>
                            <?= e($curso["instituicao"] ?: "Não informada") ?>
                        </strong>

                    </div>

                    <div class="detalhe-informacao">

                        <span>Modalidade</span>

                        <strong>
                            <?= e($curso["modalidade"] ?: "Não informada") ?>
                        </strong>

                    </div>

                    <div class="detalhe-informacao">

                        <span>Nível</span>

                        <strong>
                            <?= e($curso["nivel"] ?: "Não informado") ?>
                        </strong>

                    </div>

                    <div class="detalhe-informacao">

                        <span>Investimento</span>

                        <strong class="<?= $gratuito
                            ? "detalhe-gratuito"
                            : "detalhe-pago"
                        ?>">
                            <?= $gratuito ? "Gratuito" : "Pago" ?>
                        </strong>

                    </div>

                    <div class="detalhe-informacao">

                        <span>Data de início</span>

                        <strong>
                            <?= e(formatarDataDetalhe($curso["data_inicio"] ?? null) ?: "Não informada") ?>
                        </strong>

                    </div>

                    <div class="detalhe-informacao">

                        <span>Data de término</span>

                        <strong>
                            <?= e(formatarDataDetalhe($curso["data_fim"] ?? null) ?: "Não informada") ?>
                        </strong>

                    </div>

                    <div class="detalhe-acoes">

                        <?php if ($linkValido): ?>

                            <a
                                href="<?= e($linkCurso) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="detalhe-botao"
                            >
                                Acessar curso
                                <span aria-hidden="true">↗</span>
                            </a>

                        <?php else: ?>

                            <div class="detalhe-indisponivel">
                                O link de acesso ainda não está disponível.
                            </div>

                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $csrfTokenFormulario ?>">

                            <input
                                type="hidden"
                                name="id_curso"
                                value="<?= (int) $curso["id_curso"] ?>"
                            >

                            <input
                                type="hidden"
                                name="acao"
                                value="<?= $favoritado ? "remover" : "adicionar" ?>"
                            >

                            <button
                                type="submit"
                                class="detalhe-botao detalhe-botao--favorito"
                                aria-pressed="<?= $favoritado ? "true" : "false" ?>"
                            >
                                <?= $favoritado
                                    ? "♥ Remover dos favoritos"
                                    : "♡ Adicionar aos favoritos"
                                ?>
                            </button>

                        </form>

                    </div>

                </aside>

            </div>

        <?php endif; ?>

    </main>

</body>

</html>
