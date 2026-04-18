/* admin/assets/js/admin.js — Admin panel JavaScript */

// ── Sidebar toggle on mobile ──────────────────────────────
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}

// ── Auto-dismiss alerts ───────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    setTimeout(function () {
        document.querySelectorAll('.alert').forEach(function (el) {
            el.style.transition = 'opacity 0.5s ease';
            el.style.opacity = '0';
            setTimeout(function () {
                if (el.parentElement) el.parentElement.remove();
            }, 500);
        });
    }, 4000);
});

// ── Confirm delete ────────────────────────────────────────
function confirmDelete(url, name) {
    if (confirm('Are you sure you want to delete "' + name + '"?\nThis action cannot be undone.')) {
        window.location.href = url;
    }
}

// ── Image preview on file input ───────────────────────────
function initImagePreview(inputId, previewId) {
    var input = document.getElementById(inputId);
    var preview = document.getElementById(previewId);
    if (!input || !preview) return;
    input.addEventListener('change', function (e) {
        var file = e.target.files[0];
        if (!file) return;
        var reader = new FileReader();
        reader.onload = function (ev) {
            preview.src = ev.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    });
}

// ── DataTable-style client search ────────────────────────
function initTableSearch(inputId, tableId) {
    var input = document.getElementById(inputId);
    var table = document.getElementById(tableId);
    if (!input || !table) return;
    input.addEventListener('keyup', function () {
        var val = this.value.toLowerCase();
        table.querySelectorAll('tbody tr').forEach(function (row) {
            row.style.display = row.textContent.toLowerCase().includes(val) ? '' : 'none';
        });
    });
}

// ── Toggle password visibility ────────────────────────────
function togglePassword(inputId, iconId) {
    var input = document.getElementById(inputId);
    var icon  = document.getElementById(iconId);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    if (icon) icon.className = input.type === 'password' ? 'fa fa-eye' : 'fa fa-eye-slash';
}

// ── Modal helpers ─────────────────────────────────────────
function openModal(id) {
    var m = document.getElementById(id);
    if (m) m.classList.add('open');
}
function closeModal(id) {
    var m = document.getElementById(id);
    if (m) m.classList.remove('open');
}
// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(function (el) {
    el.addEventListener('click', function (e) {
        if (e.target === el) el.classList.remove('open');
    });
});
