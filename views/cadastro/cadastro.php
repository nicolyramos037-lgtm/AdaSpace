<?php

session_start();

require_once __DIR__ . "/../../controllers/UsuarioController.php";

$mensagem = "";
$nome = "";
$email = "";

if (empty($_SESSION["csrf_token_cadastro"])) {
    $_SESSION["csrf_token_cadastro"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token_cadastro"];

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["landing_prefill"]) &&
    $_POST["landing_prefill"] === "1"
) {
    $nome = trim((string) ($_POST["nome"] ?? ""));
    $email = trim((string) ($_POST["email"] ?? ""));

    if ($nome === "") {
        $mensagem = "Informe seu nome para continuar.";
    } elseif ($email === "") {
        $mensagem = "Informe seu e-mail para continuar.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = "Informe um endereço de e-mail válido.";
    }

} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($csrfToken, (string) $_POST["csrf_token"])
    ) {
        $mensagem = "A sessão do formulário expirou. Atualize a página e tente novamente.";
    } else {
        $nome = trim((string) ($_POST["nome"] ?? ""));
        $email = trim((string) ($_POST["email"] ?? ""));
        $senha = (string) ($_POST["senha"] ?? "");
        $tipo = (string) ($_POST["tipo"] ?? "USUARIA");

        if ($nome === "") {
            $mensagem = "Informe seu nome para continuar.";
        } elseif ($email === "") {
            $mensagem = "Informe seu e-mail para continuar.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mensagem = "Informe um endereço de e-mail válido.";
        } elseif ($senha === "") {
            $mensagem = "Informe uma senha para continuar.";
        } elseif ($senha !== ($_POST["confirmar_senha"] ?? null)) {
            $mensagem = "As senhas precisam ser iguais.";
        }

        if ($mensagem === "") {
            $controller = new UsuarioController();

            $resultado = $controller->cadastrar(
                $nome,
                $email,
                $senha,
                $tipo
            );

            if ($resultado === true) {

                $usuario = $controller->buscarPorEmail($email);

                if ($usuario !== null) {

                    session_regenerate_id(true);
                    $_SESSION["id_usuario"] = $usuario["id_usuario"];
                    $_SESSION["nome"] = $usuario["nome"];
                    $_SESSION["email"] = $usuario["email"];
                    $_SESSION["tipo"] = $usuario["tipo"];

                    if ($usuario["tipo"] === "EMPRESA") {

                        header("Location: /ProjetoConectaTI/ConectaTI/views/empresa/cadastro.php");
                        exit;
                    }

                    if ($usuario["tipo"] === "USUARIA") {
                        header("Location: /ProjetoConectaTI/ConectaTI/views/questionario/questionario.php");
                        exit;
                    }

                    header("Location: /ProjetoConectaTI/ConectaTI/views/inicio/inicio.php");
                    exit;
                }

                $mensagem = "Cadastro realizado, mas não foi possível iniciar o sistema.";

            } elseif ($resultado === "EMAIL_EXISTENTE") {

                $mensagem = "Este e-mail já está cadastrado.";

            } else {

                $mensagem = "Erro ao realizar o cadastro.";
            }
        }
    }
}

require_once __DIR__ . "/../acesso/componentes.php";
$tipoEmpresa = ($_POST["tipo"] ?? "") === "EMPRESA";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cadastro · AdaSPACE</title>
    <link rel="stylesheet" href="../../public/css/acesso.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/acesso.css") ?>">
    <script src="../../public/js/acesso.js" defer></script>
</head>
<body class="papel papel-cadastro">
<main class="papel-cena">
    <div class="cadastro-boas-vindas">
        <p>Bem-vinda ao <strong>AdaSPACE!</strong></p>
        <p>Conecte-se, aprenda <em>e evolua.</em></p>
    </div>
    <p class="cadastro-atalho">Já tem uma conta? <a href="../login/login.php">Entrar</a> <span aria-hidden="true">→</span></p>
    <form method="post" class="papel-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <?php etapasAcesso(["Dados pessoais", "Confirmação", "Finalização"]); ?>
        <header class="cadastro-intro">
            <span class="acesso-medalha"><?= iconeAcesso("user") ?></span>
            <div>
                <h1>Crie seu perfil</h1>
                <p>Conte-nos um pouco sobre você.</p>
            </div>
        </header>
        <label class="cadastro-tipo" for="tipo">Tipo de conta
            <select id="tipo" name="tipo">
                <option value="USUARIA"<?= $tipoEmpresa ? "" : " selected" ?>>Usuária</option>
                <option value="EMPRESA"<?= $tipoEmpresa ? " selected" : "" ?>>Empresa</option>
            </select>
        </label>
        <?php if ($mensagem !== ""): ?>
            <p class="acesso-alerta" role="alert"><?= htmlspecialchars($mensagem) ?></p>
        <?php endif; ?>
        <div class="papel-campo">
            <?= iconeAcesso("user") ?>
            <label for="nome">Nome completo</label>
            <input id="nome" name="nome" type="text" placeholder="Ex: Maria Silva" autocomplete="name" value="<?= htmlspecialchars($nome) ?>" required>
        </div>
        <div class="papel-campo">
            <?= iconeAcesso("mail") ?>
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" placeholder="seuemail@exemplo.com" autocomplete="email" value="<?= htmlspecialchars($email) ?>" required>
        </div>
        <?php foreach (["senha" => ["Senha", "Crie uma senha"], "confirmar_senha" => ["Confirmar senha", "Digite a senha novamente"]] as $campo => [$rotulo, $placeholder]): ?>
            <div class="papel-campo">
                <?= iconeAcesso("lock") ?>
                <label for="<?= $campo ?>"><?= $rotulo ?></label>
                <div class="senha-controle">
                    <input id="<?= $campo ?>" name="<?= $campo ?>" type="password" placeholder="<?= $placeholder ?>" autocomplete="new-password" required>
                    <button type="button" data-senha="<?= $campo ?>" aria-label="Mostrar <?= strtolower($rotulo) ?>" aria-pressed="false" hidden><?= iconeAcesso("eye") ?></button>
                </div>
            </div>
        <?php endforeach; ?>
        <button class="acesso-botao" type="submit">Cadastrar <span aria-hidden="true">→</span></button>
        <p class="papel-rodape"><span aria-hidden="true">✦</span> <span>Ou volte para o <a href="../login/login.php">login</a></span> <span aria-hidden="true">✦</span></p>
    </form>
</main>
</body>
</html>
