<?php

require_once __DIR__ . "/../config/conexao.php";
require_once __DIR__ . "/../models/Usuario.php";

class UsuarioDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    // Cadastrar usuário
    public function cadastrar(Usuario $usuario)
    {
        $sql = "INSERT INTO usuario (nome, email, senha, tipo, status)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $this->conexao->prepare($sql);

        $nome = $usuario->getNome();
        $email = $usuario->getEmail();
        $senha = password_hash($usuario->getSenha(), PASSWORD_DEFAULT);
        $tipo = $usuario->getTipo();
        $status = $usuario->getStatus();

        $stmt->bind_param(
            "sssss",
            $nome,
            $email,
            $senha,
            $tipo,
            $status
        );

        try {

            return $stmt->execute();

        } catch (mysqli_sql_exception $e) {

            if ($e->getCode() == 1062) {
                return "EMAIL_EXISTENTE";
            }

            return false;
        }
    }

    // Buscar usuário pelo e-mail
    public function buscarPorEmail($email)
    {
        $sql = "SELECT * FROM usuario
                WHERE email = ?
                AND status = 'ATIVO'";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "s",
            $email
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {
            return $resultado->fetch_assoc();
        }

        return null;
    }

    // Listar todos os usuários
    public function listarTodos()
    {
        $sql = "SELECT
                    id_usuario,
                    nome,
                    email,
                    tipo,
                    status,
                    data_cadastro
                FROM usuario
                ORDER BY id_usuario DESC";

        $resultado = $this->conexao->query($sql);

        $usuarios = [];

        if ($resultado) {

            while ($usuario = $resultado->fetch_assoc()) {
                $usuarios[] = $usuario;
            }
        }

        return $usuarios;
    }

    // Atualizar nome e e-mail
    public function atualizar($id_usuario, $nome, $email)
    {
        $sql = "UPDATE usuario
                SET nome = ?, email = ?
                WHERE id_usuario = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "ssi",
            $nome,
            $email,
            $id_usuario
        );

        try {

            return $stmt->execute();

        } catch (mysqli_sql_exception $e) {

            if ($e->getCode() == 1062) {
                return "EMAIL_EXISTENTE";
            }

            return false;
        }
    }

    // Alterar senha do usuário
    public function alterarSenha(
        $id_usuario,
        $senhaAtual,
        $novaSenha
    ) {
        $sql = "SELECT senha
                FROM usuario
                WHERE id_usuario = ?
                AND status = 'ATIVO'";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        if ($resultado->num_rows === 0) {
            return false;
        }

        $usuario = $resultado->fetch_assoc();

        // Verifica se a senha atual está correta
        if (!password_verify(
            $senhaAtual,
            $usuario["senha"]
        )) {
            return "SENHA_ATUAL_INCORRETA";
        }

        // Cria o hash da nova senha
        $novaSenhaHash = password_hash(
            $novaSenha,
            PASSWORD_DEFAULT
        );

        $sql = "UPDATE usuario
                SET senha = ?
                WHERE id_usuario = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "si",
            $novaSenhaHash,
            $id_usuario
        );

        return $stmt->execute();
    }

    // Alterar status do usuário
    public function alterarStatus(
        $id_usuario,
        $status
    ) {
        $sql = "UPDATE usuario
                SET status = ?
                WHERE id_usuario = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "si",
            $status,
            $id_usuario
        );

        return $stmt->execute();
    }
}