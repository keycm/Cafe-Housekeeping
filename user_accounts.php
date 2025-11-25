<?php
include 'session_check.php';
// Connect to the correct database for users
include 'db_connect.php';
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// Fetch all users
$sql = "SELECT id, fullname, username, email, role FROM users ORDER BY fullname ASC";
$result = $conn->query($sql);

// Function to get initials from a name for the avatar
function getInitials($name) {
    $words = explode(" ", $name);
    $initials = "";
    foreach ($words as $w) {
        if (!empty($w)) {
            $initials .= strtoupper($w[0]);
        }
    }
    return substr($initials, 0, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Accounts - Cafe Emmanuel</title>

<link rel="stylesheet" href="CSS/admin.css"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Akaya+Telivigala&family=Archivo+Black&family=Archivo+Narrow:wght@400;700&family=Birthstone+Bounce:wght@500&family=Inknut+Antiqua:wght@600&family=Playfair+Display:wght@400;600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">

<style>
    :root {
        --primary-color: #B95A4B;
        --primary-dark: #9C4538;
        --secondary-color: #3C2A21;
        --text-color: #333;
        --heading-color: #1F1F1F;
        --bg-light: #fcfbf8;
        --card-bg: #FFFFFF;
        --border-color: #EAEAEA;
        --green-accent: #2e7d32;
        --red-accent: #c62828;
        --blue-accent: #1565c0;
        --orange-accent: #ef6c00;
        
        /* Fonts */
        --font-heading: 'Playfair Display', serif;
        --font-body: 'Lato', sans-serif;
    }

    body {
        font-family: var(--font-body);
        background-color: var(--bg-light);
        color: var(--text-color);
        margin: 0;
        overflow: hidden;
    }

    .admin-container {
        display: flex;
        height: 100vh;
    }

    .main-content {
        flex: 1;
        background-color: var(--bg-light);
        padding: 30px;
        overflow-y: auto;
        height: 100vh;
    }

    .main-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .main-header h1 {
        font-family: var(--font-heading);
        font-size: 2rem;
        font-weight: 700;
        color: var(--secondary-color);
        margin: 0;
    }

    .header-icons {
        display: flex;
        align-items: center;
        gap: 1.5rem;
    }
    .header-icons i {
        font-size: 1.2rem;
        color: var(--primary-color);
        cursor: pointer;
        transition: color 0.3s;
    }
    .header-icons i:hover { color: var(--primary-dark); }
    .header-icons img {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        border: 2px solid var(--primary-color);
        object-fit: cover;
    }

    /* --- Alerts --- */
    .alert { padding: 15px 20px; margin-bottom: 25px; border-radius: 12px; font-size: 0.95rem; font-weight: 500; display: flex; align-items: center; gap: 10px; }
    .alert-success { background: #e8f5e9; color: var(--green-accent); border: 1px solid #c8e6c9; }
    .alert-error { background: #ffebee; color: var(--red-accent); border: 1px solid #ffcdd2; }

    /* --- Action Buttons --- */
    .btn-add {
        background-color: var(--primary-color);
        color: white;
        padding: 10px 20px;
        border-radius: 30px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
    }
    .btn-add:hover { background-color: var(--primary-dark); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(185, 90, 75, 0.3); }

    /* --- Table Card --- */
    .table-card {
        background: var(--card-bg);
        padding: 25px;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        border: 1px solid var(--border-color);
        overflow-x: auto;
    }
    
    .users-table { width: 100%; border-collapse: collapse; white-space: nowrap; }
    .users-table th {
        text-align: left;
        padding: 15px;
        font-weight: 700;
        font-size: 0.85rem;
        color: #666;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid var(--border-color);
        background-color: #fafafa;
    }
    .users-table td {
        padding: 15px;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.95rem;
        color: var(--text-color);
        vertical-align: middle;
    }
    .users-table tr:hover { background-color: #fcfcfc; }

    /* --- User Info Cell --- */
    .user-cell { display: flex; align-items: center; gap: 12px; }
    .avatar { 
        width: 40px; height: 40px; border-radius: 50%; 
        background-color: rgba(185, 90, 75, 0.1); color: var(--primary-color);
        display: flex; align-items: center; justify-content: center; 
        font-weight: 700; font-size: 0.9rem;
    }
    .user-info { display: flex; flex-direction: column; }
    .user-info .fullname { font-weight: 600; color: var(--text-color); }
    .user-info .username { font-size: 0.8rem; color: #888; }

    /* --- Role Badges --- */
    .role-badge { padding: 5px 12px; border-radius: 30px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 6px; }
    .role-super_admin { background-color: #fff3e0; color: var(--orange-accent); border: 1px solid #ffe0b2; }
    .role-admin { background-color: #e3f2fd; color: var(--blue-accent); border: 1px solid #bbdefb; }
    .role-user { background-color: #f5f5f5; color: #616161; border: 1px solid #e0e0e0; }

    /* --- Actions --- */
    .action-btn { 
        padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; 
        text-decoration: none; border: none; cursor: pointer; transition: all 0.2s; display: inline-block;
    }
    .btn-edit { background-color: #e3f2fd; color: var(--blue-accent); margin-right: 5px; }
    .btn-edit:hover { background-color: #bbdefb; }
    .btn-delete { background-color: #ffebee; color: var(--red-accent); }
    .btn-delete:hover { background-color: #ffcdd2; }
    .current-user { font-style: italic; color: #999; font-size: 0.85rem; }

    /* --- Modals (Modern) --- */
    .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center; backdrop-filter: blur(3px); }
    .modal-overlay.active { display: flex; }
    .modal-container { background: #ffffff; padding: 30px; border-radius: 16px; width: 90%; max-width: 500px; position: relative; box-shadow: 0 15px 40px rgba(0,0,0,0.15); animation: slideUp 0.3s ease; }
    
    .modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 15px; margin-bottom: 20px; }
    .modal-header h2 { font-family: var(--font-heading); margin: 0; font-size: 1.5rem; color: var(--secondary-color); }
    .close-modal { font-size: 1.5rem; color: #aaa; cursor: pointer; border: none; background: transparent; transition: color 0.2s; }
    .close-modal:hover { color: var(--primary-color); }

    /* Form Styles */
    .form-group { margin-bottom: 15px; }
    .form-group label { display: block; font-size: 0.9rem; font-weight: 600; color: var(--text-color); margin-bottom: 6px; }
    .form-control { width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid #ccc; font-size: 0.95rem; font-family: var(--font-body); outline: none; transition: border-color 0.3s; box-sizing: border-box; }
    .form-control:focus { border-color: var(--primary-color); }
    .form-text { font-size: 0.8rem; color: #888; margin-top: 4px; display: block; }

    /* Role Options (Radio Cards) */
    .role-option { border: 2px solid #eee; border-radius: 10px; padding: 15px; margin-bottom: 10px; cursor: pointer; transition: all 0.2s; position: relative; }
    .role-option:hover { border-color: #ccc; background: #f9f9f9; }
    .role-option.selected { border-color: var(--primary-color); background: rgba(185, 90, 75, 0.05); }
    .role-option input[type="radio"] { position: absolute; opacity: 0; }
    
    .role-title { font-weight: 700; color: var(--secondary-color); font-size: 1rem; display: flex; align-items: center; gap: 8px; margin-bottom: 5px; }
    .role-desc { font-size: 0.85rem; color: #666; margin: 0; line-height: 1.4; }
    .check-icon { position: absolute; top: 15px; right: 15px; color: var(--primary-color); font-size: 1.2rem; display: none; }
    .role-option.selected .check-icon { display: block; }

    .modal-footer { margin-top: 25px; display: flex; gap: 10px; }
    .btn-modal { flex: 1; padding: 12px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer; font-size: 0.95rem; transition: background 0.3s; }
    .btn-save { background-color: var(--primary-color); color: white; }
    .btn-save:hover { background-color: var(--primary-dark); }
    .btn-cancel { background-color: #f0f0f0; color: #555; }
    .btn-cancel:hover { background-color: #e0e0e0; }

    @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>
</head>
<body>
<div class="admin-container">
  
  <?php include 'admin_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>User Accounts</h1>
      <div class="header-icons">
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin'): ?>
            <button onclick="openAddAdminModal()" class="btn-add">
                <i class="fas fa-user-plus"></i> Add New Admin
            </button>
        <?php endif; ?>
        <img src="logo.png" alt="Admin Profile">
      </div>
    </header>

    <?php if (isset($_GET['success'])): ?>
      <div class="alert alert-success">
        <?php 
        if ($_GET['success'] === 'role_changed') {
            echo '<i class="fas fa-check-circle"></i> User role has been updated successfully.';
        } elseif ($_GET['success'] === 'user_deleted') {
            echo '<i class="fas fa-check-circle"></i> User has been deleted successfully.';
        } elseif ($_GET['success'] === 'admin_created') {
            echo '<i class="fas fa-check-circle"></i> Admin account has been created successfully.';
        }
        ?>
      </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['admin_create_error'])): ?>
      <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['admin_create_error']); ?>
      </div>
      <?php unset($_SESSION['admin_create_error']); ?>
    <?php endif; ?>

    <div class="table-card">
        <table class="users-table">
          <thead>
            <tr>
              <th>User Profile</th>
              <th>Email Address</th>
              <th>Access Role</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result->fetch_assoc()) : ?>
              <tr>
                <td>
                    <div class="user-cell">
                        <div class="avatar"><?php echo getInitials($row['fullname']); ?></div>
                        <div class="user-info">
                            <div class="fullname"><?php echo htmlspecialchars($row['fullname']); ?></div>
                            <div class="username">@<?php echo htmlspecialchars($row['username']); ?></div>
                        </div>
                    </div>
                </td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td>
                    <?php 
                    $roleClass = 'role-' . $row['role'];
                    $icon = 'fa-user';
                    $label = 'User';
                    
                    if($row['role'] === 'super_admin') { $icon = 'fa-crown'; $label = 'Super Admin'; }
                    elseif($row['role'] === 'admin') { $icon = 'fa-user-shield'; $label = 'Admin'; }
                    ?>
                    <span class="role-badge <?php echo $roleClass; ?>">
                        <i class="fas <?php echo $icon; ?>"></i> <?php echo $label; ?>
                    </span>
                </td>
                <td>
                    <?php if ($row['id'] != $_SESSION['user_id']): ?>
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin'): ?>
                            <button onclick="openRoleModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['fullname'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['username'], ENT_QUOTES); ?>', '<?php echo $row['role']; ?>')" class="action-btn btn-edit" title="Edit Role">
                                Edit
                            </button>
                        <?php endif; ?>
                        <a href="user_actions.php?action=delete&id=<?php echo $row['id']; ?>" class="action-btn btn-delete" title="Delete User" onclick="return confirm('Are you sure you want to delete this user?')">
                            Delete
                        </a>
                    <?php else: ?>
                        <span class="current-user">(You)</span>
                    <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
    </div>
  </main>
</div>

<div id="roleModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Change User Role</h2>
            <button class="close-modal" onclick="closeRoleModal()">&times;</button>
        </div>
        <div style="padding: 0 30px 30px;">
            <div style="background:#f9f9f9; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #eee;">
                <small style="color:#888; text-transform:uppercase; font-weight:700; font-size:0.7rem;">Selected User</small>
                <div id="modalUserName" style="font-weight:600; font-size:1.1rem; color:var(--secondary-color);"></div>
            </div>
            
            <form id="roleChangeForm" method="POST" action="update_role.php">
                <input type="hidden" name="user_id" id="modalUserId">
                
                <div class="role-option" id="roleUser" onclick="selectRole('user')">
                    <input type="radio" name="new_role" value="user" id="radio_user">
                    <div class="role-title"><i class="fas fa-user"></i> User</div>
                    <p class="role-desc">Standard access. Can view menu, place orders, and manage own profile.</p>
                    <i class="fas fa-check-circle check-icon"></i>
                </div>
                
                <div class="role-option" id="roleAdmin" onclick="selectRole('admin')">
                    <input type="radio" name="new_role" value="admin" id="radio_admin">
                    <div class="role-title"><i class="fas fa-user-shield"></i> Admin</div>
                    <p class="role-desc">Staff access. Can manage orders, view reports, and update stock.</p>
                    <i class="fas fa-check-circle check-icon"></i>
                </div>
                
                <div class="role-option" id="roleSuperAdmin" onclick="selectRole('super_admin')">
                    <input type="radio" name="new_role" value="super_admin" id="radio_super_admin">
                    <div class="role-title"><i class="fas fa-crown"></i> Super Admin</div>
                    <p class="role-desc">Full access. Can manage users, settings, and all system logs.</p>
                    <i class="fas fa-check-circle check-icon"></i>
                </div>
                
                <div class="modal-footer">
                    <button type="submit" class="btn-modal btn-save">Save Changes</button>
                    <button type="button" onclick="closeRoleModal()" class="btn-modal btn-cancel">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="addAdminModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Create Admin Account</h2>
            <button class="close-modal" onclick="closeAddAdminModal()">&times;</button>
        </div>
        <div style="padding: 0 30px 30px;">
            <form id="addAdminForm" method="POST" action="create_admin_account.php">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="text" name="contact" class="form-control" pattern="[0-9]{10,15}" placeholder="10-15 digits">
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required minlength="8">
                    <small class="form-text">Min 8 chars, 1 capital letter.</small>
                </div>
                
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" class="form-control" required>
                        <option value="admin">Admin (Staff)</option>
                        <option value="super_admin">Super Admin (Owner)</option>
                    </select>
                </div>
                
                <div class="modal-footer">
                    <button type="submit" class="btn-modal btn-save">Create Account</button>
                    <button type="button" onclick="closeAddAdminModal()" class="btn-modal btn-cancel">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openRoleModal(userId, fullname, username, currentRole) {
    document.getElementById('modalUserId').value = userId;
    document.getElementById('modalUserName').textContent = fullname + ' (@' + username + ')';
    
    // Reset selection
    document.querySelectorAll('.role-option').forEach(opt => opt.classList.remove('selected'));
    document.querySelectorAll('input[name="new_role"]').forEach(r => r.checked = false);
    
    // Select current role
    const roleMap = { 'user': 'roleUser', 'admin': 'roleAdmin', 'super_admin': 'roleSuperAdmin' };
    if (roleMap[currentRole]) {
        document.getElementById(roleMap[currentRole]).classList.add('selected');
        document.getElementById('radio_' + currentRole).checked = true;
    }
    
    document.getElementById('roleModal').classList.add('active');
}

function closeRoleModal() {
    document.getElementById('roleModal').classList.remove('active');
}

function selectRole(role) {
    document.querySelectorAll('.role-option').forEach(opt => opt.classList.remove('selected'));
    document.querySelectorAll('input[name="new_role"]').forEach(r => r.checked = false);
    
    const roleMap = { 'user': 'roleUser', 'admin': 'roleAdmin', 'super_admin': 'roleSuperAdmin' };
    if (roleMap[role]) {
        document.getElementById(roleMap[role]).classList.add('selected');
        document.getElementById('radio_' + role).checked = true;
    }
}

function openAddAdminModal() {
    document.getElementById('addAdminModal').classList.add('active');
    document.getElementById('addAdminForm').reset();
}

function closeAddAdminModal() {
    document.getElementById('addAdminModal').classList.remove('active');
}

// Close modals on outside click
window.onclick = function(event) {
    if (event.target.classList.contains('modal-overlay')) {
        event.target.classList.remove('active');
    }
}
</script>
</body>
</html>
<?php $conn->close(); ?>