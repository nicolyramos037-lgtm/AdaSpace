
<?php

require_once __DIR__ . "/../config/conexao.php";

class AprovacaoMentoriaDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    public function administradoraAtiva($id_usuario)
    {
        $sql = "SELECT id_usuario
                FROM usuario
                WHERE id_usuario = ?
                  AND tipo = 'ADMINISTRADORA'
                  AND status = 'ATIVO'
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $permitido = $stmt->get_result()->num_rows === 1;
        $stmt->close();

        return $permitido;
    }

    // Solicitações aguardando decisão.
    public function listarPendentes()
    {
        $sql = "SELECT
                    m.id_mentoria,
                    m.id_profissional,
                    m.motivacao,
                    m.status,
                    m.data_solicitacao,
                    m.data_avaliacao,
                    p.cargo,
                    p.empresa,
                    p.biografia,
                    u.id_usuario,
                    u.nome,
                    u.email
                FROM mentoria m
                INNER JOIN profissional p
                    ON p.id_profissional = m.id_profissional
                INNER JOIN usuario u
                    ON u.id_usuario = p.id_usuario
                WHERE m.status = 'PENDENTE'
                ORDER BY
                    m.data_solicitacao ASC,
                    m.id_mentoria ASC";

        $resultado = $this->conexao->query($sql);

        $solicitacoes = $resultado->fetch_all(MYSQLI_ASSOC);
        $resultado->free();

        return $solicitacoes;
    }

    // Mentorias atualmente aprovadas.
    public function listarAprovadas()
    {
        $sql = "SELECT
                    m.id_mentoria,
                    m.id_profissional,
                    m.motivacao,
                    m.status,
                    m.data_solicitacao,
                    m.data_avaliacao,
                    p.cargo,
                    p.empresa,
                    p.biografia,
                    u.id_usuario,
                    u.nome,
                    u.email
                FROM mentoria m
                INNER JOIN profissional p
                    ON p.id_profissional = m.id_profissional
                INNER JOIN usuario u
                    ON u.id_usuario = p.id_usuario
                WHERE m.status = 'APROVADA'
                ORDER BY
                    m.data_avaliacao DESC,
                    m.id_mentoria DESC";

        $resultado = $this->conexao->query($sql);

        $mentoras = $resultado->fetch_all(MYSQLI_ASSOC);
        $resultado->free();

        return $mentoras;
    }

    // Especialidades associadas ao perfil profissional.
    public function listarAreas($id_profissional)
    {
        $sql = "SELECT
                    a.id_area,
                    a.nome
                FROM profissional_area pa
                INNER JOIN area_ti a
                    ON a.id_area = pa.id_area
                WHERE pa.id_profissional = ?
                ORDER BY a.nome";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_profissional);
        $stmt->execute();

        $areas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $areas;
    }

    // Aprovar uma solicitação pendente.
    public function aprovar($id_mentoria, $id_administradora)
    {
        $transacaoIniciada = false;

        try {
            $this->conexao->begin_transaction();
            $transacaoIniciada = true;

            $sql = "SELECT id_usuario
                    FROM usuario
                    WHERE id_usuario = ?
                      AND tipo = 'ADMINISTRADORA'
                      AND status = 'ATIVO'
                    FOR UPDATE";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_administradora);
            $stmt->execute();

            $administradora = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$administradora) {
                $this->conexao->rollback();
                $transacaoIniciada = false;
                return false;
            }

            $sql = "SELECT
                        m.id_mentoria,
                        m.status AS status_mentoria,
                        p.status AS status_profissional,
                        u.tipo,
                        u.status AS status_usuario
                    FROM mentoria m
                    INNER JOIN profissional p
                        ON p.id_profissional = m.id_profissional
                    INNER JOIN usuario u
                        ON u.id_usuario = p.id_usuario
                    WHERE m.id_mentoria = ?
                    FOR UPDATE";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_mentoria);
            $stmt->execute();

            $solicitacao = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (
                !$solicitacao ||
                $solicitacao["status_mentoria"] !== "PENDENTE" ||
                $solicitacao["status_profissional"] !== "ATIVO" ||
                $solicitacao["tipo"] !== "PROFISSIONAL" ||
                $solicitacao["status_usuario"] !== "ATIVO"
            ) {
                $this->conexao->rollback();
                $transacaoIniciada = false;
                return false;
            }

            $sql = "UPDATE mentoria
                    SET status = 'APROVADA',
                        data_avaliacao = NOW(),
                        id_administradora = ?
                    WHERE id_mentoria = ?
                      AND status = 'PENDENTE'";

            $stmt = $this->conexao->prepare($sql);

            $stmt->bind_param(
                "ii",
                $id_administradora,
                $id_mentoria
            );

            $stmt->execute();
            $alterados = $stmt->affected_rows;
            $stmt->close();

            if ($alterados !== 1) {
                $this->conexao->rollback();
                $transacaoIniciada = false;
                return false;
            }

            $this->conexao->commit();
            $transacaoIniciada = false;

            return true;

        } catch (Throwable $erro) {
            if ($transacaoIniciada) {
                try {
                    $this->conexao->rollback();
                } catch (Throwable $erroRollback) {
                    error_log(
                        "Rollback da aprovação de Mentoria: " .
                        $erroRollback->getMessage()
                    );
                }
            }

            error_log(
                "Erro ao aprovar Mentoria: " .
                $erro->getMessage()
            );

            return false;
        }
    }

    // Recusar uma solicitação ainda pendente.
    public function recusar($id_mentoria, $id_administradora)
    {
        try {
            $sql = "UPDATE mentoria
                    SET status = 'RECUSADA',
                        data_avaliacao = NOW(),
                        id_administradora = ?
                    WHERE id_mentoria = ?
                      AND status = 'PENDENTE'
                      AND EXISTS (
                          SELECT 1
                          FROM usuario u
                          WHERE u.id_usuario = ?
                            AND u.tipo = 'ADMINISTRADORA'
                            AND u.status = 'ATIVO'
                      )";

            $stmt = $this->conexao->prepare($sql);

            $stmt->bind_param(
                "iii",
                $id_administradora,
                $id_mentoria,
                $id_administradora
            );

            $stmt->execute();
            $alterados = $stmt->affected_rows;
            $stmt->close();

            return $alterados === 1;

        } catch (Throwable $erro) {
            error_log(
                "Erro ao recusar Mentoria: " .
                $erro->getMessage()
            );

            return false;
        }
    }

    // Revogar somente uma Mentoria atualmente APROVADA.
    public function revogar($id_mentoria, $id_administradora)
    {
        $transacaoIniciada = false;

        try {
            $this->conexao->begin_transaction();
            $transacaoIniciada = true;

            // Verificar a administradora no banco.
            $sql = "SELECT id_usuario
                    FROM usuario
                    WHERE id_usuario = ?
                      AND tipo = 'ADMINISTRADORA'
                      AND status = 'ATIVO'
                    FOR UPDATE";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_administradora);
            $stmt->execute();

            $administradora = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$administradora) {
                $this->conexao->rollback();
                $transacaoIniciada = false;
                return false;
            }

            // Bloquear o registro de Mentoria.
            // A revogação não depende de a profissional
            // continuar ativa: a autorização pode ser
            // retirada mesmo de um perfil desativado.
            $sql = "SELECT id_mentoria, status
                    FROM mentoria
                    WHERE id_mentoria = ?
                    FOR UPDATE";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_mentoria);
            $stmt->execute();

            $mentoria = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (
                !$mentoria ||
                $mentoria["status"] !== "APROVADA"
            ) {
                $this->conexao->rollback();
                $transacaoIniciada = false;
                return false;
            }

            // Não excluir o registro nem o perfil.
            $sql = "UPDATE mentoria
                    SET status = 'REVOGADA',
                        data_avaliacao = NOW(),
                        id_administradora = ?
                    WHERE id_mentoria = ?
                      AND status = 'APROVADA'";

            $stmt = $this->conexao->prepare($sql);

            $stmt->bind_param(
                "ii",
                $id_administradora,
                $id_mentoria
            );

            $stmt->execute();
            $alterados = $stmt->affected_rows;
            $stmt->close();

            if ($alterados !== 1) {
                $this->conexao->rollback();
                $transacaoIniciada = false;
                return false;
            }

            $this->conexao->commit();
            $transacaoIniciada = false;

            return true;

        } catch (Throwable $erro) {
            if ($transacaoIniciada) {
                try {
                    $this->conexao->rollback();
                } catch (Throwable $erroRollback) {
                    error_log(
                        "Rollback da revogação de Mentoria: " .
                        $erroRollback->getMessage()
                    );
                }
            }

            error_log(
                "Erro ao revogar Mentoria: " .
                $erro->getMessage()
            );

            return false;
        }
    }
}
