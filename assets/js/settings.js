// Path: brgy_app/assets/js/settings.js

// --- NOTIFICATIONS LOGIC ---
function loadNotifications() {
    fetch('/brgy_app/php/api/get_notifications.php')
    .then(r => r.json())
    .then(res => {
        const container = document.getElementById('notifContainer');
        if (!container) return;
        
        container.innerHTML = '';
        if (res.success && res.data.length > 0) {
            res.data.forEach(n => {
                const date = new Date(n.created_at).toLocaleDateString();
                container.innerHTML += `
                    <div class="card" style="border-left: 5px solid #3498db; padding: 15px;">
                        <h3 style="font-size: 18px; margin-bottom: 5px;">${n.title}</h3>
                        <p style="color: #555; margin-bottom: 10px;">${n.message}</p>
                        <small style="color: #999;">${date}</small>
                    </div>
                `;
            });
        } else {
            container.innerHTML = '<p style="text-align:center; padding:20px;">No notifications yet.</p>';
        }
    });
}

// --- PROFILE LOGIC ---
async function loadProfile() {
    // 1. Fetch current data
    const res = await fetch('/brgy_app/php/api/profile_action.php');
    const data = await res.json();

    if (data.success && data.data) {
        const user = data.data;
        // Populate fields if they exist on the page
        if(document.getElementById('fname')) document.getElementById('fname').value = user.first_name || '';
        if(document.getElementById('lname')) document.getElementById('lname').value = user.last_name || '';
        if(document.getElementById('email')) document.getElementById('email').value = user.email || '';
        if(document.getElementById('contact')) document.getElementById('contact').value = user.contact_number || '';
    }
}

async function updateInfo() {
    const form = document.getElementById('infoForm');
    const fd = new FormData(form);
    fd.append('action', 'update_info');

    const res = await fetch('/brgy_app/php/api/profile_action.php', { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message);
}

async function changePassword() {
    const form = document.getElementById('passForm');
    const fd = new FormData(form);
    fd.append('action', 'change_password');

    const res = await fetch('/brgy_app/php/api/profile_action.php', { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message);
    if(data.success) form.reset();
}

// Execution
document.addEventListener('DOMContentLoaded', () => {
    if(document.getElementById('notifContainer')) loadNotifications();
    if(document.getElementById('infoForm')) loadProfile();
});