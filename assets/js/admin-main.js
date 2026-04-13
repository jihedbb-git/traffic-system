// admin/assets/js/admin-main.js

// Sidebar functionality
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    
    sidebar.classList.toggle('hidden');
    mainContent.classList.toggle('expanded');
}

// Confirmation dialogs
function confirmAction(message, url) {
    if (confirm(message)) {
        window.location.href = url;
    }
}

function confirmDelete(id, type = 'violation') {
    const messages = {
        'violation': 'هل أنت متأكد من حذف هذه المخالفة؟',
        'user': 'هل أنت متأكد من حذف هذا المستخدم؟',
        'officer': 'هل أنت متأكد من حذف هذا العون؟'
    };
    
    if (confirm(messages[type])) {
        window.location.href = `delete_${type}.php?id=${id}`;
    }
}

// Search functionality
function performSearch() {
    const searchInput = document.querySelector('.admin-search-input');
    const searchTerm = searchInput.value.trim();
    
    if (searchTerm.length > 0) {
        document.querySelector('form').submit();
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Add event listeners
    const searchBtn = document.querySelector('.admin-search-btn');
    if (searchBtn) {
        searchBtn.addEventListener('click', performSearch);
    }
    
    const searchInput = document.querySelector('.admin-search-input');
    if (searchInput) {
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                performSearch();
            }
        });
    }
});