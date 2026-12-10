<?php

require_once __DIR__ . "/../config/conexao.php";

class EventoDAO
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
                    id_evento,
                    titulo,
                    descricao,
                    organizador,
                    local_evento,
                    modalidade,
                    data_inicio,
                    data_fim,
                    link,
                    gratuito,
                    status
                FROM evento
                ORDER BY data_inicio ASC";

        $resultado = $this->conexao->query($sql);

        $eventos = [];

        if ($resultado) {

            while ($evento = $resultado->fetch_assoc()) {
                $eventos[] = $evento;
            }
        }

        return $eventos;
    }

    public function listarPorUsuario($id_usuario)
    {
        $sql = "SELECT DISTINCT
                    e.id_evento,
                    e.titulo,
                    e.descricao,
                    e.organizador,
                    e.local_evento,
                    e.modalidade,
                    e.data_inicio,
                    e.data_fim,
                    e.link,
                    e.gratuito,
                    e.status
                FROM evento e

                INNER JOIN evento_area ea
                    ON e.id_evento = ea.id_evento

                INNER JOIN usuario_area ua
                    ON ea.id_area = ua.id_area

                WHERE ua.id_usuario = ?
                AND e.status = 'ATIVO'
                AND COALESCE(e.data_fim, e.data_inicio) >= CURRENT_TIMESTAMP

                ORDER BY e.data_inicio ASC";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $eventos = [];

        while ($evento = $resultado->fetch_assoc()) {
            $eventos[] = $evento;
        }

        return $eventos;
    }

    public function alterarStatus($id_evento, $status)
    {
        $sql = "UPDATE evento
                SET status = ?
                WHERE id_evento = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "si",
            $status,
            $id_evento
        );

        return $stmt->execute();
    }
}