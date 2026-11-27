<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

redirectIfLoggedIn();

$pageTitle = 'Sign In — ReClaim';
$activePage = 'login.php';

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session token expired. Please try logging in again.';
    }

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $userRow = $stmt->fetch();

        if ($userRow && password_verify($password, $userRow['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'    => (int) $userRow['id'],
                'name'  => $userRow['name'],
                'email' => $userRow['email'],
                'role'  => $userRow['role'],
            ];

            setFlash('success', 'Welcome back, ' . $userRow['name'] . '!');
            if ($userRow['role'] === 'admin') {
                redirect('admin.php');
            }
            redirect('dashboard.php');
        } else {
            $errors[] = 'Invalid email or password. Please check your credentials and try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-icon"><i class="fa-solid fa-right-to-bracket"></i></div>
                <h1>Welcome Back</h1>
                <p>Sign in to your ReClaim student or administrator account.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <div class="alert-content">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <ul class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="form-stack" novalidate>
                <?= csrfField() ?>

                <div class="form-group">
                    <label for="email">College Email</label>
                    <div class="input-with-icon">
                        <i class="fa-regular fa-envelope"></i>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= e($email) ?>"
                            placeholder="name@campus.edu"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-with-icon">
                        <i class="fa-solid fa-lock"></i>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                        >
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In
                </button>
            </form>

            <div class="demo-credentials">
                <div class="demo-header">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Demo Accounts (First Launch Seed)</span>
                </div>
                <div class="demo-buttons">
                    <button type="button" class="btn btn-soft btn-xs fill-demo-btn" data-email="aarav@campus.edu" data-pass="Student@123">
                        Student: aarav@campus.edu
                    </button>
                    <button type="button" class="btn btn-soft btn-xs fill-demo-btn" data-email="admin@campus.edu" data-pass="Admin@123">
                        Admin: admin@campus.edu
                    </button>
                </div>
                <small>Student Pass: <code>Student@123</code> &bull; Admin Pass: <code>Admin@123</code></small>
            </div>

            <p class="auth-footer-text">
                New to ReClaim? <a href="register.php">Create a student account</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
