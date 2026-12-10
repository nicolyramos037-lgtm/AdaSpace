
<?php

require_once __DIR__ . "/../config/conexao.php";

class ProfissionalDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    // Todas as profissionais ativas.
    public function listarTodos()
    {
        $sql = "SELECT
                    p.id_profissional,
                    p.id_usuario,
                    u.nome,
                    p.cargo,
                    p.empresa,
                    p.biografia,
                    p.telefone,
                    p.whatsapp,
                    p.linkedin,
                    p.foto,
                    p.status,
                    CASE
                        WHEN m.status = 'APROVADA'
                        THEN 1 ELSE 0
                    END AS eh_mentora
                FROM profissional p
                INNER JOIN usuario u
                    ON u.id_usuario = p.id_usuario
                LEFT JOIN mentoria m
                    ON m.id_profissional = p.id_profissional
                WHERE p.status = 'ATIVO'
                  AND u.status = 'ATIVO'
                  AND u.tipo = 'PROFISSIONAL'
                ORDER BY u.nome ASC";

        $resultado = $this->conexao->query($sql);
        $profissionais = $resultado->fetch_all(MYSQLI_ASSOC);
        $resultado->free();

        return $profissionais;
    }

    // Recomendações pelas áreas de interesse da usuária.
    public function listarPorUsuario($id_usuario)
    {
        $sql = "SELECT DISTINCT
                    p.id_profissional,
                    p.id_usuario,
                    u.nome,
                    p.cargo,
                    p.empresa,
                    p.biografia,
                    p.telefone,
                    p.whatsapp,
                    p.linkedin,
                    p.foto,
                    pu.foto_perfil,
                    (
                        SELECT GROUP_CONCAT(DISTINCT area.nome ORDER BY area.nome SEPARATOR '||')
                        FROM profissional_area vinculo
                        INNER JOIN area_ti area ON area.id_area = vinculo.id_area
                        WHERE vinculo.id_profissional = p.id_profissional
                    ) AS areas,
                    p.status,
                    CASE
                        WHEN m.status = 'APROVADA'
                        THEN 1 ELSE 0
                    END AS eh_mentora
                FROM profissional p
                INNER JOIN usuario u
                    ON u.id_usuario = p.id_usuario
                LEFT JOIN perfil_usuario pu
                    ON pu.id_usuario = p.id_usuario
                INNER JOIN profissional_area pa
                    ON pa.id_profissional = p.id_profissional
                INNER JOIN usuario_area ua
                    ON ua.id_area = pa.id_area
                LEFT JOIN mentoria m
                    ON m.id_profissional = p.id_profissional
                WHERE ua.id_usuario = ?
                  AND p.status = 'ATIVO'
                  AND u.status = 'ATIVO'
                  AND u.tipo = 'PROFISSIONAL'
                ORDER BY u.nome ASC";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $profissionais = $stmt->get_result()
            ->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $profissionais;
    }

    // Todas as Mentoras aprovadas com perfis ativos.
    public function listarMentorasAprovadas()
    {
        $sql = "SELECT DISTINCT
                    p.id_profissional,
                    p.id_usuario,
                    u.nome,
                    p.cargo,
                    p.empresa,
                    p.biografia,
                    p.telefone,
                    p.whatsapp,
                    p.linkedin,
                    p.foto,
                    pu.foto_perfil,
                    (
                        SELECT GROUP_CONCAT(DISTINCT area.nome ORDER BY area.nome SEPARATOR '||')
                        FROM profissional_area vinculo
                        INNER JOIN area_ti area ON area.id_area = vinculo.id_area
                        WHERE vinculo.id_profissional = p.id_profissional
                    ) AS areas,
                    p.status,
                    1 AS eh_mentora
                FROM mentoria m
                INNER JOIN profissional p
                    ON p.id_profissional = m.id_profissional
                INNER JOIN usuario u
                    ON u.id_usuario = p.id_usuario
                LEFT JOIN perfil_usuario pu
                    ON pu.id_usuario = p.id_usuario
                WHERE m.status = 'APROVADA'
                  AND p.status = 'ATIVO'
                  AND u.status = 'ATIVO'
                  AND u.tipo = 'PROFISSIONAL'
                ORDER BY u.nome ASC";

        $resultado = $this->conexao->query($sql);
        $mentoras = $resultado->fetch_all(MYSQLI_ASSOC);
        $resultado->free();

        return $mentoras;
    }

    // Perfil público de uma profissional.
    public function buscarPorId($id_profissional)
    {
        $sql = "SELECT
                    p.id_profissional,
                    p.id_usuario,
                    u.nome,
                    p.cargo,
                    p.empresa,
                    p.biografia,
                    p.telefone,
                    p.whatsapp,
                    p.linkedin,
                    p.foto,
                    p.status,
                    CASE
                        WHEN m.status = 'APROVADA'
                        THEN 1 ELSE 0
                    END AS eh_mentora
                FROM profissional p
                INNER JOIN usuario u
                    ON u.id_usuario = p.id_usuario
                LEFT JOIN mentoria m
                    ON m.id_profissional = p.id_profissional
                WHERE p.id_profissional = ?
                  AND p.status = 'ATIVO'
                  AND u.status = 'ATIVO'
                  AND u.tipo = 'PROFISSIONAL'
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_profissional);
        $stmt->execute();

        $profissional = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return $profissional ?: null;
    }
}
