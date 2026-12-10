<?php

class Empresa
{
    private $id_empresa;
    private $id_usuario;
    private $nome_fantasia;
    private $razao_social;
    private $cnpj;
    private $descricao;
    private $telefone;
    private $whatsapp;
    private $email_contato;
    private $site;
    private $logo;
    private $status;

    public function __construct(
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
        $id_empresa = null,
        $status = "ATIVA"
    ) {
        $this->id_empresa = $id_empresa;
        $this->id_usuario = $id_usuario;
        $this->nome_fantasia = $nome_fantasia;
        $this->razao_social = $razao_social;
        $this->cnpj = $cnpj;
        $this->descricao = $descricao;
        $this->telefone = $telefone;
        $this->whatsapp = $whatsapp;
        $this->email_contato = $email_contato;
        $this->site = $site;
        $this->logo = $logo;
        $this->status = $status;
    }

    public function getIdEmpresa()
    {
        return $this->id_empresa;
    }

    public function getIdUsuario()
    {
        return $this->id_usuario;
    }

    public function getNomeFantasia()
    {
        return $this->nome_fantasia;
    }

    public function getRazaoSocial()
    {
        return $this->razao_social;
    }

    public function getCnpj()
    {
        return $this->cnpj;
    }

    public function getDescricao()
    {
        return $this->descricao;
    }

    public function getTelefone()
    {
        return $this->telefone;
    }

    public function getWhatsapp()
    {
        return $this->whatsapp;
    }

    public function getEmailContato()
    {
        return $this->email_contato;
    }

    public function getSite()
    {
        return $this->site;
    }

    public function getLogo()
    {
        return $this->logo;
    }

    public function getStatus()
    {
        return $this->status;
    }
}