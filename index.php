<?php
require_once __DIR__ . '/config/database.php';

// --- QUERY DATA DARI DATABASE ---

// Turnamen + Game
$stmtTournaments = $pdo->query("
    SELECT t.*, g.nama_game 
    FROM tournaments t 
    JOIN games g ON t.game_id = g.id 
    ORDER BY t.status ASC, t.id DESC
");
$tournaments = $stmtTournaments->fetchAll();

// Hitung sisa kuota per turnamen
foreach ($tournaments as &$t) {
    $stmtCount = $pdo->prepare("SELECT COUNT(*) as terdaftar FROM team_tournament WHERE tournament_id = ? AND status_pembayaran = 'lunas'");
    $stmtCount->execute([$t['id']]);
    $count = $stmtCount->fetch();
    $t['tim_terdaftar'] = (int)$count['terdaftar'];
    $t['sisa_kuota'] = $t['kuota_tim'] - $t['tim_terdaftar'];
}
unset($t);

// Matches + Nama Tim
$stmtMatches = $pdo->query("
    SELECT m.*, 
        t1.nama_tim as team1_nama, t1.logo_tim as team1_logo,
        t2.nama_tim as team2_nama, t2.logo_tim as team2_logo
    FROM matches_ m
    JOIN teams t1 ON m.team1_id = t1.id
    JOIN teams t2 ON m.team2_id = t2.id
    ORDER BY m.status_pertandingan ASC, m.jadwal DESC
");
$matches = $stmtMatches->fetchAll();

// Leaderboard - Tim dengan peringkat terbaik
$stmtLeaderboard = $pdo->query("
    SELECT t.id, t.nama_tim, t.logo_tim, t.region, tt.peringkat_akhir
    FROM team_tournament tt
    JOIN teams t ON tt.team_id = t.id
    WHERE tt.peringkat_akhir IS NOT NULL
    ORDER BY 
        CASE tt.peringkat_akhir
            WHEN 'Juara 1' THEN 1
            WHEN 'Runner-up' THEN 2
            WHEN 'Juara 3' THEN 3
            ELSE 4
        END ASC
    LIMIT 5
");
$leaderboard = $stmtLeaderboard->fetchAll();

// Semua tim (untuk dropdown)
$stmtAllTeams = $pdo->query("SELECT id, nama_tim FROM teams ORDER BY nama_tim ASC");
$allTeams = $stmtAllTeams->fetchAll();

// Helper: format angka rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Helper: singkatan nama tim untuk logo
function teamInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $w) {
        $initials .= strtoupper(substr($w, 0, 1));
    }
    return substr($initials, 0, 3);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NexusArena | Platform Manajemen Turnamen Esports</title>
    <meta name="description" content="Platform manajemen turnamen esports terlengkap. Daftarkan timmu, ikuti turnamen bergengsi, dan jadilah juara!">
    <link rel="stylesheet" href="styles.css?v=2">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- 1. Header -->
    <header class="header">
        <div class="container header-container">
            <div class="logo">
                <h1>Nexus<span class="text-neon">Arena</span></h1>
            </div>
            <nav class="nav">
                <ul>
                    <li><a href="#tournaments">Tournaments</a></li>
                    <li><a href="#matches">Matches</a></li>
                    <li><a href="#teams">Teams</a></li>
                </ul>
            </nav>
            <div class="header-cta">
                <button class="btn btn-outline" onclick="openModal('registerTeamModal')">Daftar Tim</button>
                <a href="admin.php" class="btn btn-primary">Admin Panel</a>
            </div>
        </div>
    </header>

    <!-- 2. Hero Section -->
    <section class="hero">
        <div class="hero-overlay"></div>
        <div class="container hero-content">
            <h2 class="headline">Buktikan Nyalimu di <span class="text-neon">Arena!</span></h2>
            <p class="sub-headline">Platform manajemen turnamen esports terlengkap. Daftarkan timmu, ikuti turnamen bergengsi, dan jadilah juara di berbagai kompetisi bergengsi!</p>
            <button class="btn btn-primary btn-large" onclick="openModal('registerTeamModal')">Daftarkan Timmu Sekarang</button>
        </div>
    </section>

    <!-- 3. Section: Tournaments (DINAMIS dari DB) -->

     //judul
    <section id="tournaments" class="section">
        <div class="container">
            <h2 class="section-title">Turnamen <span class="text-neon">Berjalan & Mendatang</span></h2>
            <div class="card-grid">
                <?php if (empty($tournaments)): ?>
                    <p style="text-align:center; color: var(--text-muted); grid-column: 1/-1;">Belum ada turnamen.</p>
                <?php else: ?>
                    <?php foreach ($tournaments as $t): ?>
                    <div class="card tournament-card">

                        //gambar dan bagde

                        <div class="card-image">
                            <img src="<?= htmlspecialchars($t['poster'] ?: 'https://images.unsplash.com/photo-1542751371-adc38448a05e?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80') ?>" alt="<?= htmlspecialchars($t['nama_turnamen']) ?>">
                            <?php if ($t['status'] === 'pendaftaran'): ?>
                                <span class="badge badge-open">Pendaftaran Buka</span>
                            <?php elseif ($t['status'] === 'berjalan'): ?>
                                <span class="badge badge-ongoing">Berjalan</span>
                            <?php else: ?>
                                <span class="badge" style="background:#555;color:#fff;">Selesai</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-content">
                            <div class="game-name"><?= htmlspecialchars($t['nama_game']) ?></div>
                            <h3 class="tournament-title"><?= htmlspecialchars($t['nama_turnamen']) ?></h3>
                            <div class="tournament-info">
                                <div class="info-item">
                                    <span class="info-label">Total Hadiah</span>
                                    <span class="info-value text-neon"><?= formatRupiah($t['total_hadiah']) ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Biaya Slot</span>
                                    <span class="info-value"><?= $t['biaya_pendaftaran'] > 0 ? formatRupiah($t['biaya_pendaftaran']) : 'Gratis' ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Sisa Kuota</span>
                                    <span class="info-value"><?= $t['sisa_kuota'] <= 0 ? 'Penuh' : $t['sisa_kuota'] . ' / ' . $t['kuota_tim'] . ' Tim' ?></span>
                                </div>
                            </div>
                            <?php if ($t['status'] === 'pendaftaran' && $t['sisa_kuota'] > 0): ?>
                                <button class="btn btn-outline btn-full glow-hover" onclick="openJoinTournament(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['nama_turnamen'])) ?>', '<?= formatRupiah($t['biaya_pendaftaran']) ?>', <?= $t['sisa_kuota'] ?>)">Detail & Join</button>
                            <?php else: ?>
                                <button class="btn btn-outline btn-full btn-disabled" disabled>Detail & Join</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 4. Section: Matches (DINAMIS dari DB) -->
    <section id="matches" class="section section-dark">
        <div class="container">
            <h2 class="section-title">Jadwal & Hasil <span class="text-neon">Pertandingan</span></h2>
            <div class="match-list">
                <?php if (empty($matches)): ?>
                    <p style="text-align:center; color: var(--text-muted);">Belum ada pertandingan.</p>
                <?php else: ?>
                    <?php foreach ($matches as $m): ?>
                    <div class="match-card">
                        <div class="match-team team-left">
                            <div class="team-logo" style="background-color: <?= htmlspecialchars($m['team1_logo']) ?>;"><?= teamInitials($m['team1_nama']) ?></div>
                            <span class="team-name" onclick="loadTeamProfile(<?= $m['team1_id'] ?>)"><?= htmlspecialchars($m['team1_nama']) ?></span>
                        </div>
                        <div class="match-center">
                            <div class="match-round badge-round"><?= htmlspecialchars($m['ronde']) ?></div>
                            <?php if ($m['status_pertandingan'] === 'selesai'): ?>
                                <div class="match-score text-neon"><?= $m['skor_team1'] ?> - <?= $m['skor_team2'] ?></div>
                                <div class="match-status status-done">Selesai</div>
                            <?php else: ?>
                                <div class="match-time"><?= date('H:i', strtotime($m['jadwal'])) ?> WIB</div>
                                <div class="match-status status-upcoming">Mendatang</div>
                            <?php endif; ?>
                        </div>
                        <div class="match-team team-right">
                            <span class="team-name" onclick="loadTeamProfile(<?= $m['team2_id'] ?>)"><?= htmlspecialchars($m['team2_nama']) ?></span>
                            <div class="team-logo" style="background-color: <?= htmlspecialchars($m['team2_logo']) ?>;"><?= teamInitials($m['team2_nama']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 5. Section: Leaderboard (DINAMIS dari DB) -->
    <section id="teams" class="section">
        <div class="container">
            <h2 class="section-title">Top Teams <span class="text-neon">Leaderboard</span></h2>
            <div class="table-responsive">
                <table class="leaderboard-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Nama Tim</th>
                            <th>Region</th>
                            <th>Peringkat Akhir (Terbaru)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($leaderboard)): ?>
                            <tr><td colspan="4" style="text-align:center; color: var(--text-muted);">Belum ada data.</td></tr>
                        <?php else: ?>
                            <?php foreach ($leaderboard as $i => $lb): ?>
                            <tr>
                                <td class="rank rank-<?= $i + 1 ?>">#<?= $i + 1 ?></td>
                                <td class="team-name-cell" onclick="loadTeamProfile(<?= $lb['id'] ?>)">
                                    <div class="team-logo-small" style="background-color: <?= htmlspecialchars($lb['logo_tim']) ?>;"></div>
                                    <?= htmlspecialchars($lb['nama_tim']) ?>
                                </td>
                                <td><?= htmlspecialchars($lb['region']) ?></td>
                                <td>
                                    <?php
                                    $badgeClass = 'badge-3rd';
                                    if ($lb['peringkat_akhir'] === 'Juara 1') $badgeClass = 'badge-1st';
                                    elseif ($lb['peringkat_akhir'] === 'Runner-up') $badgeClass = 'badge-2nd';
                                    ?>
                                    <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($lb['peringkat_akhir']) ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="logo">
                <h2>Esports<span class="text-neon">Arena</span></h2>
            </div>
            <p>&copy; 2026 EsportsArena. Platform Manajemen Kompetisi E-Sports. All rights reserved.</p>
        </div>
    </footer>

    <!-- ==================== MODALS ==================== -->

    <!-- Modal Profil Tim (diisi via AJAX) -->
    <div class="modal" id="teamProfileModal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('teamProfileModal')">&times;</span>
            <div id="teamProfileContent">
                <p style="text-align:center; color: var(--text-muted);">Memuat data tim...</p>
            </div>
        </div>
    </div>

    <!-- Modal Daftar Tim (Langkah 1) -->
    <div class="modal" id="registerTeamModal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('registerTeamModal')">&times;</span>
            <h2>Daftar Tim (Langkah 1)</h2>
            <form class="custom-form" id="formRegisterTeam">
                <div class="form-group">
                    <label>Nama Tim</label>
                    <input type="text" id="regNamaTim" placeholder="Masukkan nama tim" required>
                </div>
                <div class="form-group">
                    <label>Nama Kapten</label>
                    <input type="text" id="regKapten" placeholder="Nama kapten tim" required>
                </div>
                <div class="form-group">
                    <label>Region</label>
                    <input type="text" id="regRegion" placeholder="Contoh: Jakarta, ID" required>
                </div>
                <div class="form-group">
                    <label>Email Kontak</label>
                    <input type="email" id="regEmail" placeholder="email@domain.com" required>
                </div>
                <button type="submit" class="btn btn-primary btn-full cta-glow">Lanjut Isi Data Pemain</button>
            </form>
        </div>
    </div>

    <!-- Modal Daftar Pemain (Langkah 2) -->
    <div class="modal" id="registerPlayerModal">
        <div class="modal-content" style="max-height: 90vh; overflow-y: auto;">
            <span class="close" onclick="closeModal('registerPlayerModal')">&times;</span>
            <h2>Data Pemain (Langkah 2)</h2>
            <p style="color: var(--text-muted); margin-bottom: 20px; font-size: 0.9rem;">Masukkan data anggota tim.</p>
            <form class="custom-form" id="formRegisterPlayers">
                <div id="playerFieldsContainer">
                    <!-- Kapten -->
                    <h3 style="color: var(--accent-alt); margin-bottom: 10px; font-size: 1rem;">Kapten Tim</h3>
                    <div class="form-group" style="margin-bottom: 15px;">
                        <input type="text" class="player-nickname" placeholder="Nickname Kapten" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 15px;">
                        <select class="player-role" required>
                            <option value="" disabled selected>Pilih Role...</option>
                            <optgroup label="MOBA (Mobile Legends / Wild Rift)">
                                <option>Jungler</option>
                                <option>Roamer / Support</option>
                                <option>Midlaner</option>
                                <option>Gold Laner</option>
                                <option>EXP Laner</option>
                            </optgroup>
                            <optgroup label="FPS (Valorant / CS:GO / PB)">
                                <option>Duelist / Entry Fragger</option>
                                <option>Initiator / Support</option>
                                <option>Sentinel / Anchor</option>
                                <option>Controller / Smoker</option>
                                <option>Sniper / Awper</option>
                                <option>In-Game Leader (IGL)</option>
                            </optgroup>
                        </select>
                    </div>
                    <!-- Anggota 1 -->
                    <h3 style="color: var(--accent-alt); margin-bottom: 10px; margin-top: 25px; font-size: 1rem;">Anggota 1</h3>
                    <div class="form-group" style="margin-bottom: 15px;">
                        <input type="text" class="player-nickname" placeholder="Nickname Anggota" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 15px;">
                        <select class="player-role" required>
                            <option value="" disabled selected>Pilih Role...</option>
                            <optgroup label="MOBA (Mobile Legends / Wild Rift)">
                                <option>Jungler</option>
                                <option>Roamer / Support</option>
                                <option>Midlaner</option>
                                <option>Gold Laner</option>
                                <option>EXP Laner</option>
                            </optgroup>
                            <optgroup label="FPS (Valorant / CS:GO / PB)">
                                <option>Duelist / Entry Fragger</option>
                                <option>Initiator / Support</option>
                                <option>Sentinel / Anchor</option>
                                <option>Controller / Smoker</option>
                                <option>Sniper / Awper</option>
                                <option>In-Game Leader (IGL)</option>
                            </optgroup>
                        </select>
                    </div>
                </div>

                <button type="button" class="btn btn-outline btn-full" style="margin-bottom: 20px;" onclick="addPlayerField()">+ Tambah Anggota Lainnya</button>
                <button type="submit" class="btn btn-primary btn-full cta-glow">Selesai & Daftarkan Tim</button>
            </form>
        </div>
    </div>

    <!-- Modal Ikut Turnamen -->
    <div class="modal" id="joinTournamentModal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('joinTournamentModal')">&times;</span>
            <h2>Ikuti Turnamen</h2>
            <div class="tournament-summary" id="joinTournamentSummary">
                <!-- Diisi via JS -->
            </div>
            <form class="custom-form" id="formJoinTournament">
                <input type="hidden" id="joinTournamentId">
                <div class="form-group">
                    <label>Pilih Tim Anda</label>
                    <select id="joinTeamSelect" required>
                        <option value="" disabled selected>Pilih Tim Terdaftar...</option>
                        <?php foreach ($allTeams as $team): ?>
                            <option value="<?= $team['id'] ?>"><?= htmlspecialchars($team['nama_tim']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-full cta-glow">Lanjut ke Pembayaran</button>
            </form>
        </div>
    </div>

    <!-- Modal Pembayaran -->
    <div class="modal" id="paymentModal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('paymentModal')">&times;</span>
            <h2>Konfirmasi Pembayaran</h2>
            <div id="paymentDetails" class="tournament-summary">
                <!-- Diisi via JS -->
            </div>
            <form class="custom-form" id="formPayment">
                <input type="hidden" id="paymentRecordId">
                <div class="form-group">
                    <label>Metode Pembayaran</label>
                    <select required>
                        <option value="transfer">Transfer Bank</option>
                        <option value="ewallet">E-Wallet (OVO/GoPay/Dana)</option>
                        <option value="qris">QRIS</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-full cta-glow">Konfirmasi & Bayar</button>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>
