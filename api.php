<?php
/**
 * First Job API Engine - Multi-Tenant Aware
 */

require_once 'config.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

$action = $_REQUEST['action'] ?? '';
$response = ['success' => false];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.']);
    exit;
}

// Facilitator Log Out
if ($action === 'logout') {
    unset($_SESSION['user_id']);
    unset($_SESSION['email']);
    unset($_SESSION['username']);
    header("Location: login.php");
    exit;
}

// Basic Session Guard
$session_code = strtoupper(trim($_REQUEST['code'] ?? ''));
$sid = $_REQUEST['sid'] ?? null;

$session = null;
if (!empty($session_code)) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM firstjob_sessions WHERE session_code = ?");
        $stmt->execute([$session_code]);
        $session = $stmt->fetch();
    } catch (PDOException $e) {
        // Fall through
    }
} elseif ($sid) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM firstjob_sessions WHERE id = ?");
        $stmt->execute([$sid]);
        $session = $stmt->fetch();
    } catch (PDOException $e) {
        // Fall through
    }
}

if (!$session && $action !== 'create_session') {
    echo json_encode(['success' => false, 'error' => 'No active game session found.']);
    exit;
}

// Helper to check if current logged-in user owns the session
function isSessionOwner($session, $pdo) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    $user_id = $_SESSION['user_id'];
    $email = $_SESSION['email'] ?? '';
    if (isMasterAdmin($email)) {
        return true;
    }

    try {
        $stmt = $pdo->prepare("SELECT id FROM firstjob_sessions WHERE id = ? AND user_id = ?");
        $stmt->execute([$session['id'], $user_id]);
        return (bool)$stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
}

// Key for isolating participant data inside the PHP session
$p_session_key = 'participant_id_' . ($session ? $session['session_code'] : 'global');
$username_session_key = 'username_' . ($session ? $session['session_code'] : 'global');

// Auto-Rejoin Logic: Verify session/local state
$pid = $_SESSION[$p_session_key] ?? $_REQUEST['participant_id'] ?? null;
$is_joined = false;
$id_rejected = false;

if ($pid && $session) {
    try {
        $stmt = $pdo->prepare("SELECT id, username FROM firstjob_participants WHERE id = ? AND session_id = ?");
        $stmt->execute([$pid, $session['id']]);
        $pdata = $stmt->fetch();
        
        if ($pdata) {
            $is_joined = true;
            $_SESSION[$p_session_key] = $pdata['id'];
            $_SESSION[$username_session_key] = $pdata['username'];
        } else {
            $id_rejected = true;
            unset($_SESSION[$p_session_key]);
            unset($_SESSION[$username_session_key]);
        }
    } catch (PDOException $e) {
        // Fall through
    }
}

switch ($action) {
    case 'get_state':
        $response['success'] = true;
        $response['session'] = $session;
        $response['is_joined'] = $is_joined;
        $response['id_rejected'] = $id_rejected;
        if ($id_rejected) $response['rejected_id'] = $pid;
        $response['me'] = $is_joined ? ['id' => $_SESSION[$p_session_key], 'username' => $_SESSION[$username_session_key]] : null;
        
        try {
            // Get participants (sorted by score)
            $stmt = $pdo->prepare("SELECT id, username, score FROM firstjob_participants WHERE session_id = ? ORDER BY score DESC");
            $stmt->execute([$session['id']]);
            $response['participants'] = $stmt->fetchAll();
            $response['participant_count'] = count($response['participants']);
            
            // If round is active, fetch round details
            if ($session['status'] === 'active' && $session['current_participant_id']) {
                $stmt = $pdo->prepare("SELECT username FROM firstjob_participants WHERE id = ?");
                $stmt->execute([$session['current_participant_id']]);
                $response['current_subject_name'] = $stmt->fetchColumn();
                
                // Count votes for this round
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM firstjob_votes WHERE session_id = ? AND target_participant_id = ?");
                $stmt->execute([$session['id'], $session['current_participant_id']]);
                $response['vote_count'] = (int)$stmt->fetchColumn();

                // Count correct votes
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM firstjob_votes WHERE session_id = ? AND target_participant_id = ? AND is_correct = 1");
                $stmt->execute([$session['id'], $session['current_participant_id']]);
                $response['correct_count'] = (int)$stmt->fetchColumn();

                // Get correct job description for the reveal
                $stmt = $pdo->prepare("SELECT first_job_text FROM firstjob_participants WHERE id = ?");
                $stmt->execute([$session['current_participant_id']]);
                $response['correct_job'] = $stmt->fetchColumn();

                // Check if this round is the last round
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM firstjob_participants WHERE session_id = ? AND id > ?");
                $stmt->execute([$session['id'], $session['current_participant_id']]);
                $response['is_last'] = ($stmt->fetchColumn() == 0);

                // Check if this caller has voted
                if ($is_joined) {
                    $stmt = $pdo->prepare("SELECT is_correct FROM firstjob_votes WHERE session_id = ? AND target_participant_id = ? AND voter_participant_id = ?");
                    $stmt->execute([$session['id'], $session['current_participant_id'], $_SESSION[$p_session_key]]);
                    $my_vote = $stmt->fetch();
                    $response['my_vote'] = $my_vote ? ['voted' => true, 'is_correct' => (bool)$my_vote['is_correct']] : ['voted' => false];
                }
            }
        } catch (PDOException $e) {
            $response['success'] = false;
            $response['error'] = 'Database error fetching game state.';
        }
        break;

    case 'join':
        $username = trim($_POST['username'] ?? '');
        $first_job = trim($_POST['first_job'] ?? '');
        $request_pid = $_POST['participant_id'] ?? null;
        
        if (empty($username) || empty($first_job)) {
            $response['error'] = 'Name and job are required!';
            break;
        }

        if (strlen($username) > 25) {
            $response['error'] = 'Name is too long (max 25 chars).';
            break;
        }

        if (strlen($first_job) > 100) {
            $response['error'] = 'Job description is too long (max 100 chars).';
            break;
        }
        
        try {
            // 1. Check if this is a re-join
            $stmt = $pdo->prepare("SELECT id FROM firstjob_participants WHERE session_id = ? AND username = ? AND id = ?");
            $stmt->execute([$session['id'], $username, $request_pid]);
            $rejoin_id = $stmt->fetchColumn();

            if ($rejoin_id) {
                $participant_id = $rejoin_id;
                $stmt = $pdo->prepare("UPDATE firstjob_participants SET first_job_text = ? WHERE id = ?");
                $stmt->execute([$first_job, $participant_id]);
            } else {
                // 2. New User - auto-number name collisions
                $base_name = $username;
                $counter = 2;
                
                $stmt = $pdo->prepare("SELECT id FROM firstjob_participants WHERE session_id = ? AND username = ?");
                $stmt->execute([$session['id'], $username]);
                
                while ($stmt->fetch()) {
                    $username = $base_name . " " . $counter;
                    $counter++;
                    $stmt->execute([$session['id'], $username]);
                }
                
                // 3. Create the participant
                $stmt = $pdo->prepare("INSERT INTO firstjob_participants (session_id, username, first_job_text) VALUES (?, ?, ?)");
                $stmt->execute([$session['id'], $username, $first_job]);
                $participant_id = $pdo->lastInsertId();
            }
            
            $_SESSION[$p_session_key] = $participant_id;
            $_SESSION[$username_session_key] = $username;
            
            $response['success'] = true;
            $response['participant_id'] = $participant_id;
            $response['username'] = $username;
        } catch (PDOException $e) {
            $response['error'] = 'Database error signing up.';
        }
        break;

    case 'submit_vote':
        $participant_id = $_SESSION[$p_session_key] ?? null;
        if (!$participant_id) {
            $response['error'] = 'Not joined!';
            break;
        }
        
        $selected_text = $_POST['choice'] ?? '';
        $target_id = $session['current_participant_id'];
        $response_time = (int)($_POST['response_time'] ?? 0);
        
        try {
            // Get correct job text
            $stmt = $pdo->prepare("SELECT first_job_text FROM firstjob_participants WHERE id = ?");
            $stmt->execute([$target_id]);
            $correct_job = $stmt->fetchColumn();
            
            $is_correct = ($selected_text === $correct_job);
            
            $stmt = $pdo->prepare("INSERT INTO firstjob_votes (session_id, target_participant_id, voter_participant_id, selected_choice_text, is_correct, response_time_ms) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$session['id'], $target_id, $participant_id, $selected_text, $is_correct, $response_time]);
            
            if ($is_correct) {
                // Award points (10 points base, plus speed bonus)
                // Countdown is 20s. Max speed bonus is 10 points.
                $speed_bonus = max(0, min(10, ceil((20000 - $response_time) / 2000)));
                $points = 10 + $speed_bonus;
                
                $stmt = $pdo->prepare("UPDATE firstjob_participants SET score = score + ? WHERE id = ?");
                $stmt->execute([$points, $participant_id]);
            }
            
            $response['success'] = true;
            $response['is_correct'] = $is_correct;
        } catch (Exception $e) {
            $response['error'] = 'Already voted or database error.';
        }
        break;

    case 'admin_control':
        if (!isSessionOwner($session, $pdo)) {
            $response['error'] = 'Access denied. You do not own this session.';
            break;
        }

        $cmd = $_POST['command'] ?? '';
        
        if ($cmd === 'start' || $cmd === 'next') {
            try {
                // Pick next participant
                if ($cmd === 'start') {
                    $stmt = $pdo->prepare("SELECT id FROM firstjob_participants WHERE session_id = ? ORDER BY id ASC LIMIT 1");
                    $stmt->execute([$session['id']]);
                    $target_id = $stmt->fetchColumn();
                } else {
                    $stmt = $pdo->prepare("SELECT id FROM firstjob_participants WHERE session_id = ? AND id > ? ORDER BY id ASC LIMIT 1");
                    $stmt->execute([$session['id'], $session['current_participant_id']]);
                    $target_id = $stmt->fetchColumn();
                }
                
                if ($target_id) {
                    // Fetch real job text
                    $stmt = $pdo->prepare("SELECT first_job_text FROM firstjob_participants WHERE id = ?");
                    $stmt->execute([$target_id]);
                    $real_job = $stmt->fetchColumn();
                    
                    // Fetch fakes from the CURRENT session first (participants who aren't target)
                    $stmt = $pdo->prepare("SELECT DISTINCT first_job_text FROM firstjob_participants WHERE session_id = ? AND id != ? AND first_job_text != ? ORDER BY " . ($is_local_dev ? 'RANDOM()' : 'RAND()') . " LIMIT 2");
                    $stmt->execute([$session['id'], $target_id, $real_job]);
                    $fakes = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    // If not enough in current session, fetch from the GLOBAL seed pool (session 999)
                    if (count($fakes) < 2) {
                        $needed = 2 - count($fakes);
                        
                        $in_clause = implode(',', array_fill(0, count($fakes), '?'));
                        $sql = "SELECT DISTINCT first_job_text FROM firstjob_participants WHERE session_id = 999 AND first_job_text != ?";
                        if (!empty($in_clause)) {
                            $sql .= " AND first_job_text NOT IN ($in_clause)";
                        }
                        $sql .= " ORDER BY " . ($is_local_dev ? 'RANDOM()' : 'RAND()') . " LIMIT $needed";
                        
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute(array_merge([$real_job], $fakes));
                        $global_fakes = $stmt->fetchAll(PDO::FETCH_COLUMN);
                        $fakes = array_merge($fakes, $global_fakes);
                    }
                    
                    // Fallback to absolute placeholders just in case
                    $placeholders = ["Professional Ice Cream Taster", "Lego Designer", "Professional Nap Taker", "Flamingo Wrangler"];
                    while (count($fakes) < 2) {
                        $fakes[] = $placeholders[array_rand($placeholders)];
                    }
                    
                    $options = array_merge([$real_job], $fakes);
                    shuffle($options);
                    $options_json = json_encode($options);

                    $stmt = $pdo->prepare("UPDATE firstjob_sessions SET status = 'active', current_participant_id = ?, current_options = ?, round_start_time = " . ($is_local_dev ? "datetime('now')" : "NOW()") . " WHERE id = ?");
                    $stmt->execute([$target_id, $options_json, $session['id']]);
                    $response['success'] = true;
                } else {
                    if ($cmd === 'start') {
                        $response['error'] = 'No participants have joined yet!';
                    } else {
                        // End game
                        $stmt = $pdo->prepare("UPDATE firstjob_sessions SET status = 'results', current_options = NULL, current_participant_id = NULL WHERE id = ?");
                        $stmt->execute([$session['id']]);
                        $response['success'] = true;
                        $response['finished'] = true;
                    }
                }
                
                // Return updated session state
                $stmt = $pdo->prepare("SELECT * FROM firstjob_sessions WHERE id = ?");
                $stmt->execute([$session['id']]);
                $response['session'] = $stmt->fetch();
            } catch (PDOException $e) {
                $response['error'] = 'Database error updating session round: ' . $e->getMessage();
            }
        }
        break;

    default:
        $response['error'] = 'Invalid API action.';
        break;
}

echo json_encode($response);
?>
