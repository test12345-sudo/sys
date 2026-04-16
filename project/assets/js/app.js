/**
 * ============================================================
 * EMPLOYEE ATTENDANCE SYSTEM - JavaScript
 * ============================================================
 * Vanilla JavaScript for:
 * - Smooth scroll navigation
 * - Mobile menu toggle
 * - Live clock display
 * - Form validation
 * - Sidebar toggle (dashboard)
 * - Modal management
 * ============================================================
 */

// -----------------------------------------------
// Wait for the page to fully load
// -----------------------------------------------
document.addEventListener('DOMContentLoaded', function() {

    // Initialize all features
    initSmoothScroll();
    initNavbarScroll();
    initMobileMenu();
    initLiveClock();
    initContactForm();
    initSidebar();
    initModals();
    initAlertDismiss();

});

// -----------------------------------------------
// SMOOTH SCROLL - Click navbar links to scroll smoothly
// -----------------------------------------------
function initSmoothScroll() {
    // Find all links that point to page sections (href="#something")
    const links = document.querySelectorAll('a[href^="#"]');

    links.forEach(function(link) {
        link.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');

            // Skip if it's just "#"
            if (targetId === '#') return;

            const target = document.querySelector(targetId);
            if (target) {
                e.preventDefault();

                // Calculate position (account for fixed navbar height)
                const navbarHeight = 70;
                const targetPosition = target.offsetTop - navbarHeight;

                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'  // Smooth animation
                });

                // Close mobile menu if open
                const navLinks = document.querySelector('.navbar-links');
                if (navLinks) {
                    navLinks.classList.remove('active');
                }
            }
        });
    });
}

// -----------------------------------------------
// NAVBAR SCROLL EFFECT - Add shadow when scrolled
// -----------------------------------------------
function initNavbarScroll() {
    const navbar = document.querySelector('.navbar');
    if (!navbar) return;

    window.addEventListener('scroll', function() {
        if (window.scrollY > 10) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
}

// -----------------------------------------------
// MOBILE MENU - Hamburger toggle
// -----------------------------------------------
function initMobileMenu() {
    const toggle = document.querySelector('.navbar-toggle');
    const links = document.querySelector('.navbar-links');

    if (toggle && links) {
        toggle.addEventListener('click', function() {
            links.classList.toggle('active');
        });

        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!toggle.contains(e.target) && !links.contains(e.target)) {
                links.classList.remove('active');
            }
        });
    }
}

// -----------------------------------------------
// LIVE CLOCK - Updates every second
// -----------------------------------------------
function initLiveClock() {
    const clockElement = document.getElementById('live-clock');
    const dateElement = document.getElementById('live-date');

    if (!clockElement) return;  // Only run on pages with the clock

    // French day and month names
    const days = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
    const months = [
        'Janvier', 'Fevrier', 'Mars', 'Avril', 'Mai', 'Juin',
        'Juillet', 'Aout', 'Septembre', 'Octobre', 'Novembre', 'Decembre'
    ];

    function updateClock() {
        const now = new Date();

        // Format time as HH:MM:SS
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        clockElement.textContent = hours + ':' + minutes + ':' + seconds;

        // Format date in French
        if (dateElement) {
            const dayName = days[now.getDay()];
            const day = now.getDate();
            const month = months[now.getMonth()];
            const year = now.getFullYear();
            dateElement.textContent = dayName + ' ' + day + ' ' + month + ' ' + year;
        }
    }

    // Update immediately, then every second
    updateClock();
    setInterval(updateClock, 1000);
}

// -----------------------------------------------
// CONTACT FORM VALIDATION
// -----------------------------------------------
function initContactForm() {
    const form = document.getElementById('contact-form');
    if (!form) return;

    form.addEventListener('submit', function(e) {
        let isValid = true;

        // Get form fields
        const nom = form.querySelector('[name="nom"]');
        const email = form.querySelector('[name="email"]');
        const message = form.querySelector('[name="message"]');

        // Clear previous error states
        clearErrors(form);

        // Validate name (not empty)
        if (!nom.value.trim()) {
            showFieldError(nom, 'Veuillez entrer votre nom.');
            isValid = false;
        }

        // Validate email (proper format)
        if (!email.value.trim()) {
            showFieldError(email, 'Veuillez entrer votre email.');
            isValid = false;
        } else if (!isValidEmail(email.value)) {
            showFieldError(email, 'Veuillez entrer un email valide.');
            isValid = false;
        }

        // Validate message (not empty, min length)
        if (!message.value.trim()) {
            showFieldError(message, 'Veuillez entrer votre message.');
            isValid = false;
        } else if (message.value.trim().length < 10) {
            showFieldError(message, 'Le message doit contenir au moins 10 caracteres.');
            isValid = false;
        }

        // If invalid, prevent form submission
        if (!isValid) {
            e.preventDefault();
        }
    });
}

/**
 * Show an error message below a form field
 */
function showFieldError(field, message) {
    field.style.borderColor = '#EF4444';

    // Create error message element
    const error = document.createElement('div');
    error.className = 'field-error';
    error.style.color = '#EF4444';
    error.style.fontSize = '0.8rem';
    error.style.marginTop = '4px';
    error.textContent = message;

    field.parentNode.appendChild(error);
}

/**
 * Clear all error states from a form
 */
function clearErrors(form) {
    // Remove error messages
    const errors = form.querySelectorAll('.field-error');
    errors.forEach(function(error) {
        error.remove();
    });

    // Reset border colors
    const inputs = form.querySelectorAll('.form-control');
    inputs.forEach(function(input) {
        input.style.borderColor = '';
    });
}

/**
 * Simple email validation using regex
 */
function isValidEmail(email) {
    var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// -----------------------------------------------
// SIDEBAR TOGGLE (Dashboard pages on mobile)
// -----------------------------------------------
function initSidebar() {
    const toggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');

    if (!toggle || !sidebar) return;

    toggle.addEventListener('click', function() {
        sidebar.classList.toggle('active');
        if (overlay) overlay.classList.toggle('active');
    });

    // Close sidebar when clicking overlay
    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
    }
}

// -----------------------------------------------
// MODAL MANAGEMENT (Open/Close modals)
// -----------------------------------------------
function initModals() {
    // Open modal buttons
    document.querySelectorAll('[data-modal]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const modalId = this.getAttribute('data-modal');
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('active');
            }
        });
    });

    // Close modal buttons
    document.querySelectorAll('.modal-close, [data-close-modal]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const modal = this.closest('.modal-overlay');
            if (modal) {
                modal.classList.remove('active');
            }
        });
    });

    // Close modal when clicking overlay background
    document.querySelectorAll('.modal-overlay').forEach(function(overlay) {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
            }
        });
    });
}

// -----------------------------------------------
// AUTO-DISMISS ALERTS after 5 seconds
// -----------------------------------------------
function initAlertDismiss() {
    const alerts = document.querySelectorAll('.alert');

    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            alert.style.transition = 'opacity 0.3s, transform 0.3s';

            setTimeout(function() {
                alert.remove();
            }, 300);
        }, 5000);  // Dismiss after 5 seconds
    });
}

// -----------------------------------------------
// HELPER: Confirm dangerous actions
// -----------------------------------------------
function confirmAction(message) {
    return confirm(message || 'Etes-vous sur de vouloir effectuer cette action ?');
}
