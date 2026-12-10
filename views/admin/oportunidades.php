<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../login/login.php");
    exit;
}

if (
    !isset($_SESSION["tipo"]) ||
    $_SESSION["tipo"] !== "ADMINISTRADORA"
) {
    http_response_code(403);
    echo "Acesso permitido somente para administradoras.";
    exit;
}

require_once __DIR__ . "/../../controllers/AdminController.php";

$adminController = new AdminController();
$mensagem = "";

require_once __DIR__ . "/../../config/csrf.php";
$csrfTokenAdmin = validarFormularioCsrf("admin");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_oportunidade = filter_input(
        INPUT_POST,
        "id_oportunidade",
        FILTER_VALIDATE_INT
    );
    $status = $_POST["status_oportunidade"] ?? "";

    if (
        $id_oportunidade &&
        $adminController->alterarStatusOportunidade($id_oportunidade, $status)
    ) {
        header("Location: oportunidades.php?atualizado=1");
        exit;
    }

    $mensagem = "Não foi possível atualizar o status da oportunidade.";
}

if (($_GET["atualizado"] ?? "") === "1") {
    $mensagem = "Status da oportunidade atualizado.";
}

$oportunidades = $adminController->listarOportunidades();
$nome = $_SESSION["nome"] ?? "Administradora";

function escaparOportunidadeAdmin($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Oportunidades - Administração</title>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">
</head>
<body data-module="admin" data-page="oportunidades">
    <?php require_once __DIR__ . "/../menu/menu.php"; ?>
    <main class="page-container" id="adaspace-content" tabindex="-1">
        <h1>Gerenciamento de oportunidades</h1>
        <p>Olá, <?php echo escaparOportunidadeAdmin($nome); ?>!</p>

        <?php if ($mensagem !== ""): ?>
            <p role="status"><?php echo escaparOportunidadeAdmin($mensagem); ?></p>
        <?php endif; ?>

        <?php if (empty($oportunidades)): ?>
            <article><p>Nenhuma oportunidade cadastrada.</p></article>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Oportunidade</th>
                            <th>Empresa</th>
                            <th>Tipo</th>
                            <th>Modalidade</th>
                            <th>Local</th>
                            <th>Publicação</th>
                            <th>Prazo</th>
                            <th>Link</th>
                            <th>Status</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($oportunidades as $oportunidade): ?>
                            <tr>
                                <td><?php echo (int) $oportunidade["id_oportunidade"]; ?></td>
                                <td>
                                    <strong><?php echo escaparOportunidadeAdmin($oportunidade["titulo"]); ?></strong>
                                    <br>
                                    <?php echo escaparOportunidadeAdmin($oportunidade["descricao"]); ?>
                                </td>
                                <td><?php echo escaparOportunidadeAdmin($oportunidade["empresa"]); ?></td>
                                <td><?php echo escaparOportunidadeAdmin($oportunidade["tipo"]); ?></td>
                                <td><?php echo escaparOportunidadeAdmin($oportunidade["modalidade"]); ?></td>
                                <td><?php echo escaparOportunidadeAdmin($oportunidade["local_oportunidade"]); ?></td>
                                <td><?php echo escaparOportunidadeAdmin($oportunidade["data_publicacao"]); ?></td>
                                <td><?php echo escaparOportunidadeAdmin($oportunidade["data_limite"]); ?></td>
                                <td>
                                    <?php if (!empty($oportunidade["link"])): ?>
                                        <a href="<?php echo escaparOportunidadeAdmin($oportunidade["link"]); ?>" target="_blank" rel="noopener noreferrer">
                                            Acessar
                                        </a>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td><?php echo escaparOportunidadeAdmin($oportunidade["status"]); ?></td>
                                <td>
                                    <form method="POST" action="oportunidades.php">
                                        <input type="hidden" name="csrf_token" value="<?= $csrfTokenAdmin ?>">
                                        <input
                                            type="hidden"
                                            name="id_oportunidade"
                                            value="<?php echo (int) $oportunidade["id_oportunidade"]; ?>"
                                        >
                                        <input
                                            type="hidden"
                                            name="status_oportunidade"
                                            value="<?php echo $oportunidade["status"] === "ATIVA" ? "INATIVA" : "ATIVA"; ?>"
                                        >
                                        <button type="submit">
                                            <?php echo $oportunidade["status"] === "ATIVA" ? "Inativar" : "Ativar"; ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <p><a href="admin.php">Voltar para administração</a></p>
    </main>
</body>
</html>