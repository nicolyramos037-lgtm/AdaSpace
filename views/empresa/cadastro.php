<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../login/login.php");
    exit;
}
if (($_SESSION["tipo"] ?? "") !== "EMPRESA") {
    header("Location: ../inicio/inicio.php");
    exit;
}

require_once __DIR__ . "/../../controllers/EmpresaController.php";
require_once __DIR__ . "/../../config/csrf.php";
require_once __DIR__ . "/../../config/logo-empresa.php";
require_once __DIR__ . "/../acesso/componentes.php";

$controller = new EmpresaController();
if ($controller->buscarPorUsuario($_SESSION["id_usuario"]) !== null) {
    header("Location: perfil.php");
    exit;
}

$mensagem = "";
$segmentos = ["Tecnologia", "Educação", "Finanças", "Saúde", "Indústria", "Comércio", "Serviços", "Outro"];
$dados = array_fill_keys(["nome_fantasia", "razao_social", "cnpj", "segmento", "descricao", "telefone", "whatsapp", "email_contato", "site"], "");
$post = $_SERVER["REQUEST_METHOD"] === "POST";
if ($post && empty($_POST) && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
    $mensagem = "Não foi possível receber o formulário. Verifique o tamanho do logotipo e tente novamente.";
    $csrfTokenFormulario = $_SESSION["csrf_formularios"]["empresa"] ??= bin2hex(random_bytes(32));
} else {
    $csrfTokenFormulario = validarFormularioCsrf("empresa");
}

if ($post && $mensagem === "") {
    foreach ($dados as $campo => $valor) {
        if (isset($_POST[$campo]) && is_string($_POST[$campo])) {
            $dados[$campo] = trim($_POST[$campo]);
        }
    }

    $cnpjDigitos = preg_replace('/[.\/-]/', '', $dados["cnpj"]);
    $arquivoGravado = null;
    if (!in_array($dados["segmento"], $segmentos, true) || !preg_match('/\A[0-9]{14}\z/', $cnpjDigitos) || mb_strlen($dados["descricao"]) > 500) {
        $mensagem = "Confira o CNPJ, o segmento e o limite de 500 caracteres da descrição.";
    } else {
        $dados["cnpj"] = sprintf("%s.%s.%s/%s-%s", substr($cnpjDigitos, 0, 2), substr($cnpjDigitos, 2, 3), substr($cnpjDigitos, 5, 3), substr($cnpjDigitos, 8, 4), substr($cnpjDigitos, 12, 2));
        $logo = null;
        try {
            if (($_FILES["logo"]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $extensao = validarLogoEmpresa($_FILES["logo"]);
                $nomeArquivo = bin2hex(random_bytes(20)) . "." . $extensao;
                if (!is_dir(EMPRESA_LOGOS) && !mkdir(EMPRESA_LOGOS, 0755, true) && !is_dir(EMPRESA_LOGOS)) {
                    throw new RuntimeException("Não foi possível criar a pasta de logotipos.");
                }
                $destino = EMPRESA_LOGOS . "/" . $nomeArquivo . ".asset";
                if (!move_uploaded_file($_FILES["logo"]["tmp_name"], $destino)) {
                    throw new RuntimeException("Não foi possível armazenar o logotipo.");
                }
                $arquivoGravado = $destino;
                $logo = "/ProjetoConectaTI/ConectaTI/views/empresa/logo.php?arquivo=" . $nomeArquivo;
            }

            if ($controller->cadastrar(
                $_SESSION["id_usuario"], $dados["nome_fantasia"], $dados["razao_social"],
                $dados["cnpj"], $dados["descricao"], $dados["telefone"], $dados["whatsapp"],
                $dados["email_contato"], $dados["site"], $logo, $dados["segmento"]
            )) {
                $arquivoGravado = null;
                header("Location: perfil.php");
                exit;
            }
            $mensagem = "Não foi possível cadastrar a empresa. Verifique os dados informados.";
        } catch (InvalidArgumentException $erro) {
            $mensagem = $erro->getMessage();
        } catch (RuntimeException $erro) {
            error_log("Erro no cadastro de empresa: " . $erro->getMessage());
            $mensagem = $erro->getCode() === 1062
                ? "Já existe uma empresa cadastrada com esse CNPJ ou essa conta."
                : "Não foi possível cadastrar a empresa agora. Tente novamente.";
        } finally {
            if ($arquivoGravado !== null) {
                unlink($arquivoGravado);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cadastro de empresa · AdaSPACE</title>
    <link rel="stylesheet" href="../../public/css/acesso.css">
    <script src="../../public/js/acesso.js" defer></script>
</head>
<body class="onboard onboard-empresa">
<?php require __DIR__ . "/../acesso/cabecalho.php"; ?>
<main class="onboard-shell">
    <aside class="onboard-aside">
        <p class="onboard-kicker"><span aria-hidden="true">✦</span> CADASTRO DE EMPRESA</p>
        <h2>Faça parte da <br><em>AdaSPACE!</em></h2>
        <p>Apresente sua empresa à nossa comunidade e conecte-se com talentos incríveis da área de tecnologia.</p>
        <ul class="onboard-beneficios">
            <li><span class="acesso-medalha"><?= iconeAcesso("work") ?></span>Divulgue oportunidades<br> de estágio e emprego</li>
            <li><span class="acesso-medalha"><?= iconeAcesso("people") ?></span>Conecte-se com mulheres<br> da tecnologia</li>
            <li><span class="acesso-medalha" aria-hidden="true">☆</span>Fortaleça seu posicionamento<br> no mercado</li>
        </ul>
    </aside>
    <section class="onboard-panel" aria-label="Cadastro de empresa">
        <?php etapasAcesso(["Identidade", "Contato", "Finalização"]); ?>
        <?php if ($mensagem !== ""): ?>
            <p class="acesso-alerta" role="alert"><?= htmlspecialchars($mensagem) ?></p>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" data-etapas>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfTokenFormulario) ?>">
            <section data-etapa>
                <header class="onboard-intro">
                    <span class="acesso-medalha"><?= iconeAcesso("building") ?></span>
                    <div><h1>Identidade da empresa</h1><p>Conte-nos um pouco sobre sua empresa.</p></div>
                </header>
                <div class="onboard-campos">
                    <label class="onboard-upload" for="logo_empresa">
                        <?= iconeAcesso("image") ?>
                        <strong id="logo-legenda">Adicione o logotipo da sua empresa</strong>
                        <small id="logo-formatos">PNG, JPG ou SVG • Máx. 5 MB</small>
                        <input type="file" name="logo" id="logo_empresa" accept=".png,.jpg,.jpeg,.svg" aria-describedby="logo-formatos">
                    </label>
                    <div class="onboard-grid">
                        <label class="onboard-campo">
                            <span>Nome fantasia <span class="onboard-obrigatorio" aria-hidden="true">*</span></span>
                            <input name="nome_fantasia" maxlength="150" placeholder="Ex: AdaTech" value="<?= htmlspecialchars($dados["nome_fantasia"]) ?>" required>
                        </label>
                        <label class="onboard-campo">
                            <span>CNPJ <span class="onboard-obrigatorio" aria-hidden="true">*</span></span>
                            <input name="cnpj" inputmode="numeric" maxlength="18" pattern="[0-9]{14}|[0-9]{2}\.[0-9]{3}\.[0-9]{3}/[0-9]{4}-[0-9]{2}" placeholder="00.000.000/0000-00" value="<?= htmlspecialchars($dados["cnpj"]) ?>" required>
                        </label>
                    </div>
                    <label class="onboard-campo">
                        <span>Segmento de atuação <span class="onboard-obrigatorio" aria-hidden="true">*</span></span>
                        <select name="segmento" required>
                            <option value="">Selecione o segmento</option>
                            <?php foreach ($segmentos as $segmento): ?>
                                <option<?= $dados["segmento"] === $segmento ? " selected" : "" ?>><?= $segmento ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="onboard-campo" for="descricao">
                        Descrição da empresa
                        <textarea id="descricao" name="descricao" maxlength="500" placeholder="Conte um pouco sobre sua empresa..."><?= htmlspecialchars($dados["descricao"]) ?></textarea>
                        <output id="descricao-contagem" for="descricao"><?= mb_strlen($dados["descricao"]) ?> / 500</output>
                    </label>
                </div>
            </section>
            <section data-etapa>
                <header class="onboard-intro">
                    <span class="acesso-medalha"><?= iconeAcesso("mail") ?></span>
                    <div><h2>Contato da empresa</h2><p>Informe como a comunidade pode entrar em contato.</p></div>
                </header>
                <div class="onboard-campos">
                    <?php foreach ([
                        "razao_social" => ["Razão social", "text", 200, true],
                        "email_contato" => ["E-mail para contato", "email", 150, true],
                        "telefone" => ["Telefone", "tel", 20, false],
                        "whatsapp" => ["WhatsApp", "tel", 20, false],
                        "site" => ["Site", "url", 200, false],
                    ] as $nome => [$rotulo, $tipo, $limite, $obrigatorio]): ?>
                        <label class="onboard-campo">
                            <span><?= $rotulo ?><?= $obrigatorio ? ' <span class="onboard-obrigatorio" aria-hidden="true">*</span>' : '' ?></span>
                            <input type="<?= $tipo ?>" name="<?= $nome ?>" maxlength="<?= $limite ?>" value="<?= htmlspecialchars($dados[$nome]) ?>"<?= $obrigatorio ? " required" : "" ?>>
                        </label>
                    <?php endforeach; ?>
                </div>
            </section>
            <section data-etapa>
                <header class="onboard-intro">
                    <span class="acesso-medalha"><?= iconeAcesso("building") ?></span>
                    <div><h2>Finalização</h2><p>Revise os dados antes de cadastrar sua empresa.</p></div>
                </header>
                <dl class="onboard-revisao">
                    <dt>Nome fantasia</dt><dd data-resumo="nome_fantasia"></dd>
                    <dt>CNPJ</dt><dd data-resumo="cnpj"></dd>
                    <dt>Segmento</dt><dd data-resumo="segmento"></dd>
                    <dt>Razão social</dt><dd data-resumo="razao_social"></dd>
                    <dt>E-mail</dt><dd data-resumo="email_contato"></dd>
                </dl>
            </section>
            <p class="acesso-alerta" role="alert" data-erro-etapa hidden></p>
            <div class="onboard-acoes">
                <button type="button" class="link-texto" data-voltar hidden>← Voltar</button>
                <button type="button" class="acesso-botao" data-continuar hidden>Continuar <span aria-hidden="true">→</span></button>
                <button type="submit" class="acesso-botao">Cadastrar empresa <span aria-hidden="true">→</span></button>
            </div>
        </form>
    </section>
</main>
</body>
</html>
