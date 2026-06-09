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
                SELECT m.*, 
                    t1.nama_tim as team1_nama, t1.logo_tim as team1_logo,
                    t2.nama_tim as team2_nama, t2.logo_tim as team2_logo,
                    tr.nama_turnamen
                FROM matches_ m
                JOIN teams t1 ON m.team1_id = t1.id
                JOIN teams t2 ON m.team2_id = t2.id
                JOIN tournaments tr ON m.tournament_id = tr.id
                WHERE m.id = ?
            ");
            $stmt->execute([$_GET['id']]);
            echo json_encode($stmt->fetch() ?: ['error' => 'Match tidak ditemukan']);
        } else {
            $stmt = $pdo->query("
                SELECT m.*, 
                    t1.nama_tim as team1_nama, t1.logo_tim as team1_logo,
                    t2.nama_tim as team2_nama, t2.logo_tim as team2_logo,
                    tr.nama_turnamen
                FROM matches_ m
                JOIN teams t1 ON m.team1_id = t1.id
                JOIN teams t2 ON m.team2_id = t2.id
                JOIN tournaments tr ON m.tournament_id = tr.id
                ORDER BY m.jadwal DESC
            ");
            echo json_encode($stmt->fetchAll());
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("INSERT INTO matches_ (tournament_id, team1_id, team2_id, ronde, jadwal, skor_team1, skor_team2, status_pertandingan) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $data['tournament_id'],
            $data['team1_id'],
            $data['team2_id'],
            $data['ronde'] ?? '',
            $data['jadwal'] ?? null,
            $data['skor_team1'] ?? 0,
            $data['skor_team2'] ?? 0,
            $data['status_pertandingan'] ?? 'mendatang'
        ]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId(), 'message' => 'Match berhasil ditambahkan']);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['id'])) {
            echo json_encode(['error' => 'ID diperlukan']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE matches_ SET tournament_id=?, team1_id=?, team2_id=?, ronde=?, jadwal=?, skor_team1=?, skor_team2=?, status_pertandingan=? WHERE id=?");
        $stmt->execute([
            $data['tournament_id'],
            $data['team1_id'],
            $data['team2_id'],
            $data['ronde'] ?? '',
            $data['jadwal'] ?? null,
            $data['skor_team1'] ?? 0,
            $data['skor_team2'] ?? 0,
            $data['status_pertandingan'] ?? 'mendatang',
            $data['id']
        ]);
        echo json_encode(['success' => true, 'message' => 'Match berhasil diupdate']);
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['id'])) {
            echo json_encode(['error' => 'ID diperlukan']);
            break;
        }
        $stmt = $pdo->prepare("DELETE FROM matches_ WHERE id = ?");
        $stmt->execute([$data['id']]);
        echo json_encode(['success' => true, 'message' => 'Match berhasil dihapus']);
        break;

    default:
        echo json_encode(['error' => 'Method tidak diizinkan']);
}
