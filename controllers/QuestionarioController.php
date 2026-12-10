<?php

require_once __DIR__ . "/../config/conexao.php";

class QuestionarioController
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    public function estaConcluido(int $id_usuario): bool
    {
        $sql = "SELECT 1
                FROM preferencia_usuario p
                WHERE p.id_usuario = ?
                  AND p.nivel_ti IN ('INICIANTE', 'BASICO', 'ESTUDANTE', 'PROFISSIONAL')
                  AND p.objetivo IN ('APRENDER', 'CONSEGUIR_EMPREGO', 'MELHORAR_CARREIRA', 'CONHECER_TI', 'NETWORKING')
                  AND EXISTS (
                      SELECT 1
                      FROM usuario_area ua
                      INNER JOIN area_ti a ON a.id_area = ua.id_area
                      WHERE ua.id_usuario = p.id_usuario
                  )
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $concluido = $resultado->num_rows > 0;
        $stmt->close();

        return $concluido;
    }
}
