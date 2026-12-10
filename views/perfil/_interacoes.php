<?php
if (!isset($destaque, $escapar)) {
    http_response_code(404);
    return;
}

require_once __DIR__ . "/../../dao/PerfilSocialDAO.php";
$socialDAO ??= new PerfilSocialDAO();
$socialToken = $_SESSION["csrf_formularios"]["perfil_social"] ??= bin2hex(random_bytes(32));
$publicacaoId = (int) $destaque["id_destaque"];
$reacoes = array_column($socialDAO->reacoes($publicacaoId, (int) $_SESSION["id_usuario"]), null, "tipo");
$comentarios = $socialDAO->comentarios($publicacaoId);
$curti = !empty($reacoes["curtida"]["minha"]);
$compartilhei = !empty($reacoes["compartilhamento"]["minha"]);
$comentariosAbertos = ($_SESSION["perfil_comentario_aberto"] ?? null) === $publicacaoId;
$totalCurtidas = (int) ($reacoes["curtida"]["total"] ?? 0);
$totalCompartilhamentos = (int) ($reacoes["compartilhamento"]["total"] ?? 0);
$totalComentarios = count($comentarios);
?>
<div class="profile-post-actions">
    <?php if (isset($retornoInteracoes) && ($totalCurtidas || $totalComentarios || $totalCompartilhamentos)): ?>
        <div class="community-reaction-summary">
            <?php if ($totalCurtidas): ?><span><?= $totalCurtidas ?> <?= $totalCurtidas === 1 ? "curtida" : "curtidas" ?></span><?php endif; ?>
            <?php if ($totalComentarios): ?><span><?= $totalComentarios ?> <?= $totalComentarios === 1 ? "comentário" : "comentários" ?></span><?php endif; ?>
            <?php if ($totalCompartilhamentos): ?><span><?= $totalCompartilhamentos ?> <?= $totalCompartilhamentos === 1 ? "compartilhamento" : "compartilhamentos" ?></span><?php endif; ?>
        </div>
    <?php endif; ?>
    <form class="profile-post-actions__bar" method="post" action="/ProjetoConectaTI/ConectaTI/views/perfil/social.php" aria-label="Ações da publicação">
        <input type="hidden" name="csrf_token" value="<?= $socialToken ?>">
        <input type="hidden" name="id" value="<?= $publicacaoId ?>">
        <?= $retornoInteracoes ?? "" ?>
        <button class="profile-post-actions__icon profile-post-actions__like" name="acao" value="<?= $curti ? "descurtir" : "curtir" ?>"
            aria-pressed="<?= $curti ? "true" : "false" ?>" aria-label="Curtir, <?= $totalCurtidas ?> curtidas" title="<?= $curti ? "Remover curtida" : "Curtir" ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 8.5c0 4.7-8.8 9.9-8.8 9.9S3.2 13.2 3.2 8.5a4.7 4.7 0 0 1 8.8-2.2 4.7 4.7 0 0 1 8.8 2.2Z"/></svg>
            <?php if (isset($retornoInteracoes)): ?><span aria-hidden="true"><?= $curti ? "Curtido" : "Curtir" ?></span><?php endif; ?>
            <?php if (!isset($retornoInteracoes)): ?><span aria-hidden="true"><?= $totalCurtidas ?></span><?php endif; ?>
        </button>
        <button class="profile-post-actions__icon" type="button" data-comment-toggle aria-controls="comentarios-<?= $publicacaoId ?>"
            aria-expanded="<?= $comentariosAbertos ? "true" : "false" ?>" aria-label="Comentários, <?= $totalComentarios ?>" title="Comentários">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.6 8.6 0 0 1-8.8 8.5 9 9 0 0 1-3.5-.7l-5.3 1.1 1.3-4.6a8.1 8.1 0 0 1-1.7-4.9 8.7 8.7 0 0 1 9-8.2 8.7 8.7 0 0 1 9 8.8Z"/></svg>
            <?php if (isset($retornoInteracoes)): ?><span aria-hidden="true">Comentar</span><?php endif; ?>
            <?php if (!isset($retornoInteracoes)): ?><span aria-hidden="true"><?= $totalComentarios ?></span><?php endif; ?>
        </button>
        <button class="profile-post-actions__icon" name="acao" value="compartilhar"<?= $compartilhei ? " disabled" : "" ?>
            aria-label="<?= $compartilhei ? "Compartilhado" : "Compartilhar" ?>, <?= $totalCompartilhamentos ?> compartilhamentos"
            title="<?= $compartilhei ? "Compartilhado" : "Compartilhar" ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m21 3-6.3 18-3.9-7.8L3 9.3 21 3ZM10.8 13.2 21 3"/></svg>
            <?php if (isset($retornoInteracoes)): ?><span aria-hidden="true"><?= $compartilhei ? "Compartilhado" : "Compartilhar" ?></span><?php endif; ?>
            <?php if (!isset($retornoInteracoes)): ?><span aria-hidden="true"><?= $totalCompartilhamentos ?></span><?php endif; ?>
        </button>
    </form>
    <div class="profile-post-actions__comments" id="comentarios-<?= $publicacaoId ?>"<?= $comentariosAbertos ? "" : " hidden" ?>>
        <?php if ($comentarios !== []): ?>
            <ul>
                <?php foreach ($comentarios as $comentario): ?>
                    <li><strong><a href="../perfil/publico.php?id=<?= (int) $comentario["id_usuario"] ?>"><?= $escapar($comentario["nome"]) ?></a></strong><p><?= nl2br($escapar($comentario["texto"])) ?></p></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <form method="post" action="/ProjetoConectaTI/ConectaTI/views/perfil/social.php" class="profile-account-form">
            <input type="hidden" name="csrf_token" value="<?= $socialToken ?>">
            <input type="hidden" name="id" value="<?= $publicacaoId ?>">
            <?= $retornoInteracoes ?? "" ?>
            <label for="comentario-<?= $publicacaoId ?>">Seu comentário</label>
            <textarea id="comentario-<?= $publicacaoId ?>" name="comentario" rows="2" maxlength="500" required></textarea>
            <button class="profile-button profile-button--secondary" name="acao" value="comentar">Comentar</button>
        </form>
    </div>
</div>
<?php
if (($_SESSION["perfil_comentario_aberto"] ?? null) === $publicacaoId) {
    unset($_SESSION["perfil_comentario_aberto"]);
}
?>
