<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['team_id'])) {
            // Ambil semua pemain dari satu tim
            $stmt = $pdo->prepare("SELECT * FROM players WHERE team_id = ? ORDER BY id ASC");
            $stmt->execute([$_GET['team_id']]);
            echo json_encode($stmt->fetchAll());
        } elseif (isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT * FROM players WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            echo json_encode($stmt->fetch() ?: ['error' => 'Pemain tidak ditemukan']);
        } else {
            $stmt = $pdo->query("SELECT p.*, t.nama_tim FROM players p JOIN teams t ON p.team_id = t.id ORDER BY p.id DESC");
            echo json_encode($stmt->fetchAll());
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("INSERT INTO players (team_id, nickname, nama_asli, role, foto, discord_id) VALUES (?,?,?,?,?,?)");
        $stmt->execute([
            $data['team_id'],
            $data['nickname'],
            $data['nama_asli'] ?? '',
            $data['role'] ?? '',
            $data['foto'] ?? null,
            $data['discord_id'] ?? ''
        ]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId(), 'message' => 'Pemain berhasil ditambahkan']);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['id'])) {
            echo json_encode(['error' => 'ID diperlukan']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE players SET team_id=?, nickname=?, nama_asli=?, role=?, foto=?, discord_id=? WHERE id=?");
        $stmt->execute([
            $data['team_id'],
            $data['nickname'],
            $data['nama_asli'] ?? '',
            $data['role'] ?? '',
            $data['foto'] ?? null,
            $data['discord_id'] ?? '',
            $data['id']
        ]);
        echo json_encode(['success' => true, 'message' => 'Pemain berhasil diupdate']);
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['id'])) {
            echo json_encode(['error' => 'ID diperlukan']);
            break;
        }
        $stmt = $pdo->prepare("DELETE FROM players WHERE id = ?");
        $stmt->execute([$data['id']]);
        echo json_encode(['success' => true, 'message' => 'Pemain berhasil dihapus']);
        break;

    default:
        echo json_encode(['error' => 'Method tidak diizinkan']);
}
