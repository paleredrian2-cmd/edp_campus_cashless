<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
$csrfToken = $_SESSION['vendor_signup_csrf'] ??= bin2hex(random_bytes(32));
$signupMessage = $_SESSION['vendor_signup_message'] ?? null;
unset($_SESSION['vendor_signup_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Vendor Account - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .vendor-signup-shell { min-height:100vh; display:flex; justify-content:center; align-items:flex-start; padding:36px 16px; background:linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); }
        .vendor-signup-card { width:100%; max-width:560px; background:#fff; border-radius:16px; padding:36px 42px; box-shadow:0 12px 40px rgba(26,41,64,.12); }
        .vendor-signup-card .auth-logo { margin-bottom:26px; }
        .vendor-signup-card .auth-logo i { color:#1a1a47; }
        .vendor-signup-card .auth-logo h1 { font-size:24px; }
        .vendor-signup-card .form-group { margin-bottom:20px; }
        .vendor-signup-card .form-group label { display:block; margin-bottom:8px; color:#142044; font-size:14px; font-weight:600; }
        .required-mark { color:#dc3545; }
        .vendor-name-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
        .password-wrap { position:relative; }
        .password-wrap input { padding-right:48px; }
        .password-toggle { position:absolute; top:50%; right:14px; transform:translateY(-50%); border:0; background:transparent; color:#9aa8b7; cursor:pointer; padding:5px; }
        .section-heading { display:flex; align-items:center; gap:10px; margin:28px 0 20px; padding-top:4px; color:#142044; font-size:17px; font-weight:700; }
        .section-heading i { color:#1a1a47; }
        .upload-drop { display:flex; min-height:166px; flex-direction:column; align-items:center; justify-content:center; gap:8px; border:2px dashed #c6d7e5; border-radius:14px; background:#f8fafc; color:#1a2940; cursor:pointer; text-align:center; padding:18px; transition:.2s; }
        .upload-drop:hover, .upload-drop.dragging { border-color:#6ca2d5; background:#f0f7ff; }
        .upload-drop i { color:#9aabb8; font-size:32px; }
        .upload-drop small { color:#92a3b3; line-height:1.5; }
        .upload-file-name { display:none; margin-top:8px; color:#1a2940; font-size:13px; font-weight:600; overflow-wrap:anywhere; }
        .review-note { display:flex; gap:10px; align-items:flex-start; margin:20px 0; padding:14px 15px; border:1px solid #ffd36a; border-radius:12px; background:#fff9e9; color:#805600; font-size:13px; line-height:1.55; }
        .review-note i { margin-top:2px; color:#e39a00; }
        .terms-check { display:flex; align-items:flex-start; gap:12px; margin:18px 0 22px; color:#35445d; font-size:13px; line-height:1.5; }
        .terms-check input { width:19px; height:19px; flex:0 0 19px; margin:1px 0 0; accent-color:#1a1a47; }
        .terms-check button { border:0; background:none; padding:0; color:#1a1a47; text-decoration:underline; cursor:pointer; font:inherit; }
        .create-vendor-btn { width:100%; min-height:48px; border:0; border-radius:10px; background:#1a1a47; color:#fff; font-weight:700; font-size:15px; cursor:pointer; }
        .create-vendor-btn:hover { background:#252566; }
        .vendor-signup-footer { margin-top:22px; padding-top:18px; border-top:1px solid #dce4eb; text-align:center; color:#53657a; font-size:14px; }
        .vendor-signup-footer a { color:#6ca2d5; font-weight:600; text-decoration:none; }
        .signup-notice { padding:12px 14px; border-radius:9px; margin-bottom:18px; line-height:1.5; font-size:14px; }
        .signup-notice.success { background:#e8f5eb; color:#216e36; }
        .signup-notice.error { background:#fff0ef; color:#a12e26; }
        .policy-dialog { width:min(92vw,460px); border:0; border-radius:14px; padding:24px; box-shadow:0 16px 55px rgba(0,0,0,.25); color:#25364a; }
        .policy-dialog::backdrop { background:rgba(12,22,42,.5); }
        .policy-dialog h2 { margin:0 0 12px; font-size:19px; }
        .policy-dialog button { margin-top:14px; }
        @media(max-width:520px) { .vendor-signup-card { padding:28px 22px; } .vendor-name-grid { grid-template-columns:1fr; gap:0; } }
    </style>
</head>
<body>
<main class="vendor-signup-shell">
    <section class="vendor-signup-card" aria-labelledby="signup-title">
        <div class="auth-logo">
            <i class="fas fa-store"></i>
            <h1 id="signup-title">Create Vendor Account</h1>
        </div>

        <?php if ($signupMessage): ?>
            <div class="signup-notice <?php echo !empty($signupMessage['success']) ? 'success' : 'error'; ?>" role="status">
                <?php echo htmlspecialchars($signupMessage['text']); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="signup_process.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            <div class="vendor-name-grid">
                <div class="form-group">
                    <label for="first_name">First Name <span class="required-mark">*</span></label>
                    <input id="first_name" name="first_name" type="text" class="form-control" maxlength="50" placeholder="e.g., Juan" autocomplete="given-name" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name <span class="required-mark">*</span></label>
                    <input id="last_name" name="last_name" type="text" class="form-control" maxlength="50" placeholder="e.g., Dela Cruz" autocomplete="family-name" required>
                </div>
            </div>
            <div class="form-group">
                <label for="email">Email Address <span class="required-mark">*</span></label>
                <input id="email" name="email" type="email" class="form-control" maxlength="100" placeholder="Enter your email" autocomplete="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password <span class="required-mark">*</span></label>
                <div class="password-wrap">
                    <input id="password" name="password" type="password" class="form-control" minlength="8" placeholder="Create password (min. 8 characters)" autocomplete="new-password" required>
                    <button class="password-toggle" type="button" data-toggle-password="password" aria-label="Show password"><i class="fas fa-eye"></i></button>
                </div>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password <span class="required-mark">*</span></label>
                <div class="password-wrap">
                    <input id="confirm_password" name="confirm_password" type="password" class="form-control" minlength="8" placeholder="Confirm your password" autocomplete="new-password" required>
                    <button class="password-toggle" type="button" data-toggle-password="confirm_password" aria-label="Show password"><i class="fas fa-eye"></i></button>
                </div>
            </div>

            <h2 class="section-heading"><i class="fas fa-store"></i> Business Details</h2>
            <div class="form-group">
                <label for="business_name">Business Name <span class="required-mark">*</span></label>
                <input id="business_name" name="business_name" type="text" class="form-control" maxlength="150" placeholder="Your business / stall name" required>
            </div>
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" class="form-control">
                    <option value="">Select category</option>
                    <option value="Food &amp; Drinks">Food &amp; Drinks</option>
                    <option value="Snacks &amp; Beverages">Snacks &amp; Beverages</option>
                    <option value="School Supplies">School Supplies</option>
                    <option value="Services">Services</option>
                    <option value="Clothing &amp; Accessories">Clothing &amp; Accessories</option>
                    <option value="Others">Others</option>
                </select>
            </div>
            <div class="form-group">
                <label for="verification_doc">Verification Document <span class="required-mark">*</span></label>
                <label class="upload-drop" id="uploadDrop" for="verification_doc">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <strong id="uploadPrompt">Click or drag to upload</strong>
                    <small>Business Permit, or any valid proof Â· Max 5 MB</small>
                    <span class="upload-file-name" id="uploadFileName"></span>
                </label>
                <input id="verification_doc" name="verification_doc" type="file" accept=".pdf,.jpg,.jpeg,.png" required hidden>
            </div>

            <div class="review-note">
                <i class="fas fa-info-circle"></i>
                <span>Your account will be <strong>pending review</strong> until an admin verifies your documents. Youâ€™ll be able to log in once approved.</span>
            </div>
            <label class="terms-check">
                <input type="checkbox" name="agree_terms" value="1" required>
                <span>I agree to the <button type="button" data-policy="terms">Terms of Service</button> and <button type="button" data-policy="privacy">Privacy Policy</button></span>
            </label>
            <button type="submit" class="create-vendor-btn"><i class="fas fa-user-plus"></i> &nbsp;Create Account</button>
        </form>

        <div class="vendor-signup-footer">
            Already have an account? <a href="../login/login.php">Sign In</a>
            <div style="margin-top:12px;font-size:12px;"> </div>
        </div>
    </section>
</main>

<dialog class="policy-dialog" id="termsDialog">
    <h2>Terms of Service</h2>
    <p>Vendor applications are reviewed by Campus Cashless administrators. An account remains pending until it is approved. Use accurate business and contact information when applying.</p>
    <button class="btn btn-primary" type="button" data-close-dialog>Close</button>
</dialog>
<dialog class="policy-dialog" id="privacyDialog">
    <h2>Privacy Policy</h2>
    <p>The information and verification document submitted here are used to review and manage your vendor application and account.</p>
    <button class="btn btn-primary" type="button" data-close-dialog>Close</button>
</dialog>

<script>
const verificationInput = document.getElementById('verification_doc');
const uploadDrop = document.getElementById('uploadDrop');
const uploadPrompt = document.getElementById('uploadPrompt');
const uploadFileName = document.getElementById('uploadFileName');

function showSelectedFile(file) {
    uploadFileName.textContent = file ? file.name : '';
    uploadFileName.style.display = file ? 'block' : 'none';
    uploadPrompt.textContent = file ? 'Document selected' : 'Click or drag to upload';
}
verificationInput.addEventListener('change', () => showSelectedFile(verificationInput.files[0]));
uploadDrop.addEventListener('dragover', event => { event.preventDefault(); uploadDrop.classList.add('dragging'); });
uploadDrop.addEventListener('dragleave', () => uploadDrop.classList.remove('dragging'));
uploadDrop.addEventListener('drop', event => {
    event.preventDefault();
    uploadDrop.classList.remove('dragging');
    if (event.dataTransfer.files.length) {
        verificationInput.files = event.dataTransfer.files;
        showSelectedFile(verificationInput.files[0]);
    }
});

document.querySelectorAll('[data-toggle-password]').forEach(button => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.togglePassword);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    button.innerHTML = `<i class="fas fa-eye${show ? '-slash' : ''}"></i>`;
}));

document.querySelectorAll('[data-policy]').forEach(button => button.addEventListener('click', () => {
    document.getElementById(button.dataset.policy === 'terms' ? 'termsDialog' : 'privacyDialog').showModal();
}));
document.querySelectorAll('[data-close-dialog]').forEach(button => button.addEventListener('click', () => button.closest('dialog').close()));
</script>
</body>
</html>
