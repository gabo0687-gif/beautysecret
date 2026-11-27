<?php
require_once 'config.php';
requireLogin();
requireModuleAccess('users');
if (!isAdmin()) {
    flash('error', 'Solo administradores pueden gestionar usuarios.');
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create_user';

    if ($action === 'update_permissions') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $selectedModules = $_POST['modules'] ?? [];
        if (!is_array($selectedModules)) {
            $selectedModules = [];
        }

        $userCheck = $conn->prepare("
            SELECT u.id, r.name AS role_name
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.id = ? AND r.name <> 'cliente'
            LIMIT 1
        ");
        $userCheck->bind_param('i', $userId);
        $userCheck->execute();
        $targetUser = $userCheck->get_result()->fetch_assoc();

        if (!$targetUser) {
            flash('error', 'Usuario invalido para permisos.');
            header('Location: users.php');
            exit;
        }

        if ($targetUser['role_name'] === 'admin') {
            flash('success', 'Admin siempre tiene acceso total.');
            header('Location: users.php');
            exit;
        }

        $allowedKeys = array_keys(getAllModules());
        $selectedModules = array_values(array_intersect($selectedModules, $allowedKeys));

        $deleteStmt = $conn->prepare("DELETE FROM user_module_permissions WHERE user_id = ?");
        $deleteStmt->bind_param('i', $userId);
        $deleteStmt->execute();

        if (!empty($selectedModules)) {
            $insertStmt = $conn->prepare("
                INSERT INTO user_module_permissions (user_id, module_key, is_allowed)
                VALUES (?, ?, 1)
            ");
            foreach ($selectedModules as $moduleKey) {
                $insertStmt->bind_param('is', $userId, $moduleKey);
                $insertStmt->execute();
            }
        }

        if ((int) ($_SESSION['user']['id'] ?? 0) === $userId) {
            $_SESSION['user']['allowed_modules'] = getUserAllowedModules($conn, $userId, $targetUser['role_name']);
        }

        flash('success', 'Permisos actualizados.');
    } elseif ($action === 'update_user') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $isActive = (int) ($_POST['is_active'] ?? 0);
        $newPassword = $_POST['new_password'] ?? '';

        if ($userId > 0 && $fullName !== '' && $email !== '' && $roleId > 0) {
            $roleCheck = $conn->prepare("SELECT id FROM roles WHERE id = ? AND name <> 'cliente' LIMIT 1");
            $roleCheck->bind_param('i', $roleId);
            $roleCheck->execute();
            $allowedRole = $roleCheck->get_result()->fetch_assoc();
            if (!$allowedRole) {
                flash('error', 'Solo puedes asignar roles internos (admin/staff).');
                header('Location: users.php');
                exit;
            }

            if (trim($newPassword) !== '') {
                $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('
                    UPDATE users
                    SET full_name = ?, email = ?, phone = ?, role_id = ?, is_active = ?, password_hash = ?
                    WHERE id = ?
                    LIMIT 1
                ');
                $stmt->bind_param('sssissi', $fullName, $email, $phone, $roleId, $isActive, $passwordHash, $userId);
            } else {
                $stmt = $conn->prepare('
                    UPDATE users
                    SET full_name = ?, email = ?, phone = ?, role_id = ?, is_active = ?
                    WHERE id = ?
                    LIMIT 1
                ');
                $stmt->bind_param('sssiii', $fullName, $email, $phone, $roleId, $isActive, $userId);
            }
            if ($stmt->execute()) {
                flash('success', 'Usuario actualizado.');
            } else {
                flash('error', 'No se pudo actualizar el usuario. Verifica email unico.');
            }
        } else {
            flash('error', 'Completa los datos requeridos para editar.');
        }
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $roleId = (int) ($_POST['role_id'] ?? 0);

        if ($fullName !== '' && $email !== '' && $password !== '' && $roleId > 0) {
            $roleCheck = $conn->prepare("SELECT id FROM roles WHERE id = ? AND name <> 'cliente' LIMIT 1");
            $roleCheck->bind_param('i', $roleId);
            $roleCheck->execute();
            $allowedRole = $roleCheck->get_result()->fetch_assoc();
            if (!$allowedRole) {
                flash('error', 'No puedes crear clientes desde este modulo.');
                header('Location: users.php');
                exit;
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (full_name, email, phone, password_hash, role_id, is_active) VALUES (?,?,?,?,?,1)');
            $stmt->bind_param('ssssi', $fullName, $email, $phone, $hash, $roleId);
            if ($stmt->execute()) {
                flash('success', 'Usuario creado.');
            } else {
                flash('error', 'No se pudo crear el usuario. Verifica email unico.');
            }
        } else {
            flash('error', 'Completa los datos requeridos.');
        }
    }
    header('Location: users.php');
    exit;
}

$roles = $conn->query("SELECT id, name FROM roles WHERE name <> 'cliente' ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$modulesMap = getAllModules();
$assignableModuleKeys = array_values(array_filter(array_keys($modulesMap), static fn($key) => $key !== 'users'));
$users = $conn->query("
    SELECT u.id, u.full_name, u.email, u.phone, u.is_active, u.role_id, r.name AS role_name
    FROM users u
    JOIN roles r ON r.id = u.role_id
    WHERE r.name <> 'cliente'
    ORDER BY u.id DESC
")->fetch_all(MYSQLI_ASSOC);

$permissionRows = $conn->query("
    SELECT user_id, module_key
    FROM user_module_permissions
    WHERE is_allowed = 1
")->fetch_all(MYSQLI_ASSOC);

$permissionsByUser = [];
foreach ($permissionRows as $row) {
    $uid = (int) $row['user_id'];
    if (!isset($permissionsByUser[$uid])) {
        $permissionsByUser[$uid] = [];
    }
    $permissionsByUser[$uid][] = $row['module_key'];
}

require 'includes/header.php';
?>
<section class="grid grid-2">
    <article class="card">
        <h3>Nuevo usuario</h3>
        <form method="post">
            <input type="hidden" name="action" value="create_user">
            <label>Nombre completo</label>
            <input type="text" name="full_name" required>
            <label>Email</label>
            <input type="email" name="email" required>
            <label>Telefono</label>
            <input type="text" name="phone">
            <label>Contrasena</label>
            <input type="password" name="password" required>
            <label>Rol</label>
            <select name="role_id" required>
                <option value="">Selecciona...</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= (int) $role['id'] ?>"><?= e($role['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Guardar usuario</button>
        </form>
    </article>
    <article class="card">
        <h3>Usuarios internos</h3>
        <div class="table-wrap">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>Nombre</th><th>Email</th><th>Telefono</th><th>Rol</th><th>Activo</th><th>Accion</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td data-label="Nombre"><?= e($u['full_name']) ?></td>
                            <td data-label="Email"><?= e($u['email']) ?></td>
                            <td data-label="Telefono"><?= e((string) $u['phone']) ?></td>
                            <td data-label="Rol"><?= e($u['role_name']) ?></td>
                            <td data-label="Activo"><?= ((int) $u['is_active'] === 1) ? 'Si' : 'No' ?></td>
                            <td data-label="Accion">
                                <button
                                    type="button"
                                    class="user-edit-btn modal-trigger"
                                    data-modal-target="userEditModal"
                                    data-user-id="<?= (int) $u['id'] ?>"
                                    data-full-name="<?= e($u['full_name']) ?>"
                                    data-email="<?= e($u['email']) ?>"
                                    data-phone="<?= e((string) $u['phone']) ?>"
                                    data-role-id="<?= (int) $u['role_id'] ?>"
                                    data-is-active="<?= (int) $u['is_active'] ?>"
                                >✏️</button>
                                <?php
                                $permissionList = $permissionsByUser[(int) $u['id']] ?? [];
                                if (empty($permissionList)) {
                                    $permissionList = $u['role_name'] === 'admin'
                                        ? array_keys($modulesMap)
                                        : array_values(array_filter(array_keys($modulesMap), static fn($key) => $key !== 'users'));
                                }
                                ?>
                                <button
                                    type="button"
                                    class="user-edit-btn modal-trigger user-permissions-btn"
                                    data-modal-target="userPermissionsModal"
                                    data-user-id="<?= (int) $u['id'] ?>"
                                    data-user-name="<?= e($u['full_name']) ?>"
                                    data-role-name="<?= e($u['role_name']) ?>"
                                    data-permissions="<?= e(implode(',', $permissionList)) ?>"
                                >🔐</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<div id="userEditModal" class="modal-overlay" aria-hidden="true">
    <div class="modal-card">
        <button class="modal-close" type="button" data-modal-close="userEditModal">x</button>
        <h3>Editar usuario</h3>
        <form method="post" class="grid grid-2 booking-form">
            <input type="hidden" name="action" value="update_user">
            <input type="hidden" name="user_id" id="edit_user_id">
            <div class="form-group">
                <label>Nombre completo</label>
                <input type="text" name="full_name" id="edit_user_full_name" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" id="edit_user_email" required>
            </div>
            <div class="form-group">
                <label>Telefono</label>
                <input type="text" name="phone" id="edit_user_phone">
            </div>
            <div class="form-group">
                <label>Rol</label>
                <select name="role_id" id="edit_user_role_id" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= (int) $role['id'] ?>"><?= e($role['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Activo</label>
                <select name="is_active" id="edit_user_is_active" required>
                    <option value="1">Si</option>
                    <option value="0">No</option>
                </select>
            </div>
            <div class="form-group form-group-full">
                <label>Nueva contrasena (opcional)</label>
                <input type="password" name="new_password" id="edit_user_new_password" placeholder="Deja vacio para no cambiarla">
            </div>
            <div class="form-group form-group-full">
                <button type="submit">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<div id="userPermissionsModal" class="modal-overlay" aria-hidden="true">
    <div class="modal-card">
        <button class="modal-close" type="button" data-modal-close="userPermissionsModal">x</button>
        <h3>Permisos por usuario</h3>
        <p class="muted" id="permissionsUserInfo">Selecciona modulos visibles para este usuario.</p>
        <form method="post" id="userPermissionsForm" class="grid">
            <input type="hidden" name="action" value="update_permissions">
            <input type="hidden" name="user_id" id="permissions_user_id">
            <div class="permissions-grid">
                <?php foreach ($assignableModuleKeys as $moduleKey): ?>
                    <label class="permission-item">
                        <input type="checkbox" name="modules[]" value="<?= e($moduleKey) ?>" class="permission-module-checkbox">
                        <?= e($modulesMap[$moduleKey]['label']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <button type="submit" id="permissionsSaveBtn">Guardar permisos</button>
        </form>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
