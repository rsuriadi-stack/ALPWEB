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
            // Ambil data tim beserta pemainnya
            $stmt = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $team = $stmt->fetch();

            if ($team) {
                $stmtPlayers = $pdo->prepare("SELECT * FROM players WHERE team_id = ?");
                $stmtPlayers->execute([$team['id']]);
                $team['players'] = $stmtPlayers->fetchAll();
            }

            echo json_encode($team ?: ['error' => 'Tim tidak ditemukan']);
        } else {
            $stmt = $pdo->query("SELECT * FROM teams ORDER BY id DESC");
            echo json_encode($stmt->fetchAll());
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Mulai transaction: simpan tim + pemain sekaligus
        $pdo->beginTransaction();
        try {
            // Insert tim
            $stmt = $pdo->prepare("INSERT INTO teams (nama_tim, logo_tim, kapten_nama, region, email_kontak) VALUES (?,?,?,?,?)");
            $stmt->execute([
                $data['nama_tim'],
                $data['logo_tim'] ?? '#0059FF',
                $data['kapten_nama'] ?? '',
                $data['region'] ?? '',
                $data['email_kontak'] ?? ''
            ]);
            $teamId = $pdo->lastInsertId();

            // Insert pemain jika ada
            if (isset($data['players']) && is_array($data['players'])) {
                $stmtPlayer = $pdo->prepare("INSERT INTO players (team_id, nickname, nama_asli, role, foto, discord_id) VALUES (?,?,?,?,?,?)");
                foreach ($data['players'] as $player) {
                    $stmtPlayer->execute([
                        $teamId,
                        $player['nickname'] ?? '',
                        $player['nama_asli'] ?? '',
                        $player['role'] ?? '',
                        $player['foto'] ?? null,
                        $player['discord_id'] ?? ''
                    ]);
                }
            }

            $pdo->commit();
            echo json_encode(['success' => true, 'id' => $teamId, 'message' => 'Tim dan pemain berhasil didaftarkan']);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['error' => 'Gagal mendaftarkan tim: ' . $e->getMessage()]);
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['id'])) {
            echo json_encode(['error' => 'ID diperlukan']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE teams SET nama_tim=?, logo_tim=?, kapten_nama=?, region=?, email_kontak=? WHERE id=?");
        $stmt->execute([
            $data['nama_tim'],
            $data['logo_tim'] ?? '#0059FF',
            $data['kapten_nama'] ?? '',
            $data['region'] ?? '',
            $data['email_kontak'] ?? '',
            $data['id']
        ]);
        echo json_encode(['success' => true, 'message' => 'Tim berhasil diupdate']);
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['id'])) {
            echo json_encode(['error' => 'ID diperlukan']);
            break;
        }
        $stmt = $pdo->prepare("DELETE FROM teams WHERE id = ?");
        $stmt->execute([$data['id']]);
        echo json_encode(['success' => true, 'message' => 'Tim berhasil dihapus']);
        break;

    default:
        echo json_encode(['error' => 'Method tidak diizinkan']);
}
