// MODAL FUNCTIONS
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

document.addEventListener('keydown', function(event) {
    if (event.key === "Escape") {
        document.querySelectorAll('.modal').forEach(modal => {
            if (modal.style.display === 'block') {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    }
});

// SMOOTH SCROLLING
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const targetId = this.getAttribute('href');
        if (targetId === '#') return;
        const targetElement = document.querySelector(targetId);
        if (targetElement) {
            const headerHeight = document.querySelector('.header').offsetHeight;
            const elementPosition = targetElement.getBoundingClientRect().top;
            const offsetPosition = elementPosition + window.pageYOffset - headerHeight;
            window.scrollTo({ top: offsetPosition, behavior: 'smooth' });
        }
    });
});

// HEADER SCROLL EFFECT
window.addEventListener('scroll', () => {
    const header = document.querySelector('.header');
    if (window.scrollY > 50) {
        header.style.backgroundColor = 'rgba(11, 12, 16, 0.98)';
        header.style.boxShadow = '0 2px 10px rgba(0, 0, 0, 0.5)';
    } else {
        header.style.backgroundColor = 'rgba(11, 12, 16, 0.85)';
        header.style.boxShadow = 'none';
    }
});

// TEMPORARY TEAM DATA (used between step 1 and step 2)
let pendingTeamData = {};
let playerCount = 2; // Kapten + 1 anggota awal

// FORM: DAFTAR TIM (Langkah 1)
document.getElementById('formRegisterTeam')?.addEventListener('submit', function(e) {
    e.preventDefault();
    pendingTeamData = {
        nama_tim: document.getElementById('regNamaTim').value,
        kapten_nama: document.getElementById('regKapten').value,
        region: document.getElementById('regRegion').value,
        email_kontak: document.getElementById('regEmail').value
    };
    closeModal('registerTeamModal');
    openModal('registerPlayerModal');
});

// DYNAMIC ADD PLAYER FIELDS
function addPlayerField() {
    playerCount++;
    const container = document.getElementById('playerFieldsContainer');
    const html = `
        <h3 style="color: var(--accent-alt); margin-bottom: 10px; margin-top: 25px; font-size: 1rem;">Anggota ${playerCount - 1}</h3>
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
    `;
    container.insertAdjacentHTML('beforeend', html);
}


 //FORM: DAFTAR PEMAIN (Langkah 2 → Simpan ke DB)

document.getElementById('formRegisterPlayers')?.addEventListener('submit', function(e) {
    e.preventDefault();

    const nicknames = document.querySelectorAll('.player-nickname');
    const roles = document.querySelectorAll('.player-role');
    const players = [];

    nicknames.forEach((input, index) => {
        players.push({
            nickname: input.value,
            role: roles[index].value,
            nama_asli: '',
            discord_id: ''
        });
    });

    // Kapten name = first player nickname jika kapten_nama kosong
    const payload = {
        ...pendingTeamData,
        players: players
    };

    fetch('api/teams.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            closeModal('registerPlayerModal');
            showNotification('Tim "' + pendingTeamData.nama_tim + '" berhasil didaftarkan!', 'success');
            // Reset form
            document.getElementById('formRegisterTeam').reset();
            document.getElementById('formRegisterPlayers').reset();
            // Reload halaman setelah 1.5 detik
            setTimeout(() => location.reload(), 1500);
        } else {
            showNotification(data.error || 'Gagal mendaftarkan tim.', 'error');
        }
    })
    .catch(err => {
        showNotification('Error: ' + err.message, 'error');
    });
});

// JOIN TURNAMEN: Buka modal dengan data turnamen
function openJoinTournament(tournamentId, nama, biaya, sisaKuota) {
    document.getElementById('joinTournamentId').value = tournamentId;
    document.getElementById('joinTournamentSummary').innerHTML = `
        <h3>${nama}</h3>
        <p>Biaya Pendaftaran: <strong class="text-neon">${biaya}</strong></p>
        <p style="font-size: 0.85rem; color: #aaa; margin-top: 5px;">Sisa Kuota: ${sisaKuota} Tim</p>
    `;
    openModal('joinTournamentModal');
}

// FORM: JOIN TURNAMEN → Simpan ke DB
document.getElementById('formJoinTournament')?.addEventListener('submit', function(e) {
    e.preventDefault();

    const tournamentId = document.getElementById('joinTournamentId').value;
    const teamId = document.getElementById('joinTeamSelect').value;

    fetch('api/team_tournament.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            team_id: parseInt(teamId),
            tournament_id: parseInt(tournamentId)
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            closeModal('joinTournamentModal');
            // Tampilkan modal pembayaran
            document.getElementById('paymentRecordId').value = data.id;
            document.getElementById('paymentDetails').innerHTML = `
                <h3>Pendaftaran Berhasil!</h3>
                <p>Status pembayaran: <strong style="color: #f1c40f;">PENDING</strong></p>
                <p style="font-size: 0.85rem; color: #aaa; margin-top: 5px;">Silakan selesaikan pembayaran untuk mengonfirmasi slot tim Anda.</p>
            `;
            openModal('paymentModal');
        } else {
            showNotification(data.error || 'Gagal mendaftar turnamen.', 'error');
        }
    })
    .catch(err => {
        showNotification('Error: ' + err.message, 'error');
    });
});

// FORM: KONFIRMASI PEMBAYARAN
document.getElementById('formPayment')?.addEventListener('submit', function(e) {
    e.preventDefault();

    const recordId = document.getElementById('paymentRecordId').value;

    fetch('api/team_tournament.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            id: parseInt(recordId),
            status_pembayaran: 'lunas',
            status: 'terdaftar'
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            closeModal('paymentModal');
            showNotification('Pembayaran berhasil dikonfirmasi! Tim Anda terdaftar.', 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showNotification(data.error || 'Gagal konfirmasi pembayaran.', 'error');
        }
    })
    .catch(err => {
        showNotification('Error: ' + err.message, 'error');
    });
});

// LOAD TEAM PROFILE (AJAX)
function loadTeamProfile(teamId) {
    const container = document.getElementById('teamProfileContent');
    container.innerHTML = '<p style="text-align:center; color: var(--text-muted);">Memuat data tim...</p>';
    openModal('teamProfileModal');

    fetch('api/teams.php?id=' + teamId)
    .then(res => res.json())
    .then(team => {
        if (team.error) {
            container.innerHTML = '<p style="color: #e74c3c;">Tim tidak ditemukan.</p>';
            return;
        }

        // Build initials
        const initials = team.nama_tim.split(' ').map(w => w[0]).join('').substring(0, 3).toUpperCase();

        let playersHtml = '';
        if (team.players && team.players.length > 0) {
            team.players.forEach((p, i) => {
                const isKapten = (p.nickname === team.kapten_nama || i === 0) ? ' (Kapten)' : '';
                playersHtml += `
                    <li>
                        <div class="player-info">
                            <strong>${escapeHtml(p.nickname)}${isKapten}</strong>
                            <span>Role: ${escapeHtml(p.role)}</span>
                        </div>
                    </li>
                `;
            });
        } else {
            playersHtml = '<li style="color: var(--text-muted);">Belum ada pemain terdaftar.</li>';
        }

        container.innerHTML = `
            <div class="team-profile-header">
                <div class="team-logo-large" style="background-color: ${escapeHtml(team.logo_tim || '#0059FF')};">${initials}</div>
                <h2>${escapeHtml(team.nama_tim)}</h2>
                <p>Kapten: ${escapeHtml(team.kapten_nama)} | Region: ${escapeHtml(team.region)}</p>
            </div>
            <div class="team-roster">
                <h3>Roster Pemain</h3>
                <ul class="player-list">${playersHtml}</ul>
            </div>
        `;
    })
    .catch(err => {
        container.innerHTML = '<p style="color: #e74c3c;">Gagal memuat data: ' + err.message + '</p>';
    });
}

// NOTIFICATION TOAST
function showNotification(message, type = 'success') {
    // Remove existing notification
    const existing = document.querySelector('.toast-notification');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    toast.style.cssText = `
        position: fixed;
        top: 100px;
        right: 20px;
        padding: 18px 28px;
        border-radius: 8px;
        font-family: 'Inter', sans-serif;
        font-weight: 600;
        font-size: 0.95rem;
        z-index: 9999;
        animation: slideIn 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        max-width: 400px;
    `;

    if (type === 'success') {
        toast.style.backgroundColor = '#1a3a2a';
        toast.style.color = '#2ecc71';
        toast.style.border = '1px solid #2ecc71';
    } else {
        toast.style.backgroundColor = '#3a1a1a';
        toast.style.color = '#e74c3c';
        toast.style.border = '1px solid #e74c3c';
    }

    toast.textContent = message;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100px)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// UTILITY
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(text));
    return div.innerHTML;
}

// Add slideIn animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { opacity: 0; transform: translateX(100px); }
        to { opacity: 1; transform: translateX(0); }
    }
`;
document.head.appendChild(style);
