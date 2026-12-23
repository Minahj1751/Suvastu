<?php
// Password reset flow: email -> OTP -> new password. Uses the JSON API via fetch.
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
if (Auth::check()) redirect(url('admin/dashboard.php'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password — Suvastu Admin</title>
<meta name="robots" content="noindex,nofollow">
<link rel="icon" type="image/png" sizes="48x48" href="<?= asset('img/favicon-48.png') ?>">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="brand-row"><img class="auth-logo" src="<?= asset('img/suvastu_logo.webp') ?>" alt="Suvastu Real Estate"></div>
        <h1>Reset Password</h1>
        <div id="stepEmail">
            <p class="muted">Enter your registered admin email. We will send a 6-digit code.</p>
            <div class="form-group"><label for="email">Email</label><input type="email" id="email" required autocomplete="username"></div>
            <button class="btn btn-primary btn-block" id="sendOtpBtn">Send Code</button>
        </div>
        <div id="stepOtp" style="display:none">
            <p class="muted">Enter the 6-digit code sent to your email.</p>
            <div class="form-group"><label for="otp">Code</label><input type="text" id="otp" inputmode="numeric" maxlength="6" pattern="\d{6}" autocomplete="one-time-code"></div>
            <button class="btn btn-primary btn-block" id="verifyOtpBtn">Verify Code</button>
        </div>
        <div id="stepPassword" style="display:none">
            <p class="muted">Choose a new password (min 10 characters).</p>
            <div class="form-group"><label for="newpw">New Password</label><input type="password" id="newpw" minlength="10" autocomplete="new-password"></div>
            <div class="form-group"><label for="confirmpw">Confirm Password</label><input type="password" id="confirmpw" minlength="10" autocomplete="new-password"></div>
            <button class="btn btn-primary btn-block" id="resetPwBtn">Update Password</button>
        </div>
        <div id="formStatus" class="form-status"></div>
        <div class="auth-links"><a href="<?= url('admin/login.php') ?>">Back to login</a></div>
    </div>
</div>
<script>
(function () {
    var api = <?= json_encode(url('api/v1/auth/')) ?>;
    var email = document.getElementById('email');
    var otp = document.getElementById('otp');
    var statusEl = document.getElementById('formStatus');
    var resetToken = null;

    function show(id) {
        ['stepEmail','stepOtp','stepPassword'].forEach(function (s) {
            document.getElementById(s).style.display = s === id ? 'block' : 'none';
        });
    }
    function say(msg, ok) {
        statusEl.className = 'form-status ' + (ok ? 'ok' : 'err');
        statusEl.textContent = msg;
    }
    // Enter submits the visible step
    document.querySelector('.auth-card').addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' || e.target.tagName !== 'INPUT') return;
        var b = e.target.closest('[id^="step"]').querySelector('button');
        if (b) b.click();
    });
    function post(path, body) {
        return fetch(api + path, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(body)
        }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); });
    }

    document.getElementById('sendOtpBtn').addEventListener('click', function () {
        say('', true);
        post('forgot-password.php', { email: email.value.trim() }).then(function (res) {
            say(res.body.message || 'If the account exists, a code was sent.', res.ok);
            if (res.ok) show('stepOtp');
        });
    });
    document.getElementById('verifyOtpBtn').addEventListener('click', function () {
        say('', true);
        post('verify-otp.php', { email: email.value.trim(), otp: otp.value.trim() }).then(function (res) {
            if (res.ok && res.body.data && res.body.data.reset_token) {
                resetToken = res.body.data.reset_token;
                show('stepPassword');
                say('Code verified. Set your new password.', true);
            } else {
                say(res.body.message || 'Verification failed.', false);
            }
        });
    });
    document.getElementById('resetPwBtn').addEventListener('click', function () {
        var pw = document.getElementById('newpw').value;
        if (pw !== document.getElementById('confirmpw').value) { say('Passwords do not match.', false); return; }
        say('', true);
        post('reset-password.php', { reset_token: resetToken, password: pw, password_confirm: pw }).then(function (res) {
            say(res.body.message || (res.ok ? 'Password updated.' : 'Failed.'), res.ok);
            if (res.ok) setTimeout(function () { location.href = <?= json_encode(url('admin/login.php')) ?>; }, 1800);
        });
    });
})();
</script>
</body>
</html>
