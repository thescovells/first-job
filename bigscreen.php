<?php
require_once 'config.php';

$session_code = strtoupper(trim($_GET['code'] ?? ''));
$session = null;
$error_msg = '';

if (empty($session_code)) {
    header("Location: dashboard.php");
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM firstjob_sessions WHERE session_code = ?");
    $stmt->execute([$session_code]);
    $session = $stmt->fetch();
    
    if (!$session) {
        $error_msg = "Invalid game room code.";
    }
} catch (PDOException $e) {
    $error_msg = "Database error loading session.";
}

// Check if current user is owner (facilitator) to show control buttons
$is_owner = false;
if (isset($_SESSION['user_id']) && $session) {
    if (isMasterAdmin($_SESSION['email'] ?? '')) {
        $is_owner = true;
    } else {
        $stmt = $pdo->prepare("SELECT id FROM firstjob_sessions WHERE id = ? AND user_id = ?");
        $stmt->execute([$session['id'], $_SESSION['user_id']]);
        $is_owner = (bool)$stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>First Job | Presenter Screen</title>
    <!-- Tailwind CSS v3 -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            orange: '#ff4500',
                            dark: '#121212',
                            light: '#fcfbf9'
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        display: ['Outfit', 'system-ui', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=Playfair+Display:ital,wght@0,600;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/first-job/assets/css/style.css">
</head>
<body class="h-screen overflow-hidden flex flex-col bg-slate-950 text-slate-100 font-sans">
    
    <!-- Background Decoration -->
    <div class="fixed inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none">
        <div class="absolute w-[800px] h-[800px] bg-indigo-600/10 rounded-full blur-[160px] top-[-20%] left-[-20%]"></div>
        <div class="absolute w-[800px] h-[800px] bg-purple-600/10 rounded-full blur-[160px] bottom-[-20%] right-[-20%]"></div>
    </div>

    <!-- Top Bar -->
    <div class="h-20 bg-slate-900/60 border-b border-white/10 flex items-center justify-between px-10 relative z-10 backdrop-blur-md">
        <div class="flex items-center gap-4">
            <div class="w-8 h-8 bg-gradient-to-br from-indigo-500 to-purple-650 flex items-center justify-center rounded-lg shadow-md border border-white/20">
                <span class="text-white font-black text-sm">💼</span>
            </div>
            <h1 class="text-3xl font-extrabold tracking-tight text-white italic font-display">First<span class="text-indigo-400">Job</span></h1>
        </div>
        
        <?php if ($session): ?>
            <div class="flex items-center gap-6">
                <div id="participant-count-pill" class="bg-indigo-500/10 px-5 py-2 rounded-full border border-indigo-500/25 font-bold text-indigo-400 tracking-wider text-xs uppercase">
                    <span id="participant-count">0</span> Players
                </div>
                <div class="text-slate-400 font-mono text-sm uppercase tracking-wider">
                    Join Code: <strong class="text-white font-black text-lg ml-1 font-sans"><?= htmlspecialchars($session_code) ?></strong>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($error_msg)): ?>
        <main class="flex-grow flex items-center justify-center p-10 relative z-10">
            <div class="max-w-md w-full bg-slate-900 border border-white/10 p-8 rounded-3xl text-center space-y-4">
                <div class="p-4 rounded-xl border border-red-500/20 bg-red-500/10 text-red-400 text-sm font-medium">
                    ⚠️ <?= htmlspecialchars($error_msg) ?>
                </div>
                <a href="dashboard.php" class="inline-block text-xs font-bold uppercase tracking-widest text-indigo-400 hover:text-indigo-300">Return to Dashboard</a>
            </div>
        </main>
    <?php else: ?>
        <main class="flex-1 flex overflow-hidden relative z-10">
            
            <!-- Main Presentation Screen Area -->
            <div class="flex-1 flex flex-col items-center justify-center p-12 relative overflow-y-auto">
                
                <!-- Lobby State -->
                <div id="state-lobby" class="text-center space-y-12 max-w-4xl">
                    <div class="space-y-4">
                        <h2 class="text-6xl font-black text-white font-display uppercase tracking-tight">Join the Game!</h2>
                        <p class="text-xl text-slate-450">Scan the QR code or visit <strong class="text-white font-mono text-lg font-light">scovell.xyz/first-job/</strong> on your phone.</p>
                    </div>
                    
                    <div class="flex flex-col md:flex-row items-center justify-center gap-12 bg-slate-900/50 border border-white/5 p-10 rounded-[2.5rem] backdrop-blur-md">
                        <div class="p-6 bg-white rounded-3xl shadow-2xl inline-block transform hover:scale-105 transition-transform duration-500">
                            <div id="qrcode"></div>
                        </div>
                        <div class="text-left space-y-6 max-w-sm">
                            <div class="space-y-2">
                                <h3 class="text-sm font-bold uppercase tracking-widest text-indigo-400">Step 1</h3>
                                <p class="text-slate-200 text-sm">Enter the game code: <strong class="text-white font-bold text-lg font-mono tracking-widest ml-1"><?= htmlspecialchars($session_code) ?></strong></p>
                            </div>
                            <div class="space-y-2">
                                <h3 class="text-sm font-bold uppercase tracking-widest text-indigo-400">Step 2</h3>
                                <p class="text-slate-200 text-sm">Register your name and type in your first ever job description!</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <h3 class="text-xs font-bold uppercase tracking-widest text-slate-500">Players in the Lobby</h3>
                        <div class="flex flex-wrap justify-center gap-3" id="lobby-participants">
                            <!-- Players injected here -->
                        </div>
                    </div>
                    
                    <?php if ($is_owner): ?>
                        <button id="btn-start-game" class="bg-indigo-600 hover:bg-indigo-500 text-white text-xl font-bold px-12 py-5 rounded-2xl shadow-2xl transition-all hover:scale-105 active:scale-95 cursor-pointer uppercase tracking-wider">
                            START GAME 🚀
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Active Quiz State -->
                <div id="state-active" class="hidden w-full max-w-4xl text-center space-y-12">
                    <div class="space-y-6">
                        <div id="big-timer" class="text-8xl font-black text-indigo-400 font-display animate-pulse">20</div>
                        <div class="space-y-2">
                            <span class="text-indigo-400 text-sm font-bold uppercase tracking-widest block">Question</span>
                            <h2 class="text-5xl md:text-6xl font-black text-white leading-tight font-display">What was <span id="active-target-name" class="underline decoration-indigo-500 underline-offset-8"></span>'s first job?</h2>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 text-left" id="big-options">
                        <!-- Options injected here -->
                    </div>
                </div>

                <!-- Reveal Round State -->
                <div id="state-reveal" class="hidden text-center space-y-10 max-w-3xl w-full">
                    <div class="space-y-6">
                         <h2 id="correct-job-intro" class="text-2xl font-bold text-slate-450 uppercase tracking-[0.2em] font-display">Correct Answer</h2>
                         <div class="bg-emerald-500/10 border-2 border-emerald-500/50 p-12 rounded-[2.5rem] shadow-[0_0_60px_rgba(16,185,129,0.15)] max-w-xl mx-auto flex items-center justify-center min-h-40">
                            <p id="correct-job-text" class="text-3xl md:text-4xl font-black text-white leading-tight font-display"></p>
                         </div>
                    </div>
                    <div class="text-2xl font-bold text-indigo-400 animate-bounce">
                        🎉 <span id="correct-count">0</span> people guessed correctly!
                    </div>
                    
                    <?php if ($is_owner): ?>
                        <button id="btn-next-round" class="bg-indigo-650 hover:bg-indigo-600 text-white text-lg font-bold px-10 py-4.5 rounded-xl shadow-xl transition-all hover:scale-105 active:scale-95 cursor-pointer uppercase tracking-wider">
                            Next Round &rarr;
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Leaderboard Results State -->
                <div id="state-results" class="hidden w-full max-w-3xl space-y-8">
                    <div class="text-center space-y-2">
                        <h2 class="text-6xl font-black text-white font-display uppercase tracking-tight italic">Leaderboard</h2>
                        <p class="text-lg text-slate-400">Our top scoring colleagues...</p>
                    </div>
                    <div id="leaderboard-list" class="space-y-4">
                        <!-- Leaderboard entries injected here -->
                    </div>
                </div>

            </div>

            <!-- Sidebar (Score Rankings) -->
            <div class="w-80 bg-slate-900/40 border-l border-white/10 p-6 flex flex-col gap-6 backdrop-blur-md">
                <h3 class="text-lg font-bold text-white border-b border-white/10 pb-4 font-display uppercase tracking-wider">Top Scorers</h3>
                <div id="sidebar-rankings" class="flex-1 space-y-4 overflow-y-auto pr-2">
                    <!-- Scoreboard items injected here -->
                </div>
            </div>
        </main>
    <?php endif; ?>

    <!-- Pass configuration to JS -->
    <script>
        window.SESSION_CODE = <?php echo json_encode($session_code); ?>;
        window.SESSION_ID = <?php echo json_encode($session ? $session['id'] : null); ?>;
        window.IS_OWNER = <?php echo json_encode($is_owner); ?>;
        window.CSRF_TOKEN = <?php echo json_encode(csrf_token()); ?>;
    </script>
    <script src="/first-job/assets/js/app.js"></script>
    <?php if ($session): ?>
        <script>
            // Init QR Code
            new QRCode(document.getElementById("qrcode"), {
                text: "<?= ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . '/first-job/index.php?code=' . $session_code ?>",
                width: 250,
                height: 250,
                colorDark : "#020617", // slate-950
                colorLight : "#ffffff",
                correctLevel : QRCode.CorrectLevel.H
            });
        </script>
    <?php endif; ?>
</body>
</html>
