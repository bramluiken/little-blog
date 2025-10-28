/**
 * Language switcher functionality
 */

function changeLanguage(locale) {
    // Send request to set language preference
    fetch('/set-language', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({ locale: locale })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Reload page to apply new language
            window.location.reload();
        } else {
            console.error('Failed to change language');
        }
    })
    .catch(error => {
        console.error('Error changing language:', error);
    });
}

// Make function globally available
window.changeLanguage = changeLanguage;
