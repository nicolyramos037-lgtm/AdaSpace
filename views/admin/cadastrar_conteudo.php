<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../login/login.php");
    exit;
}

if ($_SESSION["tipo"] !== "ADMINISTRADORA") {
    echo "Acesso permitido somente para administradoras.";
    exit;
}

require_once __DIR__ . "/../../controllers/ConteudoController.php";

$mensagem = "";

require_once __DIR__ . "/../../config/csrf.php";
$csrfTokenAdmin = validarFormularioCsrf("admin");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_usuario = $_SESSION["id_usuario"];

    $titulo = $_POST["titulo"];
    $descricao = $_POST["descricao"];
    $tipo = $_POST["tipo"];
    $link = !empty($_POST["link"]) ? $_POST["link"] : null;
    $imagem = !empty($_POST["imagem"]) ? $_POST["imagem"] : null;

    $controller = new ConteudoController();

    $resultado = $controller->cadastrar(
        $id_usuario,
        $titulo,
        $descricao,
        $tipo,
        $link,
        $imagem
    );

    if ($resultado) {
        $mensagem = "Conteúdo cadastrado com sucesso!";
    } else {
        $mensagem = "Erro ao cadastrar conteúdo.";
    }
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cadastrar Conteúdo - AdaSpace</title>

</head>

<body data-module="admin" data-page="cadastrar_conteudo">

    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="app-content" id="adaspace-content" tabindex="-1">

    <h1>Cadastrar conteúdo</h1>

    <?php if ($mensagem != ""): ?>

        <p>
            <?php echo htmlspecialchars($mensagem); ?>
        </p>

    <?php endif; ?>

    <form method="post" class="admin-content-form">
        <input type="hidden" name="csrf_token" value="<?= $csrfTokenAdmin ?>">
        <div>
            <label for="conteudo-titulo">Título</label>
            <input id="conteudo-titulo" type="text" name="titulo" required>
        </div>
        <div>
            <label for="conteudo-descricao">Descrição</label>
            <textarea id="conteudo-descricao" name="descricao" rows="6" required></textarea>
        </div>
        <div>
            <label for="conteudo-tipo">Tipo</label>
            <select id="conteudo-tipo" name="tipo" required>
                <option value="ARTIGO">Artigo</option>
                <option value="VIDEO">Vídeo</option>
                <option value="GUIA">Guia</option>
                <option value="NOTICIA">Notícia</option>
            </select>
        </div>
        <div>
            <label for="conteudo-link">Link</label>
            <input id="conteudo-link" type="url" name="link">
        </div>
        <div>
            <label for="conteudo-imagem">Imagem</label>
            <input id="conteudo-imagem" type="text" name="imagem" placeholder="Nome ou caminho da imagem">
        </div>
        <button type="submit">Cadastrar conteúdo</button>
    </form>

    <hr>

    <p>
        <a href="conteudos.php">
            ← Voltar para conteúdos
        </a>
    </p>

    <p>
        <a href="admin.php">
            ← Voltar para administração
        </a>
    </p>

    </main>
</body>

</html>