<?php
$page_title = "Register";
include 'header.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $phone = sanitize_input($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $address = sanitize_input($_POST['address']);

    // Validation
    if (empty($name)) {
        $errors[] = "Name is required";
    }

    if (!validate_email($email)) {
        $errors[] = "Invalid email format";
    }

    if (!validate_phone($phone)) {
        $errors[] = "Phone must be 10 digits";
    }

    if (!validate_password($password)) {
        $errors[] = "Password must be at least 8 characters with 1 uppercase, 1 lowercase, and 1 number";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    // Check if email exists
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->bindvalue(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch();

        if ($user) {
            $errors[] = "Email already registered";
        }
    }

    // Check if phone exists
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE phone = :phone");
        $stmt->bindvalue(':phone', $phone);
        $stmt->execute();
        $user = $stmt->fetch();
        if ($user) {
            $errors[] = "Phone number already registered";
        }
    }

    // Insert user
    if (empty($errors)) {
        $hashed_password = hash_password($password);
        $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, address) VALUES (:name, :email, :phone, :password, :address)");
        $stmt->bindvalue(':name', $name);
        $stmt->bindvalue(':email', $email);
        $stmt->bindvalue(':phone', $phone);
        $stmt->bindvalue(':password', $hashed_password);
        $stmt->bindvalue(':address', $address);



        if ($stmt->execute()) {
            $success = "Registration successful! You can now login.";
            // Auto login
            $_SESSION['user_id'] = $stmt->insert_id;
            $_SESSION['user_name'] = $name;
            header('Location: index.php');
            exit;
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}
?>

<div class="card" style="max-width: 500px; margin: 2rem auto;">
    <h1>Register</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <p><?php echo $error; ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="name">Full Name *</label>
            <input type="text" id="name" name="name" class="form-control"
                value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
        </div>

        <div class="form-group">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" class="form-control"
                value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
        </div>

        <div class="form-group">
            <label for="phone">Phone (10 digits) *</label>
            <input type="tel" id="phone" name="phone" class="form-control"
                value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                pattern="[0-9]{10}" required>
        </div>

        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" class="form-control" required>
            <small>Min 8 characters, 1 uppercase, 1 lowercase, 1 number</small>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password *</label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
        </div>

        <div class="form-group">
            <label for="address">Address</label>
            <textarea id="address" name="address" class="form-control" rows="3"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Register</button>
        <p class="mt-1">Already have an account? <a href="login.php">Login here</a></p>
    </form>
</div>

<?php include 'footer.php'; ?>