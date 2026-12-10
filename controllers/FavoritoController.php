<?php

require_once __DIR__ . "/../dao/FavoritoDAO.php";

class FavoritoController
{
    private $favoritoDAO;

    public function __construct()
    {
        $this->favoritoDAO = new FavoritoDAO();
    }

    /*
    |--------------------------------------------------------------------------
    | CONTEÚDOS
    |--------------------------------------------------------------------------
    */

    public function adicionarConteudo($id_usuario, $id_conteudo)
    {
        return $this->favoritoDAO->adicionarConteudo(
            $id_usuario,
            $id_conteudo
        );
    }

    public function removerConteudo($id_usuario, $id_conteudo)
    {
        return $this->favoritoDAO->removerConteudo(
            $id_usuario,
            $id_conteudo
        );
    }

    public function listarConteudos($id_usuario)
    {
        return $this->favoritoDAO->listarConteudos($id_usuario);
    }


    /*
    |--------------------------------------------------------------------------
    | CURSOS
    |--------------------------------------------------------------------------
    */

    public function adicionarCurso($id_usuario, $id_curso)
    {
        return $this->favoritoDAO->adicionarCurso(
            $id_usuario,
            $id_curso
        );
    }

    public function removerCurso($id_usuario, $id_curso)
    {
        return $this->favoritoDAO->removerCurso(
            $id_usuario,
            $id_curso
        );
    }

    public function listarCursos($id_usuario)
    {
        return $this->favoritoDAO->listarCursos($id_usuario);
    }


    /*
    |--------------------------------------------------------------------------
    | EVENTOS
    |--------------------------------------------------------------------------
    */

    public function adicionarEvento($id_usuario, $id_evento)
    {
        return $this->favoritoDAO->adicionarEvento(
            $id_usuario,
            $id_evento
        );
    }

    public function removerEvento($id_usuario, $id_evento)
    {
        return $this->favoritoDAO->removerEvento(
            $id_usuario,
            $id_evento
        );
    }

    public function listarEventos($id_usuario)
    {
        return $this->favoritoDAO->listarEventos($id_usuario);
    }


    /*
    |--------------------------------------------------------------------------
    | OPORTUNIDADES
    |--------------------------------------------------------------------------
    */

    public function adicionarOportunidade($id_usuario, $id_oportunidade)
    {
        return $this->favoritoDAO->adicionarOportunidade(
            $id_usuario,
            $id_oportunidade
        );
    }

    public function removerOportunidade($id_usuario, $id_oportunidade)
    {
        return $this->favoritoDAO->removerOportunidade(
            $id_usuario,
            $id_oportunidade
        );
    }

    public function listarOportunidades($id_usuario)
    {
        return $this->favoritoDAO->listarOportunidades($id_usuario);
    }
}