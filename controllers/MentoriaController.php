
<?php

require_once __DIR__ . "/../dao/MentoriaDAO.php";

class MentoriaController
{
    private $dao;

    public function __construct()
    {
        $this->dao = new MentoriaDAO();
    }

    private function iniciarSessao()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    private function obterIdUsuario()
    {
        $this->iniciarSessao();

        return (int) ($_SESSION["id_usuario"] ?? 0);
    }

    // Confirmar sessão profissional e perfil ativo no banco.
    public function verificarPermissao()
    {
        $id_usuario = $this->obterIdUsuario();

        if (
            $id_usuario <= 0 ||
            ($_SESSION["tipo"] ?? "") !== "PROFISSIONAL"
        ) {
            return false;
        }

        return $this->dao->buscarProfissionalAtiva(
            $id_usuario
        ) !== null;
    }

    // Consultar o status da própria solicitação.
    public function buscarMinhaSolicitacao()
    {
        if (!$this->verificarPermissao()) {
            return null;
        }

        return $this->dao->buscarPorUsuario(
            $this->obterIdUsuario()
        );
    }

    // Enviar solicitação de mentoria.
    public function solicitar($motivacao)
    {
        if (!$this->verificarPermissao()) {
            return [
                "sucesso" => false,
                "codigo" => "SEM_PERMISSAO",
                "mensagem" =>
                    "Somente profissionais com perfil ativo podem solicitar a função de Mentora."
            ];
        }

        if (!is_string($motivacao)) {
            return [
                "sucesso" => false,
                "codigo" => "DADOS_INVALIDOS",
                "mensagem" =>
                    "Informe uma motivação válida."
            ];
        }

        $motivacao = trim($motivacao);

        if ($motivacao === "") {
            return [
                "sucesso" => false,
                "codigo" => "MOTIVACAO_OBRIGATORIA",
                "mensagem" =>
                    "Escreva por que deseja participar como Mentora."
            ];
        }

        // Limite de validação do formulário,
        // sem modificar a coluna TEXT existente.
        if (mb_strlen($motivacao, "UTF-8") > 5000) {
            return [
                "sucesso" => false,
                "codigo" => "MOTIVACAO_LONGA",
                "mensagem" =>
                    "A motivação deve ter no máximo 5.000 caracteres."
            ];
        }

        // A tabela permite uma solicitação por profissional.
        $existente = $this->buscarMinhaSolicitacao();

        if ($existente !== null) {
            return [
                "sucesso" => false,
                "codigo" => "JA_EXISTE",
                "mensagem" =>
                    "Você já possui uma solicitação de Mentoria.",
                "status" => $existente["status"]
            ];
        }

        $resultado = $this->dao->solicitar(
            $this->obterIdUsuario(),
            $motivacao
        );

        if ($resultado === "SUCESSO") {
            return [
                "sucesso" => true,
                "codigo" => "SOLICITACAO_ENVIADA",
                "mensagem" =>
                    "Sua solicitação para se tornar Mentora foi enviada para análise.",
                "status" => "PENDENTE"
            ];
        }

        if ($resultado === "JA_EXISTE") {
            return [
                "sucesso" => false,
                "codigo" => "JA_EXISTE",
                "mensagem" =>
                    "Você já possui uma solicitação de Mentoria."
            ];
        }

        if ($resultado === "NAO_ELEGIVEL") {
            return [
                "sucesso" => false,
                "codigo" => "SEM_PERMISSAO",
                "mensagem" =>
                    "Seu perfil profissional não está habilitado para esta solicitação."
            ];
        }

        return [
            "sucesso" => false,
            "codigo" => "ERRO",
            "mensagem" =>
                "Não foi possível enviar a solicitação no momento."
        ];
    }
}
