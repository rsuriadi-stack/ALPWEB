<?php
session_start();
require_once __DIR__ . '/config/database.php';

// Proses login
if (isset($_POST['login'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Login hardcoded (Username: admin, Password: admin123)
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $login_error = "Username atau password salah!";
    }
}

// Proses logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: admin.php');
    exit;
}

$is_logged_in = $_SESSION['admin_logged_in'] ?? false;

// Ambil data hanya jika admin sudah login
if ($is_logged_in) {
    $games = $pdo->query("SELECT * FROM games ORDER BY id DESC")->fetchAll();
    $tournaments = $pdo->query("SELECT t.*, g.nama_game FROM tournaments t JOIN games g ON t.game_id = g.id ORDER BY t.id DESC")->fetchAll();
    $teams = $pdo->query("SELECT * FROM teams ORDER BY id DESC")->fetchAll();
    $players = $pdo->query("SELECT p.*, t.nama_tim FROM players p JOIN teams t ON p.team_id = t.id ORDER BY p.id DESC")->fetchAll();
    $matches = $pdo->query("SELECT m.*, t1.nama_tim as team1_nama, t2.nama_tim as team2_nama, tr.nama_turnamen FROM matches_ m JOIN teams t1 ON m.team1_id = t1.id JOIN teams t2 ON m.team2_id = t2.id JOIN tournaments tr ON m.tournament_id = tr.id ORDER BY m.id DESC")->fetchAll();
    $registrations = $pdo->query("SELECT tt.*, t.nama_tim, tr.nama_turnamen FROM team_tournament tt JOIN teams t ON tt.team_id = t.id JOIN tournaments tr ON tt.tournament_id = tr.id ORDER BY tt.id DESC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | EsportsArena</title>
    <link rel="stylesheet" href="styles.css?v=2">
    <link rel="stylesheet" href="admin.css?v=2">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header class="header" style="position: relative;">
        <div class="container header-container">
            <div class="logo">
                <a href="index.php"><h1>Esports<span class="text-neon">Arena</span></h1></a>
            </div>
            <h2 style="font-family: 'Inter', sans-serif; font-size: 1.1rem; color: var(--text-muted);">Admin Panel</h2>
            <div style="display: flex; gap: 10px;">
                <?php if ($is_logged_in): ?>
                    <a href="admin.php?action=logout" class="btn btn-outline" style="border-color: #e74c3c; color: #e74c3c;">Logout</a>
                <?php endif; ?>
                <a href="index.php" class="btn btn-outline">← Kembali ke Landing</a>
            </div>
        </div>
    </header>

    <?php if (!$is_logged_in): ?>
    <main class="login-container">
        <div class="login-card">
            <h2>Esports<span class="text-neon">Arena</span></h2>
            <p>Admin Login Portal</p>
            
            <?php if (isset($login_error)): ?>
                <div class="login-error"><?= htmlspecialchars($login_error) ?></div>
            <?php endif; ?>
            
            <form action="admin.php" method="POST" class="custom-form">
                <div class="form-group" style="margin-bottom: 20px;">
                    <label>Username</label>
                    <input type="text" name="username" placeholder="Masukkan username" required>
                </div>
                <div class="form-group" style="margin-bottom: 25px;">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Masukkan password" required>
                </div>
                <button type="submit" name="login" class="btn btn-primary btn-full">Masuk</button>
            </form>
        </div>
    </main>
    <?php else: ?>

    <main class="admin-main">
        <div class="container">
            <!-- Tab Navigation -->
            <div class="admin-tabs">
                <button class="tab-btn active" onclick="switchTab('games')">Games</button>
                <button class="tab-btn" onclick="switchTab('tournaments')">Tournaments</button>
                <button class="tab-btn" onclick="switchTab('teams')">Teams</button>
                <button class="tab-btn" onclick="switchTab('players')">Players</button>
                <button class="tab-btn" onclick="switchTab('matches')">Matches</button>
                <button class="tab-btn" onclick="switchTab('registrations')">Registrasi</button>
            </div>

            <!-- TAB: GAMES -->
            <div class="tab-content active" id="tab-games">
                <div class="admin-header">
                    <h2>Kelola Games</h2>
                    <button class="btn btn-primary" onclick="toggleForm('formAddGame')">+ Tambah Game</button>
                </div>
                <!-- Form Tambah -->
                <div class="admin-form" id="formAddGame" style="display:none;">
                    <h3>Tambah Game Baru</h3>
                    <form onsubmit="return submitCRUD(event, 'api/games.php', 'POST', this)">
                        <div class="form-row">
                            <div class="form-group"><label>Nama Game</label><input type="text" name="nama_game" required></div>
                            <div class="form-group"><label>Genre</label><input type="text" name="genre"></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Biaya Per Orang</label><input type="number" name="biaya_perorang" value="0"></div>
                            <div class="form-group"><label>Logo (URL)</label><input type="text" name="logo"></div>
                        </div>
                        <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" rows="2"></textarea></div>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <button type="button" class="btn btn-outline" onclick="toggleForm('formAddGame')">Batal</button>
                    </form>
                </div>
                <!-- Tabel Data -->
                <table class="admin-table">
                    <thead>
                        <tr><th>ID</th><th>Nama Game</th><th>Genre</th><th>Biaya</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($games as $g): ?>
                        <tr>
                            <td><?= $g['id'] ?></td>
                            <td><?= htmlspecialchars($g['nama_game']) ?></td>
                            <td><?= htmlspecialchars($g['genre']) ?></td>
                            <td>Rp <?= number_format($g['biaya_perorang'], 0, ',', '.') ?></td>
                            <td class="action-cell">
                                <button class="btn-sm btn-edit" onclick="editGame(<?= htmlspecialchars(json_encode($g)) ?>)">Edit</button>
                                <button class="btn-sm btn-delete" onclick="deleteCRUD('api/games.php', <?= $g['id'] ?>)">Hapus</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- TAB: TOURNAMENTS -->
            <div class="tab-content" id="tab-tournaments">
                <div class="admin-header">
                    <h2>Kelola Turnamen</h2>
                    <button class="btn btn-primary" onclick="toggleForm('formAddTournament')">+ Tambah Turnamen</button>
                </div>
                <div class="admin-form" id="formAddTournament" style="display:none;">
                    <h3>Tambah Turnamen Baru</h3>
                    <form onsubmit="return submitCRUD(event, 'api/tournaments.php', 'POST', this)">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Game</label>
                                <select name="game_id" required>
                                    <option value="">Pilih Game...</option>
                                    <?php foreach ($games as $g): ?>
                                        <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['nama_game']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>Nama Turnamen</label><input type="text" name="nama_turnamen" required></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Tanggal Mulai</label><input type="date" name="tanggal_mulai"></div>
                            <div class="form-group"><label>Tanggal Selesai</label><input type="date" name="tanggal_selesai"></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Biaya Pendaftaran</label><input type="number" name="biaya_pendaftaran" value="0"></div>
                            <div class="form-group"><label>Total Hadiah</label><input type="number" name="total_hadiah" value="0"></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Kuota Tim</label><input type="number" name="kuota_tim" value="16"></div>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status">
                                    <option value="pendaftaran">Pendaftaran</option>
                                    <option value="berjalan">Berjalan</option>
                                    <option value="selesai">Selesai</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Poster (URL)</label><input type="text" name="poster"></div>
                            <div class="form-group"><label>Format</label><input type="text" name="format" placeholder="Single Elimination, Round Robin..."></div>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <button type="button" class="btn btn-outline" onclick="toggleForm('formAddTournament')">Batal</button>
                    </form>
                </div>
                <table class="admin-table">
                    <thead>
                        <tr><th>ID</th><th>Game</th><th>Nama Turnamen</th><th>Hadiah</th><th>Kuota</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tournaments as $t): ?>
                        <tr>
                            <td><?= $t['id'] ?></td>
                            <td><?= htmlspecialchars($t['nama_game']) ?></td>
                            <td><?= htmlspecialchars($t['nama_turnamen']) ?></td>
                            <td>Rp <?= number_format($t['total_hadiah'], 0, ',', '.') ?></td>
                            <td><?= $t['kuota_tim'] ?></td>
                            <td><span class="status-badge status-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
                            <td class="action-cell">
                                <button class="btn-sm btn-edit" onclick="editTournament(<?= htmlspecialchars(json_encode($t)) ?>)">Edit</button>
                                <button class="btn-sm btn-delete" onclick="deleteCRUD('api/tournaments.php', <?= $t['id'] ?>)">Hapus</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- TAB: TEAMS -->
            <div class="tab-content" id="tab-teams">
                <div class="admin-header">
                    <h2>Kelola Tim</h2>
                </div>
                <table class="admin-table">
                    <thead>
                        <tr><th>ID</th><th>Nama Tim</th><th>Kapten</th><th>Region</th><th>Email</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teams as $t): ?>
                        <tr>
                            <td><?= $t['id'] ?></td>
                            <td><?= htmlspecialchars($t['nama_tim']) ?></td>
                            <td><?= htmlspecialchars($t['kapten_nama']) ?></td>
                            <td><?= htmlspecialchars($t['region']) ?></td>
                            <td><?= htmlspecialchars($t['email_kontak']) ?></td>
                            <td class="action-cell">
                                <button class="btn-sm btn-delete" onclick="deleteCRUD('api/teams.php', <?= $t['id'] ?>)">Hapus</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- TAB: PLAYERS -->
            <div class="tab-content" id="tab-players">
                <div class="admin-header">
                    <h2>Kelola Pemain</h2>
                </div>
                <table class="admin-table">
                    <thead>
                        <tr><th>ID</th><th>Nickname</th><th>Nama Asli</th><th>Role</th><th>Tim</th><th>Discord</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($players as $p): ?>
                        <tr>
                            <td><?= $p['id'] ?></td>
                            <td><?= htmlspecialchars($p['nickname']) ?></td>
                            <td><?= htmlspecialchars($p['nama_asli']) ?></td>
                            <td><?= htmlspecialchars($p['role']) ?></td>
                            <td><?= htmlspecialchars($p['nama_tim']) ?></td>
                            <td><?= htmlspecialchars($p['discord_id']) ?></td>
                            <td class="action-cell">
                                <button class="btn-sm btn-delete" onclick="deleteCRUD('api/players.php', <?= $p['id'] ?>)">Hapus</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- TAB: MATCHES -->
            <div class="tab-content" id="tab-matches">
                <div class="admin-header">
                    <h2>Kelola Pertandingan</h2>
                    <button class="btn btn-primary" onclick="toggleForm('formAddMatch')">+ Tambah Match</button>
                </div>
                <div class="admin-form" id="formAddMatch" style="display:none;">
                    <h3>Tambah Pertandingan Baru</h3>
                    <form onsubmit="return submitCRUD(event, 'api/matches.php', 'POST', this)">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Turnamen</label>
                                <select name="tournament_id" required>
                                    <option value="">Pilih Turnamen...</option>
                                    <?php foreach ($tournaments as $t): ?>
                                        <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nama_turnamen']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>Ronde</label><input type="text" name="ronde" placeholder="Semifinal, Grand Final..."></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Tim 1</label>
                                <select name="team1_id" required>
                                    <option value="">Pilih Tim...</option>
                                    <?php foreach ($teams as $t): ?>
                                        <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nama_tim']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tim 2</label>
                                <select name="team2_id" required>
                                    <option value="">Pilih Tim...</option>
                                    <?php foreach ($teams as $t): ?>
                                        <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nama_tim']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Jadwal</label><input type="datetime-local" name="jadwal"></div>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status_pertandingan">
                                    <option value="mendatang">Mendatang</option>
                                    <option value="berjalan">Berjalan</option>
                                    <option value="selesai">Selesai</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Skor Tim 1</label><input type="number" name="skor_team1" value="0"></div>
                            <div class="form-group"><label>Skor Tim 2</label><input type="number" name="skor_team2" value="0"></div>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <button type="button" class="btn btn-outline" onclick="toggleForm('formAddMatch')">Batal</button>
                    </form>
                </div>
                <table class="admin-table">
                    <thead>
                        <tr><th>ID</th><th>Turnamen</th><th>Tim 1</th><th>Skor</th><th>Tim 2</th><th>Ronde</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matches as $m): ?>
                        <tr>
                            <td><?= $m['id'] ?></td>
                            <td><?= htmlspecialchars($m['nama_turnamen']) ?></td>
                            <td><?= htmlspecialchars($m['team1_nama']) ?></td>
                            <td class="text-neon" style="font-weight:bold;"><?= $m['skor_team1'] ?> - <?= $m['skor_team2'] ?></td>
                            <td><?= htmlspecialchars($m['team2_nama']) ?></td>
                            <td><?= htmlspecialchars($m['ronde']) ?></td>
                            <td><span class="status-badge status-<?= $m['status_pertandingan'] ?>"><?= ucfirst($m['status_pertandingan']) ?></span></td>
                            <td class="action-cell">
                                <button class="btn-sm btn-delete" onclick="deleteCRUD('api/matches.php', <?= $m['id'] ?>)">Hapus</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- TAB: REGISTRASI -->
            <div class="tab-content" id="tab-registrations">
                <div class="admin-header">
                    <h2>Registrasi Turnamen (Pivot TEAM_TOURNAMENT)</h2>
                </div>
                <table class="admin-table">
                    <thead>
                        <tr><th>ID</th><th>Tim</th><th>Turnamen</th><th>Tanggal Daftar</th><th>Pembayaran</th><th>Seed</th><th>Peringkat</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registrations as $r): ?>
                        <tr>
                            <td><?= $r['id'] ?></td>
                            <td><?= htmlspecialchars($r['nama_tim']) ?></td>
                            <td><?= htmlspecialchars($r['nama_turnamen']) ?></td>
                            <td><?= $r['tanggal_daftar'] ?></td>
                            <td>
                                <select class="inline-select" onchange="updatePaymentStatus(<?= $r['id'] ?>, this.value)">
                                    <option value="pending" <?= $r['status_pembayaran'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="lunas" <?= $r['status_pembayaran'] === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                                    <option value="refund" <?= $r['status_pembayaran'] === 'refund' ? 'selected' : '' ?>>Refund</option>
                                </select>
                            </td>
                            <td><?= $r['seed_position'] ?></td>
                            <td><?= htmlspecialchars($r['peringkat_akhir'] ?? '-') ?></td>
                            <td><span class="status-badge status-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                            <td class="action-cell">
                                <button class="btn-sm btn-delete" onclick="deleteCRUD('api/team_tournament.php', <?= $r['id'] ?>)">Hapus</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </main>
    <?php endif; ?>

    <script>
    // Tab switching
    function switchTab(tabName) {
        document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('tab-' + tabName).classList.add('active');
        event.target.classList.add('active');
    }

    // Toggle form visibility
    function toggleForm(formId) {
        const form = document.getElementById(formId);
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
    }

    // Generic CRUD Submit (POST)
    function submitCRUD(event, url, method, form) {
        event.preventDefault();
        const formData = new FormData(form);
        const data = {};
        formData.forEach((value, key) => {
            data[key] = isNaN(value) || value === '' ? value : Number(value);
        });

        fetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                alert(result.message);
                location.reload();
            } else {
                alert('Error: ' + (result.error || 'Gagal'));
            }
        })
        .catch(err => alert('Error: ' + err.message));
        return false;
    }

    // Generic DELETE
    function deleteCRUD(url, id) {
        if (!confirm('Yakin ingin menghapus data ini?')) return;
        fetch(url, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id })
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                alert(result.message);
                location.reload();
            } else {
                alert('Error: ' + (result.error || 'Gagal'));
            }
        })
        .catch(err => alert('Error: ' + err.message));
    }

    // Update payment status inline
    function updatePaymentStatus(id, status) {
        fetch('api/team_tournament.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, status_pembayaran: status, status: 'terdaftar' })
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                // Visual feedback
                event.target.style.borderColor = '#2ecc71';
                setTimeout(() => event.target.style.borderColor = '', 1500);
            }
        });
    }

    // Edit Game (populate form and switch to PUT)
    function editGame(game) {
        const formDiv = document.getElementById('formAddGame');
        formDiv.style.display = 'block';
        formDiv.querySelector('h3').textContent = 'Edit Game #' + game.id;
        const form = formDiv.querySelector('form');
        form.querySelector('[name="nama_game"]').value = game.nama_game;
        form.querySelector('[name="genre"]').value = game.genre || '';
        form.querySelector('[name="biaya_perorang"]').value = game.biaya_perorang || 0;
        form.querySelector('[name="logo"]').value = game.logo || '';
        form.querySelector('[name="deskripsi"]').value = game.deskripsi || '';
        form.onsubmit = function(e) {
            e.preventDefault();
            const formData = new FormData(form);
            const data = { id: game.id };
            formData.forEach((value, key) => data[key] = value);
            fetch('api/games.php', {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            }).then(r => r.json()).then(result => {
                if (result.success) { alert(result.message); location.reload(); }
                else alert('Error: ' + result.error);
            });
            return false;
        };
        formDiv.scrollIntoView({ behavior: 'smooth' });
    }

    // Edit Tournament
    function editTournament(t) {
        const formDiv = document.getElementById('formAddTournament');
        formDiv.style.display = 'block';
        formDiv.querySelector('h3').textContent = 'Edit Turnamen #' + t.id;
        const form = formDiv.querySelector('form');
        form.querySelector('[name="game_id"]').value = t.game_id;
        form.querySelector('[name="nama_turnamen"]').value = t.nama_turnamen;
        form.querySelector('[name="tanggal_mulai"]').value = t.tanggal_mulai || '';
        form.querySelector('[name="tanggal_selesai"]').value = t.tanggal_selesai || '';
        form.querySelector('[name="biaya_pendaftaran"]').value = t.biaya_pendaftaran || 0;
        form.querySelector('[name="total_hadiah"]').value = t.total_hadiah || 0;
        form.querySelector('[name="kuota_tim"]').value = t.kuota_tim || 16;
        form.querySelector('[name="status"]').value = t.status || 'pendaftaran';
        form.querySelector('[name="poster"]').value = t.poster || '';
        form.querySelector('[name="format"]').value = t.format || '';
        form.onsubmit = function(e) {
            e.preventDefault();
            const formData = new FormData(form);
            const data = { id: t.id };
            formData.forEach((value, key) => data[key] = isNaN(value) || value === '' ? value : Number(value));
            fetch('api/tournaments.php', {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            }).then(r => r.json()).then(result => {
                if (result.success) { alert(result.message); location.reload(); }
                else alert('Error: ' + result.error);
            });
            return false;
        };
        formDiv.scrollIntoView({ behavior: 'smooth' });
    }
    </script>
</body>
</html>
