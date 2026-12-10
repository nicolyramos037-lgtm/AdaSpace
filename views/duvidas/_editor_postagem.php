<?php
if (!isset($edicaoPost, $escapar)) {
    http_response_code(404);
    return;
}

[$alvo, $idPost, $tituloPost, $textoPost, $duvidaEmEdicao] = $edicaoPost;
$acaoEdicao = $duvidaEmEdicao ? "editar_duvida" : "editar_publicacao";
$reexibirRascunho = ($rascunho["acao"] ?? "") === $acaoEdicao
    && (int) ($rascunho["id"] ?? 0) === $idPost;
?>
<form method="post" class="community-form community-edit-form">
    <input type="hidden" name="csrf_token" value="<?= $tokenPublicacao ?>">
    <input type="hidden" name="acao" value="<?= $acaoEdicao ?>">
    <input type="hidden" name="id" value="<?= $idPost ?>">
    <label for="<?= $alvo ?>-titulo">Título</label>
    <input id="<?= $alvo ?>-titulo" name="titulo" maxlength="<?= $duvidaEmEdicao ? 200 : 100 ?>" required
           value="<?= $escapar($reexibirRascunho ? ($rascunho["titulo"] ?? "") : $tituloPost) ?>">
    <label for="<?= $alvo ?>-texto"><?= $duvidaEmEdicao ? "Texto da dúvida" : "Descrição (opcional)" ?></label>
    <textarea id="<?= $alvo ?>-texto" name="texto" rows="4" maxlength="<?= $duvidaEmEdicao ? 65535 : 500 ?>"<?= $duvidaEmEdicao ? " required" : "" ?>><?= $escapar($reexibirRascunho ? ($rascunho["texto"] ?? "") : $textoPost) ?></textarea>
    <div class="community-edit-actions">
        <button class="community-primary" type="submit">Salvar alterações</button>
        <a href="<?= $escapar($urlFeed . "#" . $alvo) ?>">Cancelar</a>
    </div>
</form>
