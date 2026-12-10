<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ .
    "/../../controllers/AprovacaoMentoriaController.php";

$controller = new AprovacaoMentoriaController();

$mensagem = "";
$sucesso = false;
$erroCarregamento = false;
$csrfToken = "";

$solicitacoes = [];
$mentorasAprovadas = [];
$areasPorProfissional = [];

function escaparSolicitacaoMentoriaAdmin($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Bloquear acesso antes de carregar qualquer dado.
try {
    if (!$controller->verificarPermissao()) {
        http_response_code(403);
        echo "Acesso permitido somente para administradoras autorizadas.";
        exit;
    }
} catch (Throwable $erro) {
    error_log(
        "Erro ao verificar autorização administrativa: " .
        $erro->getMessage()
    );

    http_response_code(503);
    echo "Não foi possível verificar o acesso no momento.";
    exit;
}

try {
    // Token de proteção das ações administrativas.
    if (
        !isset($_SESSION["csrf_aprovacao_mentoria"]) ||
        !is_string($_SESSION["csrf_aprovacao_mentoria"]) ||
        $_SESSION["csrf_aprovacao_mentoria"] === ""
    ) {
        $_SESSION["csrf_aprovacao_mentoria"] =
            bin2hex(random_bytes(32));
    }

    $csrfToken = $_SESSION["csrf_aprovacao_mentoria"];

    // Processar decisões antes de carregar as listagens.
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
            $idMentoria = filter_var(
                $_POST["id_mentoria"] ?? null,
                FILTER_VALIDATE_INT,
                ["options" => ["min_range" => 1]]
            );

            $acaoRecebida = $_POST["acao"] ?? "";

            $acao = is_string($acaoRecebida)
                ? $acaoRecebida
                : "";

            if (
                $idMentoria === false ||
                !in_array(
                    $acao,
                    ["aprovar", "recusar", "revogar"],
                    true
                )
            ) {
                http_response_code(400);
                $mensagem =
                    "Não foi possível identificar a decisão solicitada.";

            } else {
                // O Controller verifica a permissão.
                // O DAO verifica o estado atual do registro.
                $resultado = $controller->decidir(
                    $idMentoria,
                    $acao
                );

                $sucesso =
                    (bool) ($resultado["sucesso"] ?? false);

                $mensagem = (string) (
                    $resultado["mensagem"] ??
                    "Não foi possível concluir a operação."
                );

                if ($sucesso) {
                    $_SESSION["flash_aprovacao_mentoria"] = [
                        "sucesso" => true,
                        "mensagem" => $mensagem
                    ];

                    // Renovar o token após a decisão.
                    $_SESSION["csrf_aprovacao_mentoria"] =
                        bin2hex(random_bytes(32));

                    header(
                        "Location: /ProjetoConectaTI/ConectaTI/views/admin/solicitacoes_mentoria.php",
                        true,
                        303
                    );
                    exit;
                }
            }
        }

    } elseif ($_SERVER["REQUEST_METHOD"] !== "GET") {
        http_response_code(405);
        header("Allow: GET, POST");
        $mensagem = "Método não permitido.";
    }

    // Mensagem após redirecionamento.
    if (
        $_SERVER["REQUEST_METHOD"] === "GET" &&
        isset($_SESSION["flash_aprovacao_mentoria"])
    ) {
        $flash = $_SESSION["flash_aprovacao_mentoria"];
        unset($_SESSION["flash_aprovacao_mentoria"]);

        $mensagem = (string) ($flash["mensagem"] ?? "");
        $sucesso = (bool) ($flash["sucesso"] ?? false);
    }

    // Buscar solicitações pendentes.
    $solicitacoes =
        $controller->listarSolicitacoesPendentes();

    // Buscar Mentorias aprovadas.
    $mentorasAprovadas =
        $controller->listarMentoriasAprovadas();

    if (
        !is_array($solicitacoes) ||
        !is_array($mentorasAprovadas)
    ) {
        throw new UnexpectedValueException(
            "Dados administrativos de Mentoria inválidos."
        );
    }

    // Conferir os resultados e carregar especialidades.
    foreach (
        [
            "PENDENTE" => $solicitacoes,
            "APROVADA" => $mentorasAprovadas
        ] as $statusEsperado => $grupo
    ) {
        foreach ($grupo as $item) {
            if (!is_array($item)) {
                throw new UnexpectedValueException(
                    "Registro de Mentoria inválido."
                );
            }

            $idMentoria = filter_var(
                $item["id_mentoria"] ?? null,
                FILTER_VALIDATE_INT,
                ["options" => ["min_range" => 1]]
            );

            $idProfissional = filter_var(
                $item["id_profissional"] ?? null,
                FILTER_VALIDATE_INT,
                ["options" => ["min_range" => 1]]
            );

            if (
                $idMentoria === false ||
                $idProfissional === false ||
                ($item["status"] ?? "") !== $statusEsperado
            ) {
                throw new UnexpectedValueException(
                    "Registro de Mentoria inconsistente."
                );
            }

            if (
                !array_key_exists(
                    $idProfissional,
                    $areasPorProfissional
                )
            ) {
                $areas =
                    $controller->listarAreasDaProfissional(
                        $idProfissional
                    );

                if (!is_array($areas)) {
                    throw new UnexpectedValueException(
                        "Não foi possível carregar especialidades."
                    );
                }

                foreach ($areas as $area) {
                    if (
                        !is_array($area) ||
                        !array_key_exists("nome", $area)
                    ) {
                        throw new UnexpectedValueException(
                            "Especialidade inválida."
                        );
                    }
                }

                $areasPorProfissional[$idProfissional] = $areas;
            }
        }
    }

} catch (Throwable $erro) {
    error_log(
        "Erro na administração de Mentorias: " .
        $erro->getMessage()
    );

    http_response_code(503);
    $erroCarregamento = true;

    $solicitacoes = [];
    $mentorasAprovadas = [];
    $areasPorProfissional = [];

    $mensagem =
        "Não foi possível carregar as informações necessárias.";
    $sucesso = false;
}

// Montar dois grupos para reutilizar a mesma apresentação.
$gruposMentoria = [
    [
        "id" => "solicitacoes-pendentes",
        "titulo" => "Solicitações pendentes",
        "descricao" =>
            "Analise as profissionais que desejam atuar como Mentoras.",
        "status" => "PENDENTE",
        "itens" => $solicitacoes
    ],
    [
        "id" => "mentoras-aprovadas",
        "titulo" => "Mentoras aprovadas",
        "descricao" =>
            "Consulte Mentorias ativas e revogue a função quando necessário.",
        "status" => "APROVADA",
        "itens" => $mentorasAprovadas
    ]
];

?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Solicitações de Mentoria - Administração | ConectaTI
    </title>

    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>"
    >

    <style>
        .mentoria-admin-section {
            margin-block: 2rem;
        }

        .mentoria-admin-list {
            display: grid;
            gap: 1.25rem;
            margin-top: 1rem;
        }

        .mentoria-admin-card {
            padding: 1.5rem;
            border: 1px solid #f1e2d4;
            border-radius: 1rem;
            background: #fff;
        }

        .mentoria-admin-card-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .mentoria-admin-card-header h3 {
            margin: 0;
        }

        .mentoria-admin-card dl {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.35rem;
        }

        .mentoria-admin-card dt {
            font-weight: 700;
            margin-top: 0.65rem;
        }

        .mentoria-admin-card dd {
            margin: 0;
            overflow-wrap: anywhere;
        }

        .mentoria-admin-card ul {
            padding-left: 1.3rem;
        }

        .mentoria-admin-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1.25rem;
        }

        .mentoria-admin-actions form {
            margin: 0;
        }

        .mentoria-admin-actions button:focus-visible {
            outline: 3px solid #854731;
            outline-offset: 3px;
        }

        .mentoria-admin-revocation {
            border-top: 1px solid #f1e2d4;
            padding-top: 1rem;
        }

        .mentoria-admin-revocation p {
            margin-top: 0;
        }
    </style>
</head>

<body class="app-shell" data-module="admin" data-page="solicitacoes_mentoria">

    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="page-container app-content" id="adaspace-content" tabindex="-1">

        <header>
            <h1>Administração de Mentorias</h1>

            <p>
                Analise solicitações de Mentoria e gerencie
                profissionais que já receberam aprovação.
            </p>
        </header>

        <?php if ($mensagem !== ""): ?>
            <p
                class="<?= $sucesso
                    ? "message-success"
                    : "message-error" ?>"
                role="<?= $sucesso ? "status" : "alert" ?>"
                aria-live="polite"
            >
                <?= escaparSolicitacaoMentoriaAdmin($mensagem) ?>
            </p>
        <?php endif; ?>

        <?php if (!$erroCarregamento): ?>

            <?php foreach ($gruposMentoria as $grupo): ?>

                <?php
                $grupoPendente =
                    $grupo["status"] === "PENDENTE";
                ?>

                <section
                    class="mentoria-admin-section"
                    aria-labelledby="<?= escaparSolicitacaoMentoriaAdmin($grupo["id"]) ?>"
                >

                    <h2 id="<?= escaparSolicitacaoMentoriaAdmin($grupo["id"]) ?>">
                        <?= escaparSolicitacaoMentoriaAdmin(
                            $grupo["titulo"]
                        ) ?>

                        <span class="status-badge">
                            <?= count($grupo["itens"]) ?>
                        </span>
                    </h2>

                    <p>
                        <?= escaparSolicitacaoMentoriaAdmin(
                            $grupo["descricao"]
                        ) ?>
                    </p>

                    <?php if (empty($grupo["itens"])): ?>

                        <div class="empty-state">
                            <p>
                                <?= $grupoPendente
                                    ? "Nenhuma solicitação aguardando análise."
                                    : "Nenhuma Mentoria aprovada para gerenciar." ?>
                            </p>
                        </div>

                    <?php else: ?>

                        <div class="mentoria-admin-list">

                            <?php foreach ($grupo["itens"] as $item): ?>

                                <?php
                                $idMentoria =
                                    (int) $item["id_mentoria"];

                                $idProfissional =
                                    (int) $item["id_profissional"];

                                $areas =
                                    $areasPorProfissional[
                                        $idProfissional
                                    ] ?? [];
                                ?>

                                <article
                                    class="mentoria-admin-card"
                                    aria-labelledby="mentoria-registro-<?= $idMentoria ?>"
                                >

                                    <header class="mentoria-admin-card-header">

                                        <h3 id="mentoria-registro-<?= $idMentoria ?>">
                                            <?= escaparSolicitacaoMentoriaAdmin(
                                                $item["nome"] ?? ""
                                            ) ?>
                                        </h3>

                                        <span
                                            class="status-badge <?= $grupoPendente
                                                ? "status-badge--warning"
                                                : "status-badge--positive" ?>"
                                        >
                                            <?= escaparSolicitacaoMentoriaAdmin(
                                                $item["status"]
                                            ) ?>
                                        </span>

                                    </header>

                                    <dl>

                                        <dt>E-mail</dt>
                                        <dd>
                                            <a
                                                href="mailto:<?= escaparSolicitacaoMentoriaAdmin($item["email"] ?? "") ?>"
                                            >
                                                <?= escaparSolicitacaoMentoriaAdmin(
                                                    $item["email"] ?? ""
                                                ) ?>
                                            </a>
                                        </dd>

                                        <dt>Cargo</dt>
                                        <dd>
                                            <?= escaparSolicitacaoMentoriaAdmin(
                                                $item["cargo"] ?? ""
                                            ) ?>
                                        </dd>

                                        <?php if (
                                            trim((string) (
                                                $item["empresa"] ?? ""
                                            )) !== ""
                                        ): ?>

                                            <dt>Empresa</dt>
                                            <dd>
                                                <?= escaparSolicitacaoMentoriaAdmin(
                                                    $item["empresa"]
                                                ) ?>
                                            </dd>

                                        <?php endif; ?>

                                        <dt>Biografia</dt>
                                        <dd>
                                            <?= nl2br(
                                                escaparSolicitacaoMentoriaAdmin(
                                                    $item["biografia"] ?? ""
                                                ),
                                                false
                                            ) ?>
                                        </dd>

                                        <dt>Motivação para Mentoria</dt>
                                        <dd class="mentoria-motivacao">
                                            <?= nl2br(
                                                escaparSolicitacaoMentoriaAdmin(
                                                    $item["motivacao"] ?? ""
                                                ),
                                                false
                                            ) ?>
                                        </dd>

                                        <dt>Especialidades profissionais</dt>
                                        <dd>
                                            <?php if (empty($areas)): ?>
                                                Nenhuma especialidade informada.
                                            <?php else: ?>
                                                <ul>
                                                    <?php foreach ($areas as $area): ?>
                                                        <li>
                                                            <?= escaparSolicitacaoMentoriaAdmin(
                                                                $area["nome"] ?? ""
                                                            ) ?>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </dd>

                                        <dt>Data da solicitação</dt>
                                        <dd>
                                            <?= escaparSolicitacaoMentoriaAdmin(
                                                $item["data_solicitacao"] ?? ""
                                            ) ?>
                                        </dd>

                                        <?php if (!$grupoPendente): ?>
                                            <dt>Data da última avaliação</dt>
                                            <dd>
                                                <?= escaparSolicitacaoMentoriaAdmin(
                                                    $item["data_avaliacao"] ?? ""
                                                ) ?>
                                            </dd>
                                        <?php endif; ?>

                                    </dl>

                                    <?php if ($grupoPendente): ?>

                                        <div class="mentoria-admin-actions">

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Confirma a aprovação desta solicitação de Mentoria?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= escaparSolicitacaoMentoriaAdmin($csrfToken) ?>"
                                                >
                                                <input
                                                    type="hidden"
                                                    name="id_mentoria"
                                                    value="<?= $idMentoria ?>"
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

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Confirma a recusa desta solicitação de Mentoria?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= escaparSolicitacaoMentoriaAdmin($csrfToken) ?>"
                                                >
                                                <input
                                                    type="hidden"
                                                    name="id_mentoria"
                                                    value="<?= $idMentoria ?>"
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

                                    <?php else: ?>

                                        <div class="mentoria-admin-revocation">

                                            <p>
                                                A revogação retira a função de Mentora,
                                                sem excluir a profissional nem suas
                                                respostas anteriores.
                                            </p>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('ATENÇÃO: deseja realmente revogar a função de Mentora desta profissional? O selo deixará de aparecer no sistema.');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= escaparSolicitacaoMentoriaAdmin($csrfToken) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id_mentoria"
                                                    value="<?= $idMentoria ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="acao"
                                                    value="revogar"
                                                    class="btn-danger"
                                                >
                                                    Revogar Mentoria
                                                </button>
                                            </form>

                                        </div>

                                    <?php endif; ?>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </section>

            <?php endforeach; ?>

        <?php endif; ?>

        <p>
            <a href="admin.php">
                Voltar à administração
            </a>
        </p>

    </main>

</body>

</html>
