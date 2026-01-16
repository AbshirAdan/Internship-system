            </div>
        </div>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="../assets/js/main.js"></script>

<script>
    // Function to show notification message
    function showNotificationMessage(message) {
        // Create a simple alert-style notification
        const notificationDiv = document.createElement('div');
        notificationDiv.className = 'alert alert-info alert-dismissible fade show position-fixed top-0 end-0 m-3';
        notificationDiv.style.zIndex = '9999';
        notificationDiv.setAttribute('role', 'alert');
        
        notificationDiv.innerHTML = `
            <i class="bi bi-info-circle me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        
        document.body.appendChild(notificationDiv);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (notificationDiv.parentNode) {
                notificationDiv.remove();
            }
        }, 5000);
    }
    
    // Function to mark notification as read
    function markAsRead(notificationId) {
        // Make AJAX call to mark notification as read
        fetch('../includes/mark_notification_read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({id: notificationId})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update the notification badge count
                updateNotificationBadge();
            }
        })
        .catch(error => console.error('Error:', error));
    }
    
    // Function to update notification badge
    function updateNotificationBadge() {
        fetch('../includes/get_unread_count.php')
        .then(response => response.json())
        .then(data => {
            const badgeElements = document.querySelectorAll('.badge.bg-danger.rounded-pill');
            badgeElements.forEach(badge => {
                if (badge.closest('.nav-link.dropdown-toggle')) {
                    if (data.count > 0) {
                        badge.textContent = data.count;
                        badge.style.display = 'inline-block';
                    } else {
                        badge.style.display = 'none';
                    }
                }
            });
        })
        .catch(error => console.error('Error:', error));
    }
    
    // Function to mark all notifications as read (used in notifications.php)
    function markAllAsRead() {
        fetch('../includes/mark_all_read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({user_id: '<?php echo $_SESSION['user_id'] ?? 0; ?>'})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload(); // Reload the page to update the notifications
            }
        })
        .catch(error => console.error('Error:', error));
    }
</script>

</body>
</html>