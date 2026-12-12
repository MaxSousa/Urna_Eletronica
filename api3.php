<?php
// ============================================================
// votar/api.php — API da urna
// ============================================================

require_once __DIR__ . '/database.php';

header('Content-Type: application/json; charset=utf-8');

$acao = $_GET['acao'] ?? '';

// ✅ SENHA DO BOLETIM FICA AQUI NO SERVIDOR
// Troque '1234' pela senha que quiser
define('SENHA_BOLETIM', '1445');

try {
    $db = getDB();

    // ── Retornar chapas com membros e fotos ──────────────────
    if ($acao === 'chapas') {
        $stmt = $db->query("SELECT id, numero, nome, slogan FROM chapas ORDER BY numero ASC");
        $chapas = $stmt->fetchAll();

        $stmtMembro = $db->prepare("
            SELECT cargo, nome, foto_url
            FROM membros
            WHERE chapa_id = ?
            ORDER BY FIELD(cargo, 'PRESIDENTE', 'VICE')
        ");

        foreach ($chapas as &$chapa) {
            $stmtMembro->execute([$chapa['id']]);
            $membros = $stmtMembro->fetchAll();
            $chapa['presidente'] = null;
            $chapa['vice']       = null;
            foreach ($membros as $m) {
                if ($m['cargo'] === 'PRESIDENTE') $chapa['presidente'] = $m;
                if ($m['cargo'] === 'VICE')       $chapa['vice']       = $m;
            }
        }
        unset($chapa);

        $total = $db->query("SELECT COUNT(*) FROM votos")->fetchColumn();
        echo json_encode(['ok' => true, 'chapas' => $chapas, 'totalGeral' => (int)$total]);
        exit;
    }

    // ── Registrar voto ────────────────────────────────────────
    if ($acao === 'votar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $dados   = json_decode(file_get_contents('php://input'), true);
        $chapaId = $dados['chapa_id'] ?? null;

        if ($chapaId !== null) {
            $stmt = $db->prepare("SELECT id FROM chapas WHERE id = ?");
            $stmt->execute([$chapaId]);
            if (!$stmt->fetch()) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'erro' => 'Chapa inválida.']);
                exit;
            }
        }

        $stmt = $db->prepare("INSERT INTO votos (chapa_id, data_hora) VALUES (?, NOW())");
        $stmt->execute([$chapaId]);
        echo json_encode(['ok' => true]);
        exit;
    }

    // ── Lista de votos (data/hora + chapa) — senha no servidor ─
    if ($acao === 'lista_votos' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $dados        = json_decode(file_get_contents('php://input'), true);
        $senhaEnviada = $dados['senha'] ?? '';

        if ($senhaEnviada !== SENHA_BOLETIM) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'erro' => 'Senha incorreta.']);
            exit;
        }

        $stmt = $db->query("
            SELECT
                v.id,
                v.data_hora,
                CASE
                    WHEN v.chapa_id IS NULL THEN 'Voto em Branco'
                    ELSE CONCAT(LPAD(c.numero, 2, '0'), ' — ', c.nome)
                END AS escolha,
                c.numero AS chapa_numero,
                c.nome   AS chapa_nome
            FROM votos v
            LEFT JOIN chapas c ON c.id = v.chapa_id
            ORDER BY v.data_hora DESC, v.id DESC
        ");
        $votos = $stmt->fetchAll();

        foreach ($votos as &$voto) {
            $voto['id']          = (int)$voto['id'];
            $voto['chapa_numero'] = $voto['chapa_numero'] !== null ? (int)$voto['chapa_numero'] : null;
        }
        unset($voto);

        echo json_encode([
            'ok'    => true,
            'total' => count($votos),
            'votos' => $votos,
        ]);
        exit;
    }

    // ── Relatório — senha verificada no servidor ──────────────
    if ($acao === 'relatorio' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $dados        = json_decode(file_get_contents('php://input'), true);
        $senhaEnviada = $dados['senha'] ?? '';

        // Verificação acontece aqui — invisível para o navegador
        if ($senhaEnviada !== SENHA_BOLETIM) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'erro' => 'Senha incorreta.']);
            exit;
        }

        $stmt = $db->query("
            SELECT c.numero, c.nome, COUNT(v.id) AS total
            FROM chapas c
            LEFT JOIN votos v ON v.chapa_id = c.id
            GROUP BY c.id, c.numero, c.nome
            ORDER BY c.numero ASC
        ");
        $relatorio = $stmt->fetchAll();
        $brancos   = (int)$db->query("SELECT COUNT(*) FROM votos WHERE chapa_id IS NULL")->fetchColumn();
        echo json_encode(['ok' => true, 'relatorio' => $relatorio, 'brancos' => $brancos]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'erro' => 'Ação inválida.']);

} catch (PDOException $e) {
    error_log('[API] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'erro' => $e->getMessage()]);
}
