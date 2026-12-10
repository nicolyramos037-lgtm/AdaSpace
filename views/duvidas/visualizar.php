
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header(
        "Location: /ProjetoConectaTI/ConectaTI/views/login/login.php"
    );
    exit;
}

require_once __DIR__ . "/../../config/conexao.php";
require_once __DIR__ . "/../../controllers/RespostaController.php";
require_once __DIR__ . "/_participante.php";

$id_usuario = (int) $_SESSION["id_usuario"];
$tipo = (string) ($_SESSION["tipo"] ?? "");

$id_duvida = filter_var(
    $_GET["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

$mensagem = "";
$mensagemSucesso = false;
$duvida = null;
$respostas = [];
$podeResponder = false;
$erroCarregamento = false;

function escaparDuvida($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Gerar um token específico para as ações desta página.
if (empty($_SESSION["csrf_visualizar_duvida"])) {
    $_SESSION["csrf_visualizar_duvida"] =
        bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_visualizar_duvida"];

if ($id_duvida === false) {
    http_response_code(400);
    $mensagem = "Dúvida não encontrada.";
} else {
    try {
        // Carregar a dúvida solicitada.
        $sql = "SELECT
                    d.id_duvida,
                    d.id_usuario,
                    d.id_profissional,
                    d.id_empresa,
                    d.titulo,
                    d.pergunta,
                    d.status,
                    d.data_criacao,
                    d.data_resposta,
                    COALESCE(a.nome, 'Área não informada') AS area,
                    u.nome AS nome_autora,
                    u.tipo AS tipo_autora,
                    u.status AS status_autora,
                    COALESCE(
                        NULLIF(pu.foto_perfil, ''),
                        p.foto,
                        ''
                    ) AS foto_autora,
                    p.id_profissional AS id_profissional_autora,
                    p.status AS status_profissional_autora
                FROM duvida d
                LEFT JOIN area_ti a
                    ON d.id_area = a.id_area
                INNER JOIN usuario u
                    ON d.id_usuario = u.id_usuario
                LEFT JOIN perfil_usuario pu
                    ON pu.id_usuario = u.id_usuario
                LEFT JOIN profissional p
                    ON p.id_usuario = u.id_usuario
                   AND p.status = 'ATIVO'
                   AND u.tipo = 'PROFISSIONAL'
                WHERE d.id_duvida = ?
                LIMIT 1";

        $stmt = $conexao->prepare($sql);

        $stmt->bind_param("i", $id_duvida);
        $stmt->execute();

        $duvida = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$duvida) {
            http_response_code(404);
            $mensagem = "Dúvida não encontrada.";
        } else {
            // Preservar as permissões de resposta existentes.
            if ($tipo === "ADMINISTRADORA") {
                $podeResponder = true;

            } elseif ($tipo === "PROFISSIONAL") {
                $sql = "SELECT id_profissional
                        FROM profissional
                        WHERE id_usuario = ?
                          AND status = 'ATIVO'
                        LIMIT 1";

                $stmt = $conexao->prepare($sql);
                $stmt->bind_param("i", $id_usuario);
                $stmt->execute();

                $profissional =
                    $stmt->get_result()->fetch_assoc();

                $stmt->close();

                $podeResponder = $profissional
                    && (int) $duvida["id_profissional"] ===
                        (int) $profissional["id_profissional"];

            } elseif ($tipo === "EMPRESA") {
                $sql = "SELECT id_empresa
                        FROM empresa
                        WHERE id_usuario = ?
                          AND status = 'ATIVA'
                        LIMIT 1";

                $stmt = $conexao->prepare($sql);
                $stmt->bind_param("i", $id_usuario);
                $stmt->execute();

                $empresa = $stmt->get_result()->fetch_assoc();

                $stmt->close();

                $podeResponder = $empresa
                    && (int) $duvida["id_empresa"] ===
                        (int) $empresa["id_empresa"];
            }

            $respostaController = new RespostaController();

            // Carregar respostas ATIVAS antes de validar ações
            // de remoção. Isso também confirma que cada resposta
            // pertence à dúvida exibida.
            $respostas =
                $respostaController->listarRespostas($id_duvida);

            if ($_SERVER["REQUEST_METHOD"] === "POST") {
                $tokenRecebido = $_POST["csrf_token"] ?? "";

                if (
                    !is_string($tokenRecebido) ||
                    $tokenRecebido === "" ||
                    !hash_equals($csrfToken, $tokenRecebido)
                ) {
                    http_response_code(403);
                    $mensagem =
                        "Formulário inválido ou expirado. Atualize a página.";

                } else {
                    $id_resposta = filter_var(
                        $_POST["id_resposta"] ?? null,
                        FILTER_VALIDATE_INT,
                        ["options" => ["min_range" => 1]]
                    );

                    $acaoRecebida = $_POST["acao"] ?? "";

                    $acao = is_string($acaoRecebida)
                        ? $acaoRecebida
                        : "";

                    $respostaAlvo = null;

                    if ($id_resposta !== false) {
                        foreach ($respostas as $item) {
                            if (
                                (int) $item["id_resposta"] ===
                                $id_resposta
                            ) {
                                $respostaAlvo = $item;
                                break;
                            }
                        }
                    }

                    $resultadoAcao = false;

                    if ($respostaAlvo === null) {
                        http_response_code(400);
                        $mensagem =
                            "A resposta solicitada não está disponível nesta dúvida.";

                    } elseif ($acao === "remover_propria") {
                        if (
                            (int) $respostaAlvo["id_usuario"] ===
                            $id_usuario
                        ) {
                            $resultadoAcao =
                                $respostaController->apagar(
                                    $id_resposta,
                                    $id_usuario
                                );
                        } else {
                            http_response_code(403);
                            $mensagem =
                                "Você não pode remover a resposta de outra pessoa.";
                        }

                    } elseif (
                        $acao === "moderar" &&
                        $tipo === "ADMINISTRADORA"
                    ) {
                        $resultadoAcao =
                            $respostaController
                                ->removerComoAdministradora(
                                    $id_resposta
                                );

                    } else {
                        http_response_code(403);
                        $mensagem = "Ação não autorizada.";
                    }

                    if ($resultadoAcao) {
                        // Renovar o token depois da operação.
                        $_SESSION["csrf_visualizar_duvida"] =
                            bin2hex(random_bytes(32));

                        header(
                            "Location: /ProjetoConectaTI/ConectaTI/views/duvidas/visualizar.php?id="
                            . $id_duvida
                            . "&status=resposta_removida",
                            true,
                            303
                        );
                        exit;
                    }

                    if ($mensagem === "") {
                        $mensagem =
                            "Não foi possível remover a resposta.";
                    }
                }

            } elseif ($_SERVER["REQUEST_METHOD"] !== "GET") {
                http_response_code(405);
                header("Allow: GET, POST");
                $mensagem = "Método não permitido.";
            }

            if (
                $_SERVER["REQUEST_METHOD"] === "GET" &&
                ($_GET["status"] ?? "") === "resposta_removida"
            ) {
                $mensagem = "Resposta removida.";
                $mensagemSucesso = true;
            }
        }

    } catch (Throwable $erro) {
        error_log(
            "Erro ao carregar dúvida " . $id_duvida . ": " .
            $erro->getMessage()
        );

        http_response_code(503);
        $erroCarregamento = true;
        $mensagem =
            "Não foi possível carregar esta dúvida no momento.";

        $respostas = [];
        $podeResponder = false;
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

    <title>Dúvida - AdaSpace</title>

    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>"
    >
    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/duvidas.css"
    >

    <style>
        .answer-mentor-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.75rem;
            border: 1px solid #c6a188;
            border-radius: 999px;
            background: #f6ece0;
            color: #49352d;
            font-size: 0.85rem;
            font-weight: 700;
            line-height: 1.4;
        }

        .answer-mentor-badge::before {
            content: "★";
            color: #985337;
        }

        .answer-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1rem;
        }

        .answer-actions button:focus-visible {
            outline: 3px solid #985337;
            outline-offset: 3px;
        }
    </style>
</head>

<body class="questions-page" data-module="duvidas" data-page="visualizar">

    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="page-container" id="adaspace-content" tabindex="-1">

        <h1>Pergunta e respostas</h1>

        <?php if ($mensagem !== ""): ?>
            <p
                class="<?= $mensagemSucesso
                    ? "message-success"
                    : "message-error" ?>"
                role="<?= $mensagemSucesso
                    ? "status"
                    : "alert" ?>"
            >
                <?= escaparDuvida($mensagem) ?>
            </p>
        <?php endif; ?>

        <?php if ($duvida && !$erroCarregamento): ?>

            <article class="question-card">

                <?= renderIdentificacaoDuvida(
                    [
                        "id_usuario" => $duvida["id_usuario"],
                        "nome" => $duvida["nome_autora"],
                        "tipo" => $duvida["tipo_autora"],
                        "status_usuario" => $duvida["status_autora"],
                        "foto_perfil" => $duvida["foto_autora"],
                        "id_profissional" =>
                            $duvida["id_profissional_autora"],
                        "status_profissional" =>
                            $duvida["status_profissional_autora"]
                    ],
                    "Autora da pergunta"
                ) ?>

                <h2>
                    <?= escaparDuvida($duvida["titulo"]) ?>
                </h2>

                <p>
                    <strong>Área:</strong>
                    <?= escaparDuvida($duvida["area"]) ?>
                </p>

                <p>
                    <strong>Pergunta:</strong>
                </p>

                <p>
                    <?= nl2br(
                        escaparDuvida($duvida["pergunta"])
                    ) ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <span class="status-badge">
                        <?= escaparDuvida($duvida["status"]) ?>
                    </span>
                </p>

                <p>
                    <strong>Data:</strong>
                    <?= escaparDuvida($duvida["data_criacao"]) ?>
                </p>

                <?php if ($podeResponder): ?>
                    <p>
                        <a
                            href="/ProjetoConectaTI/ConectaTI/views/duvidas/responder.php?id=<?= (int) $duvida["id_duvida"] ?>"
                        >
                            Responder pergunta
                        </a>
                    </p>
                <?php endif; ?>

            </article>

            <section
                id="respostas"
                class="answers-section"
                aria-labelledby="respostas-titulo"
            >

                <h2 id="respostas-titulo">Respostas</h2>

                <?php if (empty($respostas)): ?>

                    <p>
                        Esta pergunta ainda não recebeu respostas.
                    </p>

                <?php else: ?>

                    <?php foreach ($respostas as $resposta): ?>

                        <?php
                        $ehAutora =
                            (int) $resposta["id_usuario"] ===
                            $id_usuario;

                        $ehMentora =
                            (int) ($resposta["eh_mentora"] ?? 0) === 1;
                        ?>

                        <article class="answer-card">

                            <?= renderIdentificacaoDuvida(
                                [
                                    "id_usuario" => $resposta["id_usuario"],
                                    "nome" => $resposta["nome"],
                                    "tipo" => $resposta["tipo"],
                                    "status_usuario" =>
                                        $resposta["status_usuario"],
                                    "foto_perfil" =>
                                        $resposta["foto_perfil"],
                                    "id_profissional" =>
                                        $resposta["id_profissional"],
                                    "status_profissional" =>
                                        $resposta["status_profissional"]
                                ],
                                "Respondeu",
                                $ehMentora ? "Mentora" : ""
                            ) ?>

                            <p>
                                <?= nl2br(
                                    escaparDuvida(
                                        $resposta["resposta"]
                                    )
                                ) ?>
                            </p>

                            <p>
                                <small>
                                    Respondida em
                                    <?= escaparDuvida(
                                        $resposta["data_resposta"]
                                    ) ?>
                                </small>
                            </p>

                            <?php if (
                                $ehAutora ||
                                $tipo === "ADMINISTRADORA"
                            ): ?>

                                <form
                                    method="POST"
                                    class="answer-actions"
                                    onsubmit="return confirm('Confirma a remoção desta resposta?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= escaparDuvida(
                                            $csrfToken
                                        ) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="id_resposta"
                                        value="<?= (int) $resposta["id_resposta"] ?>"
                                    >

                                    <?php if ($ehAutora): ?>

                                        <button
                                            type="submit"
                                            name="acao"
                                            value="remover_propria"
                                        >
                                            Remover minha resposta
                                        </button>

                                    <?php endif; ?>

                                    <?php if ($tipo === "ADMINISTRADORA"): ?>

                                        <button
                                            type="submit"
                                            name="acao"
                                            value="moderar"
                                        >
                                            Remover resposta (moderação)
                                        </button>

                                    <?php endif; ?>

                                </form>

                            <?php endif; ?>

                        </article>

                    <?php endforeach; ?>

                <?php endif; ?>

            </section>

        <?php endif; ?>

        <p>
            <a
                href="/ProjetoConectaTI/ConectaTI/views/duvidas/duvidas.php?tipo=duvidas"
            >
                Voltar para minhas dúvidas
            </a>
        </p>

    </main>

</body>

</html>
