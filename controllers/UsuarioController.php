<?php

require_once __DIR__ . "/../dao/UsuarioDAO.php";

class UsuarioController
{
    private $usuarioDAO;

    public function __construct()
    {
        $this->usuarioDAO = new UsuarioDAO();
    }

    public function cadastrar($nome, $email, $senha, $tipo = "USUARIA")
    {
        $tiposPermitidos = [
            "USUARIA",
            "EMPRESA"
        ];

        if (!in_array($tipo, $tiposPermitidos)) {
            $tipo = "USUARIA";
        }

        $usuario = new Usuario(
            $nome,
            $email,
            $senha,
            $tipo
        );

        return $this->usuarioDAO->cadastrar($usuario);
    }

    public function login($email, $senha)
    {
        $usuario = $this->usuarioDAO->buscarPorEmail($email);

        if ($usuario === null) {
            return false;
        }

        if (password_verify($senha, $usuario["senha"])) {
            return $usuario;
        }

        return false;
    }

    public function buscarPorEmail($email)
    {
        return $this->usuarioDAO->buscarPorEmail($email);
    }

    public function listarUsuarios()
    {
        return $this->usuarioDAO->listarTodos();
    }

    public function atualizar($id_usuario, $nome, $email)
    {
        return $this->usuarioDAO->atualizar(
            $id_usuario,
            $nome,
            $email
        );
    }

    public function alterarSenha(
        $id_usuario,
        $senhaAtual,
        $novaSenha
    ) {
        return $this->usuarioDAO->alterarSenha(
            $id_usuario,
            $senhaAtual,
            $novaSenha
        );
    }
}