<?php

class Oportunidade
{
    private $id_oportunidade;
    private $id_empresa;
    private $titulo;
    private $descricao;
    private $empresa;
    private $tipo;
    private $modalidade;
    private $local_oportunidade;
    private $link;
    private $data_publicacao;
    private $data_limite;
    private $status;

    public function __construct(
        $id_oportunidade = null,
        $id_empresa = null,
        $titulo = "",
        $descricao = "",
        $empresa = "",
        $tipo = "",
        $modalidade = "",
        $local_oportunidade = null,
        $link = null,
        $data_publicacao = null,
        $data_limite = null,
        $status = "ATIVA"
    ) {
        $this->id_oportunidade = $id_oportunidade;
        $this->id_empresa = $id_empresa;
        $this->titulo = $titulo;
        $this->descricao = $descricao;
        $this->empresa = $empresa;
        $this->tipo = $tipo;
        $this->modalidade = $modalidade;
        $this->local_oportunidade = $local_oportunidade;
        $this->link = $link;
        $this->data_publicacao = $data_publicacao;
        $this->data_limite = $data_limite;
        $this->status = $status;
    }

    public function getIdOportunidade()
    {
        return $this->id_oportunidade;
    }

    public function getIdEmpresa()
    {
        return $this->id_empresa;
    }

    public function getTitulo()
    {
        return $this->titulo;
    }

    public function getDescricao()
    {
        return $this->descricao;
    }

    public function getEmpresa()
    {
        return $this->empresa;
    }

    public function getTipo()
    {
        return $this->tipo;
    }

    public function getModalidade()
    {
        return $this->modalidade;
    }

    public function getLocalOportunidade()
    {
        return $this->local_oportunidade;
    }

    public function getLink()
    {
        return $this->link;
    }

    public function getDataPublicacao()
    {
        return $this->data_publicacao;
    }

    public function getDataLimite()
    {
        return $this->data_limite;
    }

    public function getStatus()
    {
        return $this->status;
    }
}