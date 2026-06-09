<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $stmt = $pdo->prepare("
                SELECT t.*, g.nama_game 
                FROM tournaments t 
                JOIN games g ON t.game_id = g.id 
                WHERE t.id = ?
            ");
            $stmt->execute([$_GET['id']]);
            $tournament = $stmt->fetch();

            if ($tournament) {
                // Hitung sisa kuota: kuota_tim - jumlah tim yang sudah lunas
                $stmtCount = $pdo->prepare("SELECT COUNT(*) as terdaftar FROM team_tournament WHERE tournament_id = ? AND status_pembayaran = 'lunas'");
                $stmtCount->execute([$_GET['id']]);
                $count = $stmtCount->fetch();
                $tournament['tim_terdaftar'] = (int)$count['terdaftar'];
                $tournament['sisa_kuota'] = $tournament['kuota_tim'] - $tournament['tim_terdaftar'];
            }

            echo json_encode($tournament ?: ['error' => 'Turnamen tidak ditemukan']);
        } else {
            $stmt = $pdo->query("
                SELECT t.*, g.nama_game 
                FROM tournaments t 
                JOIN games g ON t.game_id = g.id 
                ORDER BY t.id DESC
            ");
            $tournaments = $stmt->fetchAll();

            // Hitung sisa kuota untuk setiap turnamen
            foreach ($tournaments as &$t) {
                $stmtCount = $pdo->prepare("SELECT COUNT(*) as terdaftar FROM team_tournament WHERE tournament_id = ? AND status_pembayaran = 'lunas'");
                $stmtCount->execute([$t['id']]);
                $count = $stmtCount->fetch();
                $t['tim_terdaftar'] = (int)$count['terdaftar'];
                $t['sisa_kuota'] = $t['kuota_tim'] - $t['tim_terdaftar'];
            }

            echo json_encode($tournaments);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("INSERT INTO tournaments (game_id, nama_turnamen, tanggal_mulai, tanggal_selesai, biaya_pendaftaran, total_hadiah, kuota_tim, poster, status, format) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $data['game_id'],
            $data['nama_turnamen'],
            $data['tanggal_mulai'] ?? null,
            $data['tanggal_selesai'] ?? null,
            $data['biaya_pendaftaran'] ?? 0,
            $data['total_hadiah'] ?? 0,
            $data['kuota_tim'] ?? 16,
            $data['poster'] ?? '',
            $data['status'] ?? 'pendaftaran',
            $data['format'] ?? ''
        ]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId(), 'message' => 'Turnamen berhasil ditambahkan']);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['id'])) {
            echo json_encode(['error' => 'ID diperlukan']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE tournaments SET game_id=?, nama_turnamen=?, tanggal_mulai=?, tanggal_selesai=?, biaya_pendaftaran=?, total_hadiah=?, kuota_tim=?, poster=?, status=?, format=? WHERE id=?");
        $stmt->execute([
            $data['game_id'],
            $data['nama_turnamen'],
            $data['tanggal_mulai'] ?? null,
            $data['tanggal_selesai'] ?? null,
            $data['biaya_pendaftaran'] ?? 0,
            $data['total_hadiah'] ?? 0,
            $data['kuota_tim'] ?? 16,
            $data['poster'] ?? '',
            $data['status'] ?? 'pendaftaran',
            $data['format'] ?? '',
            $data['id']
        ]);
        echo json_encode(['success' => true, 'message' => 'Turnamen berhasil diupdate']);
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['id'])) {
            echo json_encode(['error' => 'ID diperlukan']);
            break;
        }
        $stmt = $pdo->prepare("DELETE FROM tournaments WHERE id = ?");
        $stmt->execute([$data['id']]);
        echo json_encode(['success' => true, 'message' => 'Turnamen berhasil dihapus']);
        break;

    default:
        echo json_encode(['error' => 'Method tidak diizinkan']);
}
