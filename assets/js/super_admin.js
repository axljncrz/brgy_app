// Path: brgy_app/assets/js/super_admin.js

const SUPER_API = '/brgy_app/php/api/super_admin/'; // Base path for dashboard stats
const ADMIN_ACTION_API = '/brgy_app/php/api/super_admin/admin_action.php'; // For users/barangays

// ==========================================
// 1. INITIALIZATION
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    
    // A. Sidebar Toggle Logic
    const toggleBtn = document.querySelector('.toggle-btn');
    const sidebar = document.querySelector('.sidebar');
    
    if(toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
    }

    // B. Check which page we are on and load relevant data
    
    // Dashboard Page
    if(document.getElementById('totalUsers')) {
        loadDashboardStats();
    }

    // Manage Users Page
    if(document.getElementById('userTable')) {
        loadUsers();
    }

    // Manage Barangays Page
    if(document.getElementById('brgyTable')) {
        loadBarangays();
    }

    // Global Transactions Page
    if(document.getElementById('globalTxTable')) {
        loadTransactions();
    }

    // Audit Logs Page
    if(document.getElementById('logTable')) {
        loadLogs(1); // Load page 1
    }
});


// ==========================================
// 2. DASHBOARD STATS & CHARTS
// ==========================================
function loadDashboardStats() {
    fetch(SUPER_API + 'get_analytics.php')
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const data = res.data;

                // --- Update Text Cards ---
                document.getElementById('totalUsers').innerText = data.total_users;
                document.getElementById('totalBarangays').innerText = data.total_barangays;
                document.getElementById('newReservations').innerText = data.new_bookings_today;
                document.getElementById('totalRevenue').innerText = '₱' + data.total_revenue;
                
                // Update "Total Accounts" in Donut Chart center
                const totalAccounts = parseInt(data.total_users) + parseInt(data.total_barangays);
                if(document.getElementById('totalAccounts')) {
                    document.getElementById('totalAccounts').innerText = totalAccounts;
                }

                // --- Update Charts ---
                initCharts(data);
            }
        })
        .catch(err => console.error("Error loading dashboard:", err));
}

function initCharts(data) {
    // 1. Donut Chart (User Distribution)
    const ctx1 = document.getElementById('userDistributionChart');
    if (ctx1) {
        // FIX: Check if chart exists and destroy it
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
            options: { 
                responsive: true, 
                maintainAspectRatio: false, 
                plugins: { legend: { display: false } } 
            }
        });
    }

    // 2. Line Chart (Reservation Stats)
    const ctx2 = document.getElementById('reservationStatsChart');
    if (ctx2) {
        // FIX: Check if chart exists and destroy it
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
                plugins: { 
                    legend: { display: false },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
                    x: { grid: { display: false } }
                },
                interaction: { intersect: false, mode: 'index' }
            }
        });
    }
}


// ==========================================
// 3. USER MANAGEMENT
// ==========================================
function loadUsers() {
    fetch(ADMIN_ACTION_API + '?action=get_users')
    .then(r => r.json())
    .then(res => {
        const tbody = document.querySelector('#userTable tbody');
        if(!tbody) return;
        tbody.innerHTML = '';
        res.data.forEach(user => {
            const btnColor = user.account_status === 'active' ? 'btn-danger' : 'btn-primary';
            const btnText = user.account_status === 'active' ? 'Ban' : 'Activate';
            const newStatus = user.account_status === 'active' ? 'banned' : 'active';
            
            tbody.innerHTML += `
                <tr>
                    <td>${user.first_name} ${user.last_name}</td>
                    <td>${user.email}</td>
                    <td><span class="status-badge status-${user.account_status}">${user.account_status.toUpperCase()}</span></td>
                    <td>
                        <button onclick="toggleUserStatus(${user.user_id}, '${newStatus}')" class="${btnColor} btn-sm">${btnText}</button>
                        <button onclick="resetPassword(${user.user_id}, 'user')" class="btn-primary btn-sm" style="background-color:#f39c12;">Reset Pass</button>
                    </td>
                </tr>`;
        });
    });
}

async function toggleUserStatus(id, status) {
    if(!confirm(`Are you sure you want to set this user to ${status}?`)) return;
    const fd = new FormData(); fd.append('user_id', id); fd.append('status', status);
    await fetch(ADMIN_ACTION_API + '?action=toggle_user_status', { method: 'POST', body: fd });
    loadUsers();
}


// ==========================================
// 4. BARANGAY MANAGEMENT
// ==========================================
function loadBarangays() {
    fetch(ADMIN_ACTION_API + '?action=get_verified_barangays')
    .then(r => r.json())
    .then(res => {
        const tbody = document.querySelector('#brgyTable tbody');
        if(!tbody) return;
        tbody.innerHTML = '';
        res.data.forEach(b => {
            const btnColor = b.account_status === 'active' ? 'btn-danger' : 'btn-primary';
            const btnText = b.account_status === 'active' ? 'Suspend' : 'Activate';
            const newStatus = b.account_status === 'active' ? 'suspended' : 'active';

            tbody.innerHTML += `
                <tr>
                    <td>${b.barangay_name}</td>
                    <td>${b.captain_name}</td>
                    <td><span class="status-badge status-${b.account_status}">${b.account_status.toUpperCase()}</span></td>
                    <td>
                        <button onclick="toggleBrgyStatus(${b.barangay_id}, '${newStatus}')" class="${btnColor} btn-sm">${btnText}</button>
                        <button onclick="resetPassword(${b.barangay_id}, 'barangay')" class="btn-primary btn-sm" style="background-color:#f39c12;">Reset Pass</button>
                    </td>
                </tr>`;
        });
    });
}

async function toggleBrgyStatus(id, status) {
    if(!confirm(`Are you sure you want to set this barangay to ${status}?`)) return;
    const fd = new FormData(); fd.append('barangay_id', id); fd.append('status', status);
    await fetch(ADMIN_ACTION_API + '?action=toggle_barangay_status', { method: 'POST', body: fd });
    loadBarangays();
}


// ==========================================
// 5. GLOBAL TRANSACTIONS
// ==========================================
function loadTransactions() {
    fetch(ADMIN_ACTION_API + '?action=get_all_transactions')
    .then(r => r.json())
    .then(res => {
        const tbody = document.querySelector('#globalTxTable tbody');
        if(!tbody) return;
        tbody.innerHTML = '';
        if(res.data.length === 0) tbody.innerHTML = '<tr><td colspan="5">No transactions found.</td></tr>';
        
        res.data.forEach(t => {
            tbody.innerHTML += `
                <tr>
                    <td>${t.reservation_id}</td>
                    <td>${t.first_name} ${t.last_name}</td>
                    <td>${t.barangay_name}</td>
                    <td>${t.court_name}</td>
                    <td style="color:#27ae60; font-weight:bold;">P500.00</td>
                </tr>`;
        });
    });
}


// ==========================================
// 6. PASSWORD RESET LOGIC
// ==========================================
async function resetPassword(id, type) {
    if(!confirm(`Reset password for this ${type}?`)) return;

    const fd = new FormData();
    fd.append('id', id);
    fd.append('type', type);

    const res = await fetch('/brgy_app/php/api/super_admin/reset_password.php', {
        method: 'POST',
        body: fd
    });
    const data = await res.json();

    if(data.success) {
        alert(`SUCCESS!\nTemporary password: ${data.temp_pass}`);
    } else {
        alert(data.message);
    }
}


// ==========================================
// 7. AUDIT LOGS (Pagination)
// ==========================================
let currentPage = 1;

function loadLogs(page = 1) {
    currentPage = page;
    
    // Safe check for inputs in case we aren't on the logs page
    const searchInput = document.getElementById('logSearch');
    const roleInput = document.getElementById('logRole');
    
    const search = searchInput ? searchInput.value : '';
    const role = roleInput ? roleInput.value : '';

    const url = `${ADMIN_ACTION_API}?action=get_logs&page=${page}&search=${encodeURIComponent(search)}&role=${role}`;

    fetch(url)
    .then(r => r.json())
    .then(res => {
        const tbody = document.querySelector('#logTable tbody');
        if(!tbody) return;
        tbody.innerHTML = '';

        if (res.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:20px;">No logs found.</td></tr>';
            if(document.getElementById('pageInfo')) document.getElementById('pageInfo').innerText = "Page 0 of 0";
            return;
        }

        res.data.forEach(l => {
            tbody.innerHTML += `
                <tr>
                    <td>${l.created_at}</td>
                    <td><strong>${l.actor_role.toUpperCase()}</strong> (ID: ${l.actor_id})</td>
                    <td>${l.action_type}</td>
                    <td>${l.details}</td>
                </tr>`;
        });

        // Pagination UI
        const totalPages = res.pagination.total_pages;
        if(document.getElementById('pageInfo')) {
            document.getElementById('pageInfo').innerText = `Page ${page} of ${totalPages}`;
            document.getElementById('prevBtn').disabled = (page <= 1);
            document.getElementById('nextBtn').disabled = (page >= totalPages);
        }
    });
}

function changePage(direction) {
    loadLogs(currentPage + direction);
}