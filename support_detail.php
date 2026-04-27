<?php
$page_title = "Support Request Details";
include 'header.php';
require_login();

$request_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = (int)$_SESSION['user_id'];
$message = '';

/* ===============================
   Get Support Request
================================ */
$stmt = $conn->prepare("
    SELECT * FROM support_requests 
    WHERE id = :request_id AND user_id = :user_id
");
$stmt->bindValue(':request_id', $request_id, PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    header('Location: support.php');
    exit;
}

/* ===============================
   Handle New Response
================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_response'])) {
    $response_message = sanitize_input($_POST['message'] ?? '');
    
    if (!empty($response_message)) {
        $stmt = $conn->prepare("
            INSERT INTO support_responses (request_id, message, is_staff) 
            VALUES (:request_id, :message, 0)
        ");
        $stmt->bindValue(':request_id', $request_id, PDO::PARAM_INT);
        $stmt->bindValue(':message', $response_message, PDO::PARAM_STR);
        if ($stmt->execute()) {
            $message = "Response added successfully.";
        }
    }
}

/* ===============================
   Get Responses
================================ */
$stmt = $conn->prepare("
    SELECT * FROM support_responses 
    WHERE request_id = :request_id 
    ORDER BY created_at ASC
");
$stmt->bindValue(':request_id', $request_id, PDO::PARAM_INT);
$stmt->execute();
$responses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>Support Request Details</h1>

<div style="margin-bottom: 1rem;">
    <a href="support.php" class="btn btn-secondary">← Back to Support</a>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 2px solid #eee;">
        <div>
            <h2 style="margin: 0;"><?php echo htmlspecialchars($request['subject']); ?></h2>
            <p style="color: #666; margin: 0.5rem 0;">
                Reference: <strong><?php echo htmlspecialchars($request['reference_number']); ?></strong>
            </p>
            <p style="color: #666; margin: 0;">
                Submitted: <?php echo date('F j, Y g:i A', strtotime($request['created_at'])); ?>
            </p>
        </div>
        <span class="order-status status-<?php echo htmlspecialchars($request['status']); ?>">
            <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
        </span>
    </div>
    
    <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 5px; margin-bottom: 1rem;">
        <h3>Your Message:</h3>
        <p><?php echo nl2br(htmlspecialchars($request['message'])); ?></p>
        <?php if (!empty($request['image'])): ?>
            <div style="margin-top: 1rem;">
                <img src="../uploads/<?php echo htmlspecialchars($request['image']); ?>" alt="Attachment" 
                     style="max-width: 100%; max-height: 400px; border-radius: 5px;">
            </div>
        <?php endif; ?>
    </div>
    
    <h3>Conversation</h3>
    
    <?php if (!$responses): ?>
        <p style="text-align: center; color: #666; padding: 2rem;">
            No responses yet. Our support team will respond soon.
        </p>
    <?php else: ?>
        <?php foreach ($responses as $response): ?>
            <div class="response <?php echo $response['is_staff'] ? 'staff' : ''; ?>">
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                    <strong><?php echo $response['is_staff'] ? 'Support Team' : 'You'; ?></strong>
                    <small style="color: #666;">
                        <?php echo date('M j, Y g:i A', strtotime($response['created_at'])); ?>
                    </small>
                </div>
                <p style="margin: 0;"><?php echo nl2br(htmlspecialchars($response['message'])); ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <?php if ($request['status'] !== 'closed'): ?>
        <div style="margin-top: 2rem; padding-top: 2rem; border-top: 2px solid #eee;">
            <h3>Add Response</h3>
            <form method="POST">
                <div class="form-group">
                    <textarea name="message" class="form-control" rows="4" 
                              placeholder="Type your response here..." required></textarea>
                </div>
                <button type="submit" name="add_response" class="btn btn-primary">Send Response</button>
            </form>
        </div>
    <?php else: ?>
        <div class="alert alert-info" style="margin-top: 2rem;">
            This support request has been closed. If you need further assistance, please submit a new request.
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
