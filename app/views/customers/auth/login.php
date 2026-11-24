<?php
session_start();

$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Web Application</title>

    <!-- Font Awesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --text: #172033;
            --muted: #7a8499;
            --border: #dce2ec;
            --danger: #dc3545;
        }

        body {
            min-height: 100vh;
            font-family: "Segoe UI", Arial, sans-serif;

            display: flex;
            justify-content: center;
            align-items: center;

            background:
                radial-gradient(circle at top left,
                    rgba(59, 130, 246, 0.35),
                    transparent 35%),
                radial-gradient(circle at bottom right,
                    rgba(124, 58, 237, 0.30),
                    transparent 35%),
                linear-gradient(135deg, #eef4ff, #f8f9fc);

            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 430px;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.92);

            backdrop-filter: blur(12px);

            border: 1px solid rgba(255,255,255,0.7);
            border-radius: 22px;

            padding: 42px 38px;

            box-shadow:
                0 25px 60px rgba(30, 41, 59, 0.14);

            animation: fadeUp .5s ease;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(15px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Logo */

        .logo {
            width: 68px;
            height: 68px;

            margin: 0 auto 20px;

            border-radius: 18px;

            display: flex;
            align-items: center;
            justify-content: center;

            color: white;
            font-size: 28px;

            background:
                linear-gradient(
                    135deg,
                    #2563eb,
                    #7c3aed
                );

            box-shadow:
                0 10px 25px rgba(37, 99, 235, .30);
        }

        /* Heading */

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h1 {
            font-size: 27px;
            color: var(--text);
            margin-bottom: 8px;
        }

        .login-header p {
            font-size: 14px;
            color: var(--muted);
            line-height: 1.5;
        }

        /* Form */

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper .input-icon {
            position: absolute;

            left: 15px;
            top: 50%;

            transform: translateY(-50%);

            color: #9aa4b5;
            font-size: 15px;

            pointer-events: none;
        }

        .form-control {
            width: 100%;
            height: 50px;

            border: 1px solid var(--border);
            border-radius: 11px;

            padding:
                0 45px
                0 43px;

            font-size: 14px;

            background: #fbfcfe;

            outline: none;

            transition: .2s ease;
        }

        .form-control::placeholder {
            color: #adb5bd;
        }

        .form-control:hover {
            border-color: #b7c1d1;
        }

        .form-control:focus {
            background: white;

            border-color: var(--primary);

            box-shadow:
                0 0 0 4px
                rgba(37, 99, 235, .10);
        }

        /* Password toggle */

        .password-toggle {
            position: absolute;

            right: 15px;
            top: 50%;

            transform: translateY(-50%);

            border: none;
            background: none;

            color: #8b95a7;

            cursor: pointer;

            font-size: 15px;
        }

        .password-toggle:hover {
            color: var(--primary);
        }

        /* Options */

        .login-options {
            display: flex;
            justify-content: space-between;
            align-items: center;

            margin-top: 3px;
            margin-bottom: 24px;

            font-size: 13px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 7px;

            color: #5d6677;

            cursor: pointer;
        }

        .remember input {
            accent-color: var(--primary);
        }

        .forgot-password {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        /* Login Button */

        .login-btn {
            width: 100%;
            height: 51px;

            border: none;
            border-radius: 11px;

            background:
                linear-gradient(
                    135deg,
                    #2563eb,
                    #4f46e5
                );

            color: white;

            font-size: 15px;
            font-weight: 600;

            cursor: pointer;

            box-shadow:
                0 10px 22px
                rgba(37, 99, 235, .22);

            transition: .2s ease;
        }

        .login-btn:hover {
            transform: translateY(-2px);

            box-shadow:
                0 14px 28px
                rgba(37, 99, 235, .30);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .login-btn i {
            margin-right: 7px;
        }

        /* Server-side login error */

        .login-alert {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13px;
            text-align: center;
        }

        /* Errors */

        .error-message {
            color: var(--danger);
            font-size: 12px;

            margin-top: 6px;

            display: none;
        }

        .form-control.invalid {
            border-color: var(--danger);
            background: #fffafa;
        }

        /* Footer */

        .login-footer {
            text-align: center;

            margin-top: 28px;

            font-size: 12px;

            color: #929bad;
        }

        /* Responsive */

        @media (max-width: 480px) {

            .login-card {
                padding: 34px 24px;
                border-radius: 18px;
            }

            .login-header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

<div class="login-container">

    <div class="login-card">

        <!-- Logo -->

        <div class="logo">
            <i class="fa-solid fa-layer-group"></i>
        </div>

        <!-- Header -->

        <div class="login-header">

            <h1>Welcome Back</h1>

            <p>
                Sign in to your account to continue
                to the system.
            </p>

        </div>

        <!-- Server-side Login Error -->

        <?php if ($error !== ''): ?>
            <div class="login-alert" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <!-- Form -->

        <form id="loginForm"
              action="../../controllers/AuthControllers.php"
              method="POST"
              novalidate>

            <!-- Username -->

            <div class="form-group">

                <label for="username">
                    Username
                </label>

                <div class="input-wrapper">

                    <i class="fa-solid fa-user input-icon"></i>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        placeholder="Enter your username"
                        autocomplete="username">

                </div>

                <div
                    class="error-message"
                    id="usernameError">

                    Please enter your username.

                </div>

            </div>

            <!-- Password -->

            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <div class="input-wrapper">

                    <i class="fa-solid fa-lock input-icon"></i>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Enter your password"
                        autocomplete="current-password">

                    <button
                        type="button"
                        class="password-toggle"
                        id="passwordToggle"
                        aria-label="Show password">

                        <i class="fa-solid fa-eye"></i>

                    </button>

                </div>

                <div
                    class="error-message"
                    id="passwordError">

                    Please enter your password.

                </div>

            </div>

            <!-- Options -->

            <div class="login-options">

                <label class="remember">

                    <input
                        type="checkbox"
                        name="remember">

                    Remember me

                </label>

                <a href="#"
                   class="forgot-password">

                    Forgot password?

                </a>

            </div>

            <!-- Button -->

            <button
                type="submit"
                class="login-btn">

                <i class="fa-solid fa-right-to-bracket"></i>

                Sign In

            </button>

        </form>

        <!-- Footer -->

        <div class="login-footer">

            &copy; 2026 Web Application.
            All rights reserved.

        </div>

    </div>

</div>


<script>

    const form =
        document.getElementById("loginForm");

    const username =
        document.getElementById("username");

    const password =
        document.getElementById("password");

    const usernameError =
        document.getElementById("usernameError");

    const passwordError =
        document.getElementById("passwordError");

    const passwordToggle =
        document.getElementById("passwordToggle");


    /* ============================
       Show / Hide Password
    ============================ */

    passwordToggle.addEventListener(
        "click",
        function () {

            const icon =
                this.querySelector("i");

            if (password.type === "password") {

                password.type = "text";

                icon.classList.remove(
                    "fa-eye"
                );

                icon.classList.add(
                    "fa-eye-slash"
                );

                this.setAttribute(
                    "aria-label",
                    "Hide password"
                );

            } else {

                password.type = "password";

                icon.classList.remove(
                    "fa-eye-slash"
                );

                icon.classList.add(
                    "fa-eye"
                );

                this.setAttribute(
                    "aria-label",
                    "Show password"
                );
            }
        }
    );


    /* ============================
       Validation
    ============================ */

    form.addEventListener(
        "submit",
        function (event) {

            let valid = true;

            clearErrors();

            /* Username */

            if (username.value.trim() === "") {

                showError(
                    username,
                    usernameError
                );

                valid = false;
            }

            /* Password */

            if (password.value === "") {

                showError(
                    password,
                    passwordError
                );

                valid = false;
            }

            /* Stop invalid submission */

            if (!valid) {

                event.preventDefault();

            }

        }
    );


    /* ============================
       Remove error while typing
    ============================ */

    username.addEventListener(
        "input",
        function () {

            removeError(
                username,
                usernameError
            );

        }
    );


    password.addEventListener(
        "input",
        function () {

            removeError(
                password,
                passwordError
            );

        }
    );


    /* ============================
       Functions
    ============================ */

    function showError(
        input,
        errorElement
    ) {

        input.classList.add("invalid");

        errorElement.style.display =
            "block";

    }


    function removeError(
        input,
        errorElement
    ) {

        input.classList.remove("invalid");

        errorElement.style.display =
            "none";

    }


    function clearErrors() {

        removeError(
            username,
            usernameError
        );

        removeError(
            password,
            passwordError
        );

    }

</script>

</body>
</html>