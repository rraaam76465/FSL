// First Streamline Water Works - Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    
    // Logout confirmation modal
    const logoutBtn = document.querySelector('.logout-btn');
    const logoutModal = document.getElementById('logout-modal');
    if (logoutBtn && logoutModal) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            logoutModal.style.display = 'flex';
        });
        document.getElementById('logout-confirm').addEventListener('click', function() {
            window.location.href = '?page=logout';
        });
        document.getElementById('logout-cancel').addEventListener('click', function() {
            logoutModal.style.display = 'none';
        });
        logoutModal.addEventListener('click', function(e) {
            if (e.target === logoutModal) logoutModal.style.display = 'none';
        });
    }
    
    // Dropdown Menu Functionality
    const allNavItems = document.querySelectorAll('.nav-item');
    
    // Initialize all dropdowns to hidden state
    document.querySelectorAll('.dropdown-menu').forEach(function(menu) {
        menu.style.opacity = '0';
        menu.style.visibility = 'hidden';
        menu.style.transform = 'translateY(-10px)';
        menu.style.pointerEvents = 'none';
    });
    
    allNavItems.forEach(function(navItem) {
        const dropdown = navItem.querySelector('.dropdown-menu');
        
        if (dropdown) {
            // Click to toggle dropdown - only on the main nav item, not dropdown items
            navItem.addEventListener('click', function(e) {
                // Only prevent default if we're clicking the main nav item, not a dropdown item
                if (!e.target.closest('.dropdown-item')) {
                    e.preventDefault();
                    
                    const isVisible = dropdown.style.opacity === '1';
                    
                    // Hide all other dropdowns first
                    document.querySelectorAll('.dropdown-menu').forEach(function(menu) {
                        if (menu !== dropdown) {
                            menu.style.opacity = '0';
                            menu.style.visibility = 'hidden';
                            menu.style.transform = 'translateY(-10px)';
                            menu.style.pointerEvents = 'none';
                        }
                    });
                    
                    // Toggle current dropdown
                    if (isVisible) {
                        // Hide current dropdown
                        dropdown.style.opacity = '0';
                        dropdown.style.visibility = 'hidden';
                        dropdown.style.transform = 'translateY(-10px)';
                        dropdown.style.pointerEvents = 'none';
                    } else {
                        // Show current dropdown
                        dropdown.style.opacity = '1';
                        dropdown.style.visibility = 'visible';
                        dropdown.style.transform = 'translateY(0)';
                        dropdown.style.pointerEvents = 'auto';
                    }
                }
            });
        }
    });
    
    // Libraries submenu toggle inside Utilities dropdown
    document.querySelectorAll('.dropdown-submenu-toggle').forEach(function(toggle) {
        toggle.addEventListener('click', function(e) {
            e.stopPropagation(); // Don't close the parent dropdown
            const submenu = toggle.nextElementSibling;
            const isOpen = toggle.classList.contains('open');
            toggle.classList.toggle('open', !isOpen);
            submenu.classList.toggle('open', !isOpen);
        });
    });
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.nav-item')) {
            document.querySelectorAll('.dropdown-menu').forEach(function(menu) {
                menu.style.opacity = '0';
                menu.style.visibility = 'hidden';
                menu.style.transform = 'translateY(-10px)';
                menu.style.pointerEvents = 'none';
            });
        }
    });
    
    // Nav + dropdown notification badges
    window.refreshNotifBadges = function() {
        const navBadge = document.getElementById('nav-notif-badge');
        if (!navBadge) return;
        const fd = new FormData();
        fd.append('action', 'counts');
        fetch('?page=notifications', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) return;
            const bt = data.pending_bt || 0;
            const jo = data.assigned_jo || 0;
            const total = bt + jo;

            // Parent nav badge (sum)
            navBadge.textContent = total > 99 ? '99+' : total;
            navBadge.style.display = total > 0 ? 'inline-flex' : 'none';

            // Bank Transfers dropdown item badge
            const btBadge = document.getElementById('dropdown-notif-bt');
            if (btBadge) {
                btBadge.textContent = bt > 99 ? '99+' : bt;
                btBadge.style.display = bt > 0 ? 'inline-flex' : 'none';
            }

            // Job Orders dropdown item badge
            const joBadge = document.getElementById('dropdown-notif-jo');
            if (joBadge) {
                joBadge.textContent = jo > 99 ? '99+' : jo;
                joBadge.style.display = jo > 0 ? 'inline-flex' : 'none';
            }
        })
        .catch(function() {});
    };
    window.refreshNotifBadges();

    // Initialize tooltips for truncated table content
    function initTableTooltips() {
        document.querySelectorAll('.data-table td').forEach(function(cell) {
            // Skip cells with special content
            if (cell.querySelector('.action-buttons, .status-badge, .form-control, input, select, button')) {
                return;
            }
            
            // Check if content is truncated
            if (cell.scrollWidth > cell.clientWidth) {
                cell.title = cell.textContent.trim();
                cell.style.cursor = 'help';
            }
        });
    }
    
    // Initialize tooltips when page loads
    initTableTooltips();
    
    // Re-initialize tooltips when content changes (for AJAX updates)
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'childList' && mutation.target.closest('.data-table')) {
                setTimeout(initTableTooltips, 100); // Small delay to allow rendering
            }
        });
    });
    
    // Observe changes in all data tables
    document.querySelectorAll('.data-table').forEach(function(table) {
        observer.observe(table, { childList: true, subtree: true });
    });
});