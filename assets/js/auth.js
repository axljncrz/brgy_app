// Path: brgy_app/assets/js/auth.js

// Re-defining the registration logic here, although it was in the HTML for login
document.addEventListener('DOMContentLoaded', () => {

    const postAuthData = async (url, formId, redirectUrl) => {
        const form = document.getElementById(formId);
        if (!form) return;
        
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(form);
            
            const res = await fetch(url, {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            
            if(data.success) {
                alert(data.message || "Operation successful!");
                window.location.href = redirectUrl || data.redirect;
            } else {
                alert(data.message || "An error occurred.");
            }
        });
    };

    // --- Authentication Wrappers ---

    // 1. User Registration
    postAuthData('/brgy_app/php/api/register_user.php', 'userRegForm', '/brgy_app/public/auth/login.html');
    
    // 2. Barangay Registration
    postAuthData('/brgy_app/php/api/register_barangay.php', 'brgyRegForm', '/brgy_app/public/auth/login.html');
    
    // 3. Login (This is already handled by inline script in login.html, but keeping this structure for completeness)
    // postAuthData('/brgy_app/php/api/login.php', 'loginForm'); 

});