<?php
require_once 'config/db.php';
require_once 'config/functions.php';

require_login();

$quiz_id = (int)($_GET['id'] ?? 0);
$user_id = get_current_user_id();

// Get quiz details with ownership verification
$quiz_query = "SELECT * FROM quizzes WHERE id = $quiz_id AND user_id = $user_id";
$quiz_result = mysqli_query($conn, $quiz_query);

if (mysqli_num_rows($quiz_result) === 0) {
    set_error_message('Quiz not found or access denied');
    header("Location: my_quizzes.php");
    exit;
}

$quiz = mysqli_fetch_assoc($quiz_result);

$page_title = 'Quiz Link - ' . $quiz['title'];

// Generate quiz URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$base_path = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
$quiz_url = "$protocol://$host$base_path/take_quiz.php?id=$quiz_id";
?>

<?php include 'partials/header.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center">
                    <h4 class="mb-0">Share Quiz</h4>
                </div>
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-share-fill display-4 text-primary"></i>
                        <h3 class="mt-3"><?php echo htmlspecialchars($quiz['title']); ?></h3>
                        <p class="text-muted">Share this link with your participants to start the quiz</p>
                    </div>

                    <div class="input-group mb-4">
                        <input type="text" class="form-control form-control-lg" id="quizLink" 
                               value="<?php echo htmlspecialchars($quiz_url); ?>" readonly>
                        <button class="btn btn-primary" type="button" onclick="copyLink()">
                            <i class="bi bi-clipboard me-2"></i>Copy Link
                        </button>
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Quick Tip:</strong> 
                        You can send this link via email, WhatsApp, or any other messaging platform.
                    </div>

                    <div class="mt-4 d-flex justify-content-center gap-3">
                        <a href="take_quiz.php?id=<?php echo $quiz_id; ?>" target="_blank" class="btn btn-outline-info">
                            <i class="bi bi-box-arrow-up-right me-2"></i>Test Link
                        </a>
                        <a href="my_quizzes.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Back to My Quizzes
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copyLink() {
    const linkInput = document.getElementById('quizLink');
    linkInput.select();
    linkInput.setSelectionRange(0, 99999); // For mobile devices
    
    try {
        navigator.clipboard.writeText(linkInput.value);
        
        // Change button text temporarily
        const button = event.currentTarget;
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="bi bi-check-lg me-2"></i>Copied!';
        button.classList.replace('btn-primary', 'btn-success');
        
        setTimeout(() => {
            button.innerHTML = originalText;
            button.classList.replace('btn-success', 'btn-primary');
        }, 2000);
    } catch (err) {
        console.error('Failed to copy: ', err);
        appModal.error('Failed to copy link. Please select and copy manually.');
    }
}
</script>

<?php include 'partials/footer.php'; ?>
