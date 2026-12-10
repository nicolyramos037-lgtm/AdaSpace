<?php
if (!isset($csrfToken, $perfilDados)) {
    http_response_code(404);
    return;
}
?>
    <dialog
        class="profile-dialog profile-editorial-dialog"
        id="profile-editor"
        aria-labelledby="profile-editor-title"
    >
        <div class="profile-dialog__header">
            <div>
                <h2 id="profile-editor-title">Editar perfil</h2>
            </div>
            <button
                class="profile-dialog__close"
                type="button"
                aria-label="Fechar edição do perfil"
                data-close-profile-editor
            >
                ×
            </button>
        </div>

        <form
            method="POST"
            action="perfil.php"
            enctype="multipart/form-data"
            class="profile-edit-form"
            aria-busy="false"
        >
            <?php if ($erro !== "" && ($_POST["acao"] ?? "") === "perfil"): ?>
                <p class="profile-feedback profile-feedback--error" role="alert"><?= escaparPerfilInterativo($erro) ?></p>
            <?php endif; ?>
            <input type="hidden" name="acao" value="perfil">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= escaparPerfilInterativo($csrfToken) ?>"
            >

            <section class="profile-editor-images profile-editor-group" aria-labelledby="perfil-imagens-titulo">
                <h3 id="perfil-imagens-titulo">Foto e capa</h3>
                <div class="profile-editor-cover">
                    <?php if ($capaPerfil !== ""): ?>
                        <img
                            src="<?= escaparPerfilInterativo($capaPerfil) ?>"
                            alt=""
                            data-cover-preview
                        >
                    <?php else: ?>
                        <img src="" alt="" data-cover-preview hidden>
                    <?php endif; ?>
                </div>
                <label for="imagem_capa">Imagem de capa (JPEG, PNG ou WebP; até 5 MB)</label>
                <input
                    type="file"
                    id="imagem_capa"
                    name="imagem_capa"
                    accept="image/jpeg,image/png,image/webp"
                    data-cover-input
                >

                <div class="profile-editor-photo">
                    <?php if ($fotoPerfil !== ""): ?>
                        <img
                            src="<?= escaparPerfilInterativo($fotoPerfil) ?>"
                            alt="Prévia da foto de perfil"
                            data-photo-preview
                        >
                    <?php else: ?>
                        <img src="" alt="Prévia da foto de perfil" data-photo-preview hidden>
                        <span aria-hidden="true"><?= escaparPerfilInterativo($iniciaisPerfil) ?></span>
                    <?php endif; ?>
                </div>
                <label for="foto_perfil">Foto de perfil (JPEG, PNG ou WebP; até 2 MB)</label>
                <input
                    type="file"
                    id="foto_perfil"
                    name="foto_perfil"
                    accept="image/jpeg,image/png,image/webp"
                    data-photo-input
                >
            </section>

            <section class="profile-editor-group" aria-labelledby="perfil-apresentacao-titulo">
                <h3 id="perfil-apresentacao-titulo">Apresentação</h3>
                <div class="profile-edit-grid">
                    <div class="profile-edit-field">
                        <label for="edit_nome">Nome</label>
                        <input
                            type="text"
                            id="edit_nome"
                            name="nome"
                            value="<?= escaparPerfilInterativo($nome) ?>"
                            maxlength="100"
                            required
                        >
                    </div>
                    <div class="profile-edit-field">
                        <label for="titulo_profissional">Título profissional</label>
                        <?php
                        $opcoesTitulo = PerfilUsuarioController::TITULOS_PROFISSIONAIS;
                        $temTituloAnterior = $tituloSalvo !== "" && !in_array($tituloSalvo, $opcoesTitulo, true);
                        $tituloSelecionado = $perfilDados["titulo_profissional"];
                        if ($tituloSelecionado !== "" && $tituloSelecionado !== $tituloSalvo &&
                            !in_array($tituloSelecionado, $opcoesTitulo, true)) {
                            $tituloSelecionado = $tituloSalvo;
                        }
                        ?>
                        <select id="titulo_profissional" name="titulo_profissional">
                            <option value=""<?= $tituloSelecionado === "" ? " selected" : "" ?>>Sem título</option>
                            <?php if ($temTituloAnterior): ?>
                                <option value="<?= escaparPerfilInterativo($tituloSalvo) ?>"<?= $tituloSelecionado === $tituloSalvo ? " selected" : "" ?>>
                                    Manter título atual (<?= escaparPerfilInterativo($tituloSalvo) ?>)
                                </option>
                            <?php endif; ?>
                            <?php foreach ($opcoesTitulo as $tituloOpcao): ?>
                                <option value="<?= escaparPerfilInterativo($tituloOpcao) ?>"<?= $tituloSelecionado === $tituloOpcao ? " selected" : "" ?>>
                                    <?= escaparPerfilInterativo($tituloOpcao) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="profile-edit-field profile-edit-field--full">
                        <label for="descricao_curta">Descrição</label>
                        <input type="text" id="descricao_curta" name="descricao_curta" maxlength="160"
                            value="<?= escaparPerfilInterativo($perfilDados["descricao_curta"]) ?>">
                    </div>
                    <div class="profile-edit-field profile-edit-field--location">
                        <label for="perfil-uf">Estado</label>
                        <select id="perfil-uf" name="uf" data-profile-state data-location-list="/ProjetoConectaTI/ConectaTI/public/js/municipios-ibge.json">
                            <option value="">Selecionar estado</option>
                            <?php foreach ($municipios as $sigla => $estado): ?>
                                <option value="<?= $sigla ?>"<?= $ufPerfil === $sigla ? " selected" : "" ?>>
                                    <?= escaparPerfilInterativo($estado["nome"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="profile-edit-field profile-edit-field--location">
                        <label for="perfil-cidade">Cidade</label>
                        <select id="perfil-cidade" name="cidade" data-profile-city>
                            <option value="">Selecionar cidade</option>
                            <?php foreach ($municipios[$ufPerfil]["cidades"] ?? [] as $cidade): ?>
                                <option value="<?= escaparPerfilInterativo($cidade) ?>"<?= $cidadePerfil === $cidade ? " selected" : "" ?>>
                                    <?= escaparPerfilInterativo($cidade) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="profile-location-status" data-location-status aria-live="polite"></small>
                    </div>
                    <div class="profile-edit-field profile-edit-field--full">
                        <label for="sobre">Sobre mim</label>
                        <textarea
                            id="sobre"
                            name="sobre"
                            rows="5"
                            maxlength="10000"
                        ><?= escaparPerfilInterativo($perfilDados["sobre"]) ?></textarea>
                    </div>
                    <div class="profile-edit-field profile-edit-field--full">
                        <label for="formacao">Formação</label>
                        <textarea
                            id="formacao"
                            name="formacao"
                            rows="3"
                            maxlength="5000"
                        ><?= escaparPerfilInterativo($perfilDados["formacao"]) ?></textarea>
                    </div>
                    <div class="profile-edit-field profile-edit-field--full">
                        <label for="experiencia">Experiência profissional</label>
                        <textarea
                            id="experiencia"
                            name="experiencia"
                            rows="4"
                            maxlength="10000"
                        ><?= escaparPerfilInterativo($perfilDados["experiencia"]) ?></textarea>
                    </div>

                </div>
            </section>
            <section class="profile-editor-group" aria-labelledby="perfil-interesses-titulo">
                <h3 id="perfil-interesses-titulo">Habilidades e interesses</h3>
                <div class="profile-edit-grid">
                    <div class="profile-edit-field profile-edit-field--full">
                        <label for="interesses-pessoais">Interesses pessoais</label>
                        <textarea id="interesses-pessoais" name="interesses_pessoais" rows="3" maxlength="2430" aria-describedby="interesses-pessoais-ajuda"><?= escaparPerfilInterativo($perfilDados["interesses_pessoais"]) ?></textarea>
                        <small id="interesses-pessoais-ajuda">Escreva um interesse por linha.</small>
                    </div>

                    <fieldset class="profile-edit-field profile-edit-field--full profile-area-picker">
                        <legend>Áreas de interesse</legend>
                        <div class="profile-area-list">
                            <?php foreach ($areasPerfil as $area): ?>
                                <label class="profile-area-option">
                                    <input
                                        type="checkbox"
                                        name="areas[]"
                                        value="<?= (int) $area["id_area"] ?>"
                                        <?= (int) $area["selecionada"] === 1 ? "checked" : "" ?>
                                    >
                                    <span><?= escaparPerfilInterativo($area["nome"]) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <fieldset class="profile-edit-field profile-edit-field--full">
                        <legend>Habilidades e tecnologias</legend>
                        <input type="hidden" name="habilidades_texto" data-skills-input
                            value="<?= escaparPerfilInterativo($habilidadesTexto) ?>">
                        <div class="profile-skill-editor">
                            <label for="nova-habilidade">Adicionar habilidade</label>
                            <div class="profile-skill-editor__controls">
                                <input
                                    type="text"
                                    id="nova-habilidade"
                                    maxlength="80"
                                    data-new-skill
                                >
                                <button
                                    class="profile-button profile-button--secondary"
                                    type="button"
                                    data-add-skill
                                >
                                    Adicionar
                                </button>
                            </div>
                            <ul class="profile-skill-chips" data-skill-chips aria-live="polite"></ul>
                        </div>
                    </fieldset>

                </div>
            </section>
            <section class="profile-editor-group" aria-labelledby="perfil-links-titulo">
                <h3 id="perfil-links-titulo">Links</h3>
                <div class="profile-edit-grid">
                    <div class="profile-edit-field">
                        <label for="linkedin_url">LinkedIn</label>
                        <input
                            type="url"
                            id="linkedin_url"
                            name="linkedin_url"
                            value="<?= escaparPerfilInterativo($perfilDados["linkedin_url"]) ?>"
                            maxlength="255"
                            placeholder="https://"
                        >
                    </div>
                    <div class="profile-edit-field">
                        <label for="github_url">GitHub</label>
                        <input
                            type="url"
                            id="github_url"
                            name="github_url"
                            value="<?= escaparPerfilInterativo($perfilDados["github_url"]) ?>"
                            maxlength="255"
                            placeholder="https://"
                        >
                    </div>
                    <div class="profile-edit-field profile-edit-field--full">
                        <label for="portfolio_url">Portfólio ou site pessoal</label>
                        <input
                            type="url"
                            id="portfolio_url"
                            name="portfolio_url"
                            value="<?= escaparPerfilInterativo($perfilDados["portfolio_url"]) ?>"
                            maxlength="255"
                            placeholder="https://"
                        >
                    </div>
                </div>
            </section>

            <p class="profile-editor__account"><a href="dados-seguranca.php">Alterar e-mail em Dados e segurança</a></p>

            <div class="profile-dialog__actions">
                <p
                    class="profile-visually-hidden"
                    role="status"
                    aria-live="polite"
                    data-profile-saving
                    hidden
                >
                    Salvando seu perfil.
                </p>
                <button
                    class="profile-button profile-button--secondary"
                    type="button"
                    data-close-profile-editor
                >
                    Cancelar
                </button>
                <button
                    class="profile-button profile-button--primary"
                    type="submit"
                    data-profile-submit
                >
                    Salvar alterações
                </button>
            </div>
        </form>
    </dialog>
