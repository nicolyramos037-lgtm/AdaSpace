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
    $id_curso = filter_input(INPUT_POST, "id_curso", FILTER_VALIDATE_INT);
    $status = $_POST["status_curso"] ?? "";

    if ($id_curso && $adminController->alterarStatusCurso($id_curso, $status)) {
        header("Location: cursos.php?atualizado=1");
        exit;
    }

    $mensagem = "Não foi possível atualizar o status do curso.";
}

if (($_GET["atualizado"] ?? "") === "1") {
    $mensagem = "Status do curso atualizado.";
}

$cursos = $adminController->listarCursos();
$nome = $_SESSION["nome"] ?? "Administradora";

function escaparCursoAdmin($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cursos - Administração</title>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">
</head>
<body data-module="admin" data-page="cursos">
    <?php require_once __DIR__ . "/../menu/menu.php"; ?>
    <main class="page-container" id="adaspace-content" tabindex="-1">
        <h1>Gerenciamento de cursos</h1>
        <p>Olá, <?php echo escaparCursoAdmin($nome); ?>!</p>

        <?php if ($mensagem !== ""): ?>
            <p role="status"><?php echo escaparCursoAdmin($mensagem); ?></p>
        <?php endif; ?>

        <?php if (empty($cursos)): ?>
            <article><p>Nenhum curso cadastrado.</p></article>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Título e descrição</th>
                            <th>Instituição</th>
                            <th>Modalidade</th>
                            <th>Nível</th>
                            <th>Gratuito</th>
                            <th>Período</th>
                            <th>Link</th>
                            <th>Status</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cursos as $curso): ?>
                            <tr>
                                <td><?php echo (int) $curso["id_curso"]; ?></td>
                                <td>
                                    <strong><?php echo escaparCursoAdmin($curso["titulo"]); ?></strong>
                                    <br>
                                    <?php echo escaparCursoAdmin($curso["descricao"]); ?>
                                </td>
                                <td><?php echo escaparCursoAdmin($curso["instituicao"]); ?></td>
                                <td><?php echo escaparCursoAdmin($curso["modalidade"]); ?></td>
                                <td><?php echo escaparCursoAdmin($curso["nivel"]); ?></td>
                                <td><?php echo (int) $curso["gratuito"] === 1 ? "Sim" : "Não"; ?></td>
                                <td>
                                    <?php echo escaparCursoAdmin($curso["data_inicio"]); ?>
                                    –
                                    <?php echo escaparCursoAdmin($curso["data_fim"]); ?>
                                </td>
                                <td>
                                    <?php if (!empty($curso["link"])): ?>
                                        <a href="<?php echo escaparCursoAdmin($curso["link"]); ?>" target="_blank" rel="noopener noreferrer">
                                            Acessar
                                        </a>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td><?php echo escaparCursoAdmin($curso["status"]); ?></td>
                                <td>
                                    <form method="POST" action="cursos.php">
                                        <input type="hidden" name="csrf_token" value="<?= $csrfTokenAdmin ?>">
                                        <input type="hidden" name="id_curso" value="<?php echo (int) $curso["id_curso"]; ?>">
                                        <input
                                            type="hidden"
                                            name="status_curso"
                                            value="<?php echo $curso["status"] === "ATIVO" ? "INATIVO" : "ATIVO"; ?>"
                                        >
                                        <button type="submit">
                                            <?php echo $curso["status"] === "ATIVO" ? "Inativar" : "Ativar"; ?>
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