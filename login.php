<?php
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare('
        SELECT u.id, u.full_name, u.email, u.password_hash, r.name AS role_name
        FROM users u
        JOIN roles r ON r.id = u.role_id
        WHERE u.email = ? AND u.is_active = 1
        LIMIT 1
    ');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password_hash'])) {
        if ($user['role_name'] === 'cliente') {
            flash('error', 'Este acceso es solo para el personal de Beauty Secrets.');
            header('Location: login.php');
            exit;
        }
        $allowedModules = getUserAllowedModules($conn, (int) $user['id'], $user['role_name']);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role_name' => $user['role_name'],
            'allowed_modules' => $allowedModules,
        ];
        header('Location: dashboard.php');
        exit;
    }
    flash('error', 'Credenciales invalidas.');
    header('Location: login.php');
    exit;
}

$pageTitle = 'Ingresar — Beauty Secrets';
require 'includes/header.php';
?>
<section class="auth-shell">
    <article class="auth-visual cronos-auth-visual login-service-visual">
        <img src="<?= e(appUrl('assets/img/services/limpieza-facial.jpg')) ?>" alt="Cuidado facial en Beauty Secrets">
    </article>
    <article class="card auth-card">
        <h2>Iniciar sesión</h2>
        <p class="muted">Solo personal autorizado (admin / staff).</p>
        <form method="post">
            <label>Email</label>
            <input type="email" name="email" required placeholder="tuemail@gmail.com">
            <label>Contraseña</label>
            <input type="password" name="password" required placeholder="********">
            <button type="submit">Entrar al panel</button>
        </form>
        <p class="muted" style="margin-top:10px;">
            ¿Cliente? <a href="index.php"><strong>Agenda tu servicio aquí</strong></a>.
        </p>
    </article>
</section>
<?php require 'includes/footer.php'; ?>
