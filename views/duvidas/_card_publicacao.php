<?php
if (!isset($destaque, $escapar)) {
    header("Location: duvidas.php");
    exit;
}

$idPublicacao = (int) $destaque["id_destaque"];
$alvoPublicacao = "publicacao-" . $idPublicacao;
$podeEditarPublicacao = (int) $destaque["id_usuario"] === $id_usuario && $perfil !== null;
$url = (string) $destaque["url"];
$linkExterno = filter_var($url, FILTER_VALIDATE_URL)
    && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ["http", "https"], true);
$linkCompartilhado = preg_match(
    '#\A/ProjetoConectaTI/ConectaTI/views/perfil/publico\.php\?id=[1-9][0-9]*\#publicacao-[1-9][0-9]*\z#',
    $url
);
?>
<article class="question-card community-post" data-post-type="<?= $escapar($destaque["categoria"]) ?>" id="publicacao-<?= $idPublicacao ?>">
    <header class="question-feed-meta">
        <?= renderIdentificacaoDuvida($destaque, $destaque["cargo"]) ?>
        <div class="community-post-meta">
            <span class="question-feed-topic"><?= $categorias[$destaque["categoria"]] ?? "Publicação" ?></span>
            <?php if ($podeEditarPublicacao): ?>
                <a class="community-edit-link" href="<?= $escapar($linkEditar($alvoPublicacao)) ?>" aria-label="Editar publicação: <?= $escapar($destaque["titulo"]) ?>">
                    <?= $iconeComunidade("editar") ?>
                </a>
                <details class="community-post-options">
                    <summary aria-label="Opções de <?= $escapar($destaque["titulo"]) ?>">⋯</summary>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= $tokenPublicacao ?>">
                        <input type="hidden" name="acao" value="remover">
                        <input type="hidden" name="id" value="<?= $idPublicacao ?>">
                        <button type="submit">Remover publicação</button>
                    </form>
                </details>
            <?php endif; ?>
        </div>
    </header>
    <?php if ($podeEditarPublicacao && $edicaoSolicitada === $alvoPublicacao): ?>
        <?php $edicaoPost = [$alvoPublicacao, $idPublicacao, $destaque["titulo"], $destaque["descricao"], false]; ?>
        <?php require __DIR__ . "/_editor_postagem.php"; ?>
    <?php endif; ?>
    <h3><?= $escapar($destaque["titulo"]) ?></h3>
    <?php if ($destaque["descricao"] !== ""): ?>
        <p class="question-feed-excerpt"><?= nl2br($escapar($destaque["descricao"])) ?></p>
    <?php endif; ?>
    <?php if (($destaque["imagem_editorial"] ?? "") === "perfil-publicacao-curso.png"): ?>
        <img class="community-post-image" loading="lazy"
             src="../../public/img/editorial/perfil-publicacao-curso.png"
             alt="Capa ilustrada da publicação sobre cursos">
    <?php endif; ?>
    <?php if ($linkExterno || $linkCompartilhado): ?>
        <a class="community-post-link" href="<?= $escapar($url) ?>">
            <span><?= $linkCompartilhado ? "Ver publicação original" : ($destaque["categoria"] === "projeto" ? "Visitar projeto" : "Abrir link da publicação") ?></span>
            <span aria-hidden="true">↗</span>
        </a>
    <?php endif; ?>
    <?php require __DIR__ . "/../perfil/_interacoes.php"; ?>
</article>
