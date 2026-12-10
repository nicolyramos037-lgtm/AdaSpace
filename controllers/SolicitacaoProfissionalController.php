
<?php

require_once __DIR__ . "/../dao/SolicitacaoProfissionalDAO.php";
require_once __DIR__ . "/QuestionarioController.php";

class SolicitacaoProfissionalController
{
    private $solicitacaoDAO;
    private $questionarioController;

    public function __construct()
    {
        $this->solicitacaoDAO =
            new SolicitacaoProfissionalDAO();

        $this->questionarioController =
            new QuestionarioController();
    }

    private function iniciarSessao()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    private function obterUsuario()
    {
        $this->iniciarSessao();

        return (int) ($_SESSION["id_usuario"] ?? 0);
    }

    // Verificar se a conta está ativa e é USUARIA
    public function contaElegivel()
    {
        $id_usuario = $this->obterUsuario();

        if (
            $id_usuario <= 0 ||
            ($_SESSION["tipo"] ?? "") !== "USUARIA"
        ) {
            return false;
        }

        return $this->solicitacaoDAO->usuarioPodeSolicitar(
            $id_usuario
        );
    }

    // Verificar conclusão do questionário
    public function questionarioConcluido()
    {
        if (!$this->contaElegivel()) {
            return false;
        }

        return $this->questionarioController->estaConcluido(
            $this->obterUsuario()
        );
    }

    // Reunir todas as condições para solicitar
    public function usuarioPodeSolicitar()
    {
        return $this->contaElegivel()
            && $this->questionarioConcluido();
    }

    // Consultar solicitação da conta autenticada
    public function buscarMinhaSolicitacao()
    {
        $id_usuario = $this->obterUsuario();

        if ($id_usuario <= 0) {
            return null;
        }

        return $this->solicitacaoDAO->buscarPorUsuario(
            $id_usuario
        );
    }

    // Listar áreas de TI disponíveis
    public function listarAreas()
    {
        return $this->solicitacaoDAO->listarAreas();
    }

    // Listar especialidades da solicitação
    public function listarMinhasAreas()
    {
        $solicitacao = $this->buscarMinhaSolicitacao();

        if (!$solicitacao) {
            return [];
        }

        return $this->solicitacaoDAO->listarAreasDaSolicitacao(
            (int) $solicitacao["id_solicitacao"]
        );
    }

    // Validar IDs das especialidades
    private function validarIdsAreas($areas)
    {
        if (!is_array($areas) || empty($areas)) {
            return null;
        }

        $ids = [];

        foreach ($areas as $area) {
            $id = filter_var(
                $area,
                FILTER_VALIDATE_INT,
                [
                    "options" => [
                        "min_range" => 1
                    ]
                ]
            );

            if ($id === false) {
                return null;
            }

            $ids[] = (int) $id;
        }

        $ids = array_values(array_unique($ids));

        return $ids;
    }

    // Criar solicitação profissional
    public function solicitar(
        $cargo,
        $empresa,
        $biografia,
        $areas = []
    ) {
        $id_usuario = $this->obterUsuario();

        // Verificar tipo e situação da conta
        if (!$this->contaElegivel()) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Sua conta não está habilitada para solicitar o perfil profissional."
            ];
        }

        // Questionário é obrigatório
        if (!$this->questionarioConcluido()) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Para solicitar o perfil profissional, primeiro conclua seu questionário de interesses.",
                "codigo" => "QUESTIONARIO_INCOMPLETO"
            ];
        }

        $cargo = trim((string) $cargo);
        $empresa = trim((string) $empresa);
        $biografia = trim((string) $biografia);

        // Validar campos obrigatórios
        if ($cargo === "" || $biografia === "") {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Preencha o cargo e a biografia profissional."
            ];
        }

        // Validar tamanhos
        if (
            mb_strlen($cargo) > 100 ||
            mb_strlen($empresa) > 150 ||
            mb_strlen($biografia) > 3000
        ) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Um ou mais campos ultrapassaram o limite permitido."
            ];
        }

        // Validar especialidades enviadas
        $idsAreas = $this->validarIdsAreas($areas);

        if ($idsAreas === null) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Selecione pelo menos uma área de especialidade válida."
            ];
        }

        // Impedir solicitações duplicadas
        $existente = $this->buscarMinhaSolicitacao();

        if ($existente !== null) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Você já possui uma solicitação profissional.",
                "status" => $existente["status"]
            ];
        }

        // Registrar solicitação e especialidades
        $resultado = $this->solicitacaoDAO->cadastrar(
            $id_usuario,
            $cargo,
            $empresa === "" ? null : $empresa,
            $biografia,
            $idsAreas
        );

        if ($resultado === "SOLICITACAO_EXISTENTE") {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Você já possui uma solicitação profissional."
            ];
        }

        if (!$resultado) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Não foi possível registrar a solicitação. Verifique os dados informados."
            ];
        }

        return [
            "sucesso" => true,
            "mensagem" =>
                "Sua solicitação foi enviada para análise.",
            "status" => "PENDENTE"
        ];
    }

    // Atualizar especialidades de solicitação pendente
    public function atualizarMinhasAreas($areas)
    {
        $id_usuario = $this->obterUsuario();

        if (!$this->contaElegivel()) {
            return [
                "sucesso" => false,
                "mensagem" => "Operação não permitida."
            ];
        }

        // Preservar a regra de questionário obrigatório
        if (!$this->questionarioConcluido()) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Conclua seu questionário de interesses antes de atualizar suas especialidades.",
                "codigo" => "QUESTIONARIO_INCOMPLETO"
            ];
        }

        $solicitacao = $this->buscarMinhaSolicitacao();

        if (
            !$solicitacao ||
            $solicitacao["status"] !== "PENDENTE"
        ) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Não existe uma solicitação pendente para atualizar."
            ];
        }

        $idsAreas = $this->validarIdsAreas($areas);

        if ($idsAreas === null) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Selecione pelo menos uma especialidade válida."
            ];
        }

        $resultado =
            $this->solicitacaoDAO->atualizarAreasPendentes(
                $id_usuario,
                $idsAreas
            );

        if (!$resultado) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Não foi possível atualizar as especialidades."
            ];
        }

        return [
            "sucesso" => true,
            "mensagem" =>
                "Especialidades atualizadas com sucesso."
        ];
    }
}
