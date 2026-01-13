// Path: brgy_app/assets/js/super_admin_master.js

const API_URL = '../../php/api/super_admin/admin_action.php';
let currentType = 'users'; // Default tab

// --- 1. Load Data on Start ---
document.addEventListener('DOMContentLoaded', () => {
    loadAccounts('users');
});

// --- 2. Switch Tabs ---
function switchTab(type) {
    currentType = type;
    
    // Update UI Buttons
    document.getElementById('btn-users').className = type === 'users' ? 'tab-btn active' : 'tab-btn';
    document.getElementById('btn-brgy').className = type === 'barangays' ? 'tab-btn active' : 'tab-btn';
    
    // Update Title & Headers
    document.getElementById('pageTitle').innerText = type === 'users' ? 'User Accounts' : 'Barangay Accounts';
    const thead = document.getElementById('tableHeaders');
    
    if (type === 'users') {
        thead.innerHTML = `<th>ID</th><th>Name</th><th>Email</th><th>Status</th><th>Actions</th>`;
    } else {
        thead.innerHTML = `<th>ID</th><th>Barangay</th><th>Captain</th><th>Email</th><th>Status</th><th>Actions</th>`;
    }

    loadAccounts(type);
}

// --- 3. Fetch Data ---
async function loadAccounts(type) {
    const tbody = document.getElementById('accountTable');
    tbody.innerHTML = '<tr><td colspan="5">Loading...</td></tr>';

    const fd = new FormData();
    fd.append('action', 'fetch_all_accounts'); // Matches your PHP
    fd.append('type', type);

    try {
        const res = await fetch(API_URL, { method: 'POST', body: fd });
        const resp = await res.json();

        tbody.innerHTML = '';
        if (resp.success && resp.data.length > 0) {
            resp.data.forEach(row => {
                let statusClass = `status-${row.account_status}`;
                let name1 = type === 'users' ? row.first_name : row.barangay_name;
                let name2 = type === 'users' ? row.last_name : row.captain_name;
                
                // BUTTON LOGIC
                let btnAction = '';
                if (row.account_status === 'archived') {
                    // Restore Button
                    btnAction = `<button onclick="toggleStatus(${row.id}, 'active')" class="btn-success btn-sm">♻️ Restore</button>`;
                } else {
                    // Archive Button
                    btnAction = `<button onclick="toggleStatus(${row.id}, 'archived')" class="btn-danger btn-sm">🗑️ Archive</button>`;
                }

                // TABLE ROW
                tbody.innerHTML += `
                    <tr style="opacity: ${row.account_status === 'archived' ? '0.6' : '1'}">
                        <td>${row.id}</td>
                        <td>${name1}</td>
                        <td>${type === 'users' ? name2 : name2}</td>
                        <td>${row.email}</td>
                        <td class="${statusClass}">${row.account_status.toUpperCase()}</td>
                        <td>
                            <button onclick="openEdit(${row.id}, '${name1}', '${name2}', '${row.email}')" class="btn-primary btn-sm">✏️ Edit</button>
                            ${btnAction}
                        </td>
                    </tr>
                `;
            });
        } else {
            tbody.innerHTML = '<tr><td colspan="5">No accounts found.</td></tr>';
        }
    } catch (err) {
        console.error(err);
        tbody.innerHTML = '<tr><td colspan="5">Error loading data.</td></tr>';
    }
}

// --- 4. Toggle Status (Archive/Restore) ---
async function toggleStatus(id, newStatus) {
    if(!confirm(`Are you sure you want to set status to ${newStatus.toUpperCase()}?`)) return;

    const fd = new FormData();
    fd.append('action', 'toggle_status');
    fd.append('type', currentType);
    fd.append('id', id);
    fd.append('status', newStatus);

    const res = await fetch(API_URL, { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message);
    if(data.success) loadAccounts(currentType);
}

// --- 5. Edit Modal Functions ---
function openEdit(id, val1, val2, email) {
    document.getElementById('editModal').style.display = 'flex';
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_type').value = currentType;
    
    // Set Labels based on type
    document.getElementById('lbl_name1').innerText = currentType === 'users' ? "First Name" : "Barangay Name";
    document.getElementById('lbl_name2').innerText = currentType === 'users' ? "Last Name" : "Captain Name";
    
    // Fill values
    document.getElementById('edit_name1').value = val1;
    document.getElementById('edit_name2').value = val2;
    document.getElementById('edit_email').value = email;
}

function closeModal() {
    document.getElementById('editModal').style.display = 'none';
}

async function saveChanges(e) {
    e.preventDefault();
    
    const fd = new FormData();
    fd.append('action', 'update_account_info');
    fd.append('type', currentType);
    fd.append('id', document.getElementById('edit_id').value);
    fd.append('email', document.getElementById('edit_email').value);
    
    if (currentType === 'users') {
        fd.append('first_name', document.getElementById('edit_name1').value);
        fd.append('last_name', document.getElementById('edit_name2').value);
    } else {
        fd.append('barangay_name', document.getElementById('edit_name1').value);
        fd.append('captain_name', document.getElementById('edit_name2').value);
    }

    const res = await fetch(API_URL, { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message);
    
    if(data.success) {
        closeModal();
        loadAccounts(currentType);
    }
}