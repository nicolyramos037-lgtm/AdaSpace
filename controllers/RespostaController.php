
<?php

require_once __DIR__ . "/../dao/RespostaDAO.php";
require_once __DIR__ . "/../models/Resposta.php";

class RespostaController
{
    private $respostaDAO;

    public function __construct()
    {
        $this->respostaDAO = new RespostaDAO();
    }

    private function iniciarSessao()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    private function obterIdUsuarioAutenticado()
    {
        $this->iniciarSessao();

        $id = filter_var(
            $_SESSION["id_usuario"] ?? null,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        return $id === false ? 0 : $id;
    }

    private function validarId($id)
    {
        return filter_var(
            $id,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );
    }

    private function administradoraAtiva()
    {
        $this->iniciarSessao();

        $id_usuario = $this->obterIdUsuarioAutenticado();

        if (
            $id_usuario <= 0 ||
            ($_SESSION["tipo"] ?? "") !== "ADMINISTRADORA"
        ) {
            return false;
        }

        global $conexao;

        $sql = "SELECT id_usuario
                FROM usuario
                WHERE id_usuario = ?
                  AND tipo = 'ADMINISTRADORA'
                  AND status = 'ATIVO'
                LIMIT 1";

        $stmt = $conexao->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $autorizada = $resultado->num_rows === 1;

        $stmt->close();

        return $autorizada;
    }

    // Cadastrar uma resposta em nome da conta autenticada.
    public function cadastrar($id_duvida, $id_usuario, $resposta)
    {
        $usuarioAutenticado =
            $this->obterIdUsuarioAutenticado();

        $id_duvida = $this->validarId($id_duvida);
        $id_usuario = $this->validarId($id_usuario);

        if (
            $usuarioAutenticado <= 0 ||
            $id_duvida === false ||
            $id_usuario === false ||
            $usuarioAutenticado !== $id_usuario ||
            !is_string($resposta) ||
            trim($resposta) === ""
        ) {
            return false;
        }

        $novaResposta = new Resposta(
            $id_duvida,
            $usuarioAutenticado,
            $resposta
        );

        return $this->respostaDAO->cadastrar(
            $novaResposta
        );
    }

    // Listar respostas ativas de uma dúvida.
    public function listarRespostas($id_duvida)
    {
        $id_duvida = $this->validarId($id_duvida);

        if ($id_duvida === false) {
            return [];
        }

        return $this->respostaDAO->listarPorDuvida(
            $id_duvida
        );
    }

    // Permitir somente à autora remover a própria resposta.
    public function apagar($id_resposta, $id_usuario)
    {
        $usuarioAutenticado =
            $this->obterIdUsuarioAutenticado();

        $id_resposta = $this->validarId($id_resposta);
        $id_usuario = $this->validarId($id_usuario);

        if (
            $usuarioAutenticado <= 0 ||
            $id_resposta === false ||
            $id_usuario === false ||
            $usuarioAutenticado !== $id_usuario
        ) {
            return false;
        }

        return $this->respostaDAO->apagar(
            $id_resposta,
            $usuarioAutenticado
        );
    }

    // Permitir moderação somente à administradora ativa.
    public function removerComoAdministradora($id_resposta)
    {
        $id_resposta = $this->validarId($id_resposta);

        if (
            $id_resposta === false ||
            !$this->administradoraAtiva()
        ) {
            return false;
        }

        return $this->respostaDAO
            ->removerComoAdministradora(
                $id_resposta
            );
    }
}
