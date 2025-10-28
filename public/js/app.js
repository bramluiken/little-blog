/**
 * Little Blog - Frontend JavaScript
 *
 * Vanilla JavaScript for dynamic interactions
 */

// Application namespace
const LittleBlog = {
    /**
     * Initialize the application
     */
    init() {
        this.setupEventListeners();
        this.setupDeleteConfirmation();
        this.setupAutoExpand();
        this.setupReplySystem();
        this.setupCollapsibleReplies();
    },

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Handle form submissions with AJAX where appropriate
        const blurtForm = document.getElementById('blurt-form');
        if (blurtForm) {
            blurtForm.addEventListener('submit', this.handleBlurtSubmit.bind(this));
        }

        // Character counter for textarea
        const contentTextarea = document.getElementById('content');
        if (contentTextarea) {
            contentTextarea.addEventListener('input', this.updateCharacterCount.bind(this));
        }
    },

    /**
     * Setup delete confirmation dialogs
     */
    setupDeleteConfirmation() {
        const deleteButtons = document.querySelectorAll('.delete-blurt-btn');
        deleteButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                if (!confirm('Are you sure you want to delete this blurt? This action cannot be undone.')) {
                    e.preventDefault();
                }
            });
        });
    },

    /**
     * Setup auto-expanding textarea
     */
    setupAutoExpand() {
        const textareas = document.querySelectorAll('.auto-expand');
        textareas.forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });

            // Trigger on load
            textarea.style.height = textarea.scrollHeight + 'px';
        });
    },

    /**
     * Handle blurt form submission
     */
    handleBlurtSubmit(e) {
        const form = e.target;
        const submitButton = form.querySelector('button[type="submit"]');
        const content = form.querySelector('#content').value.trim();

        if (content === '') {
            e.preventDefault();
            this.showMessage('Please enter some content for your blurt.', 'error');
            return;
        }

        // Disable submit button to prevent double submission
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Posting...';
        }
    },

    /**
     * Update character count display
     */
    updateCharacterCount(e) {
        const textarea = e.target;
        const count = textarea.value.length;
        const counter = document.getElementById('char-count');

        if (counter) {
            counter.textContent = count.toLocaleString() + ' characters';
        }
    },

    /**
     * Show a message to the user
     */
    showMessage(message, type = 'info') {
        const messageContainer = document.getElementById('message-container');

        if (!messageContainer) {
            // Create message container if it doesn't exist
            const container = document.createElement('div');
            container.id = 'message-container';
            container.className = 'message-container';
            document.body.appendChild(container);
        }

        const messageEl = document.createElement('div');
        messageEl.className = `message message-${type}`;
        messageEl.textContent = message;

        messageContainer.appendChild(messageEl);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            messageEl.classList.add('fade-out');
            setTimeout(() => {
                messageEl.remove();
            }, 300);
        }, 5000);
    },

    /**
     * API Helper: Make a GET request
     */
    async apiGet(url) {
        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            return await response.json();
        } catch (error) {
            console.error('API GET error:', error);
            throw error;
        }
    },

    /**
     * API Helper: Make a POST request
     */
    async apiPost(url, data) {
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify(data)
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            return await response.json();
        } catch (error) {
            console.error('API POST error:', error);
            throw error;
        }
    },

    /**
     * API Helper: Make a PUT request
     */
    async apiPut(url, data) {
        try {
            const response = await fetch(url, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify(data)
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            return await response.json();
        } catch (error) {
            console.error('API PUT error:', error);
            throw error;
        }
    },

    /**
     * API Helper: Make a DELETE request
     */
    async apiDelete(url) {
        try {
            const response = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            return await response.json();
        } catch (error) {
            console.error('API DELETE error:', error);
            throw error;
        }
    },

    /**
     * Format a date relative to now (e.g., "2 hours ago")
     */
    formatRelativeTime(timestamp) {
        const now = new Date();
        const date = new Date(timestamp);
        const diff = Math.floor((now - date) / 1000); // seconds

        if (diff < 60) return diff + ' second' + (diff !== 1 ? 's' : '') + ' ago';

        const minutes = Math.floor(diff / 60);
        if (minutes < 60) return minutes + ' minute' + (minutes !== 1 ? 's' : '') + ' ago';

        const hours = Math.floor(minutes / 60);
        if (hours < 24) return hours + ' hour' + (hours !== 1 ? 's' : '') + ' ago';

        const days = Math.floor(hours / 24);
        if (days < 7) return days + ' day' + (days !== 1 ? 's' : '') + ' ago';

        const weeks = Math.floor(days / 7);
        if (weeks < 4) return weeks + ' week' + (weeks !== 1 ? 's' : '') + ' ago';

        const months = Math.floor(days / 30);
        if (months < 12) return months + ' month' + (months !== 1 ? 's' : '') + ' ago';

        const years = Math.floor(days / 365);
        return years + ' year' + (years !== 1 ? 's' : '') + ' ago';
    },

    /**
     * Setup reply system
     */
    setupReplySystem() {
        // Handle reply form submission
        const replyForm = document.getElementById('reply-form');
        if (replyForm) {
            replyForm.addEventListener('submit', this.handleReplySubmit.bind(this));

            // Setup seamless authentication for replies
            const replyContent = document.getElementById('reply-content');
            const emailField = document.getElementById('guest-email');

            // Show email field when user starts typing (for non-authenticated guests)
            if (replyContent && emailField && emailField.type !== 'hidden') {
                let hasStartedTyping = false;

                replyContent.addEventListener('input', function() {
                    if (!hasStartedTyping && this.value.trim().length > 5) {
                        hasStartedTyping = true;
                        const emailFieldDiv = document.getElementById('reply-email-field');
                        const submitBtn = document.getElementById('reply-submit-btn');
                        if (emailFieldDiv) emailFieldDiv.style.display = 'block';
                        if (submitBtn) submitBtn.style.display = 'inline-block';
                    }
                });

                // Use debounced input validation for better UX
                let emailCheckTimeout;
                emailField.addEventListener('input', function() {
                    clearTimeout(emailCheckTimeout);
                    const email = this.value.trim();

                    if (email && email.includes('@') && email.includes('.')) {
                        emailCheckTimeout = setTimeout(() => {
                            LittleBlog.handleReplyEmailCheck({ target: this });
                        }, 500); // Wait 500ms after user stops typing
                    }
                });

                // Also check on blur as fallback
                emailField.addEventListener('blur', LittleBlog.handleReplyEmailCheck.bind(LittleBlog));
            }

            const nameField = document.getElementById('guest-name');
            if (nameField) {
                nameField.addEventListener('blur', this.handleReplyNameEntered.bind(this));
            }
        }

        // Handle reply edit/delete buttons
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('edit-reply-btn')) {
                this.handleReplyEdit(e.target);
            } else if (e.target.classList.contains('delete-reply-btn')) {
                this.handleReplyDelete(e.target);
            }
        });
    },

    /**
     * Check email for reply form (seamless auth)
     */
    async handleReplyEmailCheck(e) {
        const email = e.target.value.trim();

        if (!email || !email.includes('@')) {
            return;
        }

        try {
            const response = await fetch('/api/guest/check', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email })
            });

            const data = await response.json();

            const nameField = document.getElementById('reply-name-field');
            const guestNameInput = document.getElementById('guest-name');

            if (data.exists) {
                // Existing guest - store token and ready to submit
                if (data.token) {
                    this.setGuestToken(data.token);
                }

                if (nameField) nameField.style.display = 'none';
                if (guestNameInput) guestNameInput.value = data.name;

                // Show welcome message
                this.showMessage('Welcome back, ' + data.name + '!', 'info');
            } else {
                // New guest - ask for name
                if (nameField) {
                    nameField.style.display = 'block';
                    const input = nameField.querySelector('input');
                    if (input) {
                        input.required = true;
                        input.focus();
                    }
                }
            }
        } catch (error) {
            console.error('Error checking email:', error);
        }
    },

    /**
     * Handle name entered for new guest
     */
    handleReplyNameEntered(e) {
        const name = e.target.value.trim();

        if (name) {
            document.getElementById('reply-content-field').style.display = 'block';
        }
    },

    /**
     * Handle reply form submission
     */
    async handleReplySubmit(e) {
        e.preventDefault();

        const form = e.target;
        const blurtId = form.dataset.blurtId;
        const email = document.getElementById('guest-email').value;
        const name = document.getElementById('guest-name').value;
        const content = form.querySelector('#reply-content').value;

        if (!email || !content) {
            this.showMessage('Email and reply content are required', 'error');
            return;
        }

        const submitBtn = form.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Posting...';

        try {
            const response = await fetch('/api/replies/seamless', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    blurt_id: blurtId,
                    email: email,
                    name: name,
                    content: content
                })
            });

            const data = await response.json();

            if (data.success) {
                this.showMessage('Reply posted successfully! Check your email for a login link.', 'success');
                form.reset();
                // Reload page to show new reply
                setTimeout(() => window.location.reload(), 1500);
            } else {
                this.showMessage(data.message || 'Failed to post reply', 'error');
            }
        } catch (error) {
            console.error('Reply error:', error);
            this.showMessage('An error occurred. Please try again.', 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Post Reply';
        }
    },

    /**
     * Handle reply edit
     */
    async handleReplyEdit(button) {
        const replyId = button.dataset.replyId;
        const replyItem = document.querySelector(`[data-reply-id="${replyId}"]`);
        const contentDiv = replyItem.querySelector('.reply-content');
        const currentContent = contentDiv.textContent.trim();

        const newContent = prompt('Edit your reply:', currentContent);

        if (newContent && newContent !== currentContent) {
            try {
                const response = await fetch(`/api/replies/${replyId}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + this.getGuestToken()
                    },
                    body: JSON.stringify({ content: newContent })
                });

                const data = await response.json();

                if (data.success) {
                    this.showMessage('Reply updated successfully!', 'success');
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    this.showMessage(data.message || 'Failed to update reply', 'error');
                }
            } catch (error) {
                this.showMessage('An error occurred. Please try again.', 'error');
            }
        }
    },

    /**
     * Handle reply delete
     */
    async handleReplyDelete(button) {
        if (!confirm('Are you sure you want to delete this reply?')) {
            return;
        }

        const replyId = button.dataset.replyId;

        try {
            const response = await fetch(`/api/replies/${replyId}`, {
                method: 'DELETE',
                headers: {
                    'Authorization': 'Bearer ' + this.getGuestToken()
                }
            });

            const data = await response.json();

            if (data.success) {
                this.showMessage('Reply deleted successfully!', 'success');
                setTimeout(() => window.location.reload(), 1000);
            } else {
                this.showMessage(data.message || 'Failed to delete reply', 'error');
            }
        } catch (error) {
            this.showMessage('An error occurred. Please try again.', 'error');
        }
    },

    /**
     * Get guest token from localStorage or URL
     */
    getGuestToken() {
        // First check localStorage
        const storedToken = localStorage.getItem('guest_token');
        if (storedToken) {
            return storedToken;
        }

        // Fallback to URL parameter
        const params = new URLSearchParams(window.location.search);
        const urlToken = params.get('guest_token');
        if (urlToken) {
            // Store it for future use
            this.setGuestToken(urlToken);
            return urlToken;
        }

        return '';
    },

    /**
     * Store guest token in localStorage
     */
    setGuestToken(token) {
        if (token) {
            localStorage.setItem('guest_token', token);
        }
    },

    /**
     * Clear guest token from localStorage
     */
    clearGuestToken() {
        localStorage.removeItem('guest_token');
    },

    /**
     * Setup collapsible replies for single-page feed
     */
    setupCollapsibleReplies() {
        // Get all toggle buttons
        const toggleButtons = document.querySelectorAll('.toggle-replies-btn');

        toggleButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const blurtId = button.dataset.blurtId;
                const repliesContainer = document.getElementById(`replies-${blurtId}`);
                const toggleIcon = button.querySelector('.toggle-icon');

                if (repliesContainer.style.display === 'none') {
                    // Show replies
                    repliesContainer.style.display = 'block';
                    button.classList.add('expanded');

                    // Initialize reply form for this blurt if not already initialized
                    this.initializeReplyFormForBlurt(blurtId);
                } else {
                    // Hide replies
                    repliesContainer.style.display = 'none';
                    button.classList.remove('expanded');
                }
            });
        });
    },

    /**
     * Initialize reply form for a specific blurt
     */
    initializeReplyFormForBlurt(blurtId) {
        const formElement = document.querySelector(`.reply-form-inline[data-blurt-id="${blurtId}"]`);

        if (!formElement || formElement.dataset.initialized === 'true') {
            return; // Already initialized
        }

        // Mark as initialized
        formElement.dataset.initialized = 'true';

        // Get guest data from any form (global auth)
        const guestToken = this.getGuestToken();
        const guestEmail = formElement.dataset.guestEmail;
        const guestName = formElement.dataset.guestName;

        const guestData = (guestEmail && guestName) ? {
            email: guestEmail,
            name: guestName,
            token: guestToken
        } : null;

        // Initialize the form using ReplyForm module
        if (typeof ReplyForm !== 'undefined') {
            ReplyForm.init(formElement, blurtId, guestData);
        }
    }
};

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => LittleBlog.init());
} else {
    LittleBlog.init();
}

// Export for potential module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = LittleBlog;
}
