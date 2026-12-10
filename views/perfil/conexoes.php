<?php

session_start();

if (empty($_SESSION["id_usuario"])) {
    header("Location: ../login/login.php");
    exit;
}

require_once __DIR__ . "/../../dao/PerfilSocialDAO.php";
require_once __DIR__ . "/../../controllers/PerfilUsuarioController.php";

$visitante = (int) $_SESSION["id_usuario"];
$socialDAO = new PerfilSocialDAO();
if (!$socialDAO->usuarioAtivo($visitante)) {
    http_response_code(403);
    exit("Conta indisponível.");
}

$tipoPedido = $_GET["tipo"] ?? null;
$filtroRede = is_string($tipoPedido) && isset(PerfilSocialDAO::FILTROS[$tipoPedido]) ? $tipoPedido : "pessoas";
$buscaPedido = $_GET["busca"] ?? null;
$buscaRede = is_string($buscaPedido) ? mb_substr(trim($buscaPedido), 0, 100) : "";
$paginaRede = filter_var($_GET["pagina"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 10000]]) ?: 1;
$rotaConexoes = "/ProjetoConectaTI/ConectaTI/views/perfil/conexoes.php";
$rotaPerfilPublico = "/ProjetoConectaTI/ConectaTI/views/perfil/publico.php";
$estadoRede = ["tipo" => $filtroRede, "busca" => $buscaRede, "pagina" => $paginaRede];
if (($_GET["painel"] ?? "") !== "1") {
    header("Location: ../inicio/inicio.php?" . http_build_query($estadoRede) . "#conexoes", true, 303);
    exit;
}

header("Cache-Control: no-store");
$resultados = $socialDAO->listarRede($visitante, $filtroRede, $buscaRede, $paginaRede);
$proximaPagina = count($resultados) > 24 && $paginaRede < 10000;
$solicitacoes = $socialDAO->conexoesPendentes($visitante);
$tokenRede = $_SESSION["csrf_formularios"]["perfil_social"] ??= bin2hex(random_bytes(32));
$perfilController = new PerfilUsuarioController();

$escaparRede = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
$urlRede = static fn (string $tipo, int $pagina = 1): string => $rotaConexoes . "?" . http_build_query([
    "tipo" => $tipo, "busca" => $buscaRede, "pagina" => $pagina,
]);
?>
<div class="connections-panel" data-panel-content="connections">
    <?php if ($solicitacoes !== []): ?>
        <section aria-labelledby="pedidos-rede">
            <h3 id="pedidos-rede">Solicitações de conexão</h3>
            <ul class="connections-panel__list">
                <?php foreach ($solicitacoes as $pedido): ?>
                    <li class="connections-panel__item">
                        <a href="<?= $rotaPerfilPublico ?>?id=<?= (int) $pedido["id_usuario"] ?>"><?= $escaparRede($pedido["nome"]) ?></a>
                        <form method="post" action="/ProjetoConectaTI/ConectaTI/views/perfil/social.php" class="connections-panel__request">
                            <input type="hidden" name="id" value="<?= (int) $pedido["id_usuario"] ?>">
                            <input type="hidden" name="csrf_token" value="<?= $tokenRede ?>">
                            <input type="hidden" name="retorno" value="conexoes">
                            <input type="hidden" name="painel_rede" value="1">
                            <input type="hidden" name="tipo_rede" value="<?= $filtroRede ?>">
                            <input type="hidden" name="busca_rede" value="<?= $escaparRede($buscaRede) ?>">
                            <input type="hidden" name="pagina_rede" value="<?= $paginaRede ?>">
                            <button type="submit" name="acao" value="aceitar">Aceitar</button>
                            <button type="submit" name="acao" value="remover_amizade">Recusar</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <nav class="connections-panel__filters" aria-label="Filtrar conexões">
        <?php foreach (PerfilSocialDAO::FILTROS as $valor => $rotulo): ?>
            <a href="<?= $escaparRede($urlRede($valor)) ?>" data-panel-link<?= $valor === $filtroRede ? ' aria-current="page"' : "" ?>><?= $rotulo ?></a>
        <?php endforeach; ?>
    </nav>

    <form method="get" action="<?= $rotaConexoes ?>" class="connections-panel__search" role="search" aria-label="Buscar perfis">
        <input type="hidden" name="tipo" value="<?= $filtroRede ?>">
        <input type="search" name="busca" aria-label="Buscar por nome" placeholder="Buscar por nome…" maxlength="100" value="<?= $escaparRede($buscaRede) ?>">
        <button type="submit">Buscar</button>
    </form>

    <?php if ($resultados === []): ?>
        <p><?= $buscaRede !== "" || $paginaRede > 1 ? "Nenhum perfil encontrado." : match ($filtroRede) {
            "minhas" => "Suas conexões aparecerão aqui.",
            "empresas" => "Ainda não há empresas disponíveis.",
            "mentoras" => "Ainda não há mentoras disponíveis.",
            default => "Ainda não há outros perfis disponíveis."
        } ?></p>
    <?php else: ?>
        <ul class="connections-panel__list" aria-label="<?= PerfilSocialDAO::FILTROS[$filtroRede] ?>">
            <?php foreach (array_slice($resultados, 0, 24) as $pessoa): ?>
                <?php
                $socialAlvo = (int) $pessoa["id_usuario"];
                $fotoRede = $perfilController->imagemPublicaSegura($pessoa["foto_perfil"]);
                ?>
                <li class="connections-panel__item">
                    <a class="connections-panel__person" href="<?= $rotaPerfilPublico ?>?id=<?= $socialAlvo ?>">
                        <span aria-hidden="true">
                            <?php if ($fotoRede !== ""): ?>
                                <img src="<?= $escaparRede($fotoRede) ?>" alt="" width="36" height="36" loading="lazy">
                            <?php else: ?>
                                <?= $escaparRede(mb_strtoupper(mb_substr($pessoa["nome"], 0, 1))) ?>
                            <?php endif; ?>
                        </span>
                        <?= $escaparRede($pessoa["nome"]) ?>
                    </a>
                    <?php require __DIR__ . "/_conexao.php"; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($paginaRede > 1 || $proximaPagina): ?>
        <nav class="connections-panel__filters" aria-label="Páginas de conexões">
            <?php if ($paginaRede > 1): ?>
                <a href="<?= $escaparRede($urlRede($filtroRede, $paginaRede - 1)) ?>" data-panel-link>Anterior</a>
            <?php endif; ?>
            <?php if ($proximaPagina): ?>
                <a href="<?= $escaparRede($urlRede($filtroRede, $paginaRede + 1)) ?>" data-panel-link>Próxima</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
