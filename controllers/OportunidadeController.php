<?php

require_once __DIR__ . "/../dao/OportunidadeDAO.php";
require_once __DIR__ . "/../models/Oportunidade.php";

class OportunidadeController
{
    private $oportunidadeDAO;

    public function __construct()
    {
        $this->oportunidadeDAO = new OportunidadeDAO();
    }

    public function listarOportunidades()
    {
        return $this->oportunidadeDAO->listarTodas();
    }

    public function listarOportunidadesPorUsuario($id_usuario)
    {
        return $this->oportunidadeDAO->listarPorUsuario($id_usuario);
    }

    public function cadastrar($dados)
    {
        $oportunidade = new Oportunidade(
            null,
            $dados["id_empresa"],
            $dados["titulo"],
            $dados["descricao"],
            $dados["empresa"],
            $dados["tipo"],
            $dados["modalidade"],
            $dados["local_oportunidade"] ?? null,
            $dados["link"] ?? null,
            null,
            $dados["data_limite"] ?? null,
            "ATIVA"
        );

        return $this->oportunidadeDAO->cadastrar(
            $oportunidade,
            $dados["id_area"]
        );
    }
}