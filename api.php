<?php
// ============================================================
// votar/api.php — Registra voto e retorna chapas
// Chamado via fetch() pelo JavaScript da urna
// ============================================================

require_once __DIR__ . '/database.php';

header('Content-Type: application/json; charset=utf-8');

$acao = $_GET['acao'] ?? '';

try {
    $db = getDB();

   // ── Retornar lista de chapas + Total Geral ─────────────
    if ($acao === 'chapas') {
        $stmt = $db->query("SELECT id, numero, nome, slogan FROM chapas ORDER BY numero ASC");
        $chapas = $stmt->fetchAll();
        
        // Busca o total real de votos no banco
        $totalVotos = $db->query("SELECT COUNT(*) FROM votos")->fetchColumn();
        
        echo json_encode(['ok' => true, 'chapas' => $chapas, 'totalGeral' => (int)$totalVotos]);
        exit;
    }

    // ── Gerar dados para o Relatório ──────────────────────
    if ($acao === 'relatorio') {
        // Conta votos por chapa e brancos
        $sql = "SELECT c.nome, c.numero, COUNT(v.id) as total 
                FROM chapas c 
                LEFT JOIN votos v ON v.chapa_id = c.id 
                GROUP BY c.id 
                ORDER BY total DESC";
        $relatorio = $db->query($sql)->fetchAll();
        
        $brancos = $db->query("SELECT COUNT(*) FROM votos WHERE chapa_id IS NULL")->fetchColumn();
        
        echo json_encode(['ok' => true, 'relatorio' => $relatorio, 'brancos' => (int)$brancos]);
        exit;
    }

    // ── Registrar voto ────────────────────────────────────
    if ($acao === 'votar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $dados   = json_decode(file_get_contents('php://input'), true);
        $chapaId = $dados['chapa_id'] ?? null; // null = voto em branco

        // Se veio um chapa_id, verificar se existe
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

    // ── Ação desconhecida ─────────────────────────────────
    http_response_code(400);
    echo json_encode(['ok' => false, 'erro' => 'Ação inválida.']);

} catch (PDOException $e) {
    error_log('[API] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'erro' => 'Erro interno.']);
}
