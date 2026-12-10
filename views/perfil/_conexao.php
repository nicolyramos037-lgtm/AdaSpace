<?php
if (!isset($socialAlvo)) {
    http_response_code(404);
    return;
}

require_once __DIR__ . "/../../dao/PerfilSocialDAO.php";
$socialDAO ??= new PerfilSocialDAO();
$socialVisitante = (int) ($_SESSION["id_usuario"] ?? 0);
$socialToken = $_SESSION["csrf_formularios"]["perfil_social"] ??= bin2hex(random_bytes(32));
$conexaoPerfil = $socialDAO->conexao($socialAlvo, $socialVisitante);
$acoesConexao = [];
if ($conexaoPerfil && $socialVisitante !== $socialAlvo) {
    if ($conexaoPerfil["tipo"] === "seguir") {
        $acoesConexao = $conexaoPerfil["seguiu"] ? ["deixar_seguir" => "Deixar de seguir"] : ["seguir" => "Seguir"];
    } else {
        $par = $conexaoPerfil["par"];
        if ($par === null) {
            $acoesConexao = ["solicitar" => "Adicionar amizade"];
        } elseif ($par["aceita"]) {
            $acoesConexao = ["remover_amizade" => "Desfazer amizade"];
        } elseif ((int) $par["solicitante"] === $socialVisitante) {
            $acoesConexao = ["remover_amizade" => "Cancelar solicitação"];
        } else {
            $acoesConexao = ["aceitar" => "Aceitar amizade", "remover_amizade" => "Recusar"];
        }
    }
}
?>
<?php if ($conexaoPerfil): ?>
    <div class="profile-social">
        <?php $rotuloContagem = $conexaoPerfil["total"] . " " . ($conexaoPerfil["tipo"] === "seguir"
            ? ($conexaoPerfil["total"] === 1 ? "seguidor" : "seguidores")
            : ($conexaoPerfil["total"] === 1 ? "amizade" : "amizades")); ?>
        <?php if ($socialVisitante === $socialAlvo && $conexaoPerfil["tipo"] === "amizade"): ?>
            <a href="/ProjetoConectaTI/ConectaTI/views/perfil/conexoes.php?tipo=minhas" data-topbar-open="connections"><?= $rotuloContagem ?></a>
        <?php else: ?>
            <span><?= $rotuloContagem ?></span>
        <?php endif; ?>
        <?php if (isset($acoesConexao["remover_amizade"]) && $acoesConexao["remover_amizade"] === "Cancelar solicitação"): ?>
            <span>Pedido enviado</span>
        <?php endif; ?>
        <?php if ($acoesConexao !== []): ?>
            <form method="post" action="/ProjetoConectaTI/ConectaTI/views/perfil/social.php">
                <input type="hidden" name="csrf_token" value="<?= $socialToken ?>">
                <input type="hidden" name="id" value="<?= $socialAlvo ?>">
                <?php if (isset($filtroRede)): ?>
                    <input type="hidden" name="retorno" value="conexoes">
                    <input type="hidden" name="painel_rede" value="1">
                    <input type="hidden" name="tipo_rede" value="<?= htmlspecialchars($filtroRede, ENT_QUOTES, "UTF-8") ?>">
                    <input type="hidden" name="busca_rede" value="<?= htmlspecialchars($buscaRede, ENT_QUOTES, "UTF-8") ?>">
                    <input type="hidden" name="pagina_rede" value="<?= $paginaRede ?>">
                <?php endif; ?>
                <?php foreach ($acoesConexao as $acaoConexao => $rotuloConexao): ?>
                    <button class="profile-button profile-button--secondary" name="acao" value="<?= $acaoConexao ?>"><?= $rotuloConexao ?></button>
                <?php endforeach; ?>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>
