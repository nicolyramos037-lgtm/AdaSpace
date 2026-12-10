<?php

class Notificacao
{
    private $id_usuario;
    private $titulo;
    private $mensagem;
    private $tipo;
    private $id_duvida;

    public function __construct(
        $id_usuario,
        $titulo,
        $mensagem,
        $tipo = "SISTEMA",
        $id_duvida = null
    ) {
        $this->id_usuario = $id_usuario;
        $this->titulo = $titulo;
        $this->mensagem = $mensagem;
        $this->tipo = $tipo;
        $this->id_duvida = $id_duvida;
    }

    public function getIdUsuario()
    {
        return $this->id_usuario;
    }

    public function getTitulo()
    {
        return $this->titulo;
    }

    public function getMensagem()
    {
        return $this->mensagem;
    }

    public function getTipo()
    {
        return $this->tipo;
    }

    public function getIdDuvida()
    {
        return $this->id_duvida;
    }
}