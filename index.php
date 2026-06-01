<?php
require_once 'config.php';

$session_code = strtoupper(trim($_GET['code'] ?? ''));
$session = null;
$error_msg = '';

if (!empty($session_code)) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM firstjob_sessions WHERE session_code = ? AND status != 'finished'");
        $stmt->execute([$session_code]);
        $session = $stmt->fetch();
        
        if (!$session) {
            $error_msg = "Game room code '{$session_code}' is invalid or the session has finished.";
        }
    } catch (PDOException $e) {
        $error_msg = "Database error loading session.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>First Job | Guessing Game</title>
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
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=Playfair+Display:ital,wght@0,600;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/first-job/assets/css/style.css">
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-4 bg-slate-900 select-none touch-manipulation">
    
    <!-- Background Decoration -->
    <div class="fixed inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none">
        <div class="absolute w-[500px] h-[500px] bg-indigo-600 rounded-full blur-[140px] opacity-10 top-[-10%] left-[-10%]"></div>
        <div class="absolute w-[500px] h-[500px] bg-purple-600 rounded-full blur-[140px] opacity-10 bottom-[-10%] right-[-10%]"></div>
    </div>

    <div id="app" class="relative z-10 w-full max-w-md bg-slate-800/80 backdrop-blur-xl p-8 rounded-3xl shadow-2xl border border-white/10 space-y-6">
        
        <?php if (!empty($error_msg)): ?>
            <div class="text-center space-y-4">
                <div class="p-4 rounded-xl border border-red-500/20 bg-red-500/10 text-red-400 text-sm font-medium">
                    ⚠️ <?= htmlspecialchars($error_msg) ?>
                </div>
                <a href="/first-job/" class="inline-block text-sm font-bold text-indigo-400 hover:text-indigo-300 uppercase tracking-widest">&larr; Back to Entry</a>
            </div>

        <?php elseif (!$session): ?>
            <!-- Session Code Verification View -->
            <div id="view-enter-code" class="space-y-6">
                <div class="text-center space-y-2">
                    <h1 class="text-4xl font-extrabold tracking-tight text-white italic font-display">First<span class="text-indigo-400">Job</span></h1>
                    <p class="text-slate-400 text-sm">Enter your 5-character game room code to join.</p>
                </div>
                
                <form id="code-form" method="GET" class="space-y-4">
                    <div class="space-y-1">
                        <label class="text-xs font-bold uppercase tracking-wider text-slate-400 ml-1">Room Code</label>
                        <input type="text" name="code" required maxlength="5" placeholder="e.g. FG82K" 
                               class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl px-4 py-3 focus:ring-2 focus:ring-indigo-500 outline-none transition-all placeholder-slate-650 text-center text-xl font-bold uppercase tracking-widest">
                    </div>
                    <button type="submit" class="w-full btn-primary text-white font-bold py-4 rounded-xl shadow-lg transform active:scale-95 transition-all uppercase tracking-wider text-sm">
                        Verify Code
                    </button>
                </form>
                <div class="text-center pt-4 border-t border-white/5">
                    <a href="login.php" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold">Facilitator Login &rarr;</a>
                </div>
            </div>

        <?php else: ?>
            <!-- Join View (Registration) -->
            <div id="view-join" class="space-y-6">
                <div class="text-center space-y-2">
                    <h1 class="text-4xl font-extrabold tracking-tight text-white italic font-display">First<span class="text-indigo-400">Job</span></h1>
                    <p class="text-slate-400 text-sm">Join Room: <strong class="text-white"><?= htmlspecialchars($session['name']) ?></strong></p>
                </div>
                
                <form id="join-form" class="space-y-4">
                    <div class="space-y-1">
                        <label class="text-xs font-bold uppercase tracking-wider text-slate-400 ml-1">Your Name</label>
                        <input type="text" id="username" name="username" required maxlength="25"
                               class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl px-4 py-3 focus:ring-2 focus:ring-indigo-500 outline-none transition-all placeholder-slate-600 text-sm font-sans"
                               placeholder="e.g. Thomas">
                    </div>
                    
                    <div class="space-y-1">
                        <label class="text-xs font-bold uppercase tracking-wider text-slate-400 ml-1">Your First Job</label>
                        <textarea id="first_job" name="first_job" required maxlength="100" rows="3"
                                  class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl px-4 py-3 focus:ring-2 focus:ring-indigo-500 outline-none transition-all placeholder-slate-600 text-sm font-sans"
                                  placeholder="e.g. Delivering newspapers at 5am..."></textarea>
                    </div>
                    <button type="submit" id="btn-join" class="w-full btn-primary text-white font-bold py-4 rounded-xl shadow-lg transform active:scale-95 transition-all text-sm uppercase tracking-wider">
                        READY TO PLAY
                    </button>
                </form>
            </div>

            <!-- Lobby View -->
            <div id="view-lobby" class="hidden text-center space-y-8 py-10">
                <div class="relative">
                    <div class="w-24 h-24 bg-indigo-500/20 rounded-full mx-auto flex items-center justify-center animate-pulse">
                        <svg class="w-12 h-12 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </div>
                    <div class="absolute -top-2 -right-2 w-6 h-6 bg-green-500 rounded-full border-4 border-slate-800"></div>
                </div>
                <div class="space-y-2">
                    <h2 class="text-2xl font-bold text-white">You're in, <span id="display-name" class="text-indigo-400"></span>!</h2>
                    <p class="text-slate-400 text-sm">Wait for the facilitator to start the game.</p>
                </div>
                <div class="text-[10px] text-slate-500 uppercase tracking-widest font-semibold pt-4">Waiting for other players...</div>
            </div>

            <!-- Voting View -->
            <div id="view-voting" class="hidden space-y-6">
                <div class="text-center">
                    <div id="question-timer" class="text-5xl font-black text-indigo-400 mb-4 animate-bounce">20</div>
                    <h3 class="text-xl font-extrabold text-white">What was <span id="target-name" class="text-indigo-400"></span>'s first job?</h3>
                </div>
                <div id="options-container" class="space-y-4">
                    <!-- Options injected via JS -->
                </div>
            </div>

            <!-- Feedback View -->
            <div id="view-feedback" class="hidden text-center space-y-6 py-8">
                <div id="feedback-icon" class="w-24 h-24 rounded-full mx-auto flex items-center justify-center">
                    <!-- Icon via JS -->
                </div>
                <h2 id="feedback-title" class="text-3xl font-black text-white font-display"></h2>
                <p id="feedback-msg" class="text-slate-400 text-sm"></p>
                <div class="bg-slate-900 border border-white/5 rounded-2xl p-6">
                    <span class="text-[10px] text-slate-500 uppercase tracking-widest block mb-1 font-bold">Your Total Score</span>
                    <span id="current-score" class="text-5xl font-black text-white">0</span>
                </div>
            </div>

            <!-- Ended View -->
            <div id="view-ended" class="hidden text-center space-y-6 py-10">
                 <h2 class="text-3xl font-black text-white font-display">Game Over!</h2>
                 <p class="text-slate-400 text-sm">Check the leaderboard on the projector screen to see who won!</p>
                 <div class="p-6 bg-indigo-500/10 rounded-2xl border border-indigo-500/20">
                    <span id="final-rank-text" class="text-indigo-400 font-bold text-lg"></span>
                 </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pass configurations to JS -->
    <script>
        window.SESSION_CODE = <?php echo json_encode($session_code); ?>;
        window.SESSION_ID = <?php echo json_encode($session ? $session['id'] : null); ?>;
    </script>
    <script src="/first-job/assets/js/app.js"></script>
</body>
</html>
