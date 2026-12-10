
<?php

require_once __DIR__ . "/../config/conexao.php";
require_once __DIR__ . "/../models/Resposta.php";

class RespostaDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    // Cadastrar resposta.
    public function cadastrar(Resposta $resposta)
    {
        $sql = "INSERT INTO resposta
                    (id_duvida, id_usuario, resposta, status)
                VALUES (?, ?, ?, 'ATIVA')";

        $stmt = $this->conexao->prepare($sql);

        $id_duvida = $resposta->getIdDuvida();
        $id_usuario = $resposta->getIdUsuario();
        $texto = $resposta->getResposta();

        $stmt->bind_param(
            "iis",
            $id_duvida,
            $id_usuario,
            $texto
        );

        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    // Listar somente respostas ativas de uma dúvida.
    // Identificar mentoras aprovadas sem alterar o tipo de conta.
    public function listarPorDuvida($id_duvida)
    {
        $sql = "SELECT
                    r.id_resposta,
                    r.id_duvida,
                    r.id_usuario,
                    r.resposta,
                    r.data_resposta,
                    u.nome,
                    u.tipo,
                    u.status AS status_usuario,
                    e.nome_fantasia,
                    COALESCE(
                        NULLIF(pu.foto_perfil, ''),
                        p.foto,
                        ''
                    ) AS foto_perfil,
                    p.id_profissional,
                    p.status AS status_profissional,
                    CASE
                        WHEN u.tipo = 'PROFISSIONAL'
                         AND u.status = 'ATIVO'
                         AND EXISTS (
                             SELECT 1
                             FROM profissional p
                             INNER JOIN mentoria m
                                 ON m.id_profissional = p.id_profissional
                             WHERE p.id_usuario = u.id_usuario
                               AND p.status = 'ATIVO'
                               AND m.status = 'APROVADA'
                         )
                        THEN 1
                        ELSE 0
                    END AS eh_mentora
                FROM resposta r

                INNER JOIN usuario u
                    ON r.id_usuario = u.id_usuario

                LEFT JOIN empresa e
                    ON r.id_usuario = e.id_usuario
                LEFT JOIN perfil_usuario pu
                    ON pu.id_usuario = u.id_usuario
                LEFT JOIN profissional p
                    ON p.id_usuario = u.id_usuario
                   AND p.status = 'ATIVO'
                   AND u.tipo = 'PROFISSIONAL'

                WHERE r.id_duvida = ?
                  AND r.status = 'ATIVA'

                ORDER BY
                    r.data_resposta ASC,
                    r.id_resposta ASC";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_duvida
        );

        $stmt->execute();

        $resultado = $stmt->get_result();
        $respostas = [];

        while ($resposta = $resultado->fetch_assoc()) {
            $respostas[] = $resposta;
        }

        $stmt->close();

        return $respostas;
    }

    // Remover a própria resposta sem exclusão definitiva.
    public function apagar($id_resposta, $id_usuario)
    {
        $sql = "UPDATE resposta
                SET status = 'REMOVIDA'
                WHERE id_resposta = ?
                  AND id_usuario = ?
                  AND status = 'ATIVA'";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "ii",
            $id_resposta,
            $id_usuario
        );

        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    // Remoção administrativa.
    public function removerComoAdministradora($id_resposta)
    {
        $sql = "UPDATE resposta
                SET status = 'REMOVIDA'
                WHERE id_resposta = ?
                  AND status = 'ATIVA'";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_resposta
        );

        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }
}
