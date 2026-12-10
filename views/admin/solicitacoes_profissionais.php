<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ .
    "/../../controllers/AprovacaoProfissionalController.php";

$controller = new AprovacaoProfissionalController();

$permissaoValida = false;

try {
    $permissaoValida = $controller->verificarPermissao();
} catch (mysqli_sql_exception $erro) {
    error_log(
        "Erro ao verificar permissão para solicitações profissionais: "
        . $erro->getMessage()
    );
    http_response_code(503);
    echo "Não foi possível validar o acesso no momento.";
    exit;
}

if (!$permissaoValida) {
    http_response_code(403);
    echo "Acesso permitido somente para administradoras autorizadas.";
    exit;
}

if (empty($_SESSION["csrf_aprovacao_profissional"])) {
    $_SESSION["csrf_aprovacao_profissional"] =
        bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_aprovacao_profissional"];
$mensagem = "";
$sucesso = false;
$erroCarregamento = false;

if (isset($_SESSION["flash_aprovacao_profissional"])) {
    $flash = $_SESSION["flash_aprovacao_profissional"];
    unset($_SESSION["flash_aprovacao_profissional"]);

    $mensagem = (string) ($flash["mensagem"] ?? "");
    $sucesso = (bool) ($flash["sucesso"] ?? false);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tokenRecebido =
        (string) ($_POST["csrf_token"] ?? "");

    if (
        $tokenRecebido === "" ||
        !hash_equals($csrfToken, $tokenRecebido)
    ) {
        http_response_code(403);
        $mensagem =
            "A sessão do formulário expirou. Atualize a página e tente novamente.";
    } else {
        $idSolicitacao = filter_var(
            $_POST["id_solicitacao"] ?? null,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );
        $acao = (string) ($_POST["acao"] ?? "");

        if (
            $idSolicitacao === false ||
            !in_array($acao, ["aprovar", "recusar"], true)
        ) {
            http_response_code(400);
            $mensagem =
                "Não foi possível identificar a decisão solicitada.";
        } else {
            try {
                $resultado = $controller->decidir(
                    $idSolicitacao,
                    $acao
                );
            } catch (mysqli_sql_exception $erro) {
                error_log(
                    "Erro ao decidir solicitação profissional "
                    . $idSolicitacao
                    . ": "
                    . $erro->getMessage()
                );
                $resultado = [
                    "sucesso" => false,
                    "mensagem" =>
                        "Não foi possível concluir a análise no momento."
                ];
            }

            $sucesso = (bool) ($resultado["sucesso"] ?? false);
            $mensagem = (string) ($resultado["mensagem"] ?? "");

            if ($sucesso) {
                $_SESSION["flash_aprovacao_profissional"] = [
                    "sucesso" => true,
                    "mensagem" => $mensagem
                ];

                header(
                    "Location: /ProjetoConectaTI/ConectaTI/views/admin/solicitacoes_profissionais.php"
                );
                exit;
            }
        }
    }
}

try {
    $solicitacoes =
        $controller->listarSolicitacoesPendentes();
} catch (mysqli_sql_exception $erro) {
    error_log(
        "Erro ao listar solicitações profissionais para administração: "
        . $erro->getMessage()
    );
    $solicitacoes = [];
    $erroCarregamento = true;
}

function escaparSolicitacaoAdmin($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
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
    <title>Solicitações Profissionais - Administração | AdaSpace</title>
    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>"
    >
</head>
<body class="app-shell" data-module="admin" data-page="solicitacoes_profissionais">
    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="page-container app-content" id="adaspace-content" tabindex="-1">
        <header>
            <h1>Solicitações Profissionais</h1>
            <p>
                Analise as trajetórias e especialidades antes de decidir
                sobre a conversão da conta para profissional.
            </p>
        </header>

        <?php if ($mensagem !== ""): ?>
            <p
                class="<?= $sucesso ? "message-success" : "message-error" ?>"
                role="<?= $sucesso ? "status" : "alert" ?>"
                aria-live="polite"
            >
                <?= escaparSolicitacaoAdmin($mensagem) ?>
            </p>
        <?php endif; ?>

        <?php if ($erroCarregamento): ?>
            <p class="message-error" role="alert">
                Não foi possível carregar as solicitações no momento.
                Tente novamente mais tarde.
            </p>
        <?php elseif (empty($solicitacoes)): ?>
            <section class="empty-state" aria-labelledby="sem-solicitacoes">
                <h2 id="sem-solicitacoes">Nenhuma solicitação pendente</h2>
                <p>
                    Todas as solicitações recebidas já foram analisadas.
                </p>
            </section>
        <?php else: ?>
            <section aria-labelledby="lista-solicitacoes">
                <h2 id="lista-solicitacoes">
                    Aguardando análise
                    <span class="status-badge status-badge--warning">
                        <?= count($solicitacoes) ?>
                    </span>
                </h2>

                <?php foreach ($solicitacoes as $solicitacao): ?>
                    <?php
                    $idSolicitacao = filter_var(
                        $solicitacao["id_solicitacao"] ?? null,
                        FILTER_VALIDATE_INT,
                        ["options" => ["min_range" => 1]]
                    );

                    if ($idSolicitacao === false) {
                        error_log(
                            "Solicitação profissional retornada sem ID válido."
                        );
                        continue;
                    }

                    try {
                        $areas = $controller->listarAreasDaSolicitacao(
                            $idSolicitacao
                        );
                    } catch (mysqli_sql_exception $erro) {
                        error_log(
                            "Erro ao carregar especialidades da solicitação "
                            . $idSolicitacao
                            . ": "
                            . $erro->getMessage()
                        );
                        $areas = null;
                    }
                    ?>

                    <article aria-labelledby="solicitacao-<?= $idSolicitacao ?>">
                        <header>
                            <h3 id="solicitacao-<?= $idSolicitacao ?>">
                                <?= escaparSolicitacaoAdmin($solicitacao["nome"] ?? "") ?>
                            </h3>
                            <p>
                                <span class="status-badge status-badge--warning">
                                    PENDENTE
                                </span>
                            </p>
                        </header>

                        <dl>
                            <dt>E-mail</dt>
                            <dd>
                                <a href="mailto:<?= escaparSolicitacaoAdmin($solicitacao["email"] ?? "") ?>">
                                    <?= escaparSolicitacaoAdmin($solicitacao["email"] ?? "") ?>
                                </a>
                            </dd>

                            <dt>Cargo ou área de atuação</dt>
                            <dd><?= escaparSolicitacaoAdmin($solicitacao["cargo"] ?? "") ?></dd>

                            <?php if (trim((string) ($solicitacao["empresa"] ?? "")) !== ""): ?>
                                <dt>Empresa</dt>
                                <dd><?= escaparSolicitacaoAdmin($solicitacao["empresa"]) ?></dd>
                            <?php endif; ?>

                            <dt>Biografia e experiência</dt>
                            <dd>
                                <?= nl2br(escaparSolicitacaoAdmin($solicitacao["biografia"] ?? "")) ?>
                            </dd>

                            <dt>Especialidades</dt>
                            <dd>
                                <?php if ($areas === null): ?>
                                    <p role="alert">
                                        Não foi possível carregar as especialidades.
                                    </p>
                                <?php elseif (empty($areas)): ?>
                                    <p>Nenhuma especialidade informada.</p>
                                <?php else: ?>
                                    <ul>
                                        <?php foreach ($areas as $area): ?>
                                            <li>
                                                <?= escaparSolicitacaoAdmin($area["nome"] ?? "") ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </dd>

                            <dt>Data da solicitação</dt>
                            <dd>
                                <?= escaparSolicitacaoAdmin($solicitacao["data_solicitacao"] ?? "") ?>
                            </dd>
                        </dl>

                        <div class="admin-request-actions">
                            <?php if ($areas !== null && !empty($areas)): ?>
                                <form
                                    method="POST"
                                    onsubmit="return confirm('Confirma a aprovação desta solicitação?');"
                                >
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= escaparSolicitacaoAdmin($csrfToken) ?>"
                                    >
                                    <input
                                        type="hidden"
                                        name="id_solicitacao"
                                        value="<?= $idSolicitacao ?>"
                                    >
                                    <button
                                        type="submit"
                                        name="acao"
                                        value="aprovar"
                                        class="btn-success"
                                    >
                                        Aprovar
                                    </button>
                                </form>
                            <?php endif; ?>

                            <form
                                method="POST"
                                onsubmit="return confirm('Confirma a recusa desta solicitação?');"
                            >
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= escaparSolicitacaoAdmin($csrfToken) ?>"
                                >
                                <input
                                    type="hidden"
                                    name="id_solicitacao"
                                    value="<?= $idSolicitacao ?>"
                                >
                                <button
                                    type="submit"
                                    name="acao"
                                    value="recusar"
                                    class="btn-danger"
                                >
                                    Recusar
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <p>
            <a href="/ProjetoConectaTI/ConectaTI/views/admin/admin.php">
                ← Voltar à administração
            </a>
        </p>
    </main>
</body>
</html>
