
<?php

require_once __DIR__ . "/../config/conexao.php";

class AprovacaoProfissionalDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    // Verificar administradora ativa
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

    // Listar solicitações pendentes
    public function listarPendentes()
    {
        $sql = "SELECT
                    sp.id_solicitacao,
                    sp.id_usuario,
                    u.nome,
                    u.email,
                    sp.cargo,
                    sp.empresa,
                    sp.biografia,
                    sp.status,
                    sp.data_solicitacao
                FROM solicitacao_profissional sp
                INNER JOIN usuario u
                    ON u.id_usuario = sp.id_usuario
                WHERE sp.status = 'PENDENTE'
                ORDER BY
                    sp.data_solicitacao ASC,
                    sp.id_solicitacao ASC";

        return $this->conexao
            ->query($sql)
            ->fetch_all(MYSQLI_ASSOC);
    }

    // Listar especialidades da solicitação
    public function listarAreas($id_solicitacao)
    {
        $sql = "SELECT a.id_area, a.nome
                FROM solicitacao_profissional_area spa
                INNER JOIN area_ti a
                    ON a.id_area = spa.id_area
                WHERE spa.id_solicitacao = ?
                ORDER BY a.nome";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_solicitacao);
        $stmt->execute();

        $areas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $areas;
    }

    // Aprovar conversão para PROFISSIONAL
    public function aprovar($id_solicitacao, $id_administradora)
    {
        try {
            $this->conexao->begin_transaction();

            // Bloquear solicitação e conta durante a análise
            $sql = "SELECT
                        sp.id_usuario,
                        sp.cargo,
                        sp.empresa,
                        sp.biografia,
                        u.tipo,
                        u.status AS status_usuario
                    FROM solicitacao_profissional sp
                    INNER JOIN usuario u
                        ON u.id_usuario = sp.id_usuario
                    WHERE sp.id_solicitacao = ?
                      AND sp.status = 'PENDENTE'
                    FOR UPDATE";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_solicitacao);
            $stmt->execute();

            $solicitacao = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (
                !$solicitacao ||
                $solicitacao["tipo"] !== "USUARIA" ||
                $solicitacao["status_usuario"] !== "ATIVO"
            ) {
                $this->conexao->rollback();
                return false;
            }

            $id_usuario = (int) $solicitacao["id_usuario"];

            // Exigir questionário de interesses concluído
            // Mesma regra existente no QuestionarioController
            $sql = "SELECT 1
                    FROM preferencia_usuario p
                    WHERE p.id_usuario = ?
                      AND p.nivel_ti IN (
                          'INICIANTE',
                          'BASICO',
                          'ESTUDANTE',
                          'PROFISSIONAL'
                      )
                      AND p.objetivo IN (
                          'APRENDER',
                          'CONSEGUIR_EMPREGO',
                          'MELHORAR_CARREIRA',
                          'CONHECER_TI',
                          'NETWORKING'
                      )
                      AND EXISTS (
                          SELECT 1
                          FROM usuario_area ua
                          INNER JOIN area_ti a
                              ON a.id_area = ua.id_area
                          WHERE ua.id_usuario = p.id_usuario
                      )
                    LIMIT 1";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();

            $questionarioConcluido =
                $stmt->get_result()->num_rows > 0;

            $stmt->close();

            if (!$questionarioConcluido) {
                $this->conexao->rollback();
                return false;
            }

            // Validar especialidades profissionais
            $sql = "SELECT
                        COUNT(*) AS total,
                        COALESCE(
                            SUM(
                                CASE
                                    WHEN a.status = 'ATIVA'
                                    THEN 1
                                    ELSE 0
                                END
                            ), 0
                        ) AS ativas
                    FROM solicitacao_profissional_area spa
                    INNER JOIN area_ti a
                        ON a.id_area = spa.id_area
                    WHERE spa.id_solicitacao = ?";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_solicitacao);
            $stmt->execute();

            $contagem = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (
                (int) $contagem["total"] < 1 ||
                (int) $contagem["ativas"] !==
                    (int) $contagem["total"]
            ) {
                $this->conexao->rollback();
                return false;
            }

            // Criar o perfil profissional
            $sql = "INSERT INTO profissional
                        (
                            id_usuario,
                            cargo,
                            empresa,
                            biografia,
                            status
                        )
                    VALUES (?, ?, ?, ?, 'ATIVO')";

            $stmt = $this->conexao->prepare($sql);

            $cargo = $solicitacao["cargo"];
            $empresa = $solicitacao["empresa"];
            $biografia = $solicitacao["biografia"];

            $stmt->bind_param(
                "isss",
                $id_usuario,
                $cargo,
                $empresa,
                $biografia
            );

            $stmt->execute();
            $stmt->close();

            $id_profissional = (int) $this->conexao->insert_id;

            if ($id_profissional <= 0) {
                $this->conexao->rollback();
                return false;
            }

            // Copiar especialidades para profissional_area
            $sql = "INSERT INTO profissional_area
                        (id_profissional, id_area)
                    SELECT ?, spa.id_area
                    FROM solicitacao_profissional_area spa
                    WHERE spa.id_solicitacao = ?";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param(
                "ii",
                $id_profissional,
                $id_solicitacao
            );

            $stmt->execute();
            $totalInserido = $stmt->affected_rows;
            $stmt->close();

            if (
                $totalInserido !==
                (int) $contagem["total"]
            ) {
                $this->conexao->rollback();
                return false;
            }

            // Atualizar tipo de conta
            $sql = "UPDATE usuario
                    SET tipo = 'PROFISSIONAL'
                    WHERE id_usuario = ?
                      AND tipo = 'USUARIA'
                      AND status = 'ATIVO'";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();

            $alterados = $stmt->affected_rows;
            $stmt->close();

            if ($alterados !== 1) {
                $this->conexao->rollback();
                return false;
            }

            // Registrar aprovação e administradora responsável
            $sql = "UPDATE solicitacao_profissional
                    SET status = 'APROVADA',
                        data_avaliacao = NOW(),
                        id_administradora = ?
                    WHERE id_solicitacao = ?
                      AND status = 'PENDENTE'";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param(
                "ii",
                $id_administradora,
                $id_solicitacao
            );

            $stmt->execute();

            $alterados = $stmt->affected_rows;
            $stmt->close();

            if ($alterados !== 1) {
                $this->conexao->rollback();
                return false;
            }

            // Todas as etapas concluídas
            $this->conexao->commit();

            return true;

        } catch (Throwable $erro) {

            $this->conexao->rollback();

            error_log(
                "Erro ao aprovar profissional: "
                . $erro->getMessage()
            );

            return false;
        }
    }

    // Recusar solicitação profissional
    public function recusar($id_solicitacao, $id_administradora)
    {
        $sql = "UPDATE solicitacao_profissional
                SET status = 'RECUSADA',
                    data_avaliacao = NOW(),
                    id_administradora = ?
                WHERE id_solicitacao = ?
                  AND status = 'PENDENTE'";

        try {
            $stmt = $this->conexao->prepare($sql);

            $stmt->bind_param(
                "ii",
                $id_administradora,
                $id_solicitacao
            );

            $stmt->execute();

            $alterados = $stmt->affected_rows;
            $stmt->close();

            return $alterados === 1;

        } catch (Throwable $erro) {

            error_log(
                "Erro ao recusar profissional: "
                . $erro->getMessage()
            );

            return false;
        }
    }
}
