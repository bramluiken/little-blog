/**
 * Sidebar Theme Enhancements
 *
 * Additional features and animations for the sidebar theme
 * This extends core functionality without replacing it
 */

const SidebarTheme = {
    /**
     * Initialize theme enhancements
     */
    init() {
        console.log('🎨 Sidebar Theme enhancements loaded!');
        this.highlightActiveNavItem();
        this.addCardAnimations();
        this.addButtonRippleEffect();
    },

    /**
     * Add scroll-based animations for cards
     */
    addScrollAnimations() {
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '0';
                    entry.target.style.transform = 'translateY(20px)';

                    setTimeout(() => {
                        entry.target.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, 100);

                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        // Observe all blurt cards
        document.querySelectorAll('.blurt-card').forEach(card => {
            observer.observe(card);
        });
    },

    /**
     * Highlight active navigation item based on current URL
     */
    highlightActiveNavItem() {
        const currentPath = window.location.pathname;
        const navLinks = document.querySelectorAll('.sidebar-nav a');

        navLinks.forEach(link => {
            const href = link.getAttribute('href');

            if (href === currentPath ||
                (href !== '/' && currentPath.startsWith(href))) {
                link.classList.add('active');
            } else if (href === '/' && currentPath === '/') {
                link.classList.add('active');
            }
        });
    },

    /**
     * Add hover animations to cards
     */
    addCardAnimations() {
        document.querySelectorAll('.blurt-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
            });
        });
    },

    /**
     * Add ripple effect to buttons
     */
    addButtonRippleEffect() {
        document.querySelectorAll('.btn-primary, .btn-secondary, .toggle-replies-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;

                ripple.style.cssText = `
                    position: absolute;
                    width: ${size}px;
                    height: ${size}px;
                    border-radius: 50%;
                    background: rgba(255, 255, 255, 0.5);
                    left: ${x}px;
                    top: ${y}px;
                    pointer-events: none;
                    transform: scale(0);
                    animation: ripple 0.6s ease-out;
                `;

                // Add ripple animation
                const style = document.createElement('style');
                if (!document.getElementById('ripple-animation')) {
                    style.id = 'ripple-animation';
                    style.textContent = `
                        @keyframes ripple {
                            to {
                                transform: scale(2);
                                opacity: 0;
                            }
                        }
                    `;
                    document.head.appendChild(style);
                }

                this.style.position = 'relative';
                this.style.overflow = 'hidden';
                this.appendChild(ripple);

                setTimeout(() => ripple.remove(), 600);
            });
        });
    }
};

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => SidebarTheme.init());
} else {
    SidebarTheme.init();
}
