const API_ROOT = '/brgy_app/php/api/user/';

// 1. LOAD COURTS
function loadCourts() {
    const container = document.getElementById("courtContainer");
    const loading = document.getElementById("loadingIndicator");
    if (!container) return; 
    
    if (loading) loading.style.display = 'block';
    container.innerHTML = "";

    fetch(API_ROOT + 'get_courts.php')
        .then(r => r.json())
        .then(res => {
            if (loading) loading.style.display = 'none';
            if (res.success && res.data && res.data.length > 0) { 
                res.data.forEach(court => {
                    const imageUrl = court.court_image ? `/brgy_app/uploads/courts/${court.court_image}` : '/brgy_app/assets/images/placeholder.png'; 
                    container.innerHTML += `
                        <div class="card court-card-list" onclick="showCourtDetails(${court.court_id})">
                            <img src="${imageUrl}" class="court-img" alt="${court.court_name}">
                            <h3>${court.court_name}</h3>
                            <p>${court.description.substring(0, 70)}...</p>
                            <span class="view-details-link">View Details »</span>
                        </div>
                    `;
                });
            } else {
                container.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 20px;"><h2>Sorry, no courts are currently available.</h2></div>';
            }
        })
        .catch(err => {
            if (loading) loading.style.display = 'none';
            console.error("Error loading courts:", err);
        });
}

// 2. SHOW DETAILS
async function showCourtDetails(courtId) {
    const modal = document.getElementById('courtModal');
    const modalContent = document.getElementById('modalContent');
    if (!modal || !modalContent) return;
    
    const res = await fetch(API_ROOT + `get_court_details.php?court_id=${courtId}`);
    const data = await res.json();
    if (data.success) {
        const court = data.data;
        const imageUrl = court.court_image ? `/brgy_app/uploads/courts/${court.court_image}` : '/brgy_app/assets/images/placeholder.png';
        modalContent.innerHTML = `
            <h2>${court.court_name}</h2>
            <img src="${imageUrl}" class="modal-court-img" alt="${court.court_name}">
            <p><strong>Court ID:</strong> ${court.court_id}</p>
            <p><strong>Description:</strong></p>
            <p class="modal-description-text">${court.description}</p>
            <button class="btn btn-primary" style="width: 100%; margin-top: 20px;" onclick="window.location.href='/brgy_app/public/user/reserve.html?court_id=${court.court_id}'">Proceed to Reservation</button>
        `;
        modal.style.display = 'flex';
    }
}
function closeModal() { document.getElementById('courtModal').style.display = 'none'; }

// 3. RESERVE
async function reserveCourt() {
    const form = document.getElementById("reserveForm");
    const formData = new FormData(form);
    const timeslot = formData.get('timeslot').split(' - ');
    if (timeslot.length === 2) {
        formData.set('start_time', timeslot[0]); 
        formData.set('end_time', timeslot[1]);
        formData.delete('timeslot'); 
    }
    const res = await fetch(API_ROOT + 'reservation_action.php?action=create', { method: 'POST', body: formData });
    const data = await res.json();
    if (data.success) { alert("Reservation submitted!"); window.location.href = "/brgy_app/public/user/history.html"; }
    else { alert("Failed: " + data.message); }
}

// 4. CANCEL
async function cancelReservation(resId) {
    if (!confirm("Are you sure you want to cancel this reservation?")) return;
    const formData = new FormData();
    formData.append('reservation_id', resId);
    formData.append('action', 'cancel');

    const res = await fetch(API_ROOT + 'reservation_action.php?action=cancel', { method: 'POST', body: formData });
    const data = await res.json();
    alert(data.message);
    if (data.success) loadHistory();
}

// 5. PAY
async function simulatePayment(resId) {
    if (!confirm("Confirm payment of P500.00?")) return;
    const formData = new FormData();
    formData.append('reservation_id', resId);
    formData.append('action', 'set_paid'); 
    
    const res = await fetch(API_ROOT + 'reservation_action.php?action=set_paid', { method: 'POST', body: formData });
    const data = await res.json();
    alert(data.message);
    if (data.success) loadHistory();
}

// 6. REQUEST REFUND
async function requestRefund(id) {
    if(!confirm("Are you sure you want to request a refund?")) return;
    const fd = new FormData();
    fd.append('reservation_id', id);
    fd.append('action', 'request_refund');

    const res = await fetch(API_ROOT + 'reservation_action.php', { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message);
    if (data.success) loadHistory();
}

// 7. HISTORY
function loadHistory() {
    fetch(API_ROOT + 'reservation_action.php?action=user_history')
        .then(r => r.json())
        .then(res => {
            let tbody = document.querySelector("#historyTable tbody");
            if (!tbody) return;
            tbody.innerHTML = "";

            if (res.success && res.data.length > 0) {
                res.data.forEach(item => {
                    let statusLower = item.status.toLowerCase(); 
                    let paymentLower = item.payment_status ? item.payment_status.toLowerCase() : 'unpaid';
                    let statusClass = statusLower === 'approved' ? 'status-approved' : (statusLower === 'rejected' ? 'status-rejected' : 'status-pending');
                    
                    let rejectionReason = statusLower === 'rejected' && item.rejection_reason ? `<br><span class="small-reason">Reason: ${item.rejection_reason}</span>` : '';
                    let actionButtonHtml = '';
                    let statusDisplay = item.status.toUpperCase();
                    
                    if (statusLower === 'pending') {
                        actionButtonHtml = `<button onclick="cancelReservation(${item.reservation_id})" class="btn-danger btn-sm" style="margin-top: 5px;">Cancel</button>`;
                    } 
                    else if (statusLower === 'approved' && paymentLower === 'unpaid') {
                        statusDisplay = `<span class="status-approved">APPROVED</span>`;
                        actionButtonHtml = `<button onclick="simulatePayment(${item.reservation_id})" class="btn-success btn-sm">PAY NOW</button> <button onclick="cancelReservation(${item.reservation_id})" class="btn-danger btn-sm" style="margin-top: 5px;">Cancel</button>`;
                    } 
                    else if (statusLower === 'approved' && paymentLower === 'paid') {
                        statusDisplay = `<span class="status-paid">PAID & BOOKED</span>`;
                        actionButtonHtml = `<button onclick="cancelReservation(${item.reservation_id})" class="btn-danger btn-sm">Cancel Booking</button>`;
                    }
                    else if (paymentLower === 'paid' && (statusLower === 'cancelled' || statusLower === 'rejected')) {
                        statusDisplay = `<span style="color:red;">${statusLower.toUpperCase()}</span>`;
                        actionButtonHtml = `<button onclick="requestRefund(${item.reservation_id})" class="btn-warning btn-sm" style="background:orange; border:none;">Request Refund</button>`;
                    }
                    else if (paymentLower === 'refund_requested') {
                        statusDisplay = `<span style="color:red;">CANCELLED</span>`;
                        actionButtonHtml = `<span style="color: orange; font-weight: bold; display:block; margin-top:5px;">Refund Pending...</span>`;
                    }
                    else if (paymentLower === 'refunded') {
                        statusDisplay = `<span style="color:red;">CANCELLED</span>`;
                        actionButtonHtml = `<span style="color: green; font-weight: bold; display:block; margin-top:5px;">Refunded ✅</span>`;
                    }
                    
                    tbody.innerHTML += `<tr><td>${item.court_name}</td><td>${item.reservation_date}</td><td>${item.start_time.substring(0, 5)} - ${item.end_time.substring(0, 5)}</td><td class="${statusClass}">${statusDisplay} ${rejectionReason} ${actionButtonHtml}</td></tr>`;
                });
            } else { tbody.innerHTML = '<tr><td colspan="4">No reservations found.</td></tr>'; }
        });
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('courtContainer')) loadCourts();
    if (document.querySelector('#historyTable tbody')) loadHistory();
});