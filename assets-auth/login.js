// Login Page JavaScript

document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    const loginBtn = document.getElementById('loginBtn');
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const errorMessage = document.getElementById('errorMessage');
    const errorText = document.getElementById('errorText');

    // Toggle password visibility
    togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        // Animate icon
        this.style.transform = 'scale(0.9)';
        setTimeout(() => {
            this.style.transform = 'scale(1)';
        }, 100);
    });

    // Form submission
    loginForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Hide previous errors
        errorMessage.style.display = 'none';
        
        // Add loading state
        loginBtn.classList.add('loading');
        loginBtn.disabled = true;
        
        // Get form data
        const formData = new FormData(loginForm);
        
        // Submit via AJAX
        fetch('auth.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            loginBtn.classList.remove('loading');
            loginBtn.disabled = false;
            
            if (data.success) {
                // Success - show success state
                loginBtn.style.background = 'linear-gradient(135deg, #16a34a 0%, #15803d 100%)';
                loginBtn.innerHTML = `
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 20px; height: 20px;">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    <span>Success!</span>
                `;
                
                // Redirect after short delay
                setTimeout(() => {
                    window.location.href = data.redirect || 'index.php';
                }, 800);
            } else {
                // Error - show error message
                errorText.textContent = data.message || 'Invalid credentials';
                errorMessage.style.display = 'flex';
                
                // Shake inputs
                const inputs = loginForm.querySelectorAll('input');
                inputs.forEach(input => {
                    input.style.animation = 'none';
                    setTimeout(() => {
                        input.style.animation = 'shakeError 0.4s';
                    }, 10);
                });
            }
        })
        .catch(error => {
            loginBtn.classList.remove('loading');
            loginBtn.disabled = false;
            errorText.textContent = 'Connection error. Please try again.';
            errorMessage.style.display = 'flex';
            console.error('Login error:', error);
        });
    });

    // Input focus effects
    const inputs = document.querySelectorAll('input[type="text"], input[type="password"]');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.01)';
            this.parentElement.style.transition = 'transform 0.2s';
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
        });
        
        // Clear error on input
        input.addEventListener('input', function() {
            if (errorMessage.style.display !== 'none') {
                errorMessage.style.display = 'none';
            }
        });
    });

    // Prevent form resubmission on page refresh
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }
});

// Keyboard shortcut: Enter to submit
document.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey && !e.ctrlKey) {
        const activeElement = document.activeElement;
        if (activeElement.tagName === 'INPUT' && activeElement.form) {
            e.preventDefault();
            activeElement.form.dispatchEvent(new Event('submit'));
        }
    }
});

