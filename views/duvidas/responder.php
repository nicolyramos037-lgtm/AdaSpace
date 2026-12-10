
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
require_once __DIR__ . "/../../controllers/NotificacaoController.php";
require_once __DIR__ . "/_participante.php";

function escaparResponderDuvida($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

$id_usuario = filter_var(
    $_SESSION["id_usuario"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

$tipo = (string) ($_SESSION["tipo"] ?? "");

$id_duvida = filter_var(
    $_GET["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

$duvida = null;
$mensagem = "";
$respostaTexto = "";
$autorizado = false;

if ($id_usuario === false || $id_duvida === false) {
    http_response_code(400);
    echo "Usuário ou dúvida inválida.";
    exit;
}

try {
    // Confirmar que a conta autenticada continua ativa
    // e que seu tipo corresponde à sessão.
    $sql = "SELECT id_usuario
            FROM usuario
            WHERE id_usuario = ?
              AND tipo = ?
              AND status = 'ATIVO'
            LIMIT 1";

    $stmt = $conexao->prepare($sql);

    $stmt->bind_param(
        "is",
        $id_usuario,
        $tipo
    );

    $stmt->execute();

    $contaAtiva =
        $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$contaAtiva) {
        http_response_code(403);
        echo "Sua conta não está habilitada para esta operação.";
        exit;
    }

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
        echo "Dúvida não encontrada.";
        exit;
    }

    // Administradoras ativas podem responder,
    // preservando a regra anterior.
    if ($tipo === "ADMINISTRADORA") {
        $autorizado = true;

    } elseif ($tipo === "PROFISSIONAL") {

        // Conferir o vínculo da dúvida com
        // a profissional autenticada.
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

        $autorizado =
            $profissional !== null &&
            $profissional !== false &&
            $duvida["id_profissional"] !== null &&
            (int) $duvida["id_profissional"] ===
            (int) $profissional["id_profissional"];

    } elseif ($tipo === "EMPRESA") {

        // Conferir o vínculo da dúvida com
        // a empresa autenticada.
        $sql = "SELECT id_empresa
                FROM empresa
                WHERE id_usuario = ?
                  AND status = 'ATIVA'
                LIMIT 1";

        $stmt = $conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $empresa =
            $stmt->get_result()->fetch_assoc();

        $stmt->close();

        $autorizado =
            $empresa !== null &&
            $empresa !== false &&
            $duvida["id_empresa"] !== null &&
            (int) $duvida["id_empresa"] ===
            (int) $empresa["id_empresa"];
    }

    if (!$autorizado) {
        http_response_code(403);
        echo "<h2>Acesso não permitido</h2>";
        echo "<p>Você não tem permissão para responder esta dúvida.</p>";
        echo "<p><a href='/ProjetoConectaTI/ConectaTI/views/duvidas/recebidas.php'>Voltar para dúvidas recebidas</a></p>";
        exit;
    }

} catch (Throwable $erro) {
    error_log(
        "Erro ao validar acesso à dúvida: " .
        $erro->getMessage()
    );

    http_response_code(503);
    echo "Não foi possível verificar o acesso no momento.";
    exit;
}

// Gerar token CSRF para o formulário.
if (
    !isset($_SESSION["csrf_responder_duvida"]) ||
    !is_string($_SESSION["csrf_responder_duvida"]) ||
    $_SESSION["csrf_responder_duvida"] === ""
) {
    $_SESSION["csrf_responder_duvida"] =
        bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_responder_duvida"];

// Processar o formulário.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tokenRecebido = $_POST["csrf_token"] ?? "";

    if (
        !is_string($tokenRecebido) ||
        $tokenRecebido === "" ||
        !hash_equals($csrfToken, $tokenRecebido)
    ) {
        http_response_code(403);

        $mensagem =
            "Formulário inválido ou expirado. Atualize a página e tente novamente.";

    } else {

        $textoRecebido = $_POST["resposta"] ?? "";

        if (!is_string($textoRecebido)) {
            $mensagem = "Informe uma resposta válida.";

        } else {

            $respostaTexto = trim($textoRecebido);

            if ($respostaTexto === "") {
                $mensagem =
                    "Digite uma resposta antes de enviar.";

            } elseif (mb_strlen($respostaTexto, "UTF-8") > 10000) {
                $mensagem =
                    "A resposta deve ter no máximo 10.000 caracteres.";

            } else {

                $transacaoIniciada = false;
                $respostaSalva = false;

                try {
                    // Resposta e atualização da dúvida
                    // devem ser confirmadas juntas.
                    $conexao->begin_transaction();
                    $transacaoIniciada = true;

                    // Revalidar autorização dentro da transação
                    // e bloquear a conta e o perfil associado.
                    $sql = "SELECT id_usuario
                            FROM usuario
                            WHERE id_usuario = ?
                              AND tipo = ?
                              AND status = 'ATIVO'
                            FOR UPDATE";

                    $stmt = $conexao->prepare($sql);
                    $stmt->bind_param("is", $id_usuario, $tipo);
                    $stmt->execute();

                    $contaValida =
                        $stmt->get_result()->fetch_assoc();

                    $stmt->close();

                    if (!$contaValida) {
                        throw new RuntimeException(
                            "Conta não autorizada no envio."
                        );
                    }

                    if ($tipo === "PROFISSIONAL") {
                        $sql = "SELECT id_profissional
                                FROM profissional
                                WHERE id_usuario = ?
                                  AND status = 'ATIVO'
                                  AND id_profissional = ?
                                FOR UPDATE";

                        $idDestino = (int) (
                            $duvida["id_profissional"] ?? 0
                        );

                        $stmt = $conexao->prepare($sql);
                        $stmt->bind_param(
                            "ii",
                            $id_usuario,
                            $idDestino
                        );
                        $stmt->execute();

                        $perfilValido =
                            $stmt->get_result()->fetch_assoc();

                        $stmt->close();

                        if (!$perfilValido) {
                            throw new RuntimeException(
                                "Perfil profissional não autorizado."
                            );
                        }

                    } elseif ($tipo === "EMPRESA") {
                        $sql = "SELECT id_empresa
                                FROM empresa
                                WHERE id_usuario = ?
                                  AND status = 'ATIVA'
                                  AND id_empresa = ?
                                FOR UPDATE";

                        $idDestino = (int) (
                            $duvida["id_empresa"] ?? 0
                        );

                        $stmt = $conexao->prepare($sql);
                        $stmt->bind_param(
                            "ii",
                            $id_usuario,
                            $idDestino
                        );
                        $stmt->execute();

                        $perfilValido =
                            $stmt->get_result()->fetch_assoc();

                        $stmt->close();

                        if (!$perfilValido) {
                            throw new RuntimeException(
                                "Perfil empresarial não autorizado."
                            );
                        }

                    } elseif ($tipo !== "ADMINISTRADORA") {
                        throw new RuntimeException(
                            "Tipo de conta não autorizado."
                        );
                    }

                    // Conferir que a dúvida ainda existe
                    // e permanece direcionada ao mesmo perfil.
                    $sql = "SELECT
                                id_usuario,
                                id_profissional,
                                id_empresa,
                                titulo
                            FROM duvida
                            WHERE id_duvida = ?
                            FOR UPDATE";

                    $stmt = $conexao->prepare($sql);
                    $stmt->bind_param("i", $id_duvida);
                    $stmt->execute();

                    $duvidaAtual =
                        $stmt->get_result()->fetch_assoc();

                    $stmt->close();

                    if (!$duvidaAtual) {
                        throw new RuntimeException(
                            "Dúvida não encontrada durante o envio."
                        );
                    }

                    if (
                        $tipo === "PROFISSIONAL" &&
                        (int) ($duvidaAtual["id_profissional"] ?? 0)
                            !== $idDestino
                    ) {
                        throw new RuntimeException(
                            "Destinatária da dúvida alterada."
                        );
                    }

                    if (
                        $tipo === "EMPRESA" &&
                        (int) ($duvidaAtual["id_empresa"] ?? 0)
                            !== $idDestino
                    ) {
                        throw new RuntimeException(
                            "Empresa destinatária alterada."
                        );
                    }

                    // O Controller confirma que a resposta
                    // pertence à conta autenticada.
                    $respostaController =
                        new RespostaController();

                    $resultadoResposta =
                        $respostaController->cadastrar(
                            $id_duvida,
                            $id_usuario,
                            $respostaTexto
                        );

                    if (!$resultadoResposta) {
                        throw new RuntimeException(
                            "Não foi possível cadastrar a resposta."
                        );
                    }

                    // Atualizar o status da dúvida.
                    $sql = "UPDATE duvida
                            SET status = 'RESPONDIDA',
                                data_resposta = NOW()
                            WHERE id_duvida = ?";

                    $stmt = $conexao->prepare($sql);
                    $stmt->bind_param("i", $id_duvida);
                    $stmt->execute();

                    if ($stmt->affected_rows !== 1) {
                        $stmt->close();

                        throw new RuntimeException(
                            "Não foi possível atualizar a dúvida."
                        );
                    }

                    $stmt->close();

                    $conexao->commit();
                    $transacaoIniciada = false;
                    $respostaSalva = true;

                } catch (Throwable $erro) {

                    if ($transacaoIniciada) {
                        try {
                            $conexao->rollback();
                        } catch (Throwable $erroRollback) {
                            error_log(
                                "Erro no rollback da resposta: " .
                                $erroRollback->getMessage()
                            );
                        }
                    }

                    error_log(
                        "Erro ao enviar resposta à dúvida "
                        . $id_duvida
                        . ": "
                        . $erro->getMessage()
                    );

                    $mensagem =
                        "Não foi possível enviar a resposta no momento.";
                }

                if ($respostaSalva) {
                    // A resposta já está salva.
                    // Falha na notificação não deve causar
                    // reenvio da mesma resposta.
                    try {
                        $notificacaoController =
                            new NotificacaoController();

                        $notificacaoController->cadastrar(
                            $duvidaAtual["id_usuario"],
                            "Sua dúvida foi respondida",
                            "Sua dúvida \"" .
                                $duvidaAtual["titulo"] .
                                "\" recebeu uma nova resposta.",
                            "DUVIDA",
                            $id_duvida
                        );

                    } catch (Throwable $erroNotificacao) {
                        error_log(
                            "Resposta salva, mas houve erro de notificação: "
                            . $erroNotificacao->getMessage()
                        );
                    }

                    // Renovar o token após sucesso.
                    $_SESSION["csrf_responder_duvida"] =
                        bin2hex(random_bytes(32));

                    header(
                        "Location: /ProjetoConectaTI/ConectaTI/views/duvidas/visualizar.php?id="
                        . $id_duvida,
                        true,
                        303
                    );

                    exit;
                }
            }
        }
    }

} elseif ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    header("Allow: GET, POST");

    $mensagem = "Método não permitido.";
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

    <title>Responder Dúvida - AdaSpace</title>

    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>"
    >
    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/duvidas.css"
    >
</head>

<body class="questions-page" data-module="duvidas" data-page="responder">

    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="page-container doubt-flow doubt-reply" id="adaspace-content" tabindex="-1">
        <header class="doubt-page-heading">
            <p class="doubt-eyebrow">Comunidade AdaSpace</p>
            <h1>Responder dúvida</h1>
            <p>Uma conversa acolhedora pode abrir novos caminhos.</p>
        </header>

        <article class="doubt-question-card" aria-labelledby="doubt-question-title">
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
            <div class="doubt-question-card__meta">
                <span class="doubt-area">
                    <?= escaparResponderDuvida($duvida["area"]) ?>
                </span>
                <span class="doubt-question-card__label">Pergunta recebida</span>
            </div>
            <h2 id="doubt-question-title">
                <?= escaparResponderDuvida($duvida["titulo"]) ?>
            </h2>
            <div class="doubt-question-card__body">
                <?= nl2br(
                    escaparResponderDuvida($duvida["pergunta"])
                ) ?>
            </div>
        </article>

        <?php if ($mensagem !== ""): ?>
            <p class="doubt-feedback doubt-feedback--error" role="alert">
                <?= escaparResponderDuvida($mensagem) ?>
            </p>
        <?php endif; ?>

        <form class="question-form doubt-form doubt-reply-form" method="POST">
            <div class="doubt-reply-form__heading">
                <span class="doubt-reply-form__icon" aria-hidden="true">✦</span>
                <div>
                    <h2>Escreva sua resposta</h2>
                    <p>Compartilhe sua experiência e ajude com gentileza.</p>
                </div>
            </div>

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escaparResponderDuvida(
                    $csrfToken
                ) ?>"
            >

            <label for="resposta">
                Sua resposta
            </label>

            <textarea
                name="resposta"
                id="resposta"
                rows="8"
                cols="60"
                maxlength="10000"
                required
                aria-describedby="resposta-ajuda"
            ><?= escaparResponderDuvida(
                $respostaTexto
            ) ?></textarea>

            <small id="resposta-ajuda">
                Você pode escrever até 10.000 caracteres.
            </small>

            <div class="doubt-form__actions">
                <a
                    class="doubt-button doubt-button--secondary"
                    href="/ProjetoConectaTI/ConectaTI/views/duvidas/recebidas.php"
                >
                    Voltar para dúvidas recebidas
                </a>
                <button
                    class="doubt-button doubt-button--primary"
                    type="submit"
                >
                    Enviar resposta
                    <span aria-hidden="true">→</span>
                </button>
            </div>
        </form>
    </main>

</body>

</html>
