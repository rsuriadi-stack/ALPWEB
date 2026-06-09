<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    // READ - Ambil semua games atau 1 game by ID
    case 'GET':
        if (isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT * FROM games WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $game = $stmt->fetch();
            echo json_encode($game ?: ['error' => 'Game tidak ditemukan']);
        } else {
            $stmt = $pdo->query("SELECT * FROM games ORDER BY id DESC");
            echo json_encode($stmt->fetchAll());
        }
        break;

    // CREATE - Tambah game baru
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("INSERT INTO games (nama_game, genre, biaya_perorang, logo, deskripsi) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['nama_game'] ?? '',
            $data['genre'] ?? '',
            $data['biaya_perorang'] ?? 0,
            $data['logo'] ?? '',
            $data['deskripsi'] ?? ''
        ]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId(), 'message' => 'Game berhasil ditambahkan']);
        break;

    // UPDATE - Edit game
    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['id'])) {
            echo json_encode(['error' => 'ID diperlukan']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE games SET nama_game=?, genre=?, biaya_perorang=?, logo=?, deskripsi=? WHERE id=?");
        $stmt->execute([
            $data['nama_game'] ?? '',
            $data['genre'] ?? '',
            $data['biaya_perorang'] ?? 0,
            $data['logo'] ?? '',
            $data['deskripsi'] ?? '',
            $data['id']
        ]);
        echo json_encode(['success' => true, 'message' => 'Game berhasil diupdate']);
        break;

    // DELETE - Hapus game
    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['id'])) {
            echo json_encode(['error' => 'ID diperlukan']);
            break;
        }
        $stmt = $pdo->prepare("DELETE FROM games WHERE id = ?");
        $stmt->execute([$data['id']]);
        echo json_encode(['success' => true, 'message' => 'Game berhasil dihapus']);
        break;

    default:
        echo json_encode(['error' => 'Method tidak diizinkan']);
}
