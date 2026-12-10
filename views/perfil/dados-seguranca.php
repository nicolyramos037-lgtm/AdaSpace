<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/UsuarioController.php";
require_once __DIR__ . "/../../controllers/PerfilUsuarioController.php";

$perfilController = new PerfilUsuarioController();
$csrfToken = $perfilController->csrfToken();
$perfilDados = $perfilController->buscarPerfil();

if ($perfilDados === null) {
    http_response_code(403);
    echo "Não foi possível carregar o perfil desta conta.";
    exit;
}

$id_usuario = $perfilDados["id_usuario"];
$nome = $perfilDados["nome"];
$email = $perfilDados["email"];
$tipo = $perfilDados["tipo"];
$fotoContaMenu = $perfilController->imagemPublicaSegura($perfilDados["foto_perfil"] ?? "");

$mensagem = "";
$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $acao = $_POST["acao"] ?? "";
    $tokenRecebido = $_POST["csrf_token"] ?? "";

    if (
        !is_string($tokenRecebido) ||
        $tokenRecebido === "" ||
        !hash_equals($csrfToken, $tokenRecebido)
    ) {
        http_response_code(403);
        $erro =
            "Sua sessão do formulário expirou. Atualize a página e tente novamente.";
    } elseif ($acao === "dados") {
        $novoNome = $_POST["nome"] ?? "";
        $novoEmail = $_POST["email"] ?? "";

        if (!is_string($novoNome) || !is_string($novoEmail)) {
            $erro = "Informe um nome e um e-mail válidos.";
        } else {
            $novoNome = trim($novoNome);
            $novoEmail = trim($novoEmail);
        }

        if ($erro === "" && ($novoNome === "" || $novoEmail === "")) {
            $erro = "Preencha todos os campos.";
        } elseif (
            $erro === "" &&
            !filter_var($novoEmail, FILTER_VALIDATE_EMAIL)
        ) {
            $erro = "Digite um e-mail válido.";
        }

        if ($erro === "") {
            $usuarioController = new UsuarioController();

            $resultado = $usuarioController->atualizar(
                $id_usuario,
                $novoNome,
                $novoEmail
            );

            if ($resultado === "EMAIL_EXISTENTE") {

                $erro = "Este e-mail já está sendo utilizado.";

            } elseif ($resultado) {

                $_SESSION["nome"] = $novoNome;
                $_SESSION["email"] = $novoEmail;

                $nome = $novoNome;
                $email = $novoEmail;

                $mensagem = "Dados atualizados com sucesso.";
                $csrfToken = $perfilController->csrfToken();

            } else {

                $erro = "Não foi possível atualizar os dados.";

            }
        }
    } elseif ($acao === "senha") {
        $senhaAtual = $_POST["senha_atual"] ?? "";
        $novaSenha = $_POST["nova_senha"] ?? "";
        $confirmarSenha = $_POST["confirmar_senha"] ?? "";

        if (
            !is_string($senhaAtual) ||
            !is_string($novaSenha) ||
            !is_string($confirmarSenha)
        ) {
            $erro = "Informe valores válidos para os campos da senha.";
        } elseif (
            $senhaAtual === "" ||
            $novaSenha === "" ||
            $confirmarSenha === ""
        ) {

            $erro = "Preencha todos os campos da senha.";

        } elseif (strlen($novaSenha) < 6) {

            $erro = "A nova senha deve ter pelo menos 6 caracteres.";

        } elseif ($novaSenha !== $confirmarSenha) {

            $erro = "A confirmação da nova senha não confere.";

        } else {

            $usuarioController = new UsuarioController();

            $resultado = $usuarioController->alterarSenha(
                $id_usuario,
                $senhaAtual,
                $novaSenha
            );

            if ($resultado === "SENHA_ATUAL_INCORRETA") {

                $erro = "A senha atual está incorreta.";

            } elseif ($resultado) {

                $mensagem = "Senha alterada com sucesso.";
                unset($_SESSION["csrf_perfil_interativo"]);
                $csrfToken = $perfilController->csrfToken();

            } else {

                $erro = "Não foi possível alterar a senha.";

            }
        }

    } elseif ($erro === "") {
        http_response_code(400);
        $erro = "A ação solicitada não é válida.";
    }
}

function escaparDadosConta($valor)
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dados e segurança - AdaSpace</title>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/perfil-interativo.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/perfil-interativo.css") ?>">
</head>
<body class="app-shell profile-journal" data-module="perfil" data-page="dados-seguranca">
    <?php require __DIR__ . "/../menu/menu.php"; ?>

    <main class="app-content profile-workspace" id="adaspace-content" tabindex="-1">
        <header class="profile-page-heading">
            <h1>Dados e segurança</h1>
        </header>

        <?php if ($mensagem !== ""): ?>
            <p class="profile-feedback profile-feedback--success" role="status"><?= escaparDadosConta($mensagem) ?></p>
        <?php endif; ?>
        <?php if ($erro !== ""): ?>
            <p class="profile-feedback profile-feedback--error" role="alert"><?= escaparDadosConta($erro) ?></p>
        <?php endif; ?>

        <div class="profile-settings-grid">
            <article class="profile-card">
                <h2>Dados da conta</h2>
                <form method="POST" class="profile-account-form">
                    <input type="hidden" name="acao" value="dados">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escaparDadosConta($csrfToken) ?>"
                    >

                    <label for="nome">Nome</label>
                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        value="<?= escaparDadosConta($nome) ?>"
                        maxlength="100"
                        required
                    >

                    <label for="email">E-mail</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= escaparDadosConta($email) ?>"
                        maxlength="150"
                        required
                    >

                    <p class="profile-account-type">
                        Tipo de conta:
                        <strong><?= escaparDadosConta($tipo) ?></strong>
                    </p>

                    <button class="profile-button profile-button--secondary" type="submit">
                        Salvar dados
                    </button>
                </form>
            </article>

            <article class="profile-card">
                <h2>Alterar senha</h2>
                <form method="POST" class="profile-account-form">
                    <input type="hidden" name="acao" value="senha">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escaparDadosConta($csrfToken) ?>"
                    >

                    <label for="senha_atual">Senha atual</label>
                    <input
                        type="password"
                        id="senha_atual"
                        name="senha_atual"
                        autocomplete="current-password"
                        required
                    >

                    <label for="nova_senha">Nova senha</label>
                    <input
                        type="password"
                        id="nova_senha"
                        name="nova_senha"
                        autocomplete="new-password"
                        required
                    >

                    <label for="confirmar_senha">Confirmar nova senha</label>
                    <input
                        type="password"
                        id="confirmar_senha"
                        name="confirmar_senha"
                        autocomplete="new-password"
                        required
                    >

                    <button class="profile-button profile-button--secondary" type="submit">
                        Alterar senha
                    </button>
                </form>
            </article>
        </div>
    </main>
</body>
</html>
