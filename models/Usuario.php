<?php

class Usuario
{
    private $id_usuario;
    private $nome;
    private $email;
    private $senha;
    private $tipo;
    private $status;

    public function __construct($nome, $email, $senha, $tipo = "USUARIA")
    {
        $this->nome = $nome;
        $this->email = $email;
        $this->senha = $senha;
        $this->tipo = $tipo;
        $this->status = "ATIVO";
    }

    public function getNome()
    {
        return $this->nome;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function getSenha()
    {
        return $this->senha;
    }

    public function getTipo()
    {
        return $this->tipo;
    }

    public function getStatus()
    {
        return $this->status;
    }
}