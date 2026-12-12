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

        $stmt = $db->prepare("INSERT INTO votos (chapa_id) VALUES (?)");
        $stmt->execute([$chapaId]);
        echo json_encode(['ok' => true]);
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
