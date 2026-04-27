<?php
$page_title = "Support";
include 'header.php';
require_login();

$user_id = (int)$_SESSION['user_id'];
$message = '';
$errors = [];

/* ===============================
   Handle New Support Request
================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $subject = sanitize_input($_POST['subject'] ?? '');
    $support_message = sanitize_input($_POST['message'] ?? '');

    if (empty($subject)) {
        $errors[] = "Subject is required";
    }

    if (empty($support_message)) {
        $errors[] = "Message is required";
    }

    // Handle image upload
    $image_filename = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $upload_result = upload_image($_FILES['image']);
        if ($upload_result['success']) {
            $image_filename = $upload_result['filename'];
        } else {
            $errors[] = $upload_result['message'];
        }
    }

    if (empty($errors)) {
        $reference_number = generate_reference_number();
        $stmt = $conn->prepare("
            INSERT INTO support_requests (reference_number, user_id, subject, message, image)
            VALUES (:ref, :user_id, :subject, :message, :image)
        ");
        $stmt->bindValue(':ref', $reference_number, PDO::PARAM_STR);
        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':subject', $subject, PDO::PARAM_STR);
        $stmt->bindValue(':message', $support_message, PDO::PARAM_STR);
        $stmt->bindValue(':image', $image_filename, PDO::PARAM_STR);

        if ($stmt->execute()) {
            $message = "Support request submitted successfully! Reference number: " . htmlspecialchars($reference_number);
            $_POST = []; // Clear form
        } else {
            $errors[] = "Failed to submit request. Please try again.";
        }
    }
}

/* ===============================
   Get User's Support Requests
================================ */
$stmt = $conn->prepare("
    SELECT * FROM support_requests 
    WHERE user_id = :user_id 
    ORDER BY created_at DESC
");
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>Support Center</h1>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
    <!-- New Support Request -->
    <div>
        <div class="card">
            <h2>Submit New Request</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="subject">Subject *</label>
                    <input type="text" id="subject" name="subject" class="form-control" 
                           value="<?php echo isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label for="message">Message *</label>
                    <textarea id="message" name="message" class="form-control" rows="6" required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image">Attach Image (optional)</label>
                    <input type="file" id="image" name="image" class="form-control" accept="image/*">
                </div>

                <button type="submit" name="submit_request" class="btn btn-primary">Submit Request</button>
            </form>
        </div>
    </div>

    <!-- My Support Requests -->
    <div>
        <div class="card">
            <h2>My Support Requests</h2>

            <?php if (!$requests): ?>
                <p class="text-center" style="color: #666; padding: 2rem;">No support requests yet</p>
            <?php else: ?>
                <div style="max-height: 600px; overflow-y: auto;">
                    <?php foreach ($requests as $request): ?>
                        <div class="request-card" style="margin-bottom: 1rem; padding: 1rem; background: #f8f9fa; border-radius: 5px;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                                <div>
                                    <h4 style="margin: 0;"><?php echo htmlspecialchars($request['subject']); ?></h4>
                                    <small style="color: #666;">Ref: <?php echo htmlspecialchars($request['reference_number']); ?></small>
                                </div>
                                <span class="order-status status-<?php echo htmlspecialchars($request['status']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                </span>
                            </div>
                            <p style="margin: 0.5rem 0;"><?php echo nl2br(htmlspecialchars($request['message'])); ?></p>
                            <?php if (!empty($request['image'])): ?>
                                <div style="margin: 0.5rem 0;">
                                    <img src="../uploads/<?php echo htmlspecialchars($request['image']); ?>" alt="Attachment" style="max-width: 200px; border-radius: 5px;">
                                </div>
                            <?php endif; ?>
                            <small style="color: #666;">Submitted: <?php echo date('M j, Y g:i A', strtotime($request['created_at'])); ?></small>
                            <div style="margin-top: 0.5rem;">
                                <a href="support_detail.php?id=<?php echo $request['id']; ?>" class="btn btn-primary" style="padding: 0.4rem 0.8rem; font-size: 0.9rem;">View Details</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
