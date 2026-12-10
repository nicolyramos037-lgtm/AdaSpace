<?php

class Resposta
{
    private $id_duvida;
    private $id_usuario;
    private $resposta;

    public function __construct(
        $id_duvida,
        $id_usuario,
        $resposta
    ) {
        $this->id_duvida = $id_duvida;
        $this->id_usuario = $id_usuario;
        $this->resposta = $resposta;
    }

    public function getIdDuvida()
    {
        return $this->id_duvida;
    }

    public function getIdUsuario()
    {
        return $this->id_usuario;
    }

    public function getResposta()
    {
        return $this->resposta;
    }
}