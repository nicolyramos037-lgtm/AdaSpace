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

require_once __DIR__ .
    "/../../controllers/SolicitacaoProfissionalController.php";

$controller = new SolicitacaoProfissionalController();

$mensagem = "";
$sucesso = false;

$cargo = "";
$empresa = "";
$biografia = "";
$areasEnviadas = [];

if (empty($_SESSION["csrf_solicitacao_profissional"])) {
    $_SESSION["csrf_solicitacao_profissional"] =
        bin2hex(random_bytes(32));
}

$csrfToken =
    $_SESSION["csrf_solicitacao_profissional"];

$solicitacao =
    $controller->buscarMinhaSolicitacao();
$contaElegivel =
    $controller->contaElegivel();
$questionarioIncompleto =
    $contaElegivel && !$controller->questionarioConcluido();
$podeSolicitar =
    $controller->usuarioPodeSolicitar();
$areasDisponiveis =
    $controller->listarAreas();
$areasSelecionadas = $solicitacao !== null
    ? $controller->listarMinhasAreas()
    : [];
$mensagemQuestionario =
    "Para solicitar o perfil profissional, primeiro conclua seu questionário de interesses.";

function normalizarAreasSelecionadas($areas)
{
    if (!is_array($areas)) {
        return [];
    }

    $ids = [];

    foreach ($areas as $area) {
        if (!is_scalar($area)) {
            continue;
        }

        $id = filter_var(
            $area,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        if ($id !== false) {
            $ids[] = (int) $id;
        }
    }

    return array_values(array_unique($ids));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = (string) ($_POST["acao"] ?? "");
    $tokenRecebido =
        (string) ($_POST["csrf_token"] ?? "");

    if ($acao === "solicitar") {
        $cargo = trim((string) ($_POST["cargo"] ?? ""));
        $empresa = trim((string) ($_POST["empresa"] ?? ""));
        $biografia = trim((string) ($_POST["biografia"] ?? ""));
    }

    $areasEnviadas = $_POST["areas"] ?? [];
    $areasSelecionadas =
        normalizarAreasSelecionadas($areasEnviadas);

    if (
        $tokenRecebido === "" ||
        !hash_equals($csrfToken, $tokenRecebido)
    ) {
        http_response_code(403);
        $mensagem =
            "Sua sessão de formulário expirou. Atualize a página.";
    } elseif (!$podeSolicitar) {
        http_response_code(403);
        $mensagem = $acao === "solicitar" && $questionarioIncompleto
            ? $mensagemQuestionario
            : "Sua conta não está habilitada para esta solicitação.";
    } elseif ($acao === "solicitar") {
        if ($solicitacao !== null) {
            $mensagem =
                "Você já possui uma solicitação profissional.";
        } else {
            $resultado = $controller->solicitar(
                $cargo,
                $empresa,
                $biografia,
                $areasEnviadas
            );

            $sucesso = (bool) ($resultado["sucesso"] ?? false);
            $mensagem = (string) ($resultado["mensagem"] ?? "");

            if ($sucesso) {
                $solicitacao =
                    $controller->buscarMinhaSolicitacao();
                $areasSelecionadas =
                    $controller->listarMinhasAreas();

                $_SESSION["csrf_solicitacao_profissional"] =
                    bin2hex(random_bytes(32));
                $csrfToken =
                    $_SESSION["csrf_solicitacao_profissional"];
            }
        }
    } elseif ($acao === "atualizar_areas") {
        if (
            $solicitacao === null ||
            ($solicitacao["status"] ?? "") !== "PENDENTE"
        ) {
            http_response_code(403);
            $mensagem =
                "As especialidades só podem ser alteradas enquanto a solicitação estiver pendente.";
        } else {
            $resultado =
                $controller->atualizarMinhasAreas(
                    $areasEnviadas
                );

            $sucesso = (bool) ($resultado["sucesso"] ?? false);
            $mensagem = (string) ($resultado["mensagem"] ?? "");

            if ($sucesso) {
                $areasSelecionadas =
                    $controller->listarMinhasAreas();

                $_SESSION["csrf_solicitacao_profissional"] =
                    bin2hex(random_bytes(32));
                $csrfToken =
                    $_SESSION["csrf_solicitacao_profissional"];
            }
        }
    } else {
        http_response_code(400);
        $mensagem = "A ação solicitada não é válida.";
    }
}

function escaparSolicitacao($valor)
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
    <title>Torne-se uma Profissional - ConectaTI</title>
    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>"
    >
</head>

<body class="app-shell" data-module="profissionais" data-page="solicitar">
    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="app-content" id="adaspace-content" tabindex="-1">
        <section aria-labelledby="titulo-solicitacao">
            <h1 id="titulo-solicitacao">
                Torne-se uma Profissional
            </h1>

            <p>
                Compartilhe sua experiência na tecnologia e contribua
                para o desenvolvimento de outras mulheres no ConectaTI.
            </p>

            <?php if ($mensagem !== ""): ?>
                <p role="<?= $sucesso ? "status" : "alert" ?>" aria-live="polite">
                    <?= escaparSolicitacao($mensagem) ?>
                </p>
            <?php endif; ?>

            <?php if ($solicitacao !== null): ?>
                <section aria-labelledby="titulo-status">
                    <h2 id="titulo-status">Minha solicitação</h2>

                    <p>
                        <strong>Situação:</strong>
                        <span class="status-badge">
                            <?= escaparSolicitacao($solicitacao["status"] ?? "") ?>
                        </span>
                    </p>

                    <?php if (($solicitacao["status"] ?? "") === "PENDENTE"): ?>
                        <p>
                            Sua solicitação está aguardando análise da administração.
                            Você pode atualizar suas especialidades enquanto ela
                            estiver pendente.
                        </p>

                        <form method="POST" class="specialty-form">
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= escaparSolicitacao($csrfToken) ?>"
                            >
                            <input
                                type="hidden"
                                name="acao"
                                value="atualizar_areas"
                            >

                            <fieldset>
                                <legend>Suas especialidades</legend>
                                <p id="areas-ajuda-pendente">
                                    Selecione pelo menos uma área de atuação.
                                </p>

                                <?php if (empty($areasDisponiveis)): ?>
                                    <p role="status">
                                        Não há áreas disponíveis para seleção no momento.
                                    </p>
                                <?php else: ?>
                                    <?php foreach ($areasDisponiveis as $area): ?>
                                        <?php
                                        $idArea = (int) $area["id_area"];
                                        $selecionada = in_array(
                                            $idArea,
                                            $areasSelecionadas,
                                            true
                                        );
                                        ?>
                                        <p>
                                            <input
                                                type="checkbox"
                                                id="area-pendente-<?= $idArea ?>"
                                                name="areas[]"
                                                value="<?= $idArea ?>"
                                                <?= $selecionada ? "checked" : "" ?>
                                                aria-describedby="areas-ajuda-pendente"
                                            >
                                            <label for="area-pendente-<?= $idArea ?>">
                                                <?= escaparSolicitacao($area["nome"] ?? "") ?>
                                            </label>
                                        </p>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <button
                                    type="submit"
                                    <?= empty($areasDisponiveis) ? "disabled" : "" ?>
                                >
                                    Atualizar especialidades
                                </button>
                            </fieldset>
                        </form>
                    <?php elseif (($solicitacao["status"] ?? "") === "APROVADA"): ?>
                        <p>
                            Sua solicitação foi aprovada. As especialidades não
                            podem ser alteradas nesta etapa.
                        </p>
                    <?php elseif (($solicitacao["status"] ?? "") === "RECUSADA"): ?>
                        <p>
                            Sua solicitação não foi aprovada. As especialidades
                            não podem ser alteradas.
                        </p>
                    <?php else: ?>
                        <p>
                            Existe uma solicitação registrada. Não é possível
                            enviar outra ou alterar suas especialidades.
                        </p>
                    <?php endif; ?>
                </section>
            <?php elseif (!$podeSolicitar): ?>
                <?php if ($questionarioIncompleto): ?>
                    <?php if ($mensagem !== $mensagemQuestionario): ?>
                        <p role="status">
                            <?= escaparSolicitacao($mensagemQuestionario) ?>
                        </p>
                    <?php endif; ?>
                    <p>
                        <a href="/ProjetoConectaTI/ConectaTI/views/questionario/questionario.php">
                            Concluir questionário
                        </a>
                    </p>
                <?php else: ?>
                    <p role="status">
                        Esta funcionalidade está disponível somente para contas
                        de usuárias ativas.
                    </p>
                <?php endif; ?>
            <?php else: ?>
                <form method="POST" class="specialty-form">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escaparSolicitacao($csrfToken) ?>"
                    >
                    <input
                        type="hidden"
                        name="acao"
                        value="solicitar"
                    >

                    <p>
                        <label for="cargo">Cargo ou área de atuação</label>
                        <input
                            type="text"
                            id="cargo"
                            name="cargo"
                            maxlength="100"
                            value="<?= escaparSolicitacao($cargo) ?>"
                            required
                        >
                    </p>

                    <p>
                        <label for="empresa">Empresa atual (opcional)</label>
                        <input
                            type="text"
                            id="empresa"
                            name="empresa"
                            maxlength="150"
                            value="<?= escaparSolicitacao($empresa) ?>"
                        >
                    </p>

                    <p>
                        <label for="biografia">
                            Biografia e experiência profissional
                        </label>
                        <textarea
                            id="biografia"
                            name="biografia"
                            maxlength="3000"
                            rows="6"
                            required
                        ><?= escaparSolicitacao($biografia) ?></textarea>
                    </p>

                    <fieldset>
                        <legend>Especialidades</legend>
                        <p id="areas-ajuda">
                            Selecione pelo menos uma área de atuação.
                        </p>

                        <?php if (empty($areasDisponiveis)): ?>
                            <p role="status">
                                Não há áreas disponíveis para seleção no momento.
                            </p>
                        <?php else: ?>
                            <?php foreach ($areasDisponiveis as $area): ?>
                                <?php
                                $idArea = (int) $area["id_area"];
                                $selecionada = in_array(
                                    $idArea,
                                    $areasSelecionadas,
                                    true
                                );
                                ?>
                                <p>
                                    <input
                                        type="checkbox"
                                        id="area-nova-<?= $idArea ?>"
                                        name="areas[]"
                                        value="<?= $idArea ?>"
                                        <?= $selecionada ? "checked" : "" ?>
                                        aria-describedby="areas-ajuda"
                                    >
                                    <label for="area-nova-<?= $idArea ?>">
                                        <?= escaparSolicitacao($area["nome"] ?? "") ?>
                                    </label>
                                </p>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </fieldset>

                    <button
                        type="submit"
                        <?= empty($areasDisponiveis) ? "disabled" : "" ?>
                    >
                        Enviar solicitação
                    </button>
                </form>
            <?php endif; ?>

            <p>
                <a href="/ProjetoConectaTI/ConectaTI/views/perfil/perfil.php">
                    Voltar ao meu perfil
                </a>
            </p>
        </section>
    </main>

    <script>
        document.querySelectorAll(".specialty-form").forEach((form) => {
            const checkboxes = form.querySelectorAll('input[name="areas[]"]');

            if (checkboxes.length === 0) {
                return;
            }

            form.addEventListener("submit", (event) => {
                const selecionada = Array.from(checkboxes).some(
                    (checkbox) => checkbox.checked
                );

                if (!selecionada) {
                    event.preventDefault();
                    checkboxes[0].setCustomValidity(
                        "Selecione pelo menos uma especialidade."
                    );
                    checkboxes[0].reportValidity();
                }
            });

            checkboxes.forEach((checkbox) => {
                checkbox.addEventListener("change", () => {
                    checkboxes[0].setCustomValidity("");
                });
            });
        });
    </script>
</body>
</html>
