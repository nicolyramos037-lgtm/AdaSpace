
<?php

require_once __DIR__ . "/../config/conexao.php";

class MentoriaDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    // Verificar se a conta possui perfil profissional ativo.
    public function buscarProfissionalAtiva($id_usuario)
    {
        $sql = "SELECT p.id_profissional
                FROM profissional p
                INNER JOIN usuario u
                    ON u.id_usuario = p.id_usuario
                WHERE u.id_usuario = ?
                  AND u.tipo = 'PROFISSIONAL'
                  AND u.status = 'ATIVO'
                  AND p.status = 'ATIVO'
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $profissional = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return $profissional ?: null;
    }

    // Consultar a solicitação de mentoria da profissional.
    public function buscarPorUsuario($id_usuario)
    {
        $sql = "SELECT
                    m.id_mentoria,
                    m.id_profissional,
                    m.motivacao,
                    m.status,
                    m.data_solicitacao,
                    m.data_avaliacao
                FROM mentoria m
                INNER JOIN profissional p
                    ON p.id_profissional = m.id_profissional
                WHERE p.id_usuario = ?
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $solicitacao = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return $solicitacao ?: null;
    }

    // Registrar uma nova solicitação de mentoria.
    public function solicitar($id_usuario, $motivacao)
    {
        $transacaoIniciada = false;

        try {
            $this->conexao->begin_transaction();
            $transacaoIniciada = true;

            // Bloquear o perfil profissional durante o cadastro.
            // A autorização também é verificada no banco.
            $sql = "SELECT p.id_profissional
                    FROM profissional p
                    INNER JOIN usuario u
                        ON u.id_usuario = p.id_usuario
                    WHERE u.id_usuario = ?
                      AND u.tipo = 'PROFISSIONAL'
                      AND u.status = 'ATIVO'
                      AND p.status = 'ATIVO'
                    FOR UPDATE";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();

            $profissional = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            if (!$profissional) {
                $this->conexao->rollback();
                return "NAO_ELEGIVEL";
            }

            $id_profissional =
                (int) $profissional["id_profissional"];

            // Não criar outra solicitação para o mesmo perfil.
            $sql = "SELECT id_mentoria
                    FROM mentoria
                    WHERE id_profissional = ?
                    LIMIT 1";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_profissional);
            $stmt->execute();

            $existente =
                $stmt->get_result()->fetch_assoc();

            $stmt->close();

            if ($existente) {
                $this->conexao->rollback();
                return "JA_EXISTE";
            }

            // Registrar solicitação inicialmente como PENDENTE.
            $sql = "INSERT INTO mentoria
                        (
                            id_profissional,
                            motivacao,
                            status
                        )
                    VALUES (?, ?, 'PENDENTE')";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param(
                "is",
                $id_profissional,
                $motivacao
            );

            $stmt->execute();

            $inseridos = $stmt->affected_rows;
            $stmt->close();

            if ($inseridos !== 1) {
                $this->conexao->rollback();
                return "ERRO";
            }

            $this->conexao->commit();
            $transacaoIniciada = false;

            return "SUCESSO";

        } catch (Throwable $erro) {

            if ($transacaoIniciada) {
                try {
                    $this->conexao->rollback();
                } catch (Throwable $erroRollback) {
                    error_log(
                        "Erro no rollback da mentoria: "
                        . $erroRollback->getMessage()
                    );
                }
            }

            // A chave UNIQUE também impede duplicidades
            // em requisições simultâneas.
            if (
                $erro instanceof mysqli_sql_exception &&
                (int) $erro->getCode() === 1062
            ) {
                return "JA_EXISTE";
            }

            error_log(
                "Erro ao solicitar mentoria: "
                . $erro->getMessage()
            );

            return "ERRO";
        }
    }
}
