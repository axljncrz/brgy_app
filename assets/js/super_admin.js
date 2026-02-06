// Path: brgy_app/assets/js/super_admin.js

const SUPER_API = '/brgy_app/php/api/super_admin/'; 
const ADMIN_ACTION_API = '/brgy_app/php/api/super_admin/admin_action.php'; 
const VERIFY_API = '/brgy_app/php/api/super_admin/verification_actions.php';

// ==========================================
// 1. INITIALIZATION & ROUTING
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    
    // Sidebar Toggle Logic
    const toggleBtn = document.querySelector('.toggle-btn');
    const sidebar = document.querySelector('.sidebar');
    
    if(toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
    }

    // Page-specific Data Loading
    if(document.getElementById('totalUsers')) {
        loadDashboardStats();
    }

    if(document.getElementById('userTable')) {
        loadUsers();
    }

    if(document.getElementById('brgyTable')) {
        loadBarangays();
    }

    if(document.getElementById('pendingBrgyTable')) {
        loadPendingBarangays();
    }

    if(document.getElementById('globalTxTable')) {
        loadTransactions();
    }

    if(document.getElementById('logTable')) {
        loadLogs(1); 
    }

    // Add Barangay Form Listener
    const addForm = document.getElementById('addBrgyForm');
    if (addForm) {
        addForm.addEventListener('submit', handleAddBarangay);
    }
});

// ==========================================
// 2. DASHBOARD ANALYTICS
// ==========================================
function loadDashboardStats() {
    fetch(SUPER_API + 'get_analytics.php')
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const data = res.data;
                document.getElementById('totalUsers').innerText = data.total_users;
                document.getElementById('totalBarangays').innerText = data.total_barangays;
                document.getElementById('newReservations').innerText = data.new_bookings_today;
                document.getElementById('totalRevenue').innerText = '₱' + data.total_revenue;
                
                const totalAccounts = parseInt(data.total_users) + parseInt(data.total_barangays);
                if(document.getElementById('totalAccounts')) {
                    document.getElementById('totalAccounts').innerText = totalAccounts;
                }

                initCharts(data);
            }
        })
        .catch(err => console.error("Error loading dashboard:", err));
}

function initCharts(data) {
    const ctx1 = document.getElementById('userDistributionChart');
    if (ctx1) {
        const existingChart1 = Chart.getChart(ctx1);
        if (existingChart1) existingChart1.destroy();

        new Chart(ctx1.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Users', 'Barangays'],
                datasets: [{
                    data: [data.total_users, data.total_barangays],
                    backgroundColor: ['#4e73df', '#1cc88a'],
                    borderWidth: 0,
                    cutout: '75%' 
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }

    const ctx2 = document.getElementById('reservationStatsChart');
    if (ctx2) {
        const existingChart2 = Chart.getChart(ctx2);
        if (existingChart2) existingChart2.destroy();

        const chartCtx = ctx2.getContext('2d');
        let gradient = chartCtx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(78, 115, 223, 0.2)'); 
        gradient.addColorStop(1, 'rgba(78, 115, 223, 0)');   

        new Chart(chartCtx, {
            type: 'line',
            data: {
                labels: data.chart_data.labels, 
                datasets: [
                    {
                        label: 'Bookings',
                        data: data.chart_data.bookings,
                        borderColor: '#4e73df',
                        backgroundColor: gradient,
                        fill: true,
                        tension: 0.4,
                        borderWidth: 3,
                        pointRadius: 3
                    },
                    {
                        label: 'Cancellations',
                        data: data.chart_data.cancellations,
                        borderColor: '#e74a3b',
                        borderWidth: 3,
                        tension: 0.4,
                        fill: false,
                        pointRadius: 3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { mode: 'index', intersect: false } },
                scales: {
                    y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
}

// ==========================================
// 3. ACCOUNT STATUS MANAGEMENT (BAN/ACTIVATE)
// ==========================================
async function toggleUserStatus(id, status) {
    if(!confirm(`Are you sure you want to set this user to ${status.toUpperCase()}?`)) return;

    const fd = new FormData();
    fd.append('action', 'toggle_status'); 
    fd.append('type', 'users');           
    fd.append('id', id);
    fd.append('status', status);

    const res = await fetch(ADMIN_ACTION_API, { method: 'POST', body: fd });
    const data = await res.json();
    
    if(data.success) {
        alert(data.message);
        loadUsers();
    } else {
        alert("Error: " + data.message);
    }
}

async function toggleBrgyStatus(id, status) {
    if(!confirm(`Are you sure you want to set this barangay to ${status.toUpperCase()}?`)) return;

    const fd = new FormData();
    fd.append('action', 'toggle_status');
    fd.append('type', 'barangays');
    fd.append('id', id);
    fd.append('status', status);

    const res = await fetch(ADMIN_ACTION_API, { method: 'POST', body: fd });
    const data = await res.json();
    
    if(data.success) {
        alert(data.message);
        loadBarangays();
    } else {
        alert("Error: " + data.message);
    }
}

// ==========================================
// 4. BARANGAY VERIFICATION SYSTEM
// ==========================================
function loadPendingBarangays() {
    fetch(`${VERIFY_API}?action=pending_list`)
    .then(r => r.json())
    .then(res => {
        const tbody = document.querySelector('#pendingBrgyTable tbody');
        if(!tbody) return;
        tbody.innerHTML = '';

        if(res.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">No pending requests.</td></tr>';
            return;
        }

        res.data.forEach(b => {
            const proofUrl = b.proof_document ? `../../uploads/${b.proof_document}` : '../../assets/images/no-image.png';
            tbody.innerHTML += `
                <tr>
                    <td>${b.created_at}</td>
                    <td>${b.barangay_name}</td>
                    <td>${b.captain_name}</td>
                    <td>
                        <img src="${proofUrl}" class="proof-img-thumb" 
                             onclick="viewProof('${proofUrl}')" 
                             onerror="this.src='../../assets/images/no-image.png'" alt="Proof">
                    </td>
                    <td>
                        <button onclick="verifyBrgy(${b.barangay_id})" class="btn-sm" style="background:#1cc88a; color:white; border:none;">Verify</button>
                        <button onclick="rejectBrgy(${b.barangay_id})" class="btn-sm" style="background:#e74a3b; color:white; border:none;">Reject</button>
                    </td>
                </tr>`;
        });
    });
}

async function verifyBrgy(id) {
    if(!confirm("Approve this barangay? This will allow them to login.")) return;
    const fd = new FormData();
    fd.append('barangay_id', id);

    const res = await fetch(`${VERIFY_API}?action=verify`, { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message);
    loadPendingBarangays();
    loadBarangays(); 
}

async function rejectBrgy(id) {
    if(!confirm("Reject this registration? Account will be archived.")) return;
    const fd = new FormData();
    fd.append('action', 'toggle_status');
    fd.append('type', 'barangays');
    fd.append('id', id);
    fd.append('status', 'archived');

    const res = await fetch(ADMIN_ACTION_API, { method: 'POST', body: fd });
    loadPendingBarangays();
}

// ==========================================
// 5. REGISTRATION & MODAL UTILS
// ==========================================
async function handleAddBarangay(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    
    // CHANGE: Point to the new SUPER ADMIN specific file
    const res = await fetch(SUPER_API + 'create_barangay.php', { method: 'POST', body: formData });
    const data = await res.json();
    
    if (data.success) {
        alert(data.message);
        closeAddModal();
        // We reload the "Active" list because Admin-created accounts are auto-verified
        loadBarangays(); 
    } else {
        alert("Creation failed: " + data.message);
    }
}

function openAddModal() { document.getElementById('addBrgyModal').style.display = 'flex'; }
function closeAddModal() { 
    document.getElementById('addBrgyModal').style.display = 'none'; 
    document.getElementById('addBrgyForm').reset();
}

function viewProof(url) {
    document.getElementById('fullProofImg').src = url;
    document.getElementById('proofModal').style.display = 'flex';
}
function closeProofModal() { document.getElementById('proofModal').style.display = 'none'; }

// ==========================================
// 6. GENERAL DATA LOADING
// ==========================================
function loadUsers() {
    fetch(ADMIN_ACTION_API + '?action=get_users')
    .then(r => r.json())
    .then(res => {
        const tbody = document.querySelector('#userTable tbody');
        if(!tbody) return;
        tbody.innerHTML = res.data.map(user => {
            const btnColor = user.account_status === 'active' ? 'btn-danger' : 'btn-primary';
            const btnText = user.account_status === 'active' ? 'Ban' : 'Activate';
            const nextStatus = user.account_status === 'active' ? 'banned' : 'active';
            return `<tr>
                <td>${user.first_name} ${user.last_name}</td>
                <td>${user.email}</td>
                <td><span class="status-badge status-${user.account_status}">${user.account_status.toUpperCase()}</span></td>
                <td>
                    <button onclick="toggleUserStatus(${user.user_id}, '${nextStatus}')" class="${btnColor} btn-sm">${btnText}</button>
                    <button onclick="resetPassword(${user.user_id}, 'user')" class="btn-sm" style="background:#f39c12; color:white; border:none;">Reset</button>
                </td>
            </tr>`;
        }).join('');
    });
}

function loadBarangays() {
    fetch(ADMIN_ACTION_API + '?action=get_verified_barangays')
    .then(r => r.json())
    .then(res => {
        const tbody = document.querySelector('#brgyTable tbody');
        if(!tbody) return;
        tbody.innerHTML = res.data.map(b => {
            const btnColor = b.account_status === 'active' ? 'btn-danger' : 'btn-primary';
            const btnText = b.account_status === 'active' ? 'Suspend' : 'Activate';
            const nextStatus = b.account_status === 'active' ? 'suspended' : 'active';
            return `<tr>
                <td>${b.barangay_name}</td>
                <td>${b.captain_name}</td>
                <td><span class="status-badge status-${b.account_status}">${b.account_status.toUpperCase()}</span></td>
                <td>
                    <button onclick="toggleBrgyStatus(${b.barangay_id}, '${nextStatus}')" class="${btnColor} btn-sm">${btnText}</button>
                    <button onclick="resetPassword(${b.barangay_id}, 'barangay')" class="btn-sm" style="background:#f39c12; color:white; border:none;">Reset</button>
                </td>
            </tr>`;
        }).join('');
    });
}

function loadTransactions() {
    fetch(ADMIN_ACTION_API + '?action=get_all_transactions')
    .then(r => r.json())
    .then(res => {
        const tbody = document.querySelector('#globalTxTable tbody');
        if(!tbody) return;
        tbody.innerHTML = res.data.length === 0 ? '<tr><td colspan="5">No transactions found.</td></tr>' : 
        res.data.map(t => `
            <tr>
                <td>${t.reservation_id}</td>
                <td>${t.first_name} ${t.last_name}</td>
                <td>${t.barangay_name}</td>
                <td>${t.court_name}</td>
                <td style="color:#27ae60; font-weight:bold;">P500.00</td>
            </tr>`).join('');
    });
}

async function resetPassword(id, type) {
    if(!confirm(`Reset password for this ${type}?`)) return;
    const fd = new FormData(); fd.append('id', id); fd.append('type', type);
    const res = await fetch('/brgy_app/php/api/super_admin/reset_password.php', { method: 'POST', body: fd });
    const data = await res.json();
    if(data.success) alert(`SUCCESS!\nTemporary password: ${data.temp_pass}`);
    else alert(data.message);
}

// ==========================================
// 7. AUDIT LOGS
// ==========================================
let currentPage = 1;
function loadLogs(page = 1) {
    currentPage = page;
    const search = document.getElementById('logSearch')?.value || '';
    const role = document.getElementById('logRole')?.value || '';
    const url = `${ADMIN_ACTION_API}?action=get_logs&page=${page}&search=${encodeURIComponent(search)}&role=${role}`;

    fetch(url)
    .then(r => r.json())
    .then(res => {
        const tbody = document.querySelector('#logTable tbody');
        if(!tbody) return;
        tbody.innerHTML = res.data.length === 0 ? '<tr><td colspan="4" style="text-align:center;">No logs found.</td></tr>' :
        res.data.map(l => `
            <tr>
                <td>${l.created_at}</td>
                <td><strong>${l.actor_role.toUpperCase()}</strong> (ID: ${l.actor_id})</td>
                <td>${l.action_type}</td>
                <td>${l.details}</td>
            </tr>`).join('');

        if(document.getElementById('pageInfo')) {
            document.getElementById('pageInfo').innerText = `Page ${page} of ${res.pagination.total_pages}`;
            document.getElementById('prevBtn').disabled = (page <= 1);
            document.getElementById('nextBtn').disabled = (page >= res.pagination.total_pages);
        }
    });
}

// ==========================================
// USER CREATION (MANAGE USERS)
// ==========================================

function openAddUserModal() {
    const modal = document.getElementById('addUserModal');
    if(modal) {
        modal.style.display = 'flex';
    } else {
        console.error("User Modal not found!");
    }
}

function closeAddUserModal() {
    document.getElementById('addUserModal').style.display = 'none';
    document.getElementById('addUserForm').reset();
}

// Listener for the Add User Form
document.addEventListener('DOMContentLoaded', () => {
    const addUserForm = document.getElementById('addUserForm');
    
    if (addUserForm) {
        addUserForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(addUserForm);
            
            // Use the dynamic path variable we set at the top of this file
            const res = await fetch(SUPER_API + "create_user.php", { 
                method: "POST", 
                body: formData 
            });
            
            const data = await res.json();
            alert(data.message);
            
            if (data.success) {
                closeAddUserModal();
                loadUsers(); // Refresh the user list
            }
        });
    }
});

function changePage(direction) { loadLogs(currentPage + direction); }