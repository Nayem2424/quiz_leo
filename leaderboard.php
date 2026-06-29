<?php
require_once 'config/db.php';
require_once 'config/functions.php';

$quiz_id = (int)($_GET['quiz_id'] ?? 0);

// Get quiz details
$quiz_query = "SELECT q.*, u.name as creator_name
               FROM quizzes q 
               INNER JOIN users u ON q.user_id = u.id
               WHERE q.id = $quiz_id";

$quiz_result = mysqli_query($conn, $quiz_query);

if (mysqli_num_rows($quiz_result) === 0) {
    set_error_message('Quiz not found');
    header("Location: index.php");
    exit;
}

$quiz = mysqli_fetch_assoc($quiz_result);

// Check if leaderboard should be shown
// Quiz owner can always view the leaderboard
$is_owner = is_logged_in() && get_current_user_id() == $quiz['user_id'];
$show_leaderboard = $is_owner;

if (!$is_owner) {
    $leaderboard_visibility = $quiz['leaderboard_visibility'];

    switch ($leaderboard_visibility) {
        case 'always':
        case 'immediate':
            $show_leaderboard = true;
            break;
        case 'after_end':
            if ($quiz['end_time'] && strtotime($quiz['end_time']) <= time()) {
                $show_leaderboard = true;
            }
            break;
        case 'specific_time':
            if ($quiz['leaderboard_release_time'] && strtotime($quiz['leaderboard_release_time']) <= time()) {
                $show_leaderboard = true;
            }
            break;
        case 'never':
        default:
            $show_leaderboard = false;
            break;
    }
}

$participants = [];
if ($show_leaderboard) {
    // Get leaderboard data
    $leaderboard_query = "SELECT p.*, 
                         RANK() OVER (ORDER BY p.score_obtained DESC, p.finished_at ASC) as rank_position
                         FROM participants p 
                         WHERE p.quiz_id = $quiz_id 
                         AND p.finished_at IS NOT NULL
                         ORDER BY p.score_obtained DESC, p.finished_at ASC";

    $leaderboard_result = mysqli_query($conn, $leaderboard_query);
    
    while ($participant = mysqli_fetch_assoc($leaderboard_result)) {
        $participants[] = $participant;
    }
}

$page_title = 'Leaderboard - ' . $quiz['title'];
?>

<?php include 'partials/header.php'; ?>

<div class="container py-5">
    <!-- Header -->
    <div class="row justify-content-center mb-5">
        <div class="col-md-10">
            <div class="card quiz-stats text-center p-4">
                <div class="card-body">
                    <i class="bi bi-trophy-fill display-1 text-warning mb-3"></i>
                    <h2 class="mb-3"><?php echo htmlspecialchars($quiz['title']); ?></h2>
                    <p class="text-muted mb-1">Created by <?php echo htmlspecialchars($quiz['creator_name']); ?></p>
                    <?php if ($quiz['description']): ?>
                        <p class="mt-3"><?php echo htmlspecialchars($quiz['description']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($show_leaderboard && !empty($participants)): ?>
        <!-- Statistics -->
        <div class="row justify-content-center mb-5">
            <div class="col-md-10">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-bar-chart me-2"></i>Quiz Statistics
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $total_participants = count($participants);
                        $scores = array_column($participants, 'score_obtained');
                        $average_score = $total_participants > 0 ? round(array_sum($scores) / $total_participants, 1) : 0;
                        $highest_score = $total_participants > 0 ? max($scores) : 0;
                        $total_possible = $quiz['id'] ? $participants[0]['total_score'] ?? 0 : 0;
                        ?>
                        
                        <div class="row text-center">
                            <div class="col-md-3 mb-3">
                                <div class="display-6 fw-bold text-primary"><?php echo $total_participants; ?></div>
                                <div class="text-muted">Total Participants</div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="display-6 fw-bold text-success"><?php echo $highest_score; ?></div>
                                <div class="text-muted">Highest Score</div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="display-6 fw-bold text-info"><?php echo $average_score; ?></div>
                                <div class="text-muted">Average Score</div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="display-6 fw-bold text-warning"><?php echo $total_possible; ?></div>
                                <div class="text-muted">Max Possible</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top 3 Podium -->
        <?php if (count($participants) >= 3): ?>
            <div class="row justify-content-center mb-5">
                <div class="col-md-10">
                    <div class="card">
                        <div class="card-header text-center">
                            <h5 class="mb-0">
                                <i class="bi bi-award me-2"></i>Top 3 Winners
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row justify-content-center">
                                <!-- 2nd Place -->
                                <div class="col-md-4 text-center mb-3">
                                    <div class="position-relative">
                                        <?php if ($participants[1]['photo']): ?>
                                            <img src="uploads/<?php echo htmlspecialchars($participants[1]['photo']); ?>" 
                                                 class="rounded-circle border border-3 border-secondary" 
                                                 style="width: 80px; height: 80px; object-fit: cover;" 
                                                 alt="<?php echo htmlspecialchars($participants[1]['name']); ?>">
                                        <?php else: ?>
                                            <div class="bg-secondary rounded-circle d-inline-flex align-items-center justify-content-center border border-3 border-secondary" 
                                                 style="width: 80px; height: 80px;">
                                                <i class="bi bi-person-fill text-white" style="font-size: 2rem;"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="position-absolute top-0 end-0 bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                             style="width: 25px; height: 25px; font-size: 12px; font-weight: bold;">2</div>
                                    </div>
                                    <h6 class="mt-2"><?php echo htmlspecialchars($participants[1]['name']); ?></h6>
                                    <div class="fw-bold text-secondary"><?php echo $participants[1]['score_obtained']; ?> points</div>
                                </div>

                                <!-- 1st Place -->
                                <div class="col-md-4 text-center mb-3">
                                    <div class="position-relative">
                                        <?php if ($participants[0]['photo']): ?>
                                            <img src="uploads/<?php echo htmlspecialchars($participants[0]['photo']); ?>" 
                                                 class="rounded-circle border border-3 border-warning" 
                                                 style="width: 100px; height: 100px; object-fit: cover;" 
                                                 alt="<?php echo htmlspecialchars($participants[0]['name']); ?>">
                                        <?php else: ?>
                                            <div class="bg-warning rounded-circle d-inline-flex align-items-center justify-content-center border border-3 border-warning" 
                                                 style="width: 100px; height: 100px;">
                                                <i class="bi bi-person-fill text-dark" style="font-size: 3rem;"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="position-absolute top-0 end-0 bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center" 
                                             style="width: 30px; height: 30px; font-weight: bold;">1</div>
                                        <i class="bi bi-crown-fill text-warning position-absolute" 
                                           style="top: -15px; left: 50%; transform: translateX(-50%); font-size: 1.5rem;"></i>
                                    </div>
                                    <h5 class="mt-2"><?php echo htmlspecialchars($participants[0]['name']); ?></h5>
                                    <div class="fw-bold text-warning display-6"><?php echo $participants[0]['score_obtained']; ?> points</div>
                                </div>

                                <!-- 3rd Place -->
                                <div class="col-md-4 text-center mb-3">
                                    <div class="position-relative">
                                        <?php if ($participants[2]['photo']): ?>
                                            <img src="uploads/<?php echo htmlspecialchars($participants[2]['photo']); ?>" 
                                                 class="rounded-circle border border-3" 
                                                 style="width: 80px; height: 80px; object-fit: cover; border-color: #cd7f32 !important;" 
                                                 alt="<?php echo htmlspecialchars($participants[2]['name']); ?>">
                                        <?php else: ?>
                                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center border border-3" 
                                                 style="width: 80px; height: 80px; background-color: #cd7f32; border-color: #cd7f32 !important;">
                                                <i class="bi bi-person-fill text-white" style="font-size: 2rem;"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="position-absolute top-0 end-0 text-white rounded-circle d-flex align-items-center justify-content-center" 
                                             style="width: 25px; height: 25px; font-size: 12px; font-weight: bold; background-color: #cd7f32;">3</div>
                                    </div>
                                    <h6 class="mt-2"><?php echo htmlspecialchars($participants[2]['name']); ?></h6>
                                    <div class="fw-bold" style="color: #cd7f32;"><?php echo $participants[2]['score_obtained']; ?> points</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Full Leaderboard -->
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-list-ol me-2"></i>Complete Leaderboard
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-primary">
                                    <tr>
                                        <th style="width: 80px;">Rank</th>
                                        <th>Participant</th>
                                        <th style="width: 120px;">Score</th>
                                        <th style="width: 120px;">Percentage</th>
                                        <th style="width: 150px;">Completed</th>
                                        <?php if ($is_owner): ?>
                                            <th style="width: 100px;">Actions</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($participants as $participant): ?>
                                        <tr>
                                            <td class="text-center">
                                                <span class="leaderboard-rank rank-<?php echo $participant['rank_position']; ?>">
                                                    <?php if ($participant['rank_position'] == 1): ?>
                                                        <i class="bi bi-trophy-fill text-warning"></i>
                                                    <?php elseif ($participant['rank_position'] == 2): ?>
                                                        <i class="bi bi-award-fill text-secondary"></i>
                                                    <?php elseif ($participant['rank_position'] == 3): ?>
                                                        <i class="bi bi-award-fill" style="color: #cd7f32;"></i>
                                                    <?php else: ?>
                                                        <?php echo $participant['rank_position']; ?>
                                                    <?php endif; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if ($participant['photo']): ?>
                                                        <img src="uploads/<?php echo htmlspecialchars($participant['photo']); ?>" 
                                                             class="participant-photo rounded-circle me-3" 
                                                             alt="<?php echo htmlspecialchars($participant['name']); ?>">
                                                    <?php else: ?>
                                                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-3" 
                                                             style="width: 40px; height: 40px;">
                                                            <i class="bi bi-person-fill text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($participant['name']); ?></div>
                                                        <?php if ($participant['email']): ?>
                                                            <small class="text-muted"><?php echo htmlspecialchars($participant['email']); ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="fw-bold text-primary">
                                                    <?php echo $participant['score_obtained']; ?>/<?php echo $participant['total_score']; ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <?php 
                                                $percentage = $participant['total_score'] > 0 ? 
                                                            round(($participant['score_obtained'] / $participant['total_score']) * 100, 1) : 0;
                                                ?>
                                                <span class="fw-bold 
                                                    <?php 
                                                    if ($percentage >= 90) echo 'text-success';
                                                    elseif ($percentage >= 70) echo 'text-info';
                                                    elseif ($percentage >= 50) echo 'text-warning';
                                                    else echo 'text-danger';
                                                    ?>">
                                                    <?php echo $percentage; ?>%
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <small class="text-muted">
                                                    <?php echo format_datetime($participant['finished_at'], 'M j, g:i A'); ?>
                                                </small>
                                            </td>
                                            <?php if ($is_owner): ?>
                                                <td class="text-center">
                                                    <a href="result.php?participant_id=<?php echo $participant['id']; ?>" 
                                                       class="btn btn-sm btn-outline-info" 
                                                       title="View detailed result">
                                                        <i class="bi bi-file-earmark-text"></i>
                                                    </a>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php elseif ($show_leaderboard && empty($participants)): ?>
        <!-- No participants yet -->
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="text-center py-5">
                    <i class="bi bi-trophy display-1 text-muted"></i>
                    <h4 class="mt-3 text-muted">No Results Yet</h4>
                    <p class="text-muted">No one has completed this quiz yet. Be the first!</p>
                    <a href="take_quiz.php?id=<?php echo $quiz_id; ?>" class="btn btn-primary">
                        <i class="bi bi-play-fill me-2"></i>Take This Quiz
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Leaderboard not available -->
        <div class="row justify-content-center">
            <div class="col-md-8">
                <?php if ($is_owner): ?>
                    <div class="alert alert-info text-center">
                        <i class="bi bi-eye me-2"></i>
                        <strong>Leaderboard Preview (Owner View)</strong>
                        <br>Leaderboard is currently 
                        <?php 
                        $lb_visibility = $quiz['leaderboard_visibility'];
                        switch ($lb_visibility) {
                            case 'never': echo '<strong>hidden</strong> from participants.'; break;
                            case 'after_end': echo 'set to show <strong>after the quiz ends</strong>.'; break;
                            case 'specific_time': echo 'set to show at a <strong>specific time</strong>.'; break;
                            default: echo 'not yet available to participants.';
                        }
                        ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info text-center">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Leaderboard is not available yet.</strong>
                        <?php if (isset($leaderboard_visibility) && $leaderboard_visibility === 'after_end' && $quiz['end_time']): ?>
                            <br>Leaderboard will be shown after the quiz ends on <?php echo format_datetime($quiz['end_time']); ?>
                        <?php elseif (isset($leaderboard_visibility) && $leaderboard_visibility === 'specific_time' && $quiz['leaderboard_release_time']): ?>
                            <br>Leaderboard will be shown on <?php echo format_datetime($quiz['leaderboard_release_time']); ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <div class="text-center mt-4">
                    <?php if (!$is_owner): ?>
                        <a href="take_quiz.php?id=<?php echo $quiz_id; ?>" class="btn btn-primary me-2">
                            <i class="bi bi-play-fill me-2"></i>Take This Quiz
                        </a>
                    <?php endif; ?>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="bi bi-house me-2"></i>Back to Home
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'partials/footer.php'; ?>