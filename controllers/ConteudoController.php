<?php

require_once __DIR__ . "/../dao/ConteudoDAO.php";

class ConteudoController
{
    private $conteudoDAO;

    public function __construct()
    {
        $this->conteudoDAO = new ConteudoDAO();
    }

    public function cadastrar(
        $id_usuario,
        $titulo,
        $descricao,
        $tipo,
        $link = null,
        $imagem = null
    ) {
        $conteudo = new Conteudo(
            $id_usuario,
            $titulo,
            $descricao,
            $tipo,
            $link,
            $imagem
        );

        return $this->conteudoDAO->cadastrar($conteudo);
    }

    public function listarConteudos()
    {
        return $this->conteudoDAO->listarTodos();
    }

    public function listarConteudosPorUsuario($id_usuario)
    {
        return $this->conteudoDAO->listarPorUsuario($id_usuario);
    }
}