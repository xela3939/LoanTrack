// LoanTrack - Main JavaScript

// Auto-dismiss alerts
document.addEventListener('DOMContentLoaded', () => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(a => {
        setTimeout(() => {
            a.style.transition = 'opacity 0.5s';
            a.style.opacity = '0';
            setTimeout(() => a.remove(), 500);
        }, 5000);
    });

    // Booking duration calculator
    initBookingCalc();

    // Search/filter
    initSearch();

    // Modal
    initModals();
});

function initBookingCalc() {
    const startInput  = document.getElementById('start_date');
    const durInput    = document.getElementById('duration_days');
    const endDisplay  = document.getElementById('end_date_display');
    const summary     = document.getElementById('booking_summary');

    if (!startInput || !durInput) return;

    // Set min date to today
    const today = new Date().toISOString().split('T')[0];
    startInput.setAttribute('min', today);

    function recalc() {
        const start = startInput.value;
        const dur   = parseInt(durInput.value) || 1;

        if (start && dur >= 1 && dur <= 14) {
            const startDate = new Date(start);
            const endDate   = new Date(startDate);
            endDate.setDate(endDate.getDate() + dur - 1);

            const opts = { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' };
            if (endDisplay) endDisplay.textContent = endDate.toLocaleDateString('en-GB', opts);
            if (summary) {
                summary.innerHTML = `<strong>Booking:</strong> ${startDate.toLocaleDateString('en-GB', opts)} → ${endDate.toLocaleDateString('en-GB', opts)} <strong>(${dur} day${dur > 1 ? 's' : ''})</strong>`;
                summary.style.display = 'block';
            }
        } else {
            if (endDisplay) endDisplay.textContent = '—';
            if (summary) summary.style.display = 'none';
        }
    }

    startInput.addEventListener('change', recalc);
    durInput.addEventListener('input', recalc);

    // Clamp duration
    durInput.addEventListener('change', () => {
        let v = parseInt(durInput.value);
        if (isNaN(v) || v < 1) durInput.value = 1;
        if (v > 14) durInput.value = 14;
        recalc();
    });
}

function initSearch() {
    const searchInput = document.getElementById('search_input');
    const catFilter   = document.getElementById('cat_filter');
    const cards       = document.querySelectorAll('.equip-card[data-name]');
    const rows        = document.querySelectorAll('tr[data-name]');

    function doFilter() {
        const query = (searchInput?.value || '').toLowerCase();
        const cat   = catFilter?.value || '';

        // Card view
        cards.forEach(card => {
            const name     = (card.dataset.name || '').toLowerCase();
            const category = (card.dataset.category || '');
            const desc     = (card.dataset.desc || '').toLowerCase();
            const matchQ   = !query || name.includes(query) || desc.includes(query);
            const matchC   = !cat   || category === cat;
            card.style.display = (matchQ && matchC) ? '' : 'none';
        });

        // Table row view
        rows.forEach(row => {
            const name     = (row.dataset.name || '').toLowerCase();
            const category = (row.dataset.category || '');
            const matchQ   = !query || name.includes(query);
            const matchC   = !cat   || category === cat;
            row.style.display = (matchQ && matchC) ? '' : 'none';
        });
    }

    searchInput?.addEventListener('input', doFilter);
    catFilter?.addEventListener('change', doFilter);
}

function initModals() {
    // Open modal
    document.querySelectorAll('[data-modal]').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.modal;
            document.getElementById(id)?.classList.add('active');
        });
    });

    // Close modal via button
    document.querySelectorAll('.modal-close').forEach(btn => {
        btn.addEventListener('click', () => {
            btn.closest('.modal-overlay')?.classList.remove('active');
        });
    });

    // Close modal via overlay click
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) overlay.classList.remove('active');
        });
    });
}

// Confirm dialog helper
function confirmAction(msg) {
    return confirm(msg || 'Are you sure?');
}

// Open specific modal by id
function openModal(id) {
    document.getElementById(id)?.classList.add('active');
}

function closeModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

// Notification bell links to /notifications.php — no dropdown needed.
