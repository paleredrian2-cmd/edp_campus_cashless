<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Cashless - Login</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.24/dist/sweetalert2.all.min.js"></script>
    <style>
        .password-wrap { position: relative; }
        .password-wrap input { padding-right: 48px; }
        .password-toggle { position: absolute; top: 50%; right: 14px; transform: translateY(-50%); border: 0; background: transparent; color: #9aa8b7; cursor: pointer; padding: 5px; }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-stack">
            <div class="auth-box" id="login-panel">
            <div class="auth-logo">
                <i class="fas fa-university"></i>
                <h1>Campus Cashless</h1>
                <p>Login to your account</p>
            </div>

            <form id="login-form" method="POST" action="login_process.php" novalidate>
                <div class="form-group">
                    <label>Email Address or Student ID</label>
                    <input type="text" id="login-identifier" name="identifier" class="form-control" placeholder="Enter your email or student ID" autocomplete="username" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="password-wrap">
                        <input type="password" id="login-password" name="password" class="form-control" placeholder="Enter your password" required aria-describedby="password-hint">
                        <button class="password-toggle" type="button" data-toggle-password="login-password" aria-label="Show password" aria-pressed="false"><i class="fas fa-eye"></i></button>
                    </div>
                    <small id="password-hint" class="field-hint" hidden>Password must be at least 8 characters.</small>
                </div>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="../forgot_password/forgot_password.php" class="forgot-link">Forgot Password?</a>
                </div>

                <button type="button" class="btn btn-primary login-action-button" id="login-btn">
                    <span class="login-action-label">Login</span>
                </button>
            </form>

            <div class="auth-footer">
                Vendor? <a href="../signup/signup.php">Create a vendor account</a>
            </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
    const form = document.getElementById('login-form');
    const panel = document.getElementById('login-panel');
    const button = document.getElementById('login-btn');
    const loginIdentifier = document.getElementById('login-identifier');
    const passwordInput = document.getElementById('login-password');
    const passwordHint = document.getElementById('password-hint');

    document.querySelectorAll('[data-toggle-password]').forEach(toggle => toggle.addEventListener('click', () => {
        const input = document.getElementById(toggle.dataset.togglePassword);
        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';
        toggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
        toggle.setAttribute('aria-pressed', String(showPassword));
        toggle.innerHTML = `<i class="fas fa-eye${showPassword ? '-slash' : ''}"></i>`;
    }));

    // A small Observer/Subscriber notification center for login events.
    const notificationCenter = {
        subscribers: {},
        subscribe(eventName, handler) {
            (this.subscribers[eventName] ??= []).push(handler);
        },
        publish(eventName, detail = {}) {
            (this.subscribers[eventName] || []).forEach(handler => handler(detail));
        }
    };

    function stopProcessingAnimation() {
        document.querySelector('.login-processing')?.remove();
    }

    notificationCenter.subscribe('login:attempt', () => console.log('Login attempt started.'));
    notificationCenter.subscribe('login:failed', detail => showToast(detail.message || 'Invalid username or password.', 'error'));

    // Event propagation demonstration: capture -> button -> bubble.
    panel.addEventListener('click', event => {
        if (!button.contains(event.target)) return;
        console.log('Container capture listener ran first.');
    }, true);
    panel.addEventListener('click', event => {
        if (!button.contains(event.target)) return;
        console.log('Container bubble listener ran after the button.');
    });

    passwordInput.addEventListener('focus', () => passwordHint.hidden = false);
    passwordInput.addEventListener('blur', () => passwordHint.hidden = true);
    passwordInput.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            handleLogin(event);
        }
    });

    function sendLogin(data, originalText) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'login_process.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                stopProcessingAnimation();
                button.innerHTML = originalText;
                button.disabled = false;
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            setTimeout(() => {
                                window.location.href = response.data.redirect;
                            }, 1000);
                        } else {
                            notificationCenter.publish('login:failed', { message: response.message });
                        }
                    } catch(e) {
                        console.error('Parse error:', e);
                        notificationCenter.publish('login:failed', { message: 'The server returned an invalid response.' });
                    }
                } else {
                    notificationCenter.publish('login:failed', { message: 'Unable to contact the login server.' });
                }
            }
        };
        xhr.send(data);
    }

    function handleLogin(event) {
        event.preventDefault();
        if (!loginIdentifier.value.trim() || !passwordInput.value) {
            notificationCenter.publish('login:failed', { message: 'Please enter your username and password.' });
            return;
        }

        notificationCenter.publish('login:attempt');
        const originalText = button.innerHTML;
        button.innerHTML = '<span class="login-action-label"><i class="login-loader" aria-hidden="true"></i> Logging in...</span>';
        button.disabled = true;

        const formData = new FormData(form);
        const data = new URLSearchParams(formData).toString();

        // Keep the page responsive while the simulated server validation is pending.
        setTimeout(() => sendLogin(data, originalText), 800);
    }

    // The Login button is the event source. Enter submits the form through the same handler.
    button.addEventListener('click', handleLogin);
    form.addEventListener('submit', handleLogin);
    </script>
</body>
</html>
