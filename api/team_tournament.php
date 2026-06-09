<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['tournament_id'])) {
            // Ambil semua tim yang terdaftar di turnamen tertentu
            $stmt = $pdo->prepare("
                SELECT tt.*, t.nama_tim, t.logo_tim, t.kapten_nama, t.region
                FROM team_tournament tt
                JOIN teams t ON tt.team_id = t.id
                WHERE tt.tournament_id = ?
                ORDER BY tt.seed_position ASC
            ");
            $stmt->execute([$_GET['tournament_id']]);
            echo json_encode($stmt->fetchAll());
        } elseif (isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT * FROM team_tournament WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            echo json_encode($stmt->fetch() ?: ['error' => 'Data tidak ditemukan']);
        } else {
            $stmt = $pdo->query("
                SELECT tt.*, t.nama_tim, tr.nama_turnamen
                FROM team_tournament tt
                JOIN teams t ON tt.team_id = t.id
                JOIN tournaments tr ON tt.tournament_id = tr.id
                ORDER BY tt.id DESC
            ");
            echo json_encode($stmt->fetchAll());
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $teamId = $data['team_id'] ?? null;
        $tournamentId = $data['tournament_id'] ?? null;

        if (!$teamId || !$tournamentId) {
            echo json_encode(['error' => 'team_id dan tournament_id diperlukan']);
            break;
        }

        // Validasi 1: Cek apakah tim sudah terdaftar di turnamen ini
        $stmtCheck = $pdo->prepare("SELECT id FROM team_tournament WHERE team_id = ? AND tournament_id = ? AND status = 'terdaftar'");
        $stmtCheck->execute([$teamId, $tournamentId]);
        if ($stmtCheck->fetch()) {
            echo json_encode(['error' => 'Tim sudah terdaftar di turnamen ini']);
            break;
        }

        // Validasi 2: Cek sisa kuota
        $stmtTournament = $pdo->prepare("SELECT kuota_tim FROM tournaments WHERE id = ?");
        $stmtTournament->execute([$tournamentId]);
        $tournament = $stmtTournament->fetch();

        $stmtCount = $pdo->prepare("SELECT COUNT(*) as total FROM team_tournament WHERE tournament_id = ? AND status_pembayaran = 'lunas'");
        $stmtCount->execute([$tournamentId]);
        $count = $stmtCount->fetch();

        if ((int)$count['total'] >= (int)$tournament['kuota_tim']) {
            echo json_encode(['error' => 'Kuota turnamen sudah penuh']);
            break;
        }

        // Hitung seed position berikutnya
        $stmtSeed = $pdo->prepare("SELECT COALESCE(MAX(seed_position), 0) + 1 as next_seed FROM team_tournament WHERE tournament_id = ?");
        $stmtSeed->execute([$tournamentId]);
        $seed = $stmtSeed->fetch();

        // Insert ke pivot table
        $stmt = $pdo->prepare("INSERT INTO team_tournament (team_id, tournament_id, status_pembayaran, seed_position, status) VALUES (?,?,?,?,?)");
        $stmt->execute([
            $teamId,
            $tournamentId,
            'pending',
            $seed['next_seed'],
            'terdaftar'
        ]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId(), 'message' => 'Tim berhasil didaftarkan ke turnamen (status: pending)']);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['id'])) {
            echo json_encode(['error' => 'ID diperlukan']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE team_tournament SET status_pembayaran=?, seed_position=?, peringkat_akhir=?, status=? WHERE id=?");
        $stmt->execute([
            $data['status_pembayaran'] ?? 'pending',
            $data['seed_position'] ?? null,
            $data['peringkat_akhir'] ?? null,
            $data['status'] ?? 'terdaftar',
            $data['id']
        ]);
        echo json_encode(['success' => true, 'message' => 'Data turnamen tim berhasil diupdate']);
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['id'])) {
            echo json_encode(['error' => 'ID diperlukan']);
            break;
        }
        $stmt = $pdo->prepare("DELETE FROM team_tournament WHERE id = ?");
        $stmt->execute([$data['id']]);
        echo json_encode(['success' => true, 'message' => 'Data turnamen tim berhasil dihapus']);
        break;

    default:
        echo json_encode(['error' => 'Method tidak diizinkan']);
}
