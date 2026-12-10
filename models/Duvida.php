<?php

class Duvida
{
    private $id_usuario;
    private $id_area;
    private $id_profissional;
    private $id_empresa;
    private $titulo;
    private $pergunta;
    private $status;

    public function __construct(
        $id_usuario,
        $id_area,
        $titulo,
        $pergunta,
        $id_profissional = 0,
        $id_empresa = 0
    ) {
        $this->id_usuario = $id_usuario;
        $this->id_area = $id_area;
        $this->id_profissional = $id_profissional;
        $this->id_empresa = $id_empresa;
        $this->titulo = $titulo;
        $this->pergunta = $pergunta;
        $this->status = "ABERTA";
    }

    public function getIdUsuario()
    {
        return $this->id_usuario;
    }

    public function getIdArea()
    {
        return $this->id_area;
    }

    public function getIdProfissional()
    {
        return $this->id_profissional;
    }

    public function getIdEmpresa()
    {
        return $this->id_empresa;
    }

    public function getTitulo()
    {
        return $this->titulo;
    }

    public function getPergunta()
    {
        return $this->pergunta;
    }

    public function getStatus()
    {
        return $this->status;
    }
}