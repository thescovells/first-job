<?php
require_once 'config.php';

// Auth Guard
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$email = $_SESSION['email'] ?? '';
$username = $_SESSION['username'] ?? explode('@', $email)[0];
$message = '';
$error = '';

// Handle Actions (Create Session / Close Session)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $error = "Invalid security token. Please refresh and try again.";
    } else {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_session') {
        $session_name = trim($_POST['session_name'] ?? '');
        if (empty($session_name)) {
            $session_name = 'Workshop Session - ' . date('Y-m-d');
        }
        
        try {
            // Generate unique session code
            $session_code = generateSessionCode($pdo);
            
            $stmt = $pdo->prepare("INSERT INTO firstjob_sessions (user_id, session_code, name, status) VALUES (?, ?, ?, 'lobby')");
            $stmt->execute([$user_id, $session_code, $session_name]);
            
            $message = "Session created successfully! Code: " . $session_code;
        } catch (PDOException $e) {
            $error = "Failed to create session. Please try again. Error: " . $e->getMessage();
        }
    } elseif ($action === 'delete_session') {
        $sid = $_POST['session_id'] ?? '';
        
        try {
            // Ensure owner
            $stmt = $pdo->prepare("DELETE FROM firstjob_sessions WHERE id = ? AND user_id = ?");
            $stmt->execute([$sid, $user_id]);
            
            $message = "Session deleted.";
        } catch (PDOException $e) {
            $error = "Failed to delete session.";
        }
    }
    }
}

// Fetch user's sessions with participant counts
try {
    $stmt = $pdo->prepare("
        SELECT s.*, COUNT(p.id) AS participant_count 
        FROM firstjob_sessions s 
        LEFT JOIN firstjob_participants p ON s.id = p.session_id 
        WHERE s.user_id = ? 
        GROUP BY s.id 
        ORDER BY s.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $sessions = $stmt->fetchAll();
} catch (PDOException $e) {
    $sessions = [];
    $error = "Error loading sessions: " . $e->getMessage();
}

$app_slug = 'first-job';
$page_title = 'Facilitator Dashboard - First Job';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow bg-slate-900 text-slate-100 py-12 px-6 relative overflow-hidden">
    <!-- Background Decoration -->
    <div class="absolute inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none">
        <div class="absolute w-[500px] h-[500px] bg-indigo-600 rounded-full blur-[140px] opacity-10 top-[-10%] left-[-10%]"></div>
        <div class="absolute w-[500px] h-[500px] bg-purple-600 rounded-full blur-[140px] opacity-10 bottom-[-10%] right-[-10%]"></div>
    </div>

    <div class="relative z-10 max-w-6xl mx-auto space-y-8">
        
        <!-- Header Panel -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 bg-slate-800/40 border border-white/10 p-8 rounded-3xl backdrop-blur-xl">
            <div>
                <h2 class="text-3xl font-extrabold text-white font-display">Facilitator Dashboard</h2>
                <p class="text-slate-400 text-sm mt-1">Logged in as <strong class="text-indigo-400"><?= htmlspecialchars($email) ?></strong></p>
            </div>
            <div class="flex gap-4">
                <a href="manual.php" class="px-5 py-2.5 border border-white/10 bg-slate-800 hover:bg-slate-750 hover:text-white rounded-xl text-xs font-bold uppercase tracking-wider transition-all">Manual Guide</a>
                <a href="login.php?action=logout" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="px-5 py-2.5 border border-red-500/20 bg-red-950/20 hover:bg-red-950/40 text-red-400 rounded-xl text-xs font-bold uppercase tracking-wider transition-all">Log Out</a>
                <form id="logout-form" action="api.php?action=logout" method="POST" class="hidden"><?= csrf_field() ?></form>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="p-4 rounded-xl border border-emerald-500/20 bg-emerald-500/10 text-emerald-400 text-sm font-medium">
                ✅ <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="p-4 rounded-xl border border-red-500/20 bg-red-500/10 text-red-400 text-sm font-medium">
                ⚠️ <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Create Session & Tools Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Left: Create Session Card -->
            <div class="bg-slate-800/40 border border-white/10 p-8 rounded-3xl backdrop-blur-xl h-fit space-y-6">
                <div>
                    <h3 class="text-xl font-bold text-white font-display">Create Game Room</h3>
                    <p class="text-xs text-slate-400 mt-1">Start a new live guessing session for your team.</p>
                </div>
                
                <form method="POST" class="space-y-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create_session">
                    <div>
                        <label for="session_name" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Session Name</label>
                        <input type="text" name="session_name" id="session_name" placeholder="e.g. EVP Workshop Auckland" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all font-sans text-sm">
                    </div>
                    <button type="submit" class="w-full bg-indigo-650 hover:bg-indigo-600 text-white font-bold py-3.5 rounded-xl shadow-lg transition-all hover:scale-[1.02] active:scale-95 cursor-pointer text-sm">
                        Create Live Session
                    </button>
                </form>
            </div>

            <!-- Right: Session List -->
            <div class="lg:col-span-2 space-y-6">
                <h3 class="text-xl font-bold text-white font-display flex items-center gap-2">
                    <span>Your Sessions</span>
                    <span class="text-xs bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 px-2.5 py-0.5 rounded-full font-sans"><?= count($sessions) ?> total</span>
                </h3>
                
                <?php if (empty($sessions)): ?>
                    <div class="bg-slate-800/20 border border-dashed border-white/10 rounded-3xl p-12 text-center space-y-3">
                        <span class="text-4xl">🎮</span>
                        <p class="text-lg font-semibold text-slate-350">No game sessions yet</p>
                        <p class="text-xs text-slate-400 max-w-sm mx-auto">Create a game room on the left to start gathering your colleagues' first jobs and generating your quiz.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($sessions as $s): ?>
                            <?php 
                            $status_color = 'bg-slate-500/10 text-slate-400 border-slate-500/20';
                            if ($s['status'] === 'lobby') $status_color = 'bg-blue-500/10 text-blue-400 border-blue-500/20 animate-pulse';
                            if ($s['status'] === 'active') $status_color = 'bg-emerald-500/10 text-emerald-450 border-emerald-500/20';
                            if ($s['status'] === 'results') $status_color = 'bg-purple-500/10 text-purple-400 border-purple-500/20';
                            
                            $invite_link = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://") . $_SERVER['HTTP_HOST'] . $app_path . '?code=' . $s['session_code'];
                            ?>
                            <div class="bg-slate-800/40 border border-white/10 p-6 rounded-2xl backdrop-blur-xl flex flex-col md:flex-row justify-between items-start md:items-center gap-6 group hover:border-indigo-500/30 transition-all">
                                <div class="space-y-2 flex-grow">
                                    <div class="flex items-center gap-3 flex-wrap">
                                        <h4 class="text-lg font-bold text-white"><?= htmlspecialchars($s['name']) ?></h4>
                                        <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full border <?= $status_color ?>"><?= strtoupper($s['status']) ?></span>
                                    </div>
                                    <div class="flex items-center gap-4 text-xs text-slate-400 flex-wrap">
                                        <p>Code: <strong class="text-indigo-400 font-mono text-sm"><?= htmlspecialchars($s['session_code']) ?></strong></p>
                                        <span>•</span>
                                        <p><strong class="text-white"><?= $s['participant_count'] ?></strong> players registered</p>
                                        <span>•</span>
                                        <p><?= date('M j, Y g:i A', strtotime($s['created_at'])) ?></p>
                                    </div>
                                    <div class="flex items-center gap-2 pt-1">
                                        <input type="text" readonly value="<?= htmlspecialchars($invite_link) ?>" class="text-[10px] font-mono bg-slate-900 border border-white/5 rounded-md px-2 py-1 text-slate-400 select-all focus:outline-none w-64 md:w-80">
                                        <button onclick="navigator.clipboard.writeText('<?= addslashes($invite_link) ?>'); alert('Copied invite link to clipboard!')" class="text-[10px] font-bold uppercase tracking-widest text-indigo-400 hover:text-indigo-300">Copy</button>
                                    </div>
                                </div>
                                
                                <div class="flex md:flex-col gap-2 shrink-0 w-full md:w-auto">
                                    <a href="bigscreen.php?code=<?= $s['session_code'] ?>" target="_blank" class="flex-grow md:flex-grow-0 text-center bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-4 py-2 rounded-xl text-xs uppercase tracking-wider transition-all">Present (Big Screen)</a>
                                    <form method="POST" class="inline flex-grow md:flex-grow-0">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_session">
                                        <input type="hidden" name="session_id" value="<?= $s['id'] ?>">
                                        <button type="submit" onclick="return confirm('Delete this session and all player votes?')" class="w-full text-center border border-red-500/20 bg-red-950/10 hover:bg-red-950/30 text-red-400 font-bold px-4 py-2 rounded-xl text-xs uppercase tracking-wider transition-all cursor-pointer">Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
