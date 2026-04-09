/* Responsive helper script for Emp Track */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Ensure a Sidebar ID exists (if not already set)
    let sidebar = document.getElementById('sidebar');
    if (!sidebar) {
        sidebar = document.querySelector('.sidebar');
        if (sidebar) sidebar.id = 'sidebar';
    }

    // 2. Ensure a Toggle Button exists in the Header
    const header = document.querySelector('.header');
    let toggle = document.getElementById('mobileNavToggle');
    
    if (header && !toggle) {
        toggle = document.createElement('button');
        toggle.id = 'mobileNavToggle';
        toggle.className = 'mobile-nav-toggle';
        toggle.innerHTML = '<i class="bi bi-list"></i>';
        header.prepend(toggle);
    }

    // 3. Add Sidebar Overlay if missing
    let overlay = document.querySelector('.sidebar-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);
    }

    // 4. Toggle Logic
    if (toggle && sidebar) {
        toggle.onclick = () => {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('active');
        };

        overlay.onclick = () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
        };

        // Close sidebar when clicking links on mobile
        sidebar.querySelectorAll('.nav-item').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 850) {
                    sidebar.classList.remove('open');
                    overlay.classList.remove('active');
                }
            });
        });
    }
});
