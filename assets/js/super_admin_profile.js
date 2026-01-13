// Path: brgy_app/assets/js/super_admin_profile.js

// --- 1. LOAD PROFILE ---
async function loadSuperAdminProfile() {
    const res = await fetch('/brgy_app/php/api/profile_action.php');
    const data = await res.json();

    if (data.success && data.data) {
        const info = data.data;
        if(document.getElementById('username')) document.getElementById('username').value = info.username || '';
        if(document.getElementById('email')) document.getElementById('email').value = info.email || '';
    }
}

// --- 2. UPDATE INFO ---
async function updateSuperAdminInfo() {
    const form = document.getElementById('infoForm');
    const fd = new FormData(form);
    fd.append('action', 'update_info');

    const res = await fetch('/brgy_app/php/api/profile_action.php', { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message);
}

// --- 3. CHANGE PASSWORD ---
async function changeSuperAdminPassword() {
    const form = document.getElementById('passForm');
    const fd = new FormData(form);
    fd.append('action', 'change_password');

    const res = await fetch('/brgy_app/php/api/profile_action.php', { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message);
    if(data.success) form.reset();
}

// --- EXECUTION ---
document.addEventListener('DOMContentLoaded', () => {
    if(document.getElementById('infoForm')) loadSuperAdminProfile();
});