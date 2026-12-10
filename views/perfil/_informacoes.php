<?php
if (!isset($editavel, $perfilDados, $escapar)) {
    http_response_code(404);
    return;
}
?>
            <aside class="profile-journal__aside" aria-label="Informações do perfil">
                <div class="profile-community__facts">
                    <section>
                        <h2>Sobre mim</h2>
                        <p><?= trim($perfilDados["sobre"]) !== ""
                            ? nl2br($escapar($perfilDados["sobre"]))
                            : ($editavel ? "Adicione uma apresentação em Editar perfil." : "Apresentação não informada.") ?></p>
                        <?php foreach (["formacao" => "Formação", "experiencia" => "Experiência"] as $campo => $rotulo): ?>
                            <?php if (trim($perfilDados[$campo]) !== "" && ($campo !== "formacao" || !$formacaoBreve)): ?>
                                <details>
                                    <summary><?= $rotulo ?></summary>
                                    <p><?= nl2br($escapar($perfilDados[$campo])) ?></p>
                                </details>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </section>
                    <?php if ($habilidadesPerfil !== []): ?>
                        <section>
                            <h2>Habilidades</h2>
                            <ul class="profile-tag-list">
                                <?php foreach ($habilidadesPerfil as $habilidade): ?>
                                    <li><?= $escapar($habilidade) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endif; ?>
                    <section>
                        <h2>Meus interesses</h2>
                        <?php if ($interessesPessoais !== [] || $areasSelecionadas !== []): ?>
                            <ul class="profile-tag-list">
                                <?php foreach ($interessesPessoais as $interesse): ?>
                                    <li><?= $escapar($interesse) ?></li>
                                <?php endforeach; ?>
                                <?php foreach ($areasSelecionadas as $area): ?>
                                    <li><?= $escapar($area["nome"]) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p><?= $editavel ? "Escolha seus interesses em Editar perfil." : "Nenhum interesse informado." ?></p>
                        <?php endif; ?>
                    </section>
                    <?php if ($linksPerfil !== []): ?>
                        <section>
                            <h2>Links</h2>
                            <ul class="profile-community__links">
                                <?php foreach ($linksPerfil as $rotulo => $url): ?>
                                    <li><a href="<?= $escapar($url) ?>"<?= $editavel ? "" : ' target="_blank" rel="noopener noreferrer"' ?>><?= $rotulo ?> <span aria-hidden="true">→</span></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endif; ?>
                </div>
                <?php if ($editavel): ?>
                    <a class="profile-community__public" href="publico.php?id=<?= (int) $perfilDados["id_usuario"] ?>">
                        <img src="/ProjetoConectaTI/ConectaTI/public/img/editorial/perfil-mariposa-transparente.png" alt="" width="42" height="28">
                        Ver perfil público <span aria-hidden="true">→</span>
                    </a>
                <?php endif; ?>
            </aside>
