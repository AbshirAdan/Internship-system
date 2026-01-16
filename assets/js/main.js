// Utility functions for the Internship Management System

document.addEventListener('DOMContentLoaded', function() {
    // Add any common JavaScript functionality here
    console.log('Internship Management System loaded');
    
    // Enhanced mobile sidebar toggle functionality
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    
    if (sidebarToggle && sidebar && overlay) {
        // Add smooth transition class
        sidebar.style.transition = 'all 0.4s cubic-bezier(0.4, 0, 0.2, 1)';
        
        sidebarToggle.addEventListener('click', function() {
            const isActive = sidebar.classList.contains('active');
            
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            
            // Prevent body scroll when sidebar is open
            document.body.style.overflow = isActive ? '' : 'hidden';
            
            // Add subtle vibration effect on mobile
            if ('vibrate' in navigator && window.innerWidth < 768) {
                navigator.vibrate(15);
            }
        });
        
        // Close sidebar when clicking overlay with animation
        overlay.addEventListener('click', function() {
            closeSidebar();
        });
        
        // Close sidebar when clicking nav links on mobile
        const navLinks = sidebar.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                if (window.innerWidth < 768) {
                    // Add ripple effect
                    createRippleEffect(e);
                    setTimeout(() => closeSidebar(), 150);
                }
            });
        });
        
        // Function to close sidebar
        function closeSidebar() {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        // Create ripple effect for mobile interactions
        function createRippleEffect(e) {
            const ripple = document.createElement('span');
            const rect = e.target.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.cssText = `
                position: absolute;
                width: ${size}px;
                height: ${size}px;
                left: ${x}px;
                top: ${y}px;
                background: rgba(100, 160, 240, 0.3);
                border-radius: 50%;
                transform: scale(0);
                animation: ripple 0.6s linear;
                pointer-events: none;
            `;
            
            e.target.style.position = 'relative';
            e.target.style.overflow = 'hidden';
            e.target.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        }
    }
    
    // Enhanced sidebar hover effects (desktop only)
    const sidebarLinks = document.querySelectorAll('.sidebar .nav-link');
    sidebarLinks.forEach(link => {
        const icon = link.querySelector('i');
        if (icon) {
            link.addEventListener('mouseenter', () => {
                if (window.innerWidth >= 768) {
                    icon.style.transform = 'scale(1.2) rotate(5deg)';
                    icon.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
                }
            });
            
            link.addEventListener('mouseleave', () => {
                if (window.innerWidth >= 768) {
                    icon.style.transform = 'scale(1) rotate(0deg)';
                }
            });
        }
    });
    
    // Enhanced stat card animations
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        // Add staggered entrance animation
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100 + (index * 100));
        
        card.addEventListener('mouseenter', () => {
            if (window.innerWidth >= 768) {
                card.style.transform = 'translateY(-8px)';
                card.style.boxShadow = '0 12px 30px rgba(0, 0, 0, 0.15)';
            }
        });
        
        card.addEventListener('mouseleave', () => {
            if (window.innerWidth >= 768) {
                card.style.transform = 'translateY(0)';
                card.style.boxShadow = 'var(--shadow-light)';
            }
        });
    });
    
    // Handle window resize with debounce
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            if (window.innerWidth >= 768) {
                const sidebar = document.getElementById('sidebar');
                const overlay = document.querySelector('.sidebar-overlay');
                if (sidebar && overlay) {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                    document.body.style.overflow = '';
                }
            }
        }, 250);
    });
    
    // Add smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // Add loading states for forms
    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (!form.checkValidity()) return;
        
        const submitBtn = form.querySelector('button[type="submit"]:not(.no-loading)');
        if (submitBtn) {
            // Store original text
            if (!submitBtn.dataset.originalText) {
                submitBtn.dataset.originalText = submitBtn.innerHTML;
            }
            
            // Update UI
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...';
            submitBtn.style.pointerEvents = 'none';
            submitBtn.classList.add('disabled');
            
            // Store form data to prevent resubmission after redirect
            sessionStorage.setItem('form-submitting', 'true');
            
            // Re-enable after 30 seconds timeout just in case of error/hang
            setTimeout(() => {
                const isSubmitting = sessionStorage.getItem('form-submitting');
                if (isSubmitting === 'true') {
                    submitBtn.innerHTML = submitBtn.dataset.originalText;
                    submitBtn.style.pointerEvents = 'auto';
                    submitBtn.classList.remove('disabled');
                    sessionStorage.removeItem('form-submitting');
                }
            }, 30000);
        }
    });
    
    // Check for any stuck loading states on page load
    window.addEventListener('load', function() {
        const loadingButtons = document.querySelectorAll('button[aria-disabled="true"], button.disabled');
        loadingButtons.forEach(btn => {
            if (btn.innerHTML.includes('Processing...') || btn.innerHTML.includes('spinner-border')) {
                // Reset stuck buttons
                if (btn.dataset.originalText) {
                    btn.innerHTML = btn.dataset.originalText;
                    btn.style.pointerEvents = 'auto';
                    btn.classList.remove('disabled');
                }
            }
        });
        
        // Clear form submitting flag if page loads successfully
        sessionStorage.removeItem('form-submitting');
    });
});

// Add CSS for ripple animation
const style = document.createElement('style');
style.textContent = `
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
    
    .sidebar .nav-link {
        position: relative;
        overflow: hidden;
    }
`;
document.head.appendChild(style);

// Function to show notification messages
function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Insert at the top of the main content area
    const container = document.querySelector('.container-fluid .row');
    if (container) {
        container.insertBefore(alertDiv, container.firstChild);
    }
}

// Function to confirm delete actions
function confirmDelete(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Function to handle file uploads
function handleFileUpload(inputId, maxSize = 5 * 1024 * 1024) { // 5MB default
    const input = document.getElementById(inputId);
    if (input.files.length > 0) {
        const file = input.files[0];
        if (file.size > maxSize) {
            alert('File size exceeds maximum allowed size of ' + maxSize / (1024 * 1024) + 'MB');
            input.value = '';
            return false;
        }
        return true;
    }
    return false;
}

// Function to handle loading states
function showLoading(element) {
    const originalHTML = element.innerHTML;
    element.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Loading...';
    element.disabled = true;
    
    return function() {
        element.innerHTML = originalHTML;
        element.disabled = false;
    };
}

// Function to handle form submissions with loading state
function handleFormSubmit(formId, submitCallback) {
    const form = document.getElementById(formId);
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                const resetBtn = showLoading(submitBtn);
                
                // Execute the callback
                submitCallback(form, function() {
                    resetBtn(); // Reset button after completion
                });
            }
        });
    }
}