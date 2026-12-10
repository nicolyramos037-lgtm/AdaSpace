<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../config/conexao.php";
require_once __DIR__ . "/../../controllers/DuvidaController.php";

$mensagem = "";


// ============================================
// SELEÇÃO RECEBIDA PELA URL
// ============================================

$id_profissional = isset($_GET["id_profissional"])
    ? intval($_GET["id_profissional"])
    : 0;

$id_empresa = isset($_GET["id_empresa"])
    ? intval($_GET["id_empresa"])
    : 0;


// ============================================
// BUSCAR ÁREAS
// ============================================

$sql = "SELECT
            id_area,
            nome
        FROM area_ti
        WHERE status = 'ATIVA'
        ORDER BY nome";

$resultado = $conexao->query($sql);

$areas = [];

if ($resultado) {
    while ($area = $resultado->fetch_assoc()) {
        $areas[] = $area;
    }
}


// ============================================
// BUSCAR PROFISSIONAIS
// ============================================

$sql = "SELECT
            p.id_profissional,
            u.nome,
            p.cargo,
            p.empresa
        FROM profissional p
        INNER JOIN usuario u
            ON p.id_usuario = u.id_usuario
        WHERE p.status = 'ATIVO'
        AND u.status = 'ATIVO'
        ORDER BY u.nome";

$resultado = $conexao->query($sql);

$profissionais = [];

if ($resultado) {
    while ($profissional = $resultado->fetch_assoc()) {
        $profissionais[] = $profissional;
    }
}


// ============================================
// BUSCAR EMPRESAS
// ============================================

$sql = "SELECT
            id_empresa,
            nome_fantasia
        FROM empresa
        WHERE status = 'ATIVA'
        ORDER BY nome_fantasia";

$resultado = $conexao->query($sql);

$empresas = [];

if ($resultado) {
    while ($empresa = $resultado->fetch_assoc()) {
        $empresas[] = $empresa;
    }
}


// ============================================
// CADASTRAR DÚVIDA
// ============================================

require_once __DIR__ . "/../../config/csrf.php";
$csrfTokenFormulario = validarFormularioCsrf("duvidas");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_usuario = $_SESSION["id_usuario"];

    $id_area = isset($_POST["id_area"])
        ? intval($_POST["id_area"])
        : 0;

    $titulo = isset($_POST["titulo"])
        ? trim($_POST["titulo"])
        : "";

    $pergunta = isset($_POST["pergunta"])
        ? trim($_POST["pergunta"])
        : "";

    $id_profissional = isset($_POST["id_profissional"])
        ? intval($_POST["id_profissional"])
        : 0;

    $id_empresa = isset($_POST["id_empresa"])
        ? intval($_POST["id_empresa"])
        : 0;


    // ============================================
    // GARANTIR APENAS UM RESPONSÁVEL
    // ============================================

    if ($id_empresa > 0) {

        // Se escolheu empresa,
        // não será direcionada para profissional.

        $id_profissional = 0;

    } elseif ($id_profissional > 0) {

        // Se escolheu profissional,
        // não será direcionada para empresa.

        $id_empresa = 0;

    } else {

        $mensagem = "Selecione uma profissional ou uma empresa.";

    }


    // ============================================
    // CADASTRAR
    // ============================================

    if ($mensagem === "") {

        $controller = new DuvidaController();

        $resultadoCadastro = $controller->cadastrar(
            $id_usuario,
            $id_area,
            $titulo,
            $pergunta,
            $id_profissional,
            $id_empresa
        );


        if ($resultadoCadastro) {

            $mensagem = "Dúvida cadastrada com sucesso!";

            $id_profissional = 0;
            $id_empresa = 0;

        } else {

            $mensagem = "Erro ao cadastrar a dúvida.";

        }
    }
}

?>

<!DOCTYPE html>

<html lang="pt-BR">

<head>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/duvidas.css">

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Cadastrar Dúvida - AdaSpace</title>

</head>

<body class="questions-page doubt-create-page" data-module="duvidas" data-page="cadastrar">


<?php require_once __DIR__ . "/../menu/menu.php"; ?>

<main class="page-container doubt-flow doubt-create" id="adaspace-content" tabindex="-1">
    <header class="doubt-hero">
        <p class="doubt-eyebrow">Comunidade AdaSpace</p>
        <h1>Compartilhe sua dúvida</h1>
        <p class="doubt-hero__intro">
            <?php if ($id_profissional > 0): ?>
                Sua pergunta será direcionada para a profissional selecionada.
            <?php elseif ($id_empresa > 0): ?>
                Sua pergunta será direcionada para a empresa selecionada.
            <?php else: ?>
                Conte com mulheres profissionais e empresas de tecnologia para
                encontrar novos caminhos e ideias.
            <?php endif; ?>
        </p>
        <span class="doubt-hero__ornament" aria-hidden="true">✦</span>
    </header>

<?php if ($mensagem !== ""): ?>
    <p
        class="doubt-feedback<?= (
            $mensagem === "Dúvida cadastrada com sucesso!"
        ) ? "" : " doubt-feedback--error" ?>"
        role="<?= (
            $mensagem === "Dúvida cadastrada com sucesso!"
        ) ? "status" : "alert" ?>"
        aria-live="polite"
    >
        <?= htmlspecialchars($mensagem, ENT_QUOTES, "UTF-8") ?>
    </p>
<?php endif; ?>

    <form class="question-form doubt-form" method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrfTokenFormulario ?>">
        <p class="doubt-form__guidance">
            Preencha os campos para que a comunidade possa entender e responder
            sua pergunta.
        </p>

        <div class="doubt-form__grid">
            <div class="doubt-field">
                <label for="id_profissional">Profissional</label>
                <select name="id_profissional" id="id_profissional">
                    <option value="0">Nenhuma profissional selecionada</option>
                    <?php foreach ($profissionais as $profissional): ?>
                        <option
                            value="<?= $profissional["id_profissional"] ?>"
                            <?= (
                                $id_profissional ==
                                $profissional["id_profissional"]
                            ) ? "selected" : "" ?>
                        >
                            <?= htmlspecialchars(
                                $profissional["nome"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                            - <?= htmlspecialchars(
                                $profissional["cargo"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small>Escolha uma profissional para direcionar sua pergunta.</small>
            </div>

            <div class="doubt-field">
                <label for="id_empresa">Empresa</label>
                <select name="id_empresa" id="id_empresa">
                    <option value="0">Nenhuma empresa selecionada</option>
                    <?php foreach ($empresas as $empresa): ?>
                        <option
                            value="<?= $empresa["id_empresa"] ?>"
                            <?= (
                                $id_empresa ==
                                $empresa["id_empresa"]
                            ) ? "selected" : "" ?>
                        >
                            <?= htmlspecialchars(
                                $empresa["nome_fantasia"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small>Ou escolha uma empresa como destinatária.</small>
            </div>

            <div class="doubt-field doubt-field--full">
                <label for="id_area">Área da tecnologia</label>
                <select name="id_area" id="id_area" required>
                    <option value="">Selecione uma área</option>
                    <?php foreach ($areas as $area): ?>
                        <option value="<?= $area["id_area"] ?>">
                            <?= htmlspecialchars(
                                $area["nome"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="doubt-field doubt-field--full">
                <label for="titulo">Título da dúvida</label>
                <input
                    type="text"
                    id="titulo"
                    name="titulo"
                    required
                    maxlength="200"
                    placeholder="Resuma sua dúvida em uma frase"
                >
            </div>

            <div class="doubt-field doubt-field--full">
                <label for="pergunta">Conte sua dúvida</label>
                <textarea
                    name="pergunta"
                    id="pergunta"
                    rows="8"
                    required
                    placeholder="Inclua os detalhes que podem ajudar a comunidade a entender o que você precisa."
                ></textarea>
                <small>Contexto, tentativas e mensagens de erro podem ajudar.</small>
            </div>
        </div>

        <div class="doubt-form__actions">
            <a
                class="doubt-button doubt-button--secondary"
                href="/ProjetoConectaTI/ConectaTI/views/duvidas/duvidas.php?tipo=duvidas"
            >
                Voltar para minhas dúvidas
            </a>
            <button class="doubt-button doubt-button--primary" type="submit">
                Publicar dúvida
                <span aria-hidden="true">→</span>
            </button>
        </div>
    </form>

    <p class="doubt-home-link">
        <a href="/ProjetoConectaTI/ConectaTI/views/inicio/inicio.php">
            Voltar para o início
        </a>
    </p>
</main>


</body>

</html>
