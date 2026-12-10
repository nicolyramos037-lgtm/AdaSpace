<?php

require_once __DIR__ . "/../config/conexao.php";

class PerfilUsuarioDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    public function buscarPorUsuario($id_usuario)
    {
        $sql = "SELECT
                    u.id_usuario,
                    u.nome,
                    u.email,
                    u.data_cadastro,
                    u.tipo,
                    COALESCE(
                        NULLIF(pu.titulo_profissional, ''),
                        p.cargo,
                        ''
                    ) AS titulo_profissional,
                    COALESCE(pu.localizacao, '') AS localizacao,
                    COALESCE(pu.descricao_curta, '') AS descricao_curta,
                    COALESCE(pu.interesses_pessoais, '') AS interesses_pessoais,
                    COALESCE(
                        NULLIF(pu.sobre, ''),
                        p.biografia,
                        ''
                    ) AS sobre,
                    COALESCE(pu.formacao, '') AS formacao,
                    COALESCE(pu.experiencia, '') AS experiencia,
                    COALESCE(
                        NULLIF(pu.linkedin_url, ''),
                        p.linkedin,
                        ''
                    ) AS linkedin_url,
                    COALESCE(pu.github_url, '') AS github_url,
                    COALESCE(pu.portfolio_url, '') AS portfolio_url,
                    COALESCE(
                        NULLIF(pu.foto_perfil, ''),
                        p.foto,
                        ''
                    ) AS foto_perfil,
                    COALESCE(pu.imagem_capa, '') AS imagem_capa,
                    CASE
                        WHEN u.tipo = 'PROFISSIONAL'
                         AND p.status = 'ATIVO'
                         AND EXISTS (
                             SELECT 1
                             FROM mentoria m
                             WHERE m.id_profissional = p.id_profissional
                               AND m.status = 'APROVADA'
                         )
                        THEN 1
                        ELSE 0
                    END AS eh_mentora
                FROM usuario u
                LEFT JOIN perfil_usuario pu
                    ON pu.id_usuario = u.id_usuario
                LEFT JOIN profissional p
                    ON p.id_usuario = u.id_usuario
                WHERE u.id_usuario = ?
                  AND u.status = 'ATIVO'
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $perfil = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $perfil ?: null;
    }

    public function buscarDadosPublicos($id_usuario)
    {
        $sql = "SELECT
                    u.id_usuario,
                    u.nome,
                    u.tipo,
                    COALESCE(
                        NULLIF(pu.titulo_profissional, ''),
                        p.cargo,
                        ''
                    ) AS titulo_profissional,
                    COALESCE(pu.localizacao, '') AS localizacao,
                    COALESCE(pu.descricao_curta, '') AS descricao_curta,
                    COALESCE(pu.interesses_pessoais, '') AS interesses_pessoais,
                    COALESCE(
                        NULLIF(pu.sobre, ''),
                        p.biografia,
                        ''
                    ) AS sobre,
                    COALESCE(pu.formacao, '') AS formacao,
                    COALESCE(pu.experiencia, '') AS experiencia,
                    COALESCE(
                        NULLIF(pu.linkedin_url, ''),
                        p.linkedin,
                        ''
                    ) AS linkedin_url,
                    COALESCE(pu.github_url, '') AS github_url,
                    COALESCE(pu.portfolio_url, '') AS portfolio_url,
                    COALESCE(
                        NULLIF(pu.foto_perfil, ''),
                        p.foto,
                        ''
                    ) AS foto_perfil,
                    COALESCE(pu.imagem_capa, '') AS imagem_capa
                FROM usuario u
                LEFT JOIN profissional p
                    ON p.id_usuario = u.id_usuario
                   AND p.status = 'ATIVO'
                   AND u.tipo = 'PROFISSIONAL'
                LEFT JOIN perfil_usuario pu
                    ON pu.id_usuario = u.id_usuario
                WHERE u.id_usuario = ?
                  AND u.status = 'ATIVO'
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $perfil = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $perfil ?: null;
    }

    public function listarAreas($id_usuario)
    {
        $sql = "SELECT
                    a.id_area,
                    a.nome,
                    CASE
                        WHEN ua.id_usuario IS NULL THEN 0
                        ELSE 1
                    END AS selecionada
                FROM area_ti a
                LEFT JOIN usuario_area ua
                    ON ua.id_area = a.id_area
                   AND ua.id_usuario = ?
                WHERE a.status = 'ATIVA'
                ORDER BY a.nome";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $areas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $areas;
    }

    public function listarHabilidades($id_usuario)
    {
        $sql = "SELECT habilidade
                FROM usuario_habilidade
                WHERE id_usuario = ?
                ORDER BY ordem, habilidade";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $habilidades = [];

        while ($linha = $resultado->fetch_assoc()) {
            $habilidades[] = $linha["habilidade"];
        }

        $stmt->close();

        return $habilidades;
    }

    public function salvar(
        $id_usuario,
        array $perfil,
        array $ids_areas,
        array $habilidades
    ) {
        $this->conexao->begin_transaction();

        try {
            $sql = "SELECT tipo
                    FROM usuario
                    WHERE id_usuario = ?
                      AND status = 'ATIVO'
                    FOR UPDATE";
            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();
            $contaAtiva = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (
                !$contaAtiva ||
                $contaAtiva["tipo"] !== $perfil["tipo"]
            ) {
                throw new RuntimeException(
                    "A conta não está mais habilitada para editar o perfil."
                );
            }

            $sql = "UPDATE usuario
                    SET nome = ?
                    WHERE id_usuario = ?
                      AND status = 'ATIVO'";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param(
                "si",
                $perfil["nome"],
                $id_usuario
            );
            if (!$stmt->execute()) {
                $stmt->close();
                throw new RuntimeException(
                    "Não foi possível atualizar o nome da conta."
                );
            }

            $stmt->close();

            $sql = "INSERT INTO perfil_usuario (
                        id_usuario,
                        titulo_profissional,
                        localizacao,
                        sobre,
                        formacao,
                        experiencia,
                        linkedin_url,
                        github_url,
                        portfolio_url,
                        foto_perfil,
                        imagem_capa,
                        interesses_pessoais,
                        descricao_curta
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        titulo_profissional = VALUES(titulo_profissional),
                        localizacao = VALUES(localizacao),
                        sobre = VALUES(sobre),
                        formacao = VALUES(formacao),
                        experiencia = VALUES(experiencia),
                        linkedin_url = VALUES(linkedin_url),
                        github_url = VALUES(github_url),
                        portfolio_url = VALUES(portfolio_url),
                        foto_perfil = VALUES(foto_perfil),
                        imagem_capa = VALUES(imagem_capa),
                        interesses_pessoais = VALUES(interesses_pessoais),
                        descricao_curta = VALUES(descricao_curta)";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param(
                "issssssssssss",
                $id_usuario,
                $perfil["titulo_profissional"],
                $perfil["localizacao"],
                $perfil["sobre"],
                $perfil["formacao"],
                $perfil["experiencia"],
                $perfil["linkedin_url"],
                $perfil["github_url"],
                $perfil["portfolio_url"],
                $perfil["foto_perfil"],
                $perfil["imagem_capa"],
                $perfil["interesses_pessoais"],
                $perfil["descricao_curta"]
            );
            $stmt->execute();
            $stmt->close();

            if ($perfil["tipo"] === "PROFISSIONAL") {
                $sql = "UPDATE profissional
                        SET cargo = ?,
                            biografia = ?,
                            linkedin = ?,
                            foto = ?
                        WHERE id_usuario = ?
                          AND status = 'ATIVO'";

                $stmt = $this->conexao->prepare($sql);
                $stmt->bind_param(
                    "ssssi",
                    $perfil["titulo_profissional"],
                    $perfil["sobre"],
                    $perfil["linkedin_url"],
                    $perfil["foto_perfil"],
                    $id_usuario
                );
                $stmt->execute();
                $stmt->close();
            }

            $sql = "DELETE usuario_area
                    FROM usuario_area
                    INNER JOIN area_ti
                        ON area_ti.id_area = usuario_area.id_area
                    WHERE usuario_area.id_usuario = ?
                      AND area_ti.status = 'ATIVA'";
            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();
            $stmt->close();

            if ($ids_areas !== []) {
                $sql = "INSERT INTO usuario_area
                            (id_usuario, id_area)
                        VALUES (?, ?)";
                $stmt = $this->conexao->prepare($sql);

                foreach ($ids_areas as $id_area) {
                    $stmt->bind_param(
                        "ii",
                        $id_usuario,
                        $id_area
                    );
                    $stmt->execute();
                }

                $stmt->close();
            }

            $sql = "DELETE FROM usuario_habilidade
                    WHERE id_usuario = ?";
            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();
            $stmt->close();

            if ($habilidades !== []) {
                $sql = "INSERT INTO usuario_habilidade
                            (id_usuario, habilidade, ordem)
                        VALUES (?, ?, ?)";
                $stmt = $this->conexao->prepare($sql);

                foreach ($habilidades as $ordem => $habilidade) {
                    $stmt->bind_param(
                        "isi",
                        $id_usuario,
                        $habilidade,
                        $ordem
                    );
                    $stmt->execute();
                }

                $stmt->close();
            }

            $this->conexao->commit();
            return true;
        } catch (Throwable $erro) {
            $this->conexao->rollback();
            throw $erro;
        }
    }
}
