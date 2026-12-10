<?php

require_once __DIR__ . "/../config/conexao.php";

class CursoDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    public function listarTodos()
    {
        $sql = "SELECT
                    id_curso, titulo, descricao, instituicao,
                    modalidade, nivel, link, data_inicio, data_fim,
                    gratuito, status
                FROM curso
                ORDER BY id_curso DESC";

        $resultado = $this->conexao->query($sql);
        $cursos = [];

        if ($resultado) {
            while ($curso = $resultado->fetch_assoc()) {
                $cursos[] = $curso;
            }
        }

        return $cursos;
    }

    public function listarPorUsuario($id_usuario)
    {
        $sql = "SELECT DISTINCT
                    c.id_curso, c.titulo, c.descricao, c.instituicao,
                    c.modalidade, c.nivel, c.link, c.data_inicio,
                    c.data_fim, c.gratuito, c.status,
                    (
                        SELECT GROUP_CONCAT(DISTINCT a.nome ORDER BY a.nome SEPARATOR '||')
                        FROM curso_area temas
                        INNER JOIN area_ti a ON a.id_area = temas.id_area
                        WHERE temas.id_curso = c.id_curso
                    ) AS areas
                FROM curso c
                INNER JOIN curso_area ca ON c.id_curso = ca.id_curso
                INNER JOIN usuario_area ua ON ca.id_area = ua.id_area
                WHERE ua.id_usuario = ?
                AND c.status = 'ATIVO'
                ORDER BY c.id_curso DESC";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $cursos = [];

        while ($curso = $resultado->fetch_assoc()) {
            $cursos[] = $curso;
        }

        $stmt->close();

        return $cursos;
    }

    public function buscarPorIdEUsuario($id_curso, $id_usuario)
    {
        $sql = "SELECT DISTINCT
                    c.id_curso, c.titulo, c.descricao, c.instituicao,
                    c.modalidade, c.nivel, c.link, c.data_inicio,
                    c.data_fim, c.gratuito, c.status
                FROM curso c
                INNER JOIN curso_area ca ON c.id_curso = ca.id_curso
                INNER JOIN usuario_area ua ON ca.id_area = ua.id_area
                WHERE c.id_curso = ?
                AND ua.id_usuario = ?
                AND c.status = 'ATIVO'
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("ii", $id_curso, $id_usuario);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $curso = $resultado->fetch_assoc();

        $stmt->close();

        return $curso ?: null;
    }

    public function alterarStatus($id_curso, $status)
    {
        $sql = "UPDATE curso
                SET status = ?
                WHERE id_curso = ?";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("si", $status, $id_curso);

        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }
}