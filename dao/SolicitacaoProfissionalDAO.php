
<?php

require_once __DIR__ . "/../config/conexao.php";

class SolicitacaoProfissionalDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    public function usuarioPodeSolicitar($id_usuario)
    {
        $sql = "SELECT id_usuario
                FROM usuario
                WHERE id_usuario = ?
                  AND tipo = 'USUARIA'
                  AND status = 'ATIVO'
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $permitido = $stmt->get_result()->num_rows === 1;
        $stmt->close();

        return $permitido;
    }

    public function buscarPorUsuario($id_usuario)
    {
        $sql = "SELECT
                    id_solicitacao,
                    id_usuario,
                    cargo,
                    empresa,
                    biografia,
                    status,
                    data_solicitacao,
                    data_avaliacao
                FROM solicitacao_profissional
                WHERE id_usuario = ?
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $solicitacao = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $solicitacao ?: null;
    }

    // Áreas disponíveis para seleção
    public function listarAreas()
    {
        $sql = "SELECT id_area, nome
                FROM area_ti
                WHERE status = 'ATIVA'
                ORDER BY nome ASC";

        $resultado = $this->conexao->query($sql);

        return $resultado->fetch_all(MYSQLI_ASSOC);
    }

    // Especialidades de uma solicitação
    public function listarAreasDaSolicitacao($id_solicitacao)
    {
        $sql = "SELECT id_area
                FROM solicitacao_profissional_area
                WHERE id_solicitacao = ?";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param("i", $id_solicitacao);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $areas = [];

        while ($registro = $resultado->fetch_assoc()) {
            $areas[] = (int) $registro["id_area"];
        }

        $stmt->close();

        return $areas;
    }

    // Confirmar se todas as áreas existem e estão ativas
    private function validarAreas($areas)
    {
        if (empty($areas)) {
            return false;
        }

        $marcadores = implode(
            ",",
            array_fill(0, count($areas), "?")
        );

        $sql = "SELECT COUNT(*) AS total
                FROM area_ti
                WHERE status = 'ATIVA'
                  AND id_area IN ($marcadores)";

        $stmt = $this->conexao->prepare($sql);

        $tipos = str_repeat("i", count($areas));
        $stmt->bind_param($tipos, ...$areas);
        $stmt->execute();

        $registro = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return (int) $registro["total"] === count($areas);
    }

    // Inserir vínculos de especialidades
    private function inserirAreas($id_solicitacao, $areas)
    {
        $sql = "INSERT INTO solicitacao_profissional_area
                    (id_solicitacao, id_area)
                VALUES (?, ?)";

        $stmt = $this->conexao->prepare($sql);

        foreach ($areas as $id_area) {
            $stmt->bind_param(
                "ii",
                $id_solicitacao,
                $id_area
            );

            $stmt->execute();
        }

        $stmt->close();
    }

    // Cadastrar solicitação e especialidades
    public function cadastrar(
        $id_usuario,
        $cargo,
        $empresa,
        $biografia,
        $areas
    ) {
        try {
            $this->conexao->begin_transaction();

            // Bloquear a conta durante a operação
            $sql = "SELECT id_usuario
                    FROM usuario
                    WHERE id_usuario = ?
                      AND tipo = 'USUARIA'
                      AND status = 'ATIVO'
                    FOR UPDATE";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();

            $conta = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$conta || !$this->validarAreas($areas)) {
                $this->conexao->rollback();
                return false;
            }

            $sql = "INSERT INTO solicitacao_profissional
                        (id_usuario, cargo, empresa, biografia, status)
                    VALUES (?, ?, ?, ?, 'PENDENTE')";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param(
                "isss",
                $id_usuario,
                $cargo,
                $empresa,
                $biografia
            );

            $stmt->execute();
            $stmt->close();

            $id_solicitacao = $this->conexao->insert_id;

            $this->inserirAreas($id_solicitacao, $areas);

            $this->conexao->commit();

            return true;

        } catch (Throwable $erro) {
            $this->conexao->rollback();

            if (
                $erro instanceof mysqli_sql_exception &&
                (int) $erro->getCode() === 1062
            ) {
                return "SOLICITACAO_EXISTENTE";
            }

            error_log(
                "Erro ao cadastrar solicitação profissional: "
                . $erro->getMessage()
            );

            return false;
        }
    }

    // Atualizar áreas de solicitação ainda pendente
    public function atualizarAreasPendentes($id_usuario, $areas)
    {
        try {
            $this->conexao->begin_transaction();

            $sql = "SELECT
                        sp.id_solicitacao
                    FROM solicitacao_profissional sp
                    INNER JOIN usuario u
                        ON u.id_usuario = sp.id_usuario
                    WHERE sp.id_usuario = ?
                      AND sp.status = 'PENDENTE'
                      AND u.tipo = 'USUARIA'
                      AND u.status = 'ATIVO'
                    FOR UPDATE";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();

            $solicitacao = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$solicitacao || !$this->validarAreas($areas)) {
                $this->conexao->rollback();
                return false;
            }

            $id_solicitacao =
                (int) $solicitacao["id_solicitacao"];

            $sql = "DELETE FROM solicitacao_profissional_area
                    WHERE id_solicitacao = ?";

            $stmt = $this->conexao->prepare($sql);
            $stmt->bind_param("i", $id_solicitacao);
            $stmt->execute();
            $stmt->close();

            $this->inserirAreas($id_solicitacao, $areas);

            $this->conexao->commit();

            return true;

        } catch (Throwable $erro) {
            $this->conexao->rollback();

            error_log(
                "Erro ao atualizar especialidades: "
                . $erro->getMessage()
            );

            return false;
        }
    }
}
