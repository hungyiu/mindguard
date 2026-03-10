<?php
/**
 * Unified Login Page
 * Single entry point for all roles: parent, guardian, therapist, admin
 */

define('MINDGUARD_APP', true);
require_once 'includes/config.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

SessionManager::start();

// If already logged in, redirect to dashboard
if (SessionManager::isLoggedIn()) {
    redirect(BASE_URL . '/dashboard/');
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please refresh and try again.';
    }

    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($error) && (empty($email) || empty($password))) {
        $error = 'Please enter your email and password.';
    } elseif (empty($error)) {
        try {
            // Query user from database
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_verified = TRUE");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Login successful
                SessionManager::login($user);
                
                // Redirect based on role
                switch ($user['role']) {
                    case ROLE_PARENT:
                        redirect(BASE_URL . '/dashboard/parent/');
                        break;
                    case ROLE_GUARDIAN:
                        // Guardian shares the same dashboard as parent
                        redirect(BASE_URL . '/dashboard/parent/');
                        break;
                    case ROLE_THERAPIST:
                        redirect(BASE_URL . '/dashboard/therapist/');
                        break;
                    case ROLE_ADMIN:
                        redirect(BASE_URL . '/dashboard/admin/');
                        break;
                    default:
                        redirect(BASE_URL . '/dashboard/');
                }
            } else {
                $error = 'Invalid email or password. Please try again.';
            }
        } catch (PDOException $e) {
            $error = 'Login failed. Please try again later.';
            error_log('Login error: ' . $e->getMessage());
        }
    }
}

// Get flash message if any
$flash = SessionManager::getFlash();
if ($flash) {
    if ($flash['type'] === 'success') {
        $success = $flash['message'];
    } else {
        $error = $flash['message'];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Sign In • MindBuddy</title>
  <link rel="stylesheet" href="assets/css/common.css" />
  <link rel="stylesheet" href="assets/css/landing.css" />
</head>

<body class="landing">
  <!-- decorative blobs -->
  <div class="blob blob--1" aria-hidden="true"></div>
  <div class="blob blob--2" aria-hidden="true"></div>
  <div class="blob blob--3" aria-hidden="true"></div>

  <header class="topnav">
    <div class="topnav__inner">
      <a class="brand" href="index.php">
        <span class="brand__mark" aria-hidden="true"></span>
        <span class="brand__name">MindBuddy</span>
      </a>

      <nav class="pillnav" aria-label="Primary">
        <a href="index.php#home" class="pillnav__link">Home</a>
        <a href="index.php#features" class="pillnav__link">Features</a>
        <a href="index.php#contact" class="pillnav__link">Contact</a>
      </nav>

      <div class="topnav__actions">
        <a class="btnlite" href="register.php">Create account</a>
        <a class="btnpill" href="index.php">Back ↩</a>
      </div>
    </div>
  </header>

  <main class="wrap" style="padding-top: 26px;">
    <section class="auth2">
      <div class="auth2__card">
        <div class="auth2__head">
          <div class="eyebrow" style="margin-bottom: 10px;">
            <span class="dot"></span>
            Supporter Login
          </div>

          <h1 class="auth2__title">
            Welcome back —
            <span class="word word--purple">sign in</span>
          </h1>

          <p class="auth2__sub">
            Choose your role and sign in to access the supporter dashboard.
          </p>

          <?php if ($success): ?>
          <div class="auth-msg auth-msg--success" id="regSuccess">
            <?= sanitize($success) ?>
          </div>
          <?php else: ?>
          <div class="auth-msg auth-msg--success" id="regSuccess" hidden>
            Account created successfully. Please sign in.
          </div>
          <?php endif; ?>

          <?php if ($error): ?>
          <div class="auth-msg auth-msg--error">
            <?= sanitize($error) ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Role pills (visual — actual role resolved from DB) -->
        <div class="rolepills" role="tablist" aria-label="Supporter role">
          <button class="rolepill is-active" type="button" data-role="therapist" role="tab" aria-selected="true">
            Therapist
          </button>
          <button class="rolepill" type="button" data-role="parent" role="tab" aria-selected="false">
            Parent
          </button>
          <button class="rolepill" type="button" data-role="guardian" role="tab" aria-selected="false">
            Guardian
          </button>
        </div>

        <!-- Login Form -->
        <form id="loginForm" class="auth2__form" method="POST" action="">
          <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>" />
          <input type="hidden" id="roleInput" name="role_hint" value="therapist" />

          <div class="frow">
            <label class="flabel" for="email">Email</label>
            <input class="finput" id="email" name="email" type="email"
                   placeholder="you@email.com" autocomplete="email" required
                   value="<?= sanitize($_POST['email'] ?? '') ?>" />
            <div class="ferror" id="emailErr" hidden>Please enter a valid email.</div>
          </div>

          <div class="frow">
            <label class="flabel" for="password">Password</label>
            <div class="pwrow">
              <input class="finput" id="password" name="password" type="password"
                     placeholder="••••••••" autocomplete="current-password" required
                     style="flex: 1;" />
              <button class="pwbtn" id="togglePw" type="button" aria-label="Toggle password visibility">
                <img src="assets/images/icons/view.png" alt="Show password"
                     class="pwicon" data-state="hidden" />
              </button>
            </div>
            <div class="ferror" id="pwErr" hidden>Password must be at least 6 characters.</div>
          </div>

          <div class="auth2__row">
            <label class="ck">
              <input type="checkbox" id="rememberMe" name="remember_me" />
              <span>Remember me</span>
            </label>
            <a class="linklite" href="forgot-password.php">Forgot password?</a>
          </div>

          <button class="btnpill btnpill--big" type="submit">
            Sign in <span aria-hidden="true">→</span>
          </button>

          <div class="auth2__alt">
            New here? <a class="linklite" href="register.php">Create an account</a>
          </div>
        </form>
      </div>

      <!-- Right side helper panel -->
      <aside class="auth2__side">
        <div class="sidecard">
          <div class="sidecard__top">
            <div class="sidebadge">What you can do after login</div>
          </div>

          <ul class="sidelist">
            <li><span class="sicon">📊</span> View mood trends and emotion charts</li>
            <li><span class="sicon">🚨</span> Review risk alerts (keywords)</li>
            <li><span class="sicon">🗒️</span> Add records &amp; notes for each child</li>
            <li><span class="sicon">💬</span> Read conversation history (read-only)</li>
          </ul>

          <div class="sideactions">
            <a class="btnghost" href="index.php#features">See features</a>
            <a class="btnpill" href="register.php">Get started ↗</a>
          </div>
        </div>
      </aside>
    </section>
  </main>

  <script src="assets/js/login.js"></script>
</body>
</html>

