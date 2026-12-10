<?php

require_once __DIR__ . "/../config/conexao.php";
require_once __DIR__ . "/../models/Empresa.php";

class EmpresaDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    public function cadastrar(Empresa $empresa, ?string $segmento = null)
    {
        $sql = "INSERT INTO empresa
                (
                    id_usuario,
                    nome_fantasia,
                    razao_social,
                    cnpj,
                    descricao,
                    telefone,
                    whatsapp,
                    email_contato,
                    site,
                    logo,
                    status,
                    segmento
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conexao->prepare($sql);

        $id_usuario = $empresa->getIdUsuario();
        $nome_fantasia = $empresa->getNomeFantasia();
        $razao_social = $empresa->getRazaoSocial();
        $cnpj = $empresa->getCnpj();
        $descricao = $empresa->getDescricao();
        $telefone = $empresa->getTelefone();
        $whatsapp = $empresa->getWhatsapp();
        $email_contato = $empresa->getEmailContato();
        $site = $empresa->getSite();
        $logo = $empresa->getLogo();
        $status = $empresa->getStatus();

        $stmt->bind_param(
            "isssssssssss",
            $id_usuario,
            $nome_fantasia,
            $razao_social,
            $cnpj,
            $descricao,
            $telefone,
            $whatsapp,
            $email_contato,
            $site,
            $logo,
            $status,
            $segmento
        );

        return $stmt->execute();
    }

    public function buscarPorUsuario($id_usuario)
    {
        $sql = "SELECT *
                FROM empresa
                WHERE id_usuario = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {
            return $resultado->fetch_assoc();
        }

        return null;
    }

    public function possuiEmpresa($id_usuario)
    {
        $sql = "SELECT id_empresa
                FROM empresa
                WHERE id_usuario = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        return $resultado->num_rows > 0;
    }

    public function buscarPorId($id_empresa)
    {
        $sql = "SELECT *
                FROM empresa
                WHERE id_empresa = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_empresa
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {
            return $resultado->fetch_assoc();
        }

        return null;
    }

    public function listarAtivas()
    {
        $sql = "SELECT *
                FROM empresa
                WHERE status = 'ATIVA'
                ORDER BY nome_fantasia ASC";

        $resultado = $this->conexao->query($sql);

        $empresas = [];

        if ($resultado) {

            while ($empresa = $resultado->fetch_assoc()) {
                $empresas[] = $empresa;
            }
        }

        return $empresas;
    }

    public function listarTodas()
    {
        return $this->listarAtivas();
    }

    public function atualizar(
        $id_empresa,
        $id_usuario,
        $nome_fantasia,
        $razao_social,
        $cnpj,
        $descricao,
        $telefone,
        $whatsapp,
        $email_contato,
        $site
    ) {
        $sql = "UPDATE empresa
                SET
                    nome_fantasia = ?,
                    razao_social = ?,
                    cnpj = ?,
                    descricao = ?,
                    telefone = ?,
                    whatsapp = ?,
                    email_contato = ?,
                    site = ?
                WHERE id_empresa = ?
                AND id_usuario = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "ssssssssii",
            $nome_fantasia,
            $razao_social,
            $cnpj,
            $descricao,
            $telefone,
            $whatsapp,
            $email_contato,
            $site,
            $id_empresa,
            $id_usuario
        );

        return $stmt->execute();
    }

    // Alterar status da empresa
    public function alterarStatus(
        $id_empresa,
        $status
    ) {
        $sql = "UPDATE empresa
                SET status = ?
                WHERE id_empresa = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "si",
            $status,
            $id_empresa
        );

        return $stmt->execute();
    }
}