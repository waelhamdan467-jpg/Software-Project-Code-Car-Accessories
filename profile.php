<?php
$page_title = "My Profile";
include 'header.php';
require_login();

$user_id = (int) $_SESSION['user_id'];
$message = '';
$errors = [];

/* ===============================
   Get User Info
================================ */
$stmt = $conn->prepare("SELECT * FROM users WHERE id = :id");
$stmt->bindValue(':id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: logout.php');
    exit;
}

/* ===============================
   Update Profile
================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {

    $name    = sanitize_input($_POST['name'] ?? '');
    $phone   = sanitize_input($_POST['phone'] ?? '');
    $address = sanitize_input($_POST['address'] ?? '');

    if (empty($name)) {
        $errors[] = "Name is required";
    }

    if (!validate_phone($phone)) {
        $errors[] = "Phone must be 10 digits";
    }

    // Check phone uniqueness
    if (!$errors) {
        $stmt = $conn->prepare("
            SELECT id FROM users 
            WHERE phone = :phone AND id != :id
        ");
        $stmt->bindValue(':phone', $phone);
        $stmt->bindValue(':id', $user_id, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->fetch()) {
            $errors[] = "Phone number already in use";
        }
    }

    if (!$errors) {
        $stmt = $conn->prepare("
            UPDATE users 
            SET name = :name, phone = :phone, address = :address 
            WHERE id = :id
        ");
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':phone', $phone);
        $stmt->bindValue(':address', $address);
        $stmt->bindValue(':id', $user_id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name;
            $message = "Profile updated successfully!";

            // Refresh user data
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = :id");
            $stmt->bindValue(':id', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
}

/* ===============================
   Change Password
================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {

    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!verify_password($current_password, $user['password'])) {
        $errors[] = "Current password is incorrect";
    }

    if (!validate_password($new_password)) {
        $errors[] = "Password must be at least 8 characters with uppercase, lowercase and number";
    }

    if ($new_password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    if (!$errors) {
        $hashed = hash_password($new_password);

        $stmt = $conn->prepare("
            UPDATE users SET password = :password WHERE id = :id
        ");
        $stmt->bindValue(':password', $hashed);
        $stmt->bindValue(':id', $user_id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            $message = "Password changed successfully!";
        }
    }
}

/* ===============================
   Statistics
================================ */
$stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE user_id = :id");
$stmt->bindValue(':id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$order_count = (int) $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM saved_products WHERE user_id = :id");
$stmt->bindValue(':id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$saved_count = (int) $stmt->fetchColumn();
?>

<h1>My Profile</h1>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $e): ?>
            <p><?php echo htmlspecialchars($e); ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:2rem;">

    <!-- Profile Summary -->
    <div>
        <div class="card text-center">
            <div style="
                width:100px;height:100px;
                background:#3498db;color:#fff;
                border-radius:50%;
                display:flex;align-items:center;justify-content:center;
                font-size:3rem;margin:0 auto 1rem;">
                <?php echo strtoupper($user['name'][0]); ?>
            </div>

            <h2><?php echo htmlspecialchars($user['name']); ?></h2>
            <p><?php echo htmlspecialchars($user['email']); ?></p>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-top:2rem;">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $order_count; ?></div>
                    <div>Orders</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $saved_count; ?></div>
                    <div>Saved</div>
                </div>
            </div>

            <p style="margin-top:1rem;">
                <small>Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></small>
            </p>
        </div>
    </div>

    <!-- Forms -->
    <div>

        <!-- Update Profile -->
        <div class="card">
            <h2>Update Profile</h2>
            <form method="POST">
                <input type="text" name="name" class="form-control" required
                       value="<?php echo htmlspecialchars($user['name']); ?>">

                <input type="email" class="form-control" disabled
                       value="<?php echo htmlspecialchars($user['email']); ?>">

                <input type="tel" name="phone" class="form-control" required
                       value="<?php echo htmlspecialchars($user['phone']); ?>">

                <textarea name="address" class="form-control"><?php
                    echo htmlspecialchars($user['address']);
                ?></textarea>

                <button name="update_profile" class="btn btn-primary">
                    Update Profile
                </button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="card" style="margin-top:1rem;">
            <h2>Change Password</h2>
            <form method="POST">
                <input type="password" name="current_password" class="form-control" required>
                <input type="password" name="new_password" class="form-control" required>
                <input type="password" name="confirm_password" class="form-control" required>

                <button name="change_password" class="btn btn-primary">
                    Change Password
                </button>
            </form>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>
