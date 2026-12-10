<?php

require_once __DIR__ . "/../dao/EmpresaDAO.php";

class EmpresaController
{
    private $empresaDAO;

    public function __construct()
    {
        $this->empresaDAO = new EmpresaDAO();
    }

    private function sessaoEmpresaValida($id_usuario)
    {
        return session_status() === PHP_SESSION_ACTIVE
            && isset($_SESSION["id_usuario"], $_SESSION["tipo"])
            && $_SESSION["tipo"] === "EMPRESA"
            && (int) $_SESSION["id_usuario"] > 0
            && (int) $_SESSION["id_usuario"] === (int) $id_usuario;
    }

    private function dadosValidos(
        $nome_fantasia,
        $razao_social,
        $cnpj,
        $descricao,
        $telefone,
        $whatsapp,
        $email_contato,
        $site
    ) {
        $campos = [
            $nome_fantasia,
            $razao_social,
            $cnpj,
            $descricao,
            $telefone,
            $whatsapp,
            $email_contato,
            $site
        ];

        foreach ($campos as $campo) {
            if (!is_string($campo)) {
                return false;
            }
        }

        $nome_fantasia = trim($nome_fantasia);
        $razao_social = trim($razao_social);
        $cnpj = trim($cnpj);
        $descricao = trim($descricao);
        $email_contato = trim($email_contato);
        $site = trim($site);

        if (
            $nome_fantasia === ""
            || $razao_social === ""
            || $cnpj === ""
            || !filter_var($email_contato, FILTER_VALIDATE_EMAIL)
        ) {
            return false;
        }

        if (
            $site !== ""
            && !filter_var($site, FILTER_VALIDATE_URL)
        ) {
            return false;
        }

        return true;
    }

    // Cadastrar empresa
    public function cadastrar(
        $id_usuario,
        $nome_fantasia,
        $razao_social,
        $cnpj,
        $descricao,
        $telefone,
        $whatsapp,
        $email_contato,
        $site,
        $logo = null,
        $segmento = null
    ) {
        if (
            !$this->sessaoEmpresaValida($id_usuario)
            || !$this->dadosValidos(
                $nome_fantasia,
                $razao_social,
                $cnpj,
                $descricao,
                $telefone,
                $whatsapp,
                $email_contato,
                $site
            )
            || $this->empresaDAO->possuiEmpresa($id_usuario)
        ) {
            return false;
        }

        $empresa = new Empresa(
            $id_usuario,
            trim($nome_fantasia),
            trim($razao_social),
            trim($cnpj),
            trim($descricao),
            trim($telefone),
            trim($whatsapp),
            trim($email_contato),
            trim($site),
            $logo
        );

        return $this->empresaDAO->cadastrar($empresa, $segmento);
    }

    // Buscar empresa pelo usuário
    public function buscarPorUsuario($id_usuario)
    {
        if (!$this->sessaoEmpresaValida($id_usuario)) {
            return null;
        }

        return $this->empresaDAO->buscarPorUsuario($id_usuario);
    }

    // Buscar empresa pelo ID
    public function buscarPorId($id_empresa)
    {
        if (
            session_status() !== PHP_SESSION_ACTIVE
            || !isset($_SESSION["id_usuario"], $_SESSION["tipo"])
            || (int) $id_empresa <= 0
            || !in_array(
                $_SESSION["tipo"],
                ["EMPRESA", "ADMINISTRADORA"],
                true
            )
        ) {
            return null;
        }

        $empresa = $this->empresaDAO->buscarPorId($id_empresa);

        if ($_SESSION["tipo"] === "ADMINISTRADORA") {
            return $empresa;
        }

        if (
            $empresa === null
            || (int) $empresa["id_usuario"] !== (int) $_SESSION["id_usuario"]
        ) {
            return null;
        }

        return $empresa;
    }

    // Listar todas as empresas
    public function listarTodas()
    {
        return $this->empresaDAO->listarTodas();
    }

    // Atualizar dados da empresa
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
        if (
            !$this->sessaoEmpresaValida($id_usuario)
            || (int) $id_empresa <= 0
            || !$this->dadosValidos(
                $nome_fantasia,
                $razao_social,
                $cnpj,
                $descricao,
                $telefone,
                $whatsapp,
                $email_contato,
                $site
            )
        ) {
            return false;
        }

        $empresa = $this->empresaDAO->buscarPorUsuario($id_usuario);

        if (
            $empresa === null
            || (int) $empresa["id_empresa"] !== (int) $id_empresa
        ) {
            return false;
        }

        return $this->empresaDAO->atualizar(
            $id_empresa,
            $id_usuario,
            trim($nome_fantasia),
            trim($razao_social),
            trim($cnpj),
            trim($descricao),
            trim($telefone),
            trim($whatsapp),
            trim($email_contato),
            trim($site)
        );
    }
}