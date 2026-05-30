document.getElementById('loginForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;

    if (!email || !password) {
        showAlert('error', '❌ Please enter email and password.');
        return;
    }

    const btn = document.getElementById('submitBtn');
    btn.classList.add('loading');
    btn.disabled = true;
    clearAlert();

    try {
        const res = await fetch('backend/auth/login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
        });
        const data = await res.json();

        if (data.success) {
            showAlert('success', '✅ Login successful! Redirecting...');
            const role = data.data.role;
            setTimeout(() => {
                window.location.href = role === 'admin' ? 'admin/dashboard.html' : 'client/dashboard.html';
            }, 1000);
        } else {
            showAlert('error', '❌ ' + data.message);
        }
    } catch {
        showAlert('error', '❌ Network error. Make sure XAMPP is running.');
    } finally {
        btn.classList.remove('loading');
        btn.disabled = false;
    }
});

function showAlert(type, msg) {
    const el = document.getElementById('alert');
    el.className = `alert alert-${type} show`;
    el.textContent = msg;
}
function clearAlert() { document.getElementById('alert').className = 'alert'; }
