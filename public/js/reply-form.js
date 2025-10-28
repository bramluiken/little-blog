/**
 * ReplyForm Module
 * Self-contained reply form system with seamless guest authentication
 *
 * Flow:
 * 1. Guest starts typing reply content
 * 2. On submit, if not authenticated, ask for email
 * 3. If email exists, submit immediately
 * 4. If email is new, ask for name, then submit
 */

const ReplyForm = (function() {
    'use strict';

    // Private state
    const state = {
        formElement: null,
        blurtId: null,
        guestToken: null,
        guestEmail: null,
        guestName: null,
        step: 'content' // content | submitting
    };

    // Private methods
    const getStoredToken = () => {
        return localStorage.getItem('guest_token') || '';
    };

    const setStoredToken = (token) => {
        if (token) {
            localStorage.setItem('guest_token', token);
            state.guestToken = token;
        }
    };

    const showMessage = (message, type = 'info') => {
        const messageEl = document.createElement('div');
        messageEl.className = `form-message message-${type}`;
        messageEl.textContent = message;
        messageEl.style.cssText = 'padding: 10px; margin: 10px 0; border-radius: 4px; background: #e8f5e9; color: #2e7d32;';

        if (type === 'error') {
            messageEl.style.background = '#ffebee';
            messageEl.style.color = '#c62828';
        }

        const container = state.formElement.querySelector('.reply-form-messages') ||
                         (() => {
                             const div = document.createElement('div');
                             div.className = 'reply-form-messages';
                             state.formElement.insertBefore(div, state.formElement.firstChild);
                             return div;
                         })();

        container.innerHTML = '';
        container.appendChild(messageEl);

        if (type !== 'error') {
            setTimeout(() => messageEl.remove(), 5000);
        }
    };

    // Email checking disabled for security - all guests now verified via email
    // This prevents attackers from enumerating registered emails

    const submitReply = async (content, email, name) => {
        try {
            const response = await fetch('/api/replies/seamless', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    ...(state.guestToken && { 'Authorization': `Bearer ${state.guestToken}` })
                },
                body: JSON.stringify({
                    blurt_id: state.blurtId,
                    email: email,
                    name: name || '',
                    content: content
                })
            });

            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error submitting reply:', error);
            return { success: false, message: 'Network error. Please try again.' };
        }
    };

    const renderContentForm = () => {
        // For authenticated users: show name as text + textarea
        if (state.guestEmail && state.guestName) {
            state.formElement.innerHTML = `
                <div class="reply-form-messages"></div>
                <div class="guest-info" style="padding: 10px; background: #e8f5e9; border-radius: 4px; margin-bottom: 15px;">
                    <strong>Replying as:</strong> ${escapeHtml(state.guestName)}
                </div>
                <div class="form-group">
                    <textarea
                        name="content"
                        id="reply-content"
                        class="form-textarea auto-expand"
                        placeholder="Write your reply..."
                        rows="4"
                        required
                        autofocus
                    ></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Post Reply</button>
            `;
        } else {
            // For non-authenticated users: show name → email → textarea (all together)
            state.formElement.innerHTML = `
                <div class="reply-form-messages"></div>
                <div class="form-group">
                    <label for="guest-name" class="form-label">Your Name</label>
                    <input
                        type="text"
                        id="guest-name"
                        name="name"
                        class="form-input"
                        placeholder="John Doe"
                        required
                        autofocus
                    >
                </div>
                <div class="form-group">
                    <label for="guest-email" class="form-label">Your Email</label>
                    <input
                        type="email"
                        id="guest-email"
                        name="email"
                        class="form-input"
                        placeholder="you@example.com"
                        required
                    >
                </div>
                <div class="form-group">
                    <label for="reply-content" class="form-label">Your Reply</label>
                    <textarea
                        name="content"
                        id="reply-content"
                        class="form-textarea auto-expand"
                        placeholder="Write your reply..."
                        rows="4"
                        required
                    ></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Post Reply</button>
            `;
        }

        // Setup auto-expand for textarea
        const textarea = state.formElement.querySelector('#reply-content');
        if (textarea) {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });
        }
    };

    const renderSubmitting = () => {
        const submitBtn = state.formElement.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Posting...';
        }
    };

    const escapeHtml = (text) => {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    };

    const handleSubmit = async (e) => {
        e.preventDefault();

        // Get form values
        const content = state.formElement.querySelector('#reply-content').value.trim();

        if (!content) {
            showMessage('Please write a reply.', 'error');
            return;
        }

        // Check if already authenticated
        if (state.guestEmail && state.guestName) {
            // Authenticated user - submit directly
            state.step = 'submitting';
            renderSubmitting();

            const result = await submitReply(content, state.guestEmail, state.guestName);

            if (result.success) {
                showMessage('Reply posted successfully!', 'success');
                setTimeout(() => window.location.reload(), 1500);
            } else {
                showMessage(result.message || 'Failed to post reply.', 'error');
                state.step = 'content';
                renderContentForm();
            }
        } else {
            // Non-authenticated user - get all info from single form (name → email → reply)
            const name = state.formElement.querySelector('#guest-name').value.trim();
            const email = state.formElement.querySelector('#guest-email').value.trim();

            if (!name) {
                showMessage('Please enter your name.', 'error');
                return;
            }

            if (!email) {
                showMessage('Please enter your email.', 'error');
                return;
            }

            state.guestName = name;
            state.guestEmail = email;
            state.step = 'submitting';
            renderSubmitting();

            const result = await submitReply(content, email, name);

            if (result.success) {
                // Show verification required message
                showMessage(result.message || 'Reply submitted! Check your email to verify and see your reply.', 'success');

                // Clear form and show verification notice
                state.formElement.innerHTML = `
                    <div class="verification-notice" style="padding: 20px; background: #e8f5e9; border-radius: 4px; text-align: center;">
                        <h3 style="margin-top: 0; color: #2e7d32;">Check Your Email!</h3>
                        <p>We've sent a verification link to <strong>${escapeHtml(email)}</strong>.</p>
                        <p>Click the link in your email to verify and see your reply posted.</p>
                        <small style="color: #666;">Didn't receive it? Check your spam folder.</small>
                    </div>
                `;

                // Don't reload - let user see the verification message
            } else {
                showMessage(result.message || 'Failed to post reply.', 'error');
                state.step = 'content';
                const submitBtn = state.formElement.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Post Reply';
                }
            }
        }
    };

    // Public API
    return {
        init(formElement, blurtId, initialGuestData = null) {
            state.formElement = formElement;
            state.blurtId = blurtId;

            // Check for stored token first
            const storedToken = getStoredToken();
            if (storedToken) {
                state.guestToken = storedToken;
            }

            // If guest data provided (already authenticated from server)
            if (initialGuestData && initialGuestData.email) {
                state.guestEmail = initialGuestData.email;
                state.guestName = initialGuestData.name;
                state.guestToken = initialGuestData.token || state.guestToken;

                // Store token if provided
                if (initialGuestData.token) {
                    setStoredToken(initialGuestData.token);
                }
            }

            // Setup form
            formElement.addEventListener('submit', handleSubmit);

            // Initialize UI - will show user info if authenticated
            renderContentForm();

            console.log('ReplyForm initialized for blurt:', blurtId,
                       state.guestEmail ? `(authenticated as ${state.guestName})` : '(not authenticated)');
        },

        destroy() {
            if (state.formElement) {
                state.formElement.removeEventListener('submit', handleSubmit);
            }
        }
    };
})();

// Auto-initialize if form exists
document.addEventListener('DOMContentLoaded', () => {
    const replyForm = document.getElementById('reply-form');
    if (replyForm) {
        const blurtId = replyForm.dataset.blurtId;
        const guestEmail = replyForm.dataset.guestEmail;
        const guestName = replyForm.dataset.guestName;
        const guestToken = replyForm.dataset.guestToken;

        const guestData = (guestEmail && guestName) ? {
            email: guestEmail,
            name: guestName,
            token: guestToken
        } : null;

        ReplyForm.init(replyForm, blurtId, guestData);
    }
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ReplyForm;
}
