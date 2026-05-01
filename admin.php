<?php
session_start();
require_once 'database.php';

$db = Database::getInstance();
$is_authenticated = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

// Login handling
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Get admin user from database
    $admin = $db->fetchOne("SELECT * FROM admin_users WHERE username = ?", [$username]);
    
    if ($admin) {
        // Verify password
        if (password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $is_authenticated = true;
        } else {
            $login_error = "Invalid username or password";
        }
    } else {
        $login_error = "Invalid username or password";
    }
}

// Logout
if ($is_authenticated && isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Export CSV
if ($is_authenticated && isset($_GET['export'])) {
    $rsvps = $db->fetchAll("SELECT name, email, guests, attendance, message, created_at FROM rsvp_responses ORDER BY created_at DESC");
    
    $filename = "wedding_rsvp_export_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Name', 'Email', 'Guests', 'Attendance', 'Message', 'Date']);
    
    foreach ($rsvps as $rsvp) {
        fputcsv($output, [
            $rsvp['name'],
            $rsvp['email'],
            $rsvp['guests'],
            $rsvp['attendance'] === 'yes' ? 'Attending' : 'Declined',
            $rsvp['message'],
            $rsvp['created_at']
        ]);
    }
    
    fclose($output);
    exit;
}

// Delete RSVP entry
if ($is_authenticated && isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $db->delete('rsvp_responses', 'id = ?', [$id]);
    header('Location: admin.php?deleted=1');
    exit;
}

// Reset admin password if needed
if (!$is_authenticated && isset($_GET['reset_password'])) {
    $newPasswordHash = password_hash('admin123', PASSWORD_DEFAULT);
    $db->query("UPDATE admin_users SET password_hash = ? WHERE username = 'admin'", [$newPasswordHash]);
    $reset_message = "Password has been reset to 'admin123'. Please login again.";
}

if (!$is_authenticated):
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Login | Jeffrey & Joyce</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Cormorant Garamond', serif; background: #f5f5f7; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-container { background: white; padding: 2.5rem; border: 1px solid #e0e0e0; width: 350px; text-align: center; }
        h2 { font-family: 'Playfair Display', serif; font-size: 1.8rem; margin-bottom: 0.5rem; }
        .subtitle { color: #666; margin-bottom: 2rem; font-size: 0.8rem; letter-spacing: 1px; }
        input { width: 100%; padding: 0.8rem; margin-bottom: 1rem; border: 1px solid #ddd; font-family: inherit; font-size: 0.9rem; }
        button { width: 100%; padding: 0.8rem; background: black; color: white; border: none; cursor: pointer; font-family: 'Montserrat', sans-serif; font-size: 0.7rem; letter-spacing: 2px; text-transform: uppercase; transition: opacity 0.3s; }
        button:hover { opacity: 0.8; }
        .error { color: #d32f2f; margin-bottom: 1rem; font-size: 0.8rem; padding: 0.5rem; background: #ffebee; border-radius: 4px; }
        .success { color: #2e7d32; margin-bottom: 1rem; font-size: 0.8rem; padding: 0.5rem; background: #e8f5e9; border-radius: 4px; }
        .login-footer { margin-top: 2rem; font-size: 0.7rem; color: #999; }
        .reset-link { margin-top: 1rem; font-size: 0.7rem; }
        .reset-link a { color: #666; text-decoration: none; border-bottom: 1px solid #ddd; }
        .reset-link a:hover { color: black; }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>J & J</h2>
        <div class="subtitle">Wedding Dashboard</div>
        
        <?php if (isset($reset_message)): ?>
            <div class="success"><?php echo $reset_message; ?></div>
        <?php endif; ?>
        
        <?php if (isset($login_error)): ?>
            <div class="error"><?php echo $login_error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required autocomplete="off">
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Login</button>
        </form>
        
        <div class="reset-link">
            <a href="?reset_password=1">Forgot password? Reset to default</a>
        </div>
        
        <div class="login-footer">Administrative access only</div>
    </div>
</body>
</html>
<?php else:
// Get stats
$totalRSVP = $db->count('rsvp_responses');
$attendingYes = $db->count('rsvp_responses', "attendance = 'yes'");
$attendingNo = $db->count('rsvp_responses', "attendance = 'no'");
$totalGuestsResult = $db->fetchOne("SELECT SUM(guests) as total FROM rsvp_responses WHERE attendance = 'yes'");
$totalGuests = $totalGuestsResult ? (int)$totalGuestsResult['total'] : 0;

// Get recent RSVPs
$recentRsvps = $db->fetchAll("SELECT * FROM rsvp_responses ORDER BY created_at DESC LIMIT 50");

// Get guest wishes
$wishes = $db->fetchAll("SELECT * FROM guest_wishes ORDER BY created_at DESC LIMIT 50");

// Success message for delete
$delete_success = isset($_GET['deleted']);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Wedding Dashboard | Jeffrey & Joyce</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Cormorant Garamond', serif; background: #f5f5f7; }
        .header { background: white; padding: 1rem 2rem; border-bottom: 1px solid #e0e0e0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; }
        .header h1 { font-family: 'Playfair Display', serif; font-size: 1.5rem; }
        .header h1 span { font-weight: 300; font-size: 0.9rem; color: #666; }
        .header-buttons { display: flex; gap: 1rem; }
        .btn { padding: 0.5rem 1rem; text-decoration: none; font-family: 'Montserrat', sans-serif; font-size: 0.7rem; letter-spacing: 1px; transition: all 0.3s; border-radius: 4px; }
        .btn-primary { background: black; color: white; border: 1px solid black; }
        .btn-primary:hover { background: white; color: black; }
        .btn-outline { border: 1px solid #ddd; color: black; background: white; }
        .btn-outline:hover { border-color: black; }
        .btn-danger { border: 1px solid #dc3545; color: #dc3545; background: white; }
        .btn-danger:hover { background: #dc3545; color: white; border-color: #dc3545; }
        .logout { color: #999; }
        .logout:hover { color: black; }
        .dashboard { padding: 2rem; max-width: 1400px; margin: 0 auto; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; text-align: center; border: 1px solid #e0e0e0; transition: transform 0.2s; border-radius: 8px; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .stat-number { font-size: 2.5rem; font-weight: bold; font-family: 'Montserrat', sans-serif; }
        .stat-label { color: #666; margin-top: 0.5rem; letter-spacing: 1px; font-size: 0.7rem; text-transform: uppercase; }
        h2 { margin: 1.5rem 0 1rem; font-size: 1.3rem; font-family: 'Playfair Display', serif; letter-spacing: 1px; }
        .section { background: white; padding: 1.5rem; margin-bottom: 2rem; border: 1px solid #e0e0e0; border-radius: 8px; }
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #f5f5f7; font-family: 'Montserrat', sans-serif; font-size: 0.65rem; letter-spacing: 1px; text-transform: uppercase; font-weight: 600; }
        td { font-size: 0.9rem; }
        .status-yes { color: #2e7d32; font-weight: bold; }
        .status-no { color: #c62828; font-weight: bold; }
        .delete-btn { color: #dc3545; text-decoration: none; font-size: 0.8rem; margin-left: 0.5rem; padding: 0.2rem 0.5rem; border-radius: 4px; transition: background 0.2s; }
        .delete-btn:hover { background: #dc3545; color: white; text-decoration: none; }
        .guest-wishes { max-height: 500px; overflow-y: auto; }
        .wish-card { background: #f5f5f7; padding: 1rem; margin-bottom: 0.75rem; border-left: 3px solid black; border-radius: 0 8px 8px 0; }
        .wish-name { font-weight: bold; font-family: 'Montserrat', sans-serif; font-size: 0.8rem; }
        .wish-message { margin-top: 0.5rem; color: #333; line-height: 1.5; }
        .wish-date { font-size: 0.65rem; color: #999; margin-top: 0.5rem; }
        .empty-state { text-align: center; color: #999; padding: 2rem; }
        .alert-success { background: #e8f5e9; color: #2e7d32; padding: 1rem; margin-bottom: 1rem; border-radius: 8px; border-left: 4px solid #4caf50; }
        @media (max-width: 768px) {
            .dashboard { padding: 1rem; }
            .stats { grid-template-columns: repeat(2, 1fr); }
            th, td { font-size: 0.75rem; padding: 0.5rem; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Jeffrey & Joyce <span>· Wedding Dashboard</span></h1>
        <div class="header-buttons">
            <a href="?export=1" class="btn btn-outline">📥 Export CSV</a>
            <a href="?logout=1" class="btn btn-outline logout">Logout</a>
        </div>
    </div>
    
    <div class="dashboard">
        <?php if ($delete_success): ?>
            <div class="alert-success">RSVP entry has been deleted successfully.</div>
        <?php endif; ?>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalRSVP; ?></div>
                <div class="stat-label">Total RSVPs</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $attendingYes; ?></div>
                <div class="stat-label">Attending</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $attendingNo; ?></div>
                <div class="stat-label">Declined</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalGuests; ?></div>
                <div class="stat-label">Total Guests</div>
            </div>
        </div>
        
        <div class="section">
            <h2>Recent RSVP Responses</h2>
            <?php if (empty($recentRsvps)): ?>
                <div class="empty-state">No RSVP responses yet.</div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Guests</th>
                                <th>Status</th>
                                <th>Message</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recentRsvps as $rsvp): ?>
                            <tr>
                                <td><?php echo $rsvp['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($rsvp['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($rsvp['email']); ?></td>
                                <td><?php echo $rsvp['guests']; ?></td>
                                <td class="status-<?php echo $rsvp['attendance']; ?>"><?php echo $rsvp['attendance'] === 'yes' ? '✓ Attending' : '✗ Declined'; ?></td>
                                <td><?php echo htmlspecialchars(substr($rsvp['message'], 0, 50)) ?: '-'; ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($rsvp['created_at'])); ?></td>
                                <td>
                                    <a href="?delete=<?php echo $rsvp['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this RSVP?')">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h2>Guest Wishes & Messages</h2>
            <div class="guest-wishes">
                <?php if (empty($wishes)): ?>
                    <div class="empty-state">No guest wishes yet.</div>
                <?php else: ?>
                    <?php foreach($wishes as $wish): ?>
                    <div class="wish-card">
                        <div class="wish-name"><?php echo htmlspecialchars($wish['name']); ?></div>
                        <div class="wish-message"><?php echo nl2br(htmlspecialchars($wish['message'])); ?></div>
                        <div class="wish-date"><?php echo date('F j, Y \a\t g:i A', strtotime($wish['created_at'])); ?></div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
<?php endif; ?>