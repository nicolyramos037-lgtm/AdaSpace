<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config/conexao.php';

$organizador = 'AdaSpace · Demonstração';
$programacao = require __DIR__ . '/../config/eventos-demonstracao.php';
$conexao->set_charset('utf8mb4');

$localizar = $conexao->prepare('SELECT id_evento FROM evento WHERE titulo = ? AND organizador = ? LIMIT 1');
$inserir = $conexao->prepare(
    'INSERT INTO evento (titulo, descricao, organizador, local_evento, modalidade, data_inicio, data_fim)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);
$vincular = $conexao->prepare(
    'INSERT IGNORE INTO evento_area (id_evento, id_area)
     SELECT ?, id_area FROM area_ti WHERE nome = ?'
);

if (!(int) $conexao->query("SELECT GET_LOCK('adaspace.eventos.demonstracao', 10)")->fetch_row()[0]) {
    throw new RuntimeException('Não foi possível iniciar a inclusão de eventos.');
}

$total = 0;
$conexao->begin_transaction();
try {
    $hoje = new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo'));
    foreach ($programacao as $titulo => [, , $modalidade, $dias, $horario, $areas, $descricao]) {
        $localizar->bind_param('ss', $titulo, $organizador);
        $localizar->execute();
        if ($localizar->get_result()->fetch_row()) {
            continue;
        }

        $descricao .= ' Evento de demonstração, sem inscrições abertas.';
        $local = $modalidade === 'ONLINE' ? 'Online' : 'Local a definir';
        $inicio = $hoje->modify("+$dias days")->modify($horario);
        $dataInicio = $inicio->format('Y-m-d H:i:s');
        $dataFim = $inicio->modify('+90 minutes')->format('Y-m-d H:i:s');
        $inserir->bind_param('sssssss', $titulo, $descricao, $organizador, $local, $modalidade, $dataInicio, $dataFim);
        $inserir->execute();
        $id = $conexao->insert_id;
        foreach ($areas as $area) {
            $vincular->bind_param('is', $id, $area);
            $vincular->execute();
        }
        $total++;
    }
    $conexao->commit();
} catch (Throwable $erro) {
    $conexao->rollback();
    throw $erro;
} finally {
    $conexao->query("DO RELEASE_LOCK('adaspace.eventos.demonstracao')");
}

echo "Eventos de demonstração adicionados: $total\n";
