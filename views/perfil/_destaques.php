<?php
if (!isset($editavel)) {
    http_response_code(404);
    return;
}
?>
<?php if ($editavel || !empty($destaques)): ?>
<section class="profile-showcase" aria-label="Publicações">
    <?php if ($destaques === null): ?>
        <p class="profile-empty">A seção de publicações aguarda a atualização do banco de dados.</p>
    <?php else: ?>
        <?php if ($editavel): ?>
            <details class="profile-publisher"<?= $erro !== "" && ($_POST["acao"] ?? "") === "publicar_destaque" ? " open" : "" ?>>
                <summary>
                    <span class="profile-community__mini-avatar" aria-hidden="true">
                        <?php if ($fotoPerfil !== ""): ?>
                            <img src="<?= $escapar($fotoPerfil) ?>" alt="" width="40" height="40">
                        <?php else: ?>
                            <?= $escapar($iniciaisPerfil) ?>
                        <?php endif; ?>
                    </span>
                    <span class="profile-community__composer-prompt">Compartilhe algo com a comunidade…</span>
                    <span class="profile-button profile-button--primary">Publicar</span>
                </summary>
                <form method="post" class="profile-account-form">
                    <input type="hidden" name="acao" value="publicar_destaque">
                    <input type="hidden" name="csrf_token" value="<?= $escapar($csrfToken) ?>">
                    <label for="destaque-categoria">Tipo</label>
                    <select id="destaque-categoria" name="categoria">
                        <?php foreach (PerfilDestaqueDAO::CATEGORIAS as $valor => $rotulo): ?>
                            <option value="<?= $valor ?>"<?= ($rascunho["categoria"] ?? "") === $valor ? " selected" : "" ?>><?= $rotulo ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="destaque-titulo">Título</label>
                    <input id="destaque-titulo" name="titulo" maxlength="100" required value="<?= $escapar($rascunho["titulo"] ?? "") ?>">
                    <label for="destaque-descricao">Descrição (opcional)</label>
                    <textarea id="destaque-descricao" name="descricao" rows="3" maxlength="500"><?= $escapar($rascunho["descricao"] ?? "") ?></textarea>
                    <label for="destaque-url">Link (opcional)</label>
                    <input id="destaque-url" name="url" type="url" maxlength="255" value="<?= $escapar($rascunho["url"] ?? "") ?>">
                    <button class="profile-button profile-button--primary" type="submit">Publicar no perfil</button>
                </form>
            </details>

        <?php else: ?>
            <h2>Publicações</h2>
        <?php endif; ?>

        <?php if ($emDestaque !== []): ?>
            <section class="profile-community__featured" aria-labelledby="profile-showcase-title">
                <h2 id="profile-showcase-title">Em destaque</h2>
                <div class="profile-community__tiles">
                    <?php foreach ($emDestaque as $item): ?>
                        <?php $arte = match ($item["categoria"]) {
                            "projeto" => "projeto",
                            "conquista" => "conquista",
                            default => "compartilhamento"
                        }; ?>
                        <a class="profile-community__tile" data-kind="<?= $escapar($item["categoria"]) ?>"
                            href="#publicacao-<?= (int) $item["id_destaque"] ?>">
                            <span class="profile-community__tile-art" data-art="<?= $arte ?>" aria-hidden="true"></span>
                            <span>
                                <small><?= PerfilDestaqueDAO::CATEGORIAS[$item["categoria"]] ?></small>
                                <strong><?= $escapar($item["titulo"]) ?></strong>
                                <?php if ($item["descricao"] !== ""): ?>
                                    <span class="profile-community__tile-copy"><?= $escapar($item["descricao"]) ?></span>
                                <?php endif; ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($destaques === []): ?>
            <p class="profile-empty profile-community__feed-empty">
                <?= $filtro === "todas" ? "Suas publicações aparecerão aqui." : "Você ainda não tem publicações nesta categoria." ?>
            </p>
        <?php endif; ?>

        <?php foreach ($destaques as $destaque): ?>
            <article class="profile-publication" id="publicacao-<?= (int) $destaque["id_destaque"] ?>">
                <?php if ($editavel): ?>
                    <header class="profile-community__byline">
                        <span class="profile-community__mini-avatar" aria-hidden="true">
                            <?php if ($fotoPerfil !== ""): ?>
                                <img src="<?= $escapar($fotoPerfil) ?>" alt="" width="40" height="40">
                            <?php else: ?>
                                <?= $escapar($iniciaisPerfil) ?>
                            <?php endif; ?>
                        </span>
                        <strong><?= $escapar($nome) ?></strong>
                        <span><?= PerfilDestaqueDAO::CATEGORIAS[$destaque["categoria"]] ?></span>
                    </header>
                <?php else: ?>
                    <p class="profile-publication__type"><?= PerfilDestaqueDAO::CATEGORIAS[$destaque["categoria"]] ?></p>
                <?php endif; ?>
                <h3>
                    <?php if ($destaque["url"] !== ""): ?>
                        <a href="<?= $escapar($destaque["url"]) ?>"><?= $escapar($destaque["titulo"]) ?></a>
                    <?php else: ?>
                        <?= $escapar($destaque["titulo"]) ?>
                    <?php endif; ?>
                </h3>
                <?php if ($destaque["descricao"] !== ""): ?>
                    <p><?= nl2br($escapar($destaque["descricao"])) ?></p>
                <?php endif; ?>
                <?php $imagemEditorial = $destaque["imagem_editorial"] ?? ""; ?>
                <?php if ($imagemEditorial === "perfil-publicacao-curso.png"): ?>
                    <img class="profile-publication__image"
                        src="/ProjetoConectaTI/ConectaTI/public/img/editorial/perfil-publicacao-curso.png"
                        alt="Notebook com código na tela, entre plantas"
                        width="1672" height="941" loading="lazy">
                <?php endif; ?>
                <?php if ($editavel): ?>
                    <details class="profile-publication__remove">
                        <summary aria-label="Opções de <?= $escapar($destaque["titulo"]) ?>">Opções</summary>
                        <form method="post">
                            <input type="hidden" name="acao" value="remover_destaque">
                            <input type="hidden" name="csrf_token" value="<?= $escapar($csrfToken) ?>">
                            <input type="hidden" name="id_destaque" value="<?= (int) $destaque["id_destaque"] ?>">
                            <button class="profile-button profile-button--secondary" type="submit">Remover publicação</button>
                        </form>
                    </details>
                <?php endif; ?>
                <?php require __DIR__ . "/_interacoes.php"; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php endif; ?>
