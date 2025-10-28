/**
 * ReplyForm Module
 * Self-contained form system with seamless guest authentication
 * Supports multiple forms with shared global authentication
 * Can be used for replies, private messages, and other guest submissions
 */

const ReplyForm = (function() {
    'use strict';

    // Global shared authentication state (shared across all forms)
    const globalAuth = {
        guestToken: null,
        guestEmail: null,
        guestName: null
    };

    // Form instance states (per-form state)
    const formStates = new Map();

    // Default configuration
    const defaultConfig = {
        type: 'reply',                      // 'reply' or 'message'
        endpoint: '/api/replies/seamless',  // API endpoint
        submitButtonText: 'Post Reply',     // Button text
        submittingText: 'Posting...',       // Text while submitting
        successMessage: 'Reply posted successfully!',
        placeholderText: 'Write your reply...',
        includeSubject: false,              // Whether to include subject field
        reloadOnSuccess: true               // Whether to reload page on success
    };

    // Private methods
    const getStoredToken = () => {
        return localStorage.getItem('guest_token') || '';
    };

    const setStoredToken = (token) => {
        if (token) {
            localStorage.setItem('guest_token', token);
            globalAuth.guestToken = token;
        }
    };

    const escapeHtml = (text) => {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    };

    const showMessage = (formElement, message, type = 'info') => {
        const messageEl = document.createElement('div');
        messageEl.className = `form-message message-${type}`;
        messageEl.textContent = message;
        messageEl.style.cssText = 'padding: 10px; margin: 10px 0; border-radius: 4px;';

        if (type === 'success') {
            messageEl.style.background = '#d1fae5';
            messageEl.style.color = '#065f46';
            messageEl.style.border = '1px solid #6ee7b7';
        } else if (type === 'error') {
            messageEl.style.background = '#fee2e2';
            messageEl.style.color = '#991b1b';
            messageEl.style.border = '1px solid #fca5a5';
        } else {
            messageEl.style.background = '#dbeafe';
            messageEl.style.color = '#1e40af';
            messageEl.style.border = '1px solid #93c5fd';
        }

        const container = formElement.querySelector('.reply-form-messages') ||
                         (() => {
                             const div = document.createElement('div');
                             div.className = 'reply-form-messages';
                             formElement.insertBefore(div, formElement.firstChild);
                             return div;
                         })();

        container.innerHTML = '';
        container.appendChild(messageEl);

        if (type !== 'error') {
            setTimeout(() => {
                messageEl.remove();
                // Remove container if empty
                if (container.children.length === 0) {
                    container.remove();
                }
            }, 5000);
        }
    };

    const submitForm = async (config, payload, token) => {
        try {
            const response = await fetch(config.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    ...(token && { 'Authorization': `Bearer ${token}` })
                },
                body: JSON.stringify(payload)
            });

            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error submitting form:', error);
            return { success: false, message: 'Network error. Please try again.' };
        }
    };

    const renderContentForm = (formElement, formId, isAuthenticated, config) => {
        const subjectField = config.includeSubject ? `
            <div class="form-group">
                <input
                    type="text"
                    id="subject-${formId}"
                    name="subject"
                    class="form-input"
                    placeholder="Subject (optional)"
                >
            </div>
        ` : '';

        // For authenticated users: show compact form with just textarea
        if (isAuthenticated && globalAuth.guestEmail && globalAuth.guestName) {
            formElement.innerHTML = `
                <div class="guest-info">
                    <strong>${config.type === 'message' ? 'Sending as' : 'Replying as'}:</strong> ${escapeHtml(globalAuth.guestName)}
                </div>
                ${subjectField}
                <div class="form-group">
                    <textarea
                        name="content"
                        id="content-${formId}"
                        class="form-textarea auto-expand"
                        placeholder="${escapeHtml(config.placeholderText)}"
                        rows="3"
                        required
                    ></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-small">${escapeHtml(config.submitButtonText)}</button>
            `;
        } else {
            // For non-authenticated users: show compact form with all fields
            formElement.innerHTML = `
                <div class="form-group">
                    <input
                        type="text"
                        id="guest-name-${formId}"
                        name="name"
                        class="form-input"
                        placeholder="Your name"
                        required
                    >
                </div>
                <div class="form-group">
                    <input
                        type="email"
                        id="guest-email-${formId}"
                        name="email"
                        class="form-input"
                        placeholder="Your email"
                        required
                    >
                </div>
                ${subjectField}
                <div class="form-group">
                    <textarea
                        name="content"
                        id="content-${formId}"
                        class="form-textarea auto-expand"
                        placeholder="${escapeHtml(config.placeholderText)}"
                        rows="3"
                        required
                    ></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-small">${escapeHtml(config.submitButtonText)}</button>
            `;
        }

        // Setup auto-expand for textarea
        const textarea = formElement.querySelector(`#content-${formId}`);
        if (textarea) {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });
        }
    };

    const renderSubmitting = (formElement, config) => {
        const submitBtn = formElement.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = config.submittingText;
        }
    };

    const handleSubmit = async (formElement, formId, config) => {
        const state = formStates.get(formElement);
        const contentField = formElement.querySelector(`#content-${formId}`);
        const subjectField = config.includeSubject ? formElement.querySelector(`#subject-${formId}`) : null;

        const content = contentField ? contentField.value.trim() : '';
        const subject = subjectField ? subjectField.value.trim() : '';

        if (!content) {
            showMessage(formElement, config.type === 'message' ? 'Please write a message.' : 'Please write a reply.', 'error');
            return;
        }

        // Check if already authenticated globally
        if (globalAuth.guestEmail && globalAuth.guestName) {
            // Authenticated user - submit directly
            renderSubmitting(formElement, config);

            // Build payload based on type
            const payload = {
                email: globalAuth.guestEmail,
                name: globalAuth.guestName,
                content: content
            };

            if (config.type === 'reply' && state.blurtId) {
                payload.blurt_id = state.blurtId;
            }

            if (config.includeSubject && subject) {
                payload.subject = subject;
            }

            const result = await submitForm(config, payload, globalAuth.guestToken);

            if (result.success) {
                showMessage(formElement, config.successMessage, 'success');

                // Update reply count (only for replies)
                if (config.type === 'reply' && state.blurtId) {
                    const toggleBtn = document.querySelector(`.toggle-replies-btn[data-blurt-id="${state.blurtId}"]`);
                    if (toggleBtn) {
                        const countSpan = toggleBtn.querySelector('.reply-count');
                        if (countSpan) {
                            const currentCount = parseInt(countSpan.textContent) || 0;
                            countSpan.textContent = currentCount + 1;
                            const textSpan = toggleBtn.querySelector('.reply-text');
                            if (textSpan) {
                                textSpan.textContent = (currentCount + 1) === 1 ? 'Reply' : 'Replies';
                            }
                        }
                    }
                }

                if (config.reloadOnSuccess) {
                    setTimeout(() => window.location.reload(), 1500);
                }
            } else {
                showMessage(formElement, result.message || 'Failed to submit.', 'error');
                const submitBtn = formElement.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = config.submitButtonText;
                }
            }
        } else {
            // Non-authenticated user - get all info from form
            const nameField = formElement.querySelector(`#guest-name-${formId}`);
            const emailField = formElement.querySelector(`#guest-email-${formId}`);

            const name = nameField ? nameField.value.trim() : '';
            const email = emailField ? emailField.value.trim() : '';

            if (!name) {
                showMessage(formElement, 'Please enter your name.', 'error');
                return;
            }

            if (!email) {
                showMessage(formElement, 'Please enter your email.', 'error');
                return;
            }

            renderSubmitting(formElement, config);

            // Build payload based on type
            const payload = {
                email: email,
                name: name,
                content: content
            };

            if (config.type === 'reply' && state.blurtId) {
                payload.blurt_id = state.blurtId;
            }

            if (config.includeSubject && subject) {
                payload.subject = subject;
            }

            const result = await submitForm(config, payload, null);

            if (result.success) {
                // If token returned, store it globally and authenticate all forms
                if (result.token) {
                    setStoredToken(result.token);
                    globalAuth.guestEmail = email;
                    globalAuth.guestName = name;

                    // Update all forms to authenticated state
                    updateAllFormsToAuthenticated();

                    showMessage(formElement, config.successMessage, 'success');

                    if (config.reloadOnSuccess) {
                        setTimeout(() => window.location.reload(), 1500);
                    }
                } else {
                    // Show verification notice (for replies) or success message (for messages)
                    if (config.type === 'reply') {
                        formElement.innerHTML = `
                            <div class="verification-notice">
                                <h4 style="margin-top: 0; color: #065f46;">Check Your Email!</h4>
                                <p style="margin: 10px 0; font-size: 14px;">We've sent a verification link to <strong>${escapeHtml(email)}</strong>.</p>
                                <p style="margin: 10px 0; font-size: 14px;">Click the link to verify and see your reply.</p>
                                <small style="color: #666;">Didn't receive it? Check your spam folder.</small>
                            </div>
                        `;
                    } else {
                        // For messages, just show success
                        showMessage(formElement, config.successMessage, 'success');
                        contentField.value = '';
                        if (subjectField) subjectField.value = '';
                    }
                }
            } else {
                showMessage(formElement, result.message || 'Failed to submit.', 'error');
                const submitBtn = formElement.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = config.submitButtonText;
                }
            }
        }
    };

    const updateAllFormsToAuthenticated = () => {
        // Re-render all initialized forms with authenticated state
        formStates.forEach((state, formElement) => {
            if (state.initialized) {
                renderContentForm(formElement, state.formId, true, state.config);
                // Re-attach submit handler
                const newHandler = (e) => {
                    e.preventDefault();
                    handleSubmit(formElement, state.formId, state.config);
                };
                formElement.removeEventListener('submit', state.submitHandler);
                formElement.addEventListener('submit', newHandler);
                state.submitHandler = newHandler;
            }
        });
    };

    // Public API
    return {
        /**
         * Initialize a form with ReplyForm functionality
         * @param {HTMLElement} formElement - The form element to initialize
         * @param {string|null} formId - Unique identifier for this form (can be blurtId for replies, or unique ID for messages)
         * @param {Object|null} initialGuestData - Guest data if already authenticated {email, name, token}
         * @param {Object} customConfig - Custom configuration to override defaults
         */
        init(formElement, formId = null, initialGuestData = null, customConfig = {}) {
            // Check if already initialized
            if (formStates.has(formElement)) {
                return;
            }

            // Generate formId if not provided
            const generatedFormId = formId || `form-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;

            // Merge custom config with defaults
            const config = { ...defaultConfig, ...customConfig };

            // Initialize global auth if not set
            if (!globalAuth.guestToken) {
                const storedToken = getStoredToken();
                if (storedToken) {
                    globalAuth.guestToken = storedToken;
                }
            }

            // If guest data provided (already authenticated from server)
            if (initialGuestData && initialGuestData.email && !globalAuth.guestEmail) {
                globalAuth.guestEmail = initialGuestData.email;
                globalAuth.guestName = initialGuestData.name;
                globalAuth.guestToken = initialGuestData.token || globalAuth.guestToken;

                // Store token if provided
                if (initialGuestData.token) {
                    setStoredToken(initialGuestData.token);
                }
            }

            // Create submit handler
            const submitHandler = (e) => {
                e.preventDefault();
                handleSubmit(formElement, generatedFormId, config);
            };

            // Setup form
            formElement.addEventListener('submit', submitHandler);

            // Store state
            formStates.set(formElement, {
                formId: generatedFormId,
                blurtId: formId, // Keep blurtId for backward compatibility with replies
                config: config,
                initialized: true,
                submitHandler: submitHandler
            });

            // Initialize UI
            const isAuthenticated = !!(globalAuth.guestEmail && globalAuth.guestName);
            renderContentForm(formElement, generatedFormId, isAuthenticated, config);

            console.log('ReplyForm initialized:', {
                formId: generatedFormId,
                type: config.type,
                authenticated: isAuthenticated,
                user: isAuthenticated ? globalAuth.guestName : 'none'
            });
        },

        destroy(formElement) {
            const state = formStates.get(formElement);
            if (state && state.submitHandler) {
                formElement.removeEventListener('submit', state.submitHandler);
            }
            formStates.delete(formElement);
        },

        // Expose global auth for debugging
        getGlobalAuth() {
            return { ...globalAuth };
        }
    };
})();

// Auto-initialize single form if exists (for single blurt page)
document.addEventListener('DOMContentLoaded', () => {
    const singleReplyForm = document.getElementById('reply-form');
    if (singleReplyForm) {
        const blurtId = singleReplyForm.dataset.blurtId;
        const guestEmail = singleReplyForm.dataset.guestEmail;
        const guestName = singleReplyForm.dataset.guestName;
        const guestToken = singleReplyForm.dataset.guestToken;

        const guestData = (guestEmail && guestName) ? {
            email: guestEmail,
            name: guestName,
            token: guestToken
        } : null;

        ReplyForm.init(singleReplyForm, blurtId, guestData);
    }
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ReplyForm;
}
