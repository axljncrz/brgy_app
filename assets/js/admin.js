// ==========================================
// 1. CONFIGURATION
// ==========================================
const ADMIN_API_ROOT = '/brgy_app/php/api/admin/';

// ==========================================
// 2. DASHBOARD & STATS
// ==========================================
function loadStats() {
    // Only run if stats elements exist on the page
    if (!document.getElementById('totalCourts')) return;

    fetch(ADMIN_API_ROOT + 'get_stats.php')
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                document.getElementById('totalCourts').innerText = res.data.total_courts;
                document.getElementById('pendingRes').innerText = res.data.pending_reservations;
                document.getElementById('activeRes').innerText = res.data.approved_reservations;
            }
        })
        .catch(err => console.error("Stats Error:", err));
}

// ==========================================
// 3. MANAGE COURTS (Display Cards)
// ==========================================
function loadMyCourts() {
    // Target the DIV container (for Grid)
    const container = document.getElementById("courtsContainer");
    
    // Safety check: stop if we aren't on the courts page
    if (!container) return; 

    container.innerHTML = "<p>Loading your courts...</p>";

    fetch(ADMIN_API_ROOT + 'get_my_courts.php')
        .then(r => r.json())
        .then(res => {
            container.innerHTML = ""; // Clear loader
            
            // A. ADD THE "ADD NEW" CARD FIRST
            container.innerHTML += `
                <a href="add_court.html" class="add-court-card">
                    <div class="add-content">
                        <span class="plus-icon">+</span>
                        <span class="add-text">Add a new court</span>
                    </div>
                </a>
            `;

            if (res.success && res.data && res.data.length > 0) {
                res.data.forEach(court => {
                    // B. Image Logic (Use Local Placeholder)
                    const imgSource = court.court_image 
                        ? `/brgy_app/uploads/courts/${court.court_image}` 
                        : '/brgy_app/assets/images/placeholder.png'; 

                    // C. Generate the Card HTML
                    container.innerHTML += `
                        <div class="court-card">
                            
                            <div class="card-image-container">
                                <img src="${imgSource}" alt="${court.court_name}" onerror="this.src='/brgy_app/assets/images/placeholder.png'">
                            </div>
                            
                            <div class="card-details">
                                <h3 class="court-name">${court.court_name}</h3>
                                <p class="court-desc">${court.description}</p>
                            </div>

                            <div class="card-actions">
                                <button class="btn-pill btn-edit" onclick="openEditModal(${court.court_id})">Edit</button>
                                <button class="btn-pill btn-delete" onclick="deleteCourt(${court.court_id})">Delete</button>
                            </div>

                        </div>
                    `;
                });
            }
        })
        .catch(err => {
            console.error(err);
            container.innerHTML = "<p style='color:red;'>Error loading courts. Check console.</p>";
        });
}

// ==========================================
// 4. ADD NEW COURT (Form Handler)
// ==========================================
async function addCourt(event) {
    event.preventDefault(); // Stop page reload
    const form = document.getElementById('addCourtForm');
    const fd = new FormData(form);

    try {
        const res = await fetch(ADMIN_API_ROOT + 'court_action.php?action=add', {
            method: 'POST',
            body: fd
        });
        const data = await res.json();
        
        alert(data.message);
        if (data.success) {
            window.location.href = "courts.html"; // Redirect back to list
        }
    } catch (err) {
        console.error("Add Court Error:", err);
        alert("Failed to add court.");
    }
}

// ==========================================
// 5. DELETE COURT
// ==========================================
async function deleteCourt(id) {
    if(!confirm("Are you sure? This will delete all history for this court.")) return;
    
    const fd = new FormData();
    fd.append('court_id', id);
    fd.append('action', 'delete');

    try {
        const res = await fetch(ADMIN_API_ROOT + 'court_action.php?action=delete', {
            method: 'POST',
            body: fd
        });
        const data = await res.json();
        alert(data.message);
        if (data.success) loadMyCourts(); // Refresh list
    } catch (err) {
        console.error("Delete Error:", err);
        alert("Failed to delete.");
    }
}

// ==========================================
// 6. MANAGE RESERVATIONS (Table View)
// ==========================================
function loadReservations() {
    const tableBody = document.querySelector("#resTable tbody");
    if (!tableBody) return;

    fetch(ADMIN_API_ROOT + 'get_reservations.php')
        .then(r => r.json())
        .then(res => {
            tableBody.innerHTML = "";
            if (res.success && res.data.length > 0) {
                res.data.forEach(item => {
                    let statusLower = item.status.toLowerCase();
                    let paymentLower = item.payment_status ? item.payment_status.toLowerCase() : 'unpaid';
                    let statusColor = statusLower === 'pending' ? 'orange' : (statusLower === 'approved' ? 'green' : 'red');
                    
                    let actionButtons = '';
                    
                    // A. Pending -> Approve/Reject
                    if (statusLower === 'pending') {
                        actionButtons = `
                            <button class="btn-success btn-sm" onclick="updateStatus(${item.reservation_id}, 'approved')">Approve</button>
                            <button class="btn-danger btn-sm" onclick="rejectReservation(${item.reservation_id})">Reject</button>
                        `;
                    } 
                    // B. Refund Requested -> Process Refund
                    else if (paymentLower === 'refund_requested') {
                        actionButtons = `
                            <div style="background: #fff3cd; padding: 5px; border: 1px solid #ffeeba;">
                                <strong style="color:#856404; font-size:11px;">Refund Requested</strong>
                                <form onsubmit="processRefund(event, ${item.reservation_id})">
                                    <input type="file" id="proof_${item.reservation_id}" required style="font-size:11px; width:100%;">
                                    <button type="submit" style="font-size:11px; margin-top:2px;">Upload Proof</button>
                                </form>
                            </div>
                        `;
                    }
                    // C. Approved & Paid -> Admin Cancel & Refund (NEW)
                    else if (statusLower === 'approved' && paymentLower === 'paid') {
                        actionButtons = `
                            <button class="btn-danger btn-sm" onclick="openAdminRefundModal(${item.reservation_id})">Cancel & Refund</button>
                        `;
                    }
                    // D. Approved & Unpaid -> Admin Cancel Only (NEW)
                    else if (statusLower === 'approved' && paymentLower === 'unpaid') {
                         actionButtons = `
                            <button class="btn-danger btn-sm" onclick="adminCancel(${item.reservation_id})">Cancel</button>
                        `;
                    }
                    // E. Refunded
                    else if (paymentLower === 'refunded') {
                        actionButtons = `<span style="color:green; font-weight:bold;">Refunded ✅</span>`;
                    }
                    else {
                        actionButtons = `<span style="color:gray;">${item.status.toUpperCase()}</span>`;
                    }

                    tableBody.innerHTML += `
                        <tr>
                            <td>#${item.reservation_id}</td>
                            <td>${item.first_name} ${item.last_name}</td>
                            <td>${item.court_name}</td>
                            <td>${item.reservation_date}<br><small>${item.start_time} - ${item.end_time}</small></td>
                            <td style="color:${statusColor}; font-weight:bold">${item.status.toUpperCase()}</td>
                            <td>${actionButtons}</td>
                        </tr>
                    `;
                });
            } else {
                tableBody.innerHTML = "<tr><td colspan='6'>No reservations found.</td></tr>";
            }
        });
}

// --- Reservation Actions ---

// 1. Approve
async function updateStatus(id, status) {
    const fd = new FormData();
    fd.append('reservation_id', id);
    fd.append('status', status);

    const res = await fetch(ADMIN_API_ROOT + 'reservation_manage.php', { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message);
    if(data.success) loadReservations();
}

// 2. Reject
async function rejectReservation(id) {
    const reason = prompt("Enter reason for rejection:");
    if(!reason) return;

    const fd = new FormData();
    fd.append('reservation_id', id);
    fd.append('status', 'rejected');
    fd.append('rejection_reason', reason);

    const res = await fetch(ADMIN_API_ROOT + 'reservation_manage.php', { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message);
    if(data.success) loadReservations();
}

// 3. Process Refund (User Requested)
async function processRefund(event, id) {
    event.preventDefault();
    const fileInput = document.getElementById(`proof_${id}`);
    
    if(fileInput.files.length === 0) { 
        alert("Please select a screenshot."); 
        return; 
    }

    const fd = new FormData();
    fd.append('reservation_id', id);
    fd.append('refund_proof', fileInput.files[0]);
    fd.append('action', 'process_refund');

    const res = await fetch(ADMIN_API_ROOT + 'reservation_manage.php', { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message);
    if (data.success) loadReservations();
}

// 4. Admin Cancel (Unpaid) - NEW
async function adminCancel(id) {
    if(!confirm("Cancel this unpaid reservation?")) return;
    
    const fd = new FormData(); 
    fd.append('reservation_id', id); 
    fd.append('action', 'admin_cancel');

    const res = await fetch(ADMIN_API_ROOT + 'reservation_manage.php', { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message); 
    if(data.success) loadReservations();
}

// 5. Admin Force Refund (Paid) - NEW
function openAdminRefundModal(id) {
    // Create a temporary file input
    const input = document.createElement('input'); 
    input.type = 'file'; 
    input.accept = 'image/*';
    
    input.onchange = async (e) => {
        if(e.target.files.length > 0) {
            if(!confirm("Cancel & Refund this immediately?")) return;
            
            const fd = new FormData(); 
            fd.append('reservation_id', id); 
            fd.append('refund_proof', e.target.files[0]); 
            fd.append('action', 'admin_cancel_refund');

            const res = await fetch(ADMIN_API_ROOT + 'reservation_manage.php', { method: 'POST', body: fd });
            const data = await res.json();
            alert(data.message); 
            if(data.success) loadReservations();
        }
    };
    input.click(); // Trigger file dialog
}

// ==========================================
// 7. EDIT COURT FUNCTIONS
// ==========================================

// A. Open Modal & Fetch Data
async function openEditModal(id) {
    const modal = document.getElementById('editModal');
    
    try {
        const res = await fetch(ADMIN_API_ROOT + `court_action.php?action=get_details&court_id=${id}`);
        const result = await res.json();

        if (result.success) {
            // Fill form
            document.getElementById('edit_court_id').value = result.data.court_id;
            document.getElementById('edit_court_name').value = result.data.court_name;
            document.getElementById('edit_description').value = result.data.description;
            
            modal.style.display = 'flex';
        } else {
            alert("Error: " + result.message);
        }
    } catch (err) {
        console.error(err);
        alert("Failed to load court details.");
    }
}

// B. Close Modal
function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

// C. Update Court (Save Changes)
async function updateCourt(event) {
    event.preventDefault();
    
    const form = document.getElementById('editCourtForm');
    const fd = new FormData(form);
    fd.append('action', 'update'); 

    try {
        const res = await fetch(ADMIN_API_ROOT + 'court_action.php', {
            method: 'POST',
            body: fd
        });
        const data = await res.json();
        alert(data.message);
        
        if (data.success) {
            closeEditModal();
            loadMyCourts(); // Refresh grid
        }
    } catch (err) {
        console.error(err);
        alert("Failed to update court.");
    }
}


// ==========================================
// 8. INITIALIZATION (Runs on Page Load)
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    // 1. Dashboard
    if (document.getElementById('totalCourts')) loadStats();
    
    // 2. Manage Courts List (The Grid)
    if (document.getElementById('courtsContainer')) {
        loadMyCourts();
    }

    // 3. Add Court Form (The Add Page)
    if (document.getElementById('addCourtForm')) {
        document.getElementById('addCourtForm').addEventListener('submit', addCourt);
    }
    
    // 4. Reservations List
    if (document.querySelector("#resTable tbody")) loadReservations();

    // 5. Edit Court Form
    if (document.getElementById('editCourtForm')) {
        document.getElementById('editCourtForm').addEventListener('submit', updateCourt);
    }
});