/* assets/js/main.js — User-side JavaScript */

document.addEventListener('DOMContentLoaded', function () {

    // ── Auto-dismiss flash alerts ─────────────────────────
    setTimeout(function () {
        document.querySelectorAll('.alert').forEach(function (el) {
            el.style.transition = 'opacity 0.5s ease, max-height 0.5s ease';
            el.style.opacity = '0';
            setTimeout(function () {
                if (el.parentElement) el.parentElement.style.display = 'none';
            }, 500);
        });
    }, 4000);

    // ── Email availability check on signup ────────────────
    var emailInput = document.getElementById('signup-email');
    var emailStatus = document.getElementById('email-status');
    if (emailInput && emailStatus) {
        emailInput.addEventListener('blur', function () {
            var email = this.value.trim();
            if (!email) return;
            fetch('check_availability.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'email=' + encodeURIComponent(email)
            })
            .then(r => r.json())
            .then(data => {
                emailStatus.textContent = data.msg;
                emailStatus.style.color = data.available ? 'var(--success)' : 'var(--danger)';
            });
        });
    }

    // ── Password match check ──────────────────────────────
    var passField = document.getElementById('pwd');
    var cpassField = document.getElementById('cpwd');
    if (passField && cpassField) {
        cpassField.addEventListener('input', function () {
            if (this.value && this.value !== passField.value) {
                this.style.borderColor = 'var(--danger)';
            } else {
                this.style.borderColor = '';
            }
        });
    }

    // ── Book search: submit on enter ──────────────────────
    var searchInput = document.querySelector('.search-bar input');
    if (searchInput) {
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') this.closest('form').submit();
        });
    }

    // ── Highlight active nav link ─────────────────────────
    var currentPath = window.location.pathname.split('/').pop();
    document.querySelectorAll('.lib-nav-links a').forEach(function (link) {
        var href = link.getAttribute('href').split('/').pop();
        if (href && currentPath === href) link.classList.add('active');
    });

});

// ── Toggle password field visibility ────────────────────
function togglePwd(inputId, iconId) {
    var f = document.getElementById(inputId);
    var i = document.getElementById(iconId);
    if (!f) return;
    f.type = f.type === 'password' ? 'text' : 'password';
    if (i) i.className = f.type === 'password' ? 'fa fa-eye' : 'fa fa-eye-slash';
}
