<?php
require_once __DIR__ . '/../../config/config.php';
require_roles(['Admin']);
$pageTitle = 'User Management';
$user = current_user();
$roles = ['Admin','Dentist','Staff','Patient'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'save_user') {
        $id = (int)($_POST['id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $contact = trim($_POST['contact_number'] ?? '');
        $role = trim($_POST['role'] ?? 'Patient');
        $active = (int)($_POST['is_active'] ?? 1);
        $password = $_POST['password'] ?? '';
        if ($id > 0) {
            if ($password) {
                $pdo->prepare('UPDATE users SET full_name=?, email=?, username=?, contact_number=?, role=?, is_active=?, password=? WHERE id=?')->execute([$fullName,$email,$username,$contact,$role,$active,password_hash($password,PASSWORD_DEFAULT),$id]);
            } else {
                $pdo->prepare('UPDATE users SET full_name=?, email=?, username=?, contact_number=?, role=?, is_active=? WHERE id=?')->execute([$fullName,$email,$username,$contact,$role,$active,$id]);
            }
            $_SESSION['flash_success'] = 'User updated successfully.';
        } else {
            $exists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? OR username = ?');
            $exists->execute([$email, $username]);
            if ($exists->fetchColumn() > 0) {
                $_SESSION['flash_error'] = 'Duplicate email or username detected.';
                redirect('modules/users/index.php');
            }
            $pdo->prepare('INSERT INTO users (full_name,email,username,password,contact_number,role,is_active) VALUES (?,?,?,?,?,?,?)')->execute([$fullName,$email,$username,password_hash($password ?: 'Password@123', PASSWORD_DEFAULT),$contact,$role,$active]);
            $_SESSION['flash_success'] = 'User added successfully.';
        }
        redirect('modules/users/index.php');
    }
    if ($action === 'delete_user') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        $_SESSION['flash_success'] = 'User deleted.';
        redirect('modules/users/index.php');
    }
}
$users = $pdo->query('SELECT id, full_name, email, username, contact_number, role, is_active, created_at FROM users ORDER BY created_at DESC')->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<section class="card"><div class="toolbar"><div><h3>User Management</h3><p class="muted">Admin can create users, assign roles, and activate or deactivate accounts.</p></div><button class="btn" data-modal-open="userModal">Add User</button></div><div class="table-wrap"><table><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Contact</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($users as $managedUser): ?><tr><td><strong><?= e($managedUser['full_name']) ?></strong><br><small><?= e($managedUser['email']) ?></small></td><td><?= e($managedUser['username']) ?></td><td><?= e($managedUser['role']) ?></td><td><?= e($managedUser['contact_number']) ?></td><td><span class="status <?= $managedUser['is_active'] ? 'Completed' : 'Cancelled' ?>"><?= $managedUser['is_active'] ? 'Active' : 'Inactive' ?></span></td><td class="flex"><button type="button" class="btn warning" onclick='fillUserForm(<?= json_encode($managedUser, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'>Edit</button><?php if($managedUser['id'] != $user['id']): ?><form method="POST" onsubmit="return confirm('Delete this user?')"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="delete_user"><input type="hidden" name="id" value="<?= $managedUser['id'] ?>"><button class="btn danger">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<div class="modal" id="userModal"><div class="modal-content"><div class="toolbar"><h3>User Form</h3><button class="btn secondary" data-modal-close="userModal">Close</button></div><form method="POST" class="form-grid"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="save_user"><input type="hidden" name="id" id="user_id"><div><label>Full Name</label><input type="text" name="full_name" id="user_full_name" required></div><div><label>Email</label><input type="email" name="email" id="user_email" required></div><div><label>Username</label><input type="text" name="username" id="user_username" required></div><div><label>Contact Number</label><input type="text" name="contact_number" id="user_contact_number"></div><div><label>Role</label><select name="role" id="user_role"><?php foreach($roles as $role): ?><option><?= e($role) ?></option><?php endforeach; ?></select></div><div><label>Status</label><select name="is_active" id="user_is_active"><option value="1">Active</option><option value="0">Inactive</option></select></div><div class="full"><label>Password <?= '(leave blank to keep current)' ?></label><input type="password" name="password"></div><div class="full"><button type="submit">Save User</button></div></form></div></div>
<script>
function fillUserForm(data){ toggleModal('userModal', true); document.getElementById('user_id').value=data.id||''; document.getElementById('user_full_name').value=data.full_name||''; document.getElementById('user_email').value=data.email||''; document.getElementById('user_username').value=data.username||''; document.getElementById('user_contact_number').value=data.contact_number||''; document.getElementById('user_role').value=data.role||'Patient'; document.getElementById('user_is_active').value=data.is_active||1; }
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
