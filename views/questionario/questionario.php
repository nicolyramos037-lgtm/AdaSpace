<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "USUARIA") {
    if (($_SESSION["tipo"] ?? "") === "EMPRESA") {
        header("Location: /ProjetoConectaTI/ConectaTI/views/empresa/cadastro.php");
    } elseif (($_SESSION["tipo"] ?? "") === "ADMINISTRADORA") {
        header("Location: /ProjetoConectaTI/ConectaTI/views/admin/dashboard.php");
    } else {
        header("Location: /ProjetoConectaTI/ConectaTI/views/inicio/inicio.php");
    }
    exit;
}

require_once __DIR__ . "/../../config/conexao.php";
require_once __DIR__ . "/../../controllers/QuestionarioController.php";

$id_usuario = $_SESSION["id_usuario"];

$mensagem = "";
$nivel_ti = "";
$objetivo = "";
$areas_selecionadas = [];
$questionarioDisponivel = true;

if (empty($_SESSION["csrf_token_questionario"])) {
    $_SESSION["csrf_token_questionario"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token_questionario"];

try {
    if ((new QuestionarioController())->estaConcluido((int) $id_usuario)) {
        header("Location: /ProjetoConectaTI/ConectaTI/views/inicio/inicio.php");
        exit;
    }
} catch (mysqli_sql_exception $e) {
    error_log("Falha ao verificar questionário antes de exibi-lo: " . $e->getMessage());
    $questionarioDisponivel = false;
    $mensagem = "Não foi possível verificar o questionário. Tente novamente mais tarde.";
}

/*
|--------------------------------------------------------------------------
| Buscar áreas de TI
|--------------------------------------------------------------------------
*/

$sql = "SELECT id_area, nome
        FROM area_ti
        WHERE status = 'ATIVA'
        ORDER BY nome";

$areas = [];

if ($questionarioDisponivel) {
    try {
        $resultado = $conexao->query($sql);

        if (!$resultado) {
            throw new RuntimeException($conexao->error);
        }

        while ($area = $resultado->fetch_assoc()) {
            $areas[] = $area;
        }
    } catch (mysqli_sql_exception | RuntimeException $e) {
        error_log("Falha ao buscar áreas do questionário: " . $e->getMessage());
        $questionarioDisponivel = false;
        $mensagem = "Não foi possível carregar as áreas de interesse. Tente novamente mais tarde.";
    }
}

/*
|--------------------------------------------------------------------------
| Salvar questionário
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nivel_ti = $_POST["nivel_ti"] ?? "";
    $objetivo = $_POST["objetivo"] ?? "";
    $areas_selecionadas = $_POST["areas"] ?? [];

    if ($questionarioDisponivel && (
        !isset($_POST["csrf_token"]) ||
        !is_string($_POST["csrf_token"]) ||
        !hash_equals($csrfToken, (string) $_POST["csrf_token"])
    )) {
        $mensagem = "A sessão do formulário expirou. Atualize a página e tente novamente.";
    } elseif ($questionarioDisponivel && (
        !is_string($nivel_ti) ||
        !in_array($nivel_ti, ["INICIANTE", "BASICO", "ESTUDANTE", "PROFISSIONAL"], true) ||
        !is_string($objetivo) ||
        !in_array($objetivo, ["APRENDER", "CONSEGUIR_EMPREGO", "MELHORAR_CARREIRA", "CONHECER_TI", "NETWORKING"], true) ||
        !is_array($areas_selecionadas) ||
        empty($areas_selecionadas)
    )) {
        $mensagem = "Preencha todas as informações.";
    } elseif ($questionarioDisponivel) {
        $idsAreaAtivas = array_fill_keys(
            array_map("strval", array_column($areas, "id_area")),
            true
        );
        $areasValidas = [];
        $areasInvalidas = false;

        foreach ($areas_selecionadas as $id_area) {
            if (
                (!is_string($id_area) && !is_int($id_area)) ||
                !ctype_digit((string) $id_area) ||
                (int) $id_area < 1 ||
                !isset($idsAreaAtivas[(string) $id_area])
            ) {
                $areasInvalidas = true;
                break;
            }

            $areasValidas[(string) $id_area] = (int) $id_area;
        }

        if ($areasInvalidas || empty($areasValidas)) {
            $mensagem = "Selecione pelo menos uma área de TI válida.";
        } else {
            try {
                if (!$conexao->begin_transaction()) {
                    throw new RuntimeException("Não foi possível iniciar a transação.");
                }

                $sqlPreferencia = "INSERT INTO preferencia_usuario
                                   (id_usuario, nivel_ti, objetivo)
                                   VALUES (?, ?, ?)
                                   ON DUPLICATE KEY UPDATE
                                   nivel_ti = VALUES(nivel_ti),
                                   objetivo = VALUES(objetivo)";
                $stmtPreferencia = $conexao->prepare($sqlPreferencia);
                $stmtPreferencia->bind_param("iss", $id_usuario, $nivel_ti, $objetivo);
                if (!$stmtPreferencia->execute()) {
                    throw new RuntimeException("Não foi possível salvar as preferências.");
                }

                $sqlExcluir = "DELETE FROM usuario_area WHERE id_usuario = ?";
                $stmtExcluir = $conexao->prepare($sqlExcluir);
                $stmtExcluir->bind_param("i", $id_usuario);
                if (!$stmtExcluir->execute()) {
                    throw new RuntimeException("Não foi possível atualizar as áreas.");
                }

                $sqlArea = "INSERT INTO usuario_area (id_usuario, id_area) VALUES (?, ?)";
                $stmtArea = $conexao->prepare($sqlArea);

                foreach ($areasValidas as $id_area) {
                    $stmtArea->bind_param("ii", $id_usuario, $id_area);
                    if (!$stmtArea->execute()) {
                        throw new RuntimeException("Não foi possível salvar uma área selecionada.");
                    }
                }

                if (!$conexao->commit()) {
                    throw new RuntimeException("Não foi possível confirmar as respostas.");
                }

                header("Location: /ProjetoConectaTI/ConectaTI/views/inicio/inicio.php");
                exit;
            } catch (mysqli_sql_exception | RuntimeException $e) {
                error_log("Falha ao salvar respostas do questionário: " . $e->getMessage());
                try {
                    $conexao->rollback();
                } catch (mysqli_sql_exception $rollbackError) {
                    error_log("Falha ao reverter transação do questionário: " . $rollbackError->getMessage());
                }
                $mensagem = "Não foi possível salvar suas respostas. Tente novamente.";
            }
        }
    }
}

$areasSelecionadasParaExibicao = [];
if (is_array($areas_selecionadas)) {
    foreach ($areas_selecionadas as $id_area) {
        if (is_string($id_area) || is_int($id_area)) {
            $areasSelecionadasParaExibicao[] = (string) $id_area;
        }
    }
}

require_once __DIR__ . "/../acesso/componentes.php";

$niveis = [
    "INICIANTE" => ["plant", "Estou começando agora"],
    "BASICO" => ["laptop", "Já tenho algum conhecimento"],
    "ESTUDANTE" => ["study", "Sou estudante de TI"],
    "PROFISSIONAL" => ["work", "Já trabalho com TI"],
];
$objetivos = [
    "APRENDER" => ["book", "Aprender e estudar", "Expandir conhecimentos"],
    "CONSEGUIR_EMPREGO" => ["work", "Encontrar oportunidades", "Vagas e estágios"],
    "NETWORKING" => ["people", "Fazer conexões", "Conhecer profissionais"],
    "MELHORAR_CARREIRA" => ["rocket", "Evoluir na carreira", "Desenvolvimento profissional"],
];
if ($objetivo === "CONHECER_TI") {
    $objetivos["CONHECER_TI"] = ["laptop", "Conhecer melhor a área de TI", "Explorar a tecnologia"];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sobre você · AdaSPACE</title>
    <link rel="stylesheet" href="../../public/css/acesso.css">
    <script src="../../public/js/acesso.js" defer></script>
</head>
<body class="onboard onboard-usuaria">
<?php require __DIR__ . "/../acesso/cabecalho.php"; ?>
<main class="onboard-shell">
    <aside class="onboard-aside">
        <p class="onboard-kicker"><span aria-hidden="true">✦</span> Junte-se à AdaSPACE</p>
        <h2>Conecte-se,<br> aprenda e <em>evolua.</em></h2>
        <p>Faça parte de uma comunidade que acredita no seu potencial.</p>
        <p class="onboard-coracao" aria-hidden="true">♡</p>
    </aside>
    <section class="onboard-panel" aria-label="Questionário de perfil">
        <?php etapasAcesso(["Sobre você", "Interesses", "Finalização"]); ?>
        <?php if ($mensagem !== ""): ?>
            <p class="acesso-alerta" role="alert"><?= htmlspecialchars($mensagem) ?></p>
        <?php endif; ?>
        <?php if ($questionarioDisponivel): ?>
            <form method="post" data-etapas>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <section data-etapa>
                    <header class="onboard-intro">
                        <span class="acesso-medalha"><?= iconeAcesso("user") ?></span>
                        <div><h1>Sobre você</h1><p>Nos conte um pouco sobre você para personalizar sua experiência.</p></div>
                    </header>
                    <fieldset>
                        <legend>Qual é o seu nível de conhecimento em TI?</legend>
                        <div class="onboard-opcoes">
                            <?php foreach ($niveis as $valor => [$icone, $rotulo]): ?>
                                <label class="onboard-opcao">
                                    <input type="radio" name="nivel_ti" value="<?= $valor ?>" required<?= $nivel_ti === $valor ? " checked" : "" ?>>
                                    <?= iconeAcesso($icone) ?><span><?= $rotulo ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend>Qual é o seu principal objetivo no AdaSPACE?</legend>
                        <div class="onboard-opcoes">
                            <?php foreach ($objetivos as $valor => [$icone, $rotulo, $descricao]): ?>
                                <label class="onboard-opcao">
                                    <input type="radio" name="objetivo" value="<?= $valor ?>" required<?= $objetivo === $valor ? " checked" : "" ?>>
                                    <?= iconeAcesso($icone) ?><span><strong><?= $rotulo ?></strong><small><?= $descricao ?></small></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                </section>
                <section data-etapa>
                    <header class="onboard-intro">
                        <span class="acesso-medalha"><?= iconeAcesso("book") ?></span>
                        <div><h2>Interesses</h2><p>Escolha pelo menos uma área de tecnologia que você quer explorar.</p></div>
                    </header>
                    <?php if (!$areas): ?>
                        <p>Nenhuma área de TI cadastrada.</p>
                    <?php else: ?>
                        <fieldset data-selecao-minima>
                            <legend>Áreas de interesse</legend>
                            <div class="onboard-opcoes">
                                <?php foreach ($areas as $area): ?>
                                    <label class="onboard-opcao">
                                        <input type="checkbox" name="areas[]" value="<?= (int) $area["id_area"] ?>"<?= in_array((string) $area["id_area"], $areasSelecionadasParaExibicao, true) ? " checked" : "" ?>>
                                        <span><?= htmlspecialchars($area["nome"]) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    <?php endif; ?>
                </section>
                <section data-etapa>
                    <header class="onboard-intro">
                        <span class="acesso-medalha"><?= iconeAcesso("user") ?></span>
                        <div><h2>Finalização</h2><p>Revise suas escolhas antes de concluir.</p></div>
                    </header>
                    <dl class="onboard-revisao">
                        <dt>Nível de conhecimento</dt><dd data-resumo="nivel_ti"></dd>
                        <dt>Objetivo</dt><dd data-resumo="objetivo"></dd>
                        <dt>Áreas de interesse</dt><dd data-resumo="areas[]"></dd>
                    </dl>
                </section>
                <p class="acesso-alerta" role="alert" data-erro-etapa hidden></p>
                <div class="onboard-acoes">
                    <button type="button" class="link-texto" data-voltar hidden>← Voltar</button>
                    <button type="button" class="acesso-botao" data-continuar hidden>Continuar <span aria-hidden="true">→</span></button>
                    <button type="submit" class="acesso-botao"<?= !$areas ? " disabled" : "" ?>>Concluir <span aria-hidden="true">→</span></button>
                </div>
            </form>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
