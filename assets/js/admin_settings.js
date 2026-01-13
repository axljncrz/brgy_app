// Path: brgy_app/assets/js/admin_settings.js

// --- 1. LOAD CURRENT PROFILE DATA ---
async function loadBarangayProfile() {
    // Reuses the existing profile API
    const res = await fetch('/brgy_app/php/api/profile_action.php');
    const data = await res.json();

    if (data.success && data.data) {
        const info = data.data;
        // Populate fields if they exist
        if(document.getElementById('bname')) document.getElementById('bname').value = info.barangay_name || '';
        if(document.getElementById('cname')) document.getElementById('cname').value = info.captain_name || '';
        if(document.getElementById('email')) document.getElementById('email').value = info.email || '';
        if(document.getElementById('contact')) document.getElementById('contact').value = info.contact_number || '';
    }
}

// --- 2. UPDATE INFO ---
async function updateBarangayInfo() {
    const form = document.getElementById('infoForm');
    const fd = new FormData(form);
    fd.append('action', 'update_info'); // Tells PHP to run the update logic

    const res = await fetch('/brgy_app/php/api/profile_action.php', { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message);
}

// --- 3. CHANGE PASSWORD ---
async function changeBarangayPassword() {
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
    if(document.getElementById('infoForm')) loadBarangayProfile();
});