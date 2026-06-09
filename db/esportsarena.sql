-- EsportsArena Database
-- Schema + Seed Data

CREATE DATABASE IF NOT EXISTS esportsarena;
USE esportsarena;

-- 1. TABEL GAMES
CREATE TABLE IF NOT EXISTS games (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_game VARCHAR(100) NOT NULL,
    genre VARCHAR(50),
    biaya_perorang DECIMAL(12,2) DEFAULT 0,
    logo VARCHAR(255),
    deskripsi TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. TABEL TOURNAMENTS
CREATE TABLE IF NOT EXISTS tournaments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    game_id INT NOT NULL,
    nama_turnamen VARCHAR(150) NOT NULL,
    tanggal_mulai DATE,
    tanggal_selesai DATE,
    biaya_pendaftaran DECIMAL(12,2) DEFAULT 0,
    total_hadiah DECIMAL(15,2) DEFAULT 0,
    kuota_tim INT DEFAULT 16,
    poster VARCHAR(255),
    status ENUM('pendaftaran','berjalan','selesai') DEFAULT 'pendaftaran',
    format VARCHAR(50),
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. TABEL TEAMS
CREATE TABLE IF NOT EXISTS teams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_tim VARCHAR(100) NOT NULL,
    logo_tim VARCHAR(255),
    kapten_nama VARCHAR(100),
    region VARCHAR(100),
    email_kontak VARCHAR(100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. TABEL PLAYERS
CREATE TABLE IF NOT EXISTS players (
    id INT AUTO_INCREMENT PRIMARY KEY,
    team_id INT NOT NULL,
    nickname VARCHAR(50) NOT NULL,
    nama_asli VARCHAR(100),
    role VARCHAR(50),
    foto VARCHAR(255),
    discord_id VARCHAR(100),
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. TABEL TEAM_TOURNAMENT (Pivot Table)
CREATE TABLE IF NOT EXISTS team_tournament (
    id INT AUTO_INCREMENT PRIMARY KEY,
    team_id INT NOT NULL,
    tournament_id INT NOT NULL,
    tanggal_daftar DATETIME DEFAULT CURRENT_TIMESTAMP,
    status_pembayaran ENUM('pending','lunas','refund') DEFAULT 'pending',
    seed_position INT,
    peringkat_akhir VARCHAR(50),
    status ENUM('terdaftar','disqualified','selesai') DEFAULT 'terdaftar',
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. TABEL MATCHES
CREATE TABLE IF NOT EXISTS matches_ (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    team1_id INT NOT NULL,
    team2_id INT NOT NULL,
    ronde VARCHAR(50),
    jadwal DATETIME,
    skor_team1 INT DEFAULT 0,
    skor_team2 INT DEFAULT 0,
    status_pertandingan ENUM('mendatang','berjalan','selesai') DEFAULT 'mendatang',
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    FOREIGN KEY (team1_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (team2_id) REFERENCES teams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- SEED DATA

-- Games
INSERT INTO games (nama_game, genre, biaya_perorang, logo, deskripsi) VALUES
('Mobile Legends: Bang Bang', 'MOBA', 0, 'mlbb.png', 'Game MOBA mobile terpopuler di Asia Tenggara.'),
('PUBG Mobile', 'Battle Royale', 0, 'pubgm.png', 'Game battle royale mobile paling seru.'),
('Valorant', 'FPS Tactical', 0, 'valorant.png', 'Game FPS tactical 5v5 dari Riot Games.');

-- Tournaments
INSERT INTO tournaments (game_id, nama_turnamen, tanggal_mulai, tanggal_selesai, biaya_pendaftaran, total_hadiah, kuota_tim, poster, status, format) VALUES
(1, 'MLBB Community Cup 2026', '2026-07-01', '2026-07-15', 50000, 10000000, 32, 'https://images.unsplash.com/photo-1542751371-adc38448a05e?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80', 'pendaftaran', 'Single Elimination'),
(2, 'PUBGM Weekly Scrim', '2026-06-10', '2026-06-17', 0, 5000000, 16, 'pubg_poster.png', 'berjalan', 'Round Robin'),
(3, 'Valorant Radiant Series', '2026-08-01', '2026-08-20', 100000, 15000000, 16, 'https://images.unsplash.com/photo-1550745165-9bc0b252726f?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80', 'pendaftaran', 'Double Elimination');

-- Teams
INSERT INTO teams (nama_tim, logo_tim, kapten_nama, region, email_kontak) VALUES
('EVOS Legends', '#f39c12', 'JessNoLimit', 'Jakarta, ID', 'evos@esports.id'),
('RRQ Hoshi', '#e74c3c', 'Lemon', 'Jakarta, ID', 'rrq@esports.id'),
('ONIC Esports', '#9b59b6', 'CW', 'Bandung, ID', 'onic@esports.id'),
('Bigetron Alpha', '#e67e22', 'Zuxxy', 'Jakarta, ID', 'btr@esports.id');

-- Players
INSERT INTO players (team_id, nickname, nama_asli, role, foto, discord_id) VALUES
(1, 'JessNoLimit', 'Jess N.', 'Jungler', NULL, 'jess#1234'),
(1, 'Oura', 'Oura A.', 'EXP Lane', NULL, 'oura#5678'),
(1, 'Luminaire', 'Lumi S.', 'Mid Lane', NULL, 'lumi#9012'),
(2, 'Lemon', 'Lemon R.', 'Mid Lane', NULL, 'lemon#3456'),
(2, 'Alberttt', 'Albert Y.', 'Gold Lane', NULL, 'albert#7890'),
(2, 'Skylar', 'Skylar D.', 'Jungler', NULL, 'skylar#2345'),
(3, 'CW', 'CW K.', 'Roamer', NULL, 'cw#6789'),
(3, 'Kairi', 'Kairi M.', 'Jungler', NULL, 'kairi#0123'),
(3, 'Sanz', 'Sanz B.', 'EXP Lane', NULL, 'sanz#4567'),
(4, 'Zuxxy', 'Made B.', 'Assault', NULL, 'zuxxy#8901'),
(4, 'Luxxy', 'Made L.', 'Sniper', NULL, 'luxxy#2345'),
(4, 'Ryzen', 'Ryzen P.', 'Support', NULL, 'ryzen#6789');

-- Team Tournament (Pivot)
INSERT INTO team_tournament (team_id, tournament_id, status_pembayaran, seed_position, peringkat_akhir, status) VALUES
(1, 1, 'lunas', 1, NULL, 'terdaftar'),
(2, 1, 'lunas', 2, NULL, 'terdaftar'),
(3, 1, 'lunas', 3, NULL, 'terdaftar'),
(1, 2, 'lunas', 1, 'Juara 1', 'selesai'),
(2, 2, 'lunas', 2, 'Runner-up', 'selesai'),
(3, 2, 'lunas', 3, 'Juara 3', 'selesai'),
(4, 2, 'lunas', 4, 'Top 4', 'selesai');

-- Matches
INSERT INTO matches_ (tournament_id, team1_id, team2_id, ronde, jadwal, skor_team1, skor_team2, status_pertandingan) VALUES
(2, 1, 2, 'Grand Final', '2026-06-17 20:00:00', 3, 1, 'selesai'),
(2, 3, 4, 'Semifinal', '2026-06-15 19:00:00', 2, 1, 'selesai'),
(1, 1, 3, 'Semifinal', '2026-07-12 19:00:00', 0, 0, 'mendatang'),
(1, 2, 4, 'Semifinal', '2026-07-12 21:00:00', 0, 0, 'mendatang');
