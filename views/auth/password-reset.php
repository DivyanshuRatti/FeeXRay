<?php $heading = $mode === 'change' ? 'Choose a new password' : 'Reset your password'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $heading ?> | FeeXRay</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
    <header class="site-header">
        <nav class="navbar" aria-label="Main navigation">
            <a href="index.php" class="logo">Fee<span>X</span>Ray</a>
        </nav>
    </header>

    <main class="login-layout reset-layout">
        <section class="login-form-section" aria-labelledby="reset-heading">
            <div class="login-card">
                <div class="form-heading">
                    <h1 id="reset-heading"><?= $heading ?></h1>
                    <?php if ($mode === 'request' && !$sent): ?>
                        <p>Enter the email address you use for FeeXRay. We’ll send you a reset link.</p>
                    <?php endif; ?>
                </div>

                <?php if ($errors): ?>
                    <div class="error-box" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($mode === 'request' && $sent): ?>
                    <p class="success-box" role="status">If an account exists for that email address, you’ll receive a password reset link. Check your spam folder if you don’t see it.</p>
                <?php elseif ($mode === 'request'): ?>
                    <form method="post" action="forgot-password.php">
                        <?php csrfField(); ?>
                        <div class="form-group">
                            <label for="email">Email address</label>
                            <input type="email" id="email" name="email" autocomplete="email" maxlength="255"
                                value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                        </div>
                        <button type="submit" class="login-btn">Send reset link</button>
                    </form>
                <?php elseif ($mode === 'change'): ?>
                    <form method="post" action="reset-password.php">
                        <?php csrfField(); ?>
                        <div class="form-group">
                            <label for="password">New password</label>
                            <input type="password" id="password" name="password" autocomplete="new-password"
                                minlength="8" maxlength="72" aria-describedby="password-rules" required>
                            <small id="password-rules">Use at least 8 characters, including an uppercase letter, a lowercase letter and a number. The maximum is 72 bytes.</small>
                        </div>
                        <div class="form-group">
                            <label for="confirm">Confirm new password</label>
                            <input type="password" id="confirm" name="confirm" autocomplete="new-password"
                                minlength="8" maxlength="72" required>
                        </div>
                        <button type="submit" class="login-btn">Update password</button>
                    </form>
                <?php elseif ($mode === 'unavailable'): ?>
                    <p class="error-box" role="alert">Password reset is temporarily unavailable. Try opening your link again later.</p>
                <?php else: ?>
                    <p class="error-box" role="alert">This reset link is invalid, expired or already used.</p>
                    <p class="signup-text"><a href="forgot-password.php">Request a new reset link</a></p>
                <?php endif; ?>

                <p class="signup-text"><a href="login.php">Back to login</a></p>
            </div>
        </section>
    </main>
</body>
</html>
