<?php

require_once __DIR__ . "/../config/conexao.php";
require_once __DIR__ . "/../models/Oportunidade.php";

class OportunidadeDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }


    // ==============================
    // LISTAR TODAS
    // ==============================

    public function listarTodas()
    {
        $sql = "SELECT
                    id_oportunidade,
                    id_empresa,
                    titulo,
                    descricao,
                    empresa,
                    tipo,
                    modalidade,
                    local_oportunidade,
                    link,
                    data_publicacao,
                    data_limite,
                    status
                FROM oportunidade
                ORDER BY data_publicacao DESC";

        $resultado = $this->conexao->query($sql);

        $oportunidades = [];

        if ($resultado) {

            while ($oportunidade = $resultado->fetch_assoc()) {

                $oportunidades[] = $oportunidade;
            }
        }

        return $oportunidades;
    }


    // ==============================
    // LISTAR POR USUÁRIO
    // ==============================

    public function listarPorUsuario($id_usuario)
    {
        $sql = "SELECT DISTINCT
                    o.id_oportunidade,
                    o.id_empresa,
                    conta_empresa.id_usuario AS id_usuario_empresa,
                    o.titulo,
                    o.descricao,
                    o.empresa,
                    o.tipo,
                    o.modalidade,
                    o.local_oportunidade,
                    o.link,
                    o.data_publicacao,
                    o.data_limite,
                    o.status

                FROM oportunidade o
                LEFT JOIN empresa e ON e.id_empresa = o.id_empresa
                LEFT JOIN usuario conta_empresa ON conta_empresa.id_usuario = e.id_usuario
                    AND conta_empresa.status = 'ATIVO'

                INNER JOIN oportunidade_area oa
                    ON o.id_oportunidade = oa.id_oportunidade

                INNER JOIN usuario_area ua
                    ON oa.id_area = ua.id_area

                WHERE ua.id_usuario = ?
                AND o.status = 'ATIVA'

                ORDER BY o.data_publicacao DESC";

        $stmt = $this->conexao->prepare($sql);

        if (!$stmt) {

            die(
                "Erro ao preparar consulta de oportunidades: "
                . $this->conexao->error
            );
        }

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $oportunidades = [];

        while ($oportunidade = $resultado->fetch_assoc()) {

            $oportunidades[] = $oportunidade;
        }

        $stmt->close();

        return $oportunidades;
    }


    // ==============================
    // ALTERAR STATUS
    // ==============================

    public function alterarStatus(
        $id_oportunidade,
        $status
    ) {

        $sql = "UPDATE oportunidade
                SET status = ?
                WHERE id_oportunidade = ?";

        $stmt = $this->conexao->prepare($sql);

        if (!$stmt) {

            die(
                "Erro ao preparar alteração de status: "
                . $this->conexao->error
            );
        }

        $stmt->bind_param(
            "si",
            $status,
            $id_oportunidade
        );

        $resultado = $stmt->execute();

        $stmt->close();

        return $resultado;
    }


    // ==============================
    // CADASTRAR
    // ==============================

    public function cadastrar(
        Oportunidade $oportunidade,
        $id_area
    ) {

        $this->conexao->begin_transaction();

        try {

            $sql = "INSERT INTO oportunidade (
                        id_empresa,
                        titulo,
                        descricao,
                        empresa,
                        tipo,
                        modalidade,
                        local_oportunidade,
                        link,
                        data_limite,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->conexao->prepare($sql);

            if (!$stmt) {

                throw new Exception(
                    "Erro no prepare da oportunidade: "
                    . $this->conexao->error
                );
            }

            $id_empresa = $oportunidade->getIdEmpresa();
            $titulo = $oportunidade->getTitulo();
            $descricao = $oportunidade->getDescricao();
            $empresa = $oportunidade->getEmpresa();
            $tipo = $oportunidade->getTipo();
            $modalidade = $oportunidade->getModalidade();
            $local = $oportunidade->getLocalOportunidade();
            $link = $oportunidade->getLink();
            $data_limite = $oportunidade->getDataLimite();

            $status = "ATIVA";

            $stmt->bind_param(
                "isssssssss",
                $id_empresa,
                $titulo,
                $descricao,
                $empresa,
                $tipo,
                $modalidade,
                $local,
                $link,
                $data_limite,
                $status
            );

            if (!$stmt->execute()) {

                throw new Exception(
                    "Erro ao cadastrar oportunidade: "
                    . $stmt->error
                );
            }

            $id_oportunidade = $this->conexao->insert_id;

            $stmt->close();


            // ==============================
            // RELACIONAR COM ÁREA DE TI
            // ==============================

            $sqlArea = "INSERT INTO oportunidade_area (
                            id_oportunidade,
                            id_area
                        )
                        VALUES (?, ?)";

            $stmtArea = $this->conexao->prepare($sqlArea);

            if (!$stmtArea) {

                throw new Exception(
                    "Erro no prepare da área: "
                    . $this->conexao->error
                );
            }

            $stmtArea->bind_param(
                "ii",
                $id_oportunidade,
                $id_area
            );

            if (!$stmtArea->execute()) {

                throw new Exception(
                    "Erro ao relacionar oportunidade com a área: "
                    . $stmtArea->error
                );
            }

            $stmtArea->close();

            $this->conexao->commit();

            return true;

        } catch (Exception $e) {

            $this->conexao->rollback();

            die(
                "ERRO AO CADASTRAR OPORTUNIDADE: "
                . $e->getMessage()
            );
        }
    }
}
