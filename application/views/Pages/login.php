<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Sign In | Clinic Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="Clinic Management System" name="description" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <link rel="shortcut icon" href="<?= base_url(); ?>assets/images/dts.ico">
    <link href="<?= base_url(); ?>assets/css/bootstrap.min.css" rel="stylesheet" type="text/css" />
    <link href="<?= base_url(); ?>assets/css/icons.min.css" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/regular/style.css" rel="stylesheet" type="text/css" />
    <link href="<?= base_url(); ?>assets/css/phosphor-overrides.css" rel="stylesheet" type="text/css" />
    <link href="<?= base_url(); ?>assets/css/fonts.css" rel="stylesheet" type="text/css" />
    <style>
        * { font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, sans-serif; }
        body {
            min-height: 100vh;
            margin: 0;
            background:
                radial-gradient(60rem 42rem at 5% -10%, rgba(30, 136, 229, 0.12), transparent 60%),
                radial-gradient(52rem 38rem at 108% 112%, rgba(13, 71, 161, 0.10), transparent 60%),
                #edf2f8;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .login-shell {
            display: flex;
            width: 100%;
            max-width: 960px;
            min-height: 580px;
            background: #fff;
            border: 1px solid rgba(255, 255, 255, 0.7);
            border-radius: 24px;
            overflow: hidden;
            box-shadow:
                0 30px 80px -20px rgba(13, 42, 88, 0.28),
                0 4px 18px rgba(13, 42, 88, 0.06);
            animation: rise 0.5s cubic-bezier(0.2, 0.7, 0.3, 1) both;
        }
        @keyframes rise {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: none; }
        }

        /* ===== Brand panel ===== */
        .brand-panel {
            flex: 0 0 400px;
            background:
                radial-gradient(90% 70% at 85% -5%, rgba(96, 178, 255, 0.38), transparent 60%),
                linear-gradient(165deg, #1368d2 0%, #0d47a1 45%, #082c66 100%);
            color: #fff;
            padding: 46px 42px 40px;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }
        /* dot-grid texture, fading out toward the edges */
        .brand-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.14) 1px, transparent 1.4px);
            background-size: 22px 22px;
            -webkit-mask-image: radial-gradient(75% 65% at 82% 8%, #000 25%, transparent 78%);
                    mask-image: radial-gradient(75% 65% at 82% 8%, #000 25%, transparent 78%);
        }
        /* concentric ring decoration, bottom-left */
        .brand-panel::after {
            content: '';
            position: absolute;
            bottom: -150px;
            left: -110px;
            width: 340px;
            height: 340px;
            border: 1.5px solid rgba(255, 255, 255, 0.12);
            border-radius: 50%;
            box-shadow:
                0 0 0 44px rgba(255, 255, 255, 0.035),
                0 0 0 90px rgba(255, 255, 255, 0.02);
        }
        /* animated ECG trace */
        .ecg-line {
            position: absolute;
            left: 0;
            right: 0;
            top: 42%;
            width: 100%;
            height: 64px;
            opacity: 0.6;
            pointer-events: none;
        }
        .ecg-base {
            fill: none;
            stroke: rgba(255, 255, 255, 0.16);
            stroke-width: 1.5;
        }
        .ecg-pulse {
            fill: none;
            stroke: #9fd2ff;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-dasharray: 90 620;
            stroke-dashoffset: 710;
            animation: ecg 4.2s linear infinite;
            filter: drop-shadow(0 0 6px rgba(140, 200, 255, 0.85));
        }
        @keyframes ecg { to { stroke-dashoffset: 0; } }

        .brand-logo {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            position: relative;
            z-index: 1;
            animation: rise 0.5s 0.08s cubic-bezier(0.2, 0.7, 0.3, 1) both;
        }
        .brand-logo .mark {
            width: 46px;
            height: 46px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.28);
            border-radius: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.25), 0 6px 16px rgba(0, 0, 0, 0.18);
            backdrop-filter: blur(4px);
        }
        .brand-logo .mark i { color: #fff; }
        .brand-logo span { font-weight: 700; font-size: 17px; letter-spacing: 0.2px; }

        .brand-copy {
            margin-top: auto;
            position: relative;
            z-index: 1;
        }
        .brand-copy h1 {
            color: #fff;
            font-size: 29px;
            font-weight: 700;
            letter-spacing: -0.02em;
            line-height: 1.22;
            margin: 0 0 14px;
            animation: rise 0.5s 0.14s cubic-bezier(0.2, 0.7, 0.3, 1) both;
        }
        .brand-copy p {
            color: rgba(255, 255, 255, 0.78);
            font-size: 14px;
            line-height: 1.65;
            margin: 0 0 24px;
            max-width: 30ch;
            animation: rise 0.5s 0.2s cubic-bezier(0.2, 0.7, 0.3, 1) both;
        }
        .brand-feats {
            list-style: none;
            margin: 0;
            padding: 0;
            animation: rise 0.5s 0.26s cubic-bezier(0.2, 0.7, 0.3, 1) both;
        }
        .brand-feats li {
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255, 255, 255, 0.92);
            font-size: 13.5px;
            font-weight: 500;
            padding: 6px 0;
        }
        .brand-feats li i {
            width: 27px;
            height: 27px;
            background: rgba(255, 255, 255, 0.13);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }
        .brand-status {
            margin-top: 28px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 9px 15px;
            background: rgba(255, 255, 255, 0.10);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.2px;
            color: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(6px);
            animation: rise 0.5s 0.32s cubic-bezier(0.2, 0.7, 0.3, 1) both;
        }
        .brand-status .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #4ade80;
            animation: pulse 2.2s ease-out infinite;
        }
        @keyframes pulse {
            0%   { box-shadow: 0 0 0 0 rgba(74, 222, 128, 0.45); }
            70%  { box-shadow: 0 0 0 8px rgba(74, 222, 128, 0); }
            100% { box-shadow: 0 0 0 0 rgba(74, 222, 128, 0); }
        }

        /* ===== Form panel ===== */
        .form-panel {
            flex: 1;
            padding: 60px 58px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .form-panel > * { animation: rise 0.45s cubic-bezier(0.2, 0.7, 0.3, 1) both; }
        .form-panel > *:nth-child(1) { animation-delay: 0.10s; }
        .form-panel > *:nth-child(2) { animation-delay: 0.14s; }
        .form-panel > *:nth-child(3) { animation-delay: 0.18s; }
        .form-panel > *:nth-child(4) { animation-delay: 0.22s; }
        .form-panel > *:nth-child(5) { animation-delay: 0.26s; }
        .form-panel > *:nth-child(6) { animation-delay: 0.30s; }

        .overline {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            align-self: flex-start;
            padding: 5px 11px;
            margin-bottom: 16px;
            background: #eaf3fe;
            border: 1px solid #d3e5fb;
            border-radius: 999px;
            color: #1565c0;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.9px;
            text-transform: uppercase;
        }
        .overline i { font-size: 13px; }

        .form-panel .heading { margin-bottom: 28px; }
        .form-panel .heading h2 {
            color: #16233a;
            font-weight: 700;
            font-size: 26px;
            letter-spacing: -0.02em;
            margin: 0 0 7px;
        }
        .form-panel .heading p { color: #7d8fa6; font-size: 14px; margin: 0; }

        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-size: 11.5px;
            font-weight: 700;
            color: #4d6076;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.7px;
        }
        .input-wrap { position: relative; }
        .input-wrap > .ph {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9db0c3;
            font-size: 17px;
            transition: color 0.2s ease;
        }
        .input-wrap:focus-within > .ph { color: #1565c0; }
        .form-control {
            height: 50px;
            border: 1.5px solid #e1e9f2;
            border-radius: 12px;
            padding-left: 45px;
            padding-right: 16px;
            font-size: 14px;
            font-weight: 500;
            color: #16233a;
            background: #f7fafd;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }
        .form-control::placeholder { color: #a4b4c6; font-weight: 400; }
        .form-control:hover { border-color: #cfdded; }
        .form-control:focus {
            border-color: #1e88e5;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(30, 136, 229, 0.12);
            outline: none;
        }
        .input-wrap.has-toggle .form-control { padding-right: 50px; }
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border: none;
            background: transparent;
            color: #8ca0b4;
            cursor: pointer;
            border-radius: 9px;
            transition: background-color 0.2s ease, color 0.2s ease;
        }
        .password-toggle:hover, .password-toggle:focus {
            outline: none;
            background: rgba(30, 136, 229, 0.09);
            color: #1565c0;
        }
        .btn-login {
            position: relative;
            overflow: hidden;
            width: 100%;
            height: 52px;
            margin-top: 8px;
            background: linear-gradient(135deg, #1e88e5 0%, #0d47a1 100%);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 700;
            font-size: 15px;
            letter-spacing: 0.3px;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.25s ease, filter 0.25s ease;
            box-shadow: 0 6px 20px rgba(21, 101, 192, 0.35);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
        }
        .btn-login::after {
            content: '';
            position: absolute;
            top: 0;
            left: -70%;
            width: 45%;
            height: 100%;
            background: linear-gradient(105deg, transparent, rgba(255, 255, 255, 0.35), transparent);
            transform: skewX(-20deg);
            transition: left 0.6s ease;
        }
        .btn-login:hover {
            transform: translateY(-1px);
            filter: brightness(1.06);
            box-shadow: 0 10px 26px rgba(21, 101, 192, 0.42);
        }
        .btn-login:hover::after { left: 135%; }
        .btn-login:active { transform: translateY(0); }

        .alert {
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .alert > i { font-size: 18px; flex-shrink: 0; }
        .alert > span { flex: 1; }
        .alert-danger { background: #fef2f1; border-color: #f8cfcc; color: #b3261e; }
        .alert-success { background: #edf9f0; border-color: #c8ecd3; color: #1e7b34; }
        .alert .close {
            order: 3;
            margin-left: auto;
            padding: 2px;
            background: none;
            border: none;
            color: inherit;
            opacity: 0.55;
            font-size: 19px;
            line-height: 1;
        }
        .alert .close:hover { opacity: 0.9; }
        .error { color: #b3261e; font-size: 12.5px; font-weight: 600; margin: -12px 0 16px; }

        .login-footer {
            margin-top: 36px;
            padding-top: 22px;
            border-top: 1px solid #eef2f7;
            text-align: center;
        }
        .login-footer small {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #9db0c3;
            font-size: 12px;
        }
        .login-footer small i { font-size: 14px; color: #b3c3d4; }

        /* Compact brand header on small screens */
        @media (max-width: 820px) {
            body { padding: 0; }
            .login-shell { flex-direction: column; min-height: 100vh; border-radius: 0; max-width: none; border: none; }
            .brand-panel { flex: none; padding: 26px 28px; min-height: 0; }
            .brand-panel::before, .brand-panel::after, .ecg-line { display: none; }
            .brand-copy { margin-top: 18px; }
            .brand-copy h1 { font-size: 20px; margin-bottom: 4px; }
            .brand-copy p, .brand-feats, .brand-status { display: none; }
            .form-panel { padding: 36px 26px 30px; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body>

    <div class="login-shell">

        <!-- Brand panel -->
        <div class="brand-panel">
            <svg class="ecg-line" viewBox="0 0 460 64" preserveAspectRatio="none" aria-hidden="true">
                <path class="ecg-base"  d="M0 34 h86 l10-19 l12 38 l10-29 l8 10 h86 l10-19 l12 38 l10-29 l8 10 h86 l10-19 l12 38 l10-29 l8 10 h84"/>
                <path class="ecg-pulse" d="M0 34 h86 l10-19 l12 38 l10-29 l8 10 h86 l10-19 l12 38 l10-29 l8 10 h86 l10-19 l12 38 l10-29 l8 10 h84"/>
            </svg>
            <div class="brand-logo">
                <span class="mark"><i class="ph ph-hospital"></i></span>
                <span>Clinic Management</span>
            </div>
            <div class="brand-copy">
                <h1>Run your clinic,<br>beautifully simple.</h1>
                <p>Appointments, patient records, billing and reports — everything in one place.</p>
                <ul class="brand-feats">
                    <li><i class="ph ph-calendar-check"></i>Appointments &amp; patient queue</li>
                    <li><i class="ph ph-stethoscope"></i>Diagnoses &amp; medical history</li>
                    <li><i class="ph ph-receipt"></i>Billing, receipts &amp; reports</li>
                </ul>
                <div class="brand-status"><span class="dot"></span>Secure staff portal &middot; encrypted sign-in</div>
            </div>
        </div>

        <!-- Form panel -->
        <div class="form-panel">
            <div class="overline"><i class="ph ph-shield-checkered"></i>Staff sign-in</div>
            <div class="heading">
                <h2>Welcome back</h2>
                <p>Sign in to your account to continue</p>
            </div>

            <?php if($this->session->flashdata('failed')) : ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="ph ph-warning-circle"></i>
                    <span><?= $this->session->flashdata('failed'); ?></span>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
            <?php endif; ?>

            <?php if($this->session->flashdata('success')) : ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="ph ph-check-circle"></i>
                    <span><?= $this->session->flashdata('success'); ?></span>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
            <?php endif; ?>

            <?= validation_errors(); ?>

            <?= form_open('log_in') ?>
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrap">
                        <i class="ph ph-user"></i>
                        <input class="form-control" type="text" id="username" name="username" placeholder="Enter your username" autocomplete="off" autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap has-toggle">
                        <i class="ph ph-lock"></i>
                        <input class="form-control" type="password" id="password" name="password" placeholder="Enter your password" autocomplete="off" required>
                        <button type="button" class="password-toggle" id="toggle-password" aria-label="Show password" aria-controls="password">
                            <i class="ph ph-eye"></i>
                        </button>
                    </div>
                </div>

                <button class="btn-login" type="submit" name="submit">
                    <i class="ph ph-sign-in"></i>Sign In
                </button>
            </form>

            <div class="login-footer">
                <small><i class="ph ph-lock-key"></i>Clinic Management System &copy; <?= date('Y'); ?></small>
            </div>
        </div>

    </div>

    <script src="<?= base_url(); ?>assets/js/vendor.min.js"></script>
    <script src="<?= base_url(); ?>assets/js/app.min.js"></script>
    <script>
        (function () {
            var passwordInput = document.getElementById('password');
            var toggleButton = document.getElementById('toggle-password');

            if (!passwordInput || !toggleButton) {
                return;
            }

            var toggleIcon = toggleButton.querySelector('i');

            toggleButton.addEventListener('click', function () {
                var isPassword = passwordInput.type === 'password';

                passwordInput.type = isPassword ? 'text' : 'password';
                toggleButton.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');

                if (toggleIcon) {
                    toggleIcon.className = isPassword ? 'ph ph-eye-slash' : 'ph ph-eye';
                }
            });
        }());
    </script>
</body>
</html>
