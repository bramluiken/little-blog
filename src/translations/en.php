<?php

/**
 * English (en) translations
 */

return [
    // Navigation
    'nav' => [
        'home' => 'Home',
        'new_blurt' => 'New Blurt',
        'login' => 'Login',
        'logout' => 'Logout',
        'hello' => 'Hello, {name}',
    ],

    // Footer
    'footer' => [
        'app_name' => 'Little Blog',
        'tagline' => 'A simple microblogging platform',
        'powered_by' => 'Powered by PHP & PostgreSQL',
    ],

    // Authentication
    'auth' => [
        'login' => 'Login',
        'username' => 'Username',
        'password' => 'Password',
        'login_button' => 'Login',
        'logout_button' => 'Logout',
        'guest_access' => 'Guest Access',
        'your_name' => 'Your Name',
        'your_email' => 'Your Email',
        'get_login_link' => 'Get Login Link',
        'why_no_password' => 'Why no password?',
        'passwordless_info' => 'We use magic links sent to your email for secure, password-free authentication.',
        'welcome_back' => 'Welcome back',
    ],

    // Blurts (Posts)
    'blurt' => [
        'title' => 'Blurt',
        'blurts' => 'Blurts',
        'recent_blurts' => 'Recent Blurts',
        'create_new' => 'Create a New Blurt',
        'edit_blurt' => 'Edit Blurt',
        'post_blurt' => 'Post Blurt',
        'post_button' => 'Post',
        'cancel' => 'Cancel',
        'whats_on_mind' => "What's on your mind?",
        'share_thoughts' => 'Share your thoughts...',
        'no_blurts' => 'No blurts yet',
        'be_first' => 'Be the first to share your thoughts!',
        'post_first' => 'Post Your First Blurt',
        'edited' => 'edited',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Are you sure you want to delete this blurt?',
        'posting' => 'Posting...',
    ],

    // Replies
    'reply' => [
        'reply' => 'Reply',
        'replies' => 'Replies',
        'reply_count' => '{count} {replies}',
        'replies.one' => 'reply',
        'replies.many' => 'replies',
        'no_replies' => 'No replies yet...',
        'be_first_reply' => 'Be the first to reply!',
        'post_reply' => 'Post Reply',
        'write_reply' => 'Write your reply...',
        'your_reply' => 'Your reply...',
        'posting' => 'Posting...',
        'posted_success' => 'Reply posted successfully',
        'post_failed' => 'Failed to post reply',
        'please_write' => 'Please write a reply',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Are you sure you want to delete this reply?',
    ],

    // Messages
    'message' => [
        'messages' => 'Messages',
        'new_message' => 'New Message',
        'send_message' => 'Send a Private Message',
        'compose' => 'Compose',
        'your_message' => 'Your Message',
        'subject' => 'Subject (Optional)',
        'subject_placeholder' => 'What is this about?',
        'message_placeholder' => 'Type your message here...',
        'send' => 'Send Message',
        'cancel' => 'Cancel',
        'please_enter_message' => 'Please write a message',
        'please_enter_email' => 'Please enter your email',
        'sent_success' => 'Message sent successfully',
        'send_failed' => 'Failed to send message',
    ],

    // Forms
    'form' => [
        'required' => 'Required',
        'optional' => 'Optional',
        'submit' => 'Submit',
        'cancel' => 'Cancel',
        'save' => 'Save',
        'delete' => 'Delete',
        'edit' => 'Edit',
        'close' => 'Close',
        'loading' => 'Loading...',
        'please_wait' => 'Please wait...',
    ],

    // Validation
    'validation' => [
        'required' => 'This field is required',
        'email' => 'Please enter a valid email address',
        'min_length' => 'Minimum length is {min} characters',
        'max_length' => 'Maximum length is {max} characters',
        'invalid' => 'Invalid value',
    ],

    // Time/Date
    'time' => [
        'seconds_ago.one' => '{count} second ago',
        'seconds_ago.many' => '{count} seconds ago',
        'minutes_ago.one' => '{count} minute ago',
        'minutes_ago.many' => '{count} minutes ago',
        'hours_ago.one' => '{count} hour ago',
        'hours_ago.many' => '{count} hours ago',
        'days_ago.one' => '{count} day ago',
        'days_ago.many' => '{count} days ago',
        'weeks_ago.one' => '{count} week ago',
        'weeks_ago.many' => '{count} weeks ago',
        'months_ago.one' => '{count} month ago',
        'months_ago.many' => '{count} months ago',
        'years_ago.one' => '{count} year ago',
        'years_ago.many' => '{count} years ago',
        'just_now' => 'just now',
    ],

    // Common
    'common' => [
        'yes' => 'Yes',
        'no' => 'No',
        'ok' => 'OK',
        'confirm' => 'Confirm',
        'are_you_sure' => 'Are you sure?',
        'success' => 'Success',
        'error' => 'Error',
        'warning' => 'Warning',
        'info' => 'Info',
        'back' => 'Back',
        'next' => 'Next',
        'previous' => 'Previous',
        'search' => 'Search',
        'filter' => 'Filter',
    ],

    // Errors
    'error' => [
        'general' => 'An error occurred. Please try again.',
        'not_found' => 'Not found',
        'unauthorized' => 'Unauthorized access',
        'forbidden' => 'Access forbidden',
        'server_error' => 'Server error. Please try again later.',
        'network_error' => 'Network error. Please check your connection.',
    ],

    // Settings
    'settings' => [
        'language' => 'Language',
        'select_language' => 'Select Language',
        'theme' => 'Theme',
        'preferences' => 'Preferences',
    ],

    // Guest Flow
    'guest' => [
        'auth_title' => 'Guest Access',
        'name_label' => 'Your Name',
        'name_placeholder' => 'Enter your name',
        'email_label' => 'Your Email',
        'email_placeholder' => 'your@email.com',
        'submit_button' => 'Get Login Link',
        'check_email' => 'Check your email!',
        'link_sent' => 'We\'ve sent a magic link to {email}',
        'click_link' => 'Click the link in the email to get started.',
        'didnt_receive' => 'Didn\'t receive it?',
        'check_spam' => 'Check your spam folder or try again.',
    ],

    // Pagination
    'pagination' => [
        'previous' => 'Previous',
        'next' => 'Next',
        'page' => 'Page {current} of {total}',
        'showing' => 'Showing {from} to {to} of {total}',
    ],

    // Admin Authentication
    'admin_auth' => [
        'login_title' => 'Admin Login',
        'install_complete' => 'Installation Complete!',
        'install_complete_msg' => 'Enter your admin email below to receive a verification link.',
        'enter_email_msg' => 'Enter your admin email address to receive a device verification link.',
        'email_label' => 'Admin Email',
        'email_placeholder' => 'admin@example.com',
        'send_link_button' => 'Send Verification Link',
        'sending_button' => 'Sending...',
        'hint_verification' => 'You will receive a verification link via email to authenticate this device.',
        'device_auth_title' => 'Device-Based Admin Authentication',
        'security_note' => 'Admin devices must always verify via email for security.',
        'feature_onetime' => 'One-time per device: Authenticate once, device remembers forever',
        'feature_required' => 'Email verification required: All admin devices must verify for security',
        'feature_multidevice' => 'Multi-device support: Use the same verification link on multiple devices',
        'feature_nopassword' => 'No passwords: Passwordless authentication via email',
        'guest_login_link' => 'Guest Login',
        'back_home_link' => 'Back to Home',
        'verification_required' => 'Verification Required',
        'check_email_verify' => 'Check your email to verify this admin device before accessing admin features.',
        'error_occurred' => 'An error occurred. Please try again.',
        'verified_title' => 'Admin Device Verified',
        'verified_success' => 'Your admin device has been successfully verified!',
        'redirecting' => 'Redirecting to admin panel...',
        'continue_button' => 'Continue to Admin Login',
        'verification_failed' => 'Admin Device Verification Failed',
        'back_login_button' => 'Back to Admin Login',
    ],

    // Installer
    'installer' => [
        'setup_title' => 'Install Little Blog',
        'welcome_msg' => 'Welcome! Let\'s set up your first admin account.',
        'create_admin_title' => 'Create Your Admin Account',
        'name_label' => 'Your Name',
        'name_placeholder' => 'Admin Name',
        'email_label' => 'Email Address',
        'email_placeholder' => 'admin@example.com',
        'create_button' => 'Create Admin Account',
        'creating_button' => 'Creating...',
        'how_it_works' => 'How It Works',
        'step1' => 'Enter your name and email',
        'step2' => 'Check your email for a verification link',
        'step3' => 'Click the link to verify your device',
        'step4' => 'Start using Little Blog!',
        'device_auth_note' => 'This creates a device-based authentication system. No passwords required!',
        'success_title' => 'Admin Account Created!',
        'success_msg' => 'Check your email to verify your admin device.',
        'email_sent_to' => 'We\'ve sent a verification link to',
        'check_email_verify' => 'Click the link to verify and access the admin panel.',
        'check_spam' => 'Didn\'t receive it? Check your spam folder.',
    ],

    // Logout
    'logout' => [
        'title' => 'Logged Out',
        'success_msg' => 'You have been successfully logged out.',
        'device_cleared' => 'Your device authentication has been cleared.',
        'login_again' => 'Login Again',
    ],
];
