<?php

class Conteudo
{
    private $id_conteudo;
    private $id_usuario;
    private $titulo;
    private $descricao;
    private $tipo;
    private $link;
    private $imagem;
    private $status;

    public function __construct(
        $id_usuario,
        $titulo,
        $descricao,
        $tipo = "ARTIGO",
        $link = null,
        $imagem = null
    ) {
        $this->id_usuario = $id_usuario;
        $this->titulo = $titulo;
        $this->descricao = $descricao;
        $this->tipo = $tipo;
        $this->link = $link;
        $this->imagem = $imagem;
        $this->status = "PUBLICADO";
    }

    public function getIdUsuario()
    {
        return $this->id_usuario;
    }

    public function getTitulo()
    {
        return $this->titulo;
    }

    public function getDescricao()
    {
        return $this->descricao;
    }

    public function getTipo()
    {
        return $this->tipo;
    }

    public function getLink()
    {
        return $this->link;
    }

    public function getImagem()
    {
        return $this->imagem;
    }

    public function getStatus()
    {
        return $this->status;
    }
}