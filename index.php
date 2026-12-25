<?php
require_once 'config.php';

$session_code = strtoupper(trim($_GET['code'] ?? ''));
$session = null;
$error_msg = '';
$show_landing = true;

if (!empty($session_code)) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM firstjob_sessions WHERE session_code = ? AND status != 'finished'");
        $stmt->execute([$session_code]);
        $session = $stmt->fetch();
        
        if ($session) {
            $show_landing = false;
        } else {
            $error_msg = "Game room code '{$session_code}' is invalid or the session has finished.";
        }
    } catch (PDOException $e) {
        $error_msg = "Database error loading session.";
    }
}
?>
<?php if ($show_landing): ?>
    <?php
    $app_slug = 'first-job';
    $page_title = 'First Job - EVP & Team Rapport Guessing Game';
    require_once __DIR__ . '/header.php';
    ?>

    <main class="flex-grow bg-slate-900 text-slate-100 relative overflow-hidden">
        <!-- Background Decoration -->
        <div class="absolute inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none">
            <div class="absolute w-[500px] h-[500px] bg-indigo-650 rounded-full blur-[140px] opacity-10 top-[-10%] left-[-10%]"></div>
            <div class="absolute w-[500px] h-[500px] bg-purple-650 rounded-full blur-[140px] opacity-10 bottom-[-10%] right-[-10%]"></div>
        </div>

        <div class="relative z-10 max-w-6xl mx-auto px-6 py-12 flex flex-col min-h-[70vh]">
            
            <?php if (!empty($error_msg)): ?>
                <div class="w-full mb-8">
                    <div class="p-4 rounded-xl border border-red-500/20 bg-red-500/10 text-red-400 text-sm font-medium">
                        ⚠️ <?= htmlspecialchars($error_msg) ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Hero Section -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center py-8 md:py-16">
                
                <!-- Left: Title & Intro -->
                <div class="lg:col-span-7 space-y-6 text-left">
                    <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-xs font-semibold text-indigo-400">
                        <span>⚡ Strategy Workshop Icebreaker</span>
                    </div>
                    <h2 class="text-4xl sm:text-5xl md:text-6xl font-extrabold tracking-tight leading-tight text-white font-display">
                        Discover What Your Colleagues Did <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 via-purple-400 to-pink-400">Before</span> the Boardroom
                    </h2>
                    <p class="text-slate-350 text-base sm:text-lg max-w-xl font-light leading-relaxed font-sans">
                        First Job is a live, interactive Kahoot-style guessing game crowdsourced directly from your workshop participants. Surface early, humble jobs to level corporate hierarchy and build authentic team rapport.
                    </p>
                </div>

                <!-- Right: Interactive Join Code Card -->
                <div class="lg:col-span-5 flex justify-center relative">
                    <div class="w-full max-w-md bg-slate-800/80 border border-white/10 rounded-3xl p-8 shadow-2xl backdrop-blur-xl space-y-6">
                        <div class="text-center space-y-2">
                            <h3 class="text-xl font-bold text-white font-display">Join Game Room</h3>
                            <p class="text-xs text-slate-400">Enter the room code projected on the big screen.</p>
                        </div>
                        
                        <form method="GET" action="index.php" class="space-y-4">
                            <div>
                                <label for="code" class="block text-[10px] font-bold uppercase tracking-widest text-slate-450 mb-2">5-Character Code</label>
                                <input type="text" name="code" id="code" required maxlength="5" placeholder="e.g. FG82K" 
                                       class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white text-center text-xl font-bold uppercase tracking-widest focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all">
                            </div>
                            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-4 rounded-xl shadow-lg transition-all hover:scale-[1.02] active:scale-95 text-center cursor-pointer text-sm uppercase tracking-wider">
                                Enter Game Room
                            </button>
                        </form>
                        
                        <div class="pt-6 border-t border-white/5 text-center flex justify-between items-center text-xs">
                            <span class="text-slate-450">Hosting a session?</span>
                            <a href="login.php" class="text-indigo-400 hover:text-indigo-350 font-bold uppercase tracking-wider">Facilitator Login &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- How it works section -->
        <section class="border-t border-white/10 bg-slate-950/40 py-20 relative z-10">
            <div class="max-w-6xl mx-auto px-6">
                <div class="text-center max-w-2xl mx-auto space-y-4 mb-16">
                    <h3 class="text-3xl font-extrabold text-white font-display uppercase tracking-wider">
                        How the Game Works
                    </h3>
                    <p class="text-slate-400 text-sm leading-relaxed font-light font-sans">
                        Crowdsourced from your colleagues at the start of the session to create an immediate icebreaker connection.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <!-- Step 1 -->
                    <div class="bg-slate-800/40 border border-white/5 p-8 rounded-2xl space-y-4 backdrop-blur-md">
                        <div class="w-12 h-12 rounded-xl bg-indigo-500/10 border border-indigo-500/30 flex items-center justify-center text-indigo-400 font-bold text-lg font-mono">
                            01
                        </div>
                        <h4 class="text-lg font-bold text-white font-display">Crowdsource Content</h4>
                        <p class="text-slate-400 text-xs sm:text-sm leading-relaxed font-sans">
                            Participants scan the QR code, register their name, and type in a brief sentence describing their very first job (e.g. mowing lawns, flipping burgers).
                        </p>
                    </div>

                    <!-- Step 2 -->
                    <div class="bg-slate-800/40 border border-white/5 p-8 rounded-2xl space-y-4 backdrop-blur-md">
                        <div class="w-12 h-12 rounded-xl bg-purple-500/10 border border-purple-500/30 flex items-center justify-center text-purple-400 font-bold text-lg font-mono">
                            02
                        </div>
                        <h4 class="text-lg font-bold text-white font-display">Guess & Lock In</h4>
                        <p class="text-slate-400 text-xs sm:text-sm leading-relaxed font-sans">
                            Rounds advance on the projector screen. Everyone rushes to guess which first job description belongs to the featured colleague before the 20s timer runs out.
                        </p>
                    </div>

                    <!-- Step 3 -->
                    <div class="bg-slate-800/40 border border-white/5 p-8 rounded-2xl space-y-4 backdrop-blur-md">
                        <div class="w-12 h-12 rounded-xl bg-pink-500/10 border border-pink-500/30 flex items-center justify-center text-pink-400 font-bold text-lg font-mono">
                            03
                        </div>
                        <h4 class="text-lg font-bold text-white font-display">Harvest Stories</h4>
                        <p class="text-slate-400 text-xs sm:text-sm leading-relaxed font-sans">
                            The correct answer is revealed, awarding speed-based points. The facilitator pauses for 60 seconds to let the colleague share a story about that first job.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- EVP Philosophy Connection -->
        <section class="py-20 max-w-6xl mx-auto px-6 grid grid-cols-1 md:grid-cols-2 gap-16 items-center relative z-10 border-b border-white/10">
            <div class="space-y-6">
                <h3 class="text-3xl font-extrabold text-white font-display uppercase tracking-wider">
                    EVP Design: The Core Connection
                </h3>
                <p class="text-slate-350 font-light leading-relaxed text-sm sm:text-base font-sans">
                    When building Employee Value Propositions, capturing authentic employee voices is essential. Bypassing superficial corporate titles and learning where colleagues started level-sets team hierarchies and exposes common values of humility, determination, and humor.
                </p>
                <div class="pt-4">
                    <a href="about.php" class="text-xs font-bold uppercase tracking-widest text-indigo-400 hover:text-indigo-300">Read the EVP Philosophy &rarr;</a>
                </div>
            </div>

            <!-- Visual Graphic Mockup Box -->
            <div class="bg-gradient-to-br from-slate-800 to-slate-950 border border-white/10 p-6 sm:p-8 rounded-3xl shadow-2xl relative overflow-hidden group">
                <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-indigo-500/10 rounded-full blur-3xl"></div>
                <div class="space-y-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-400">Presenter Screen Preview</h4>
                    <div class="bg-slate-900/80 border border-white/5 p-4 rounded-xl space-y-3">
                        <div class="flex items-center justify-between text-xs border-b border-white/5 pb-2 text-slate-500">
                            <span>LOBBY ACTIVE</span>
                            <span class="font-mono">FG82K</span>
                        </div>
                        <div class="space-y-1.5">
                            <p class="text-sm font-bold text-white font-display">Who worked as a "Kiwi fruit fuzzy-skin inspector"?</p>
                            <div class="grid grid-cols-1 gap-1.5 text-[10px] font-medium text-slate-400">
                                <span class="bg-white/5 px-2.5 py-1 rounded">A. Wiremu (Real Answer)</span>
                                <span class="bg-white/5 px-2.5 py-1 rounded">B. Liam (Seed Fake)</span>
                                <span class="bg-white/5 px-2.5 py-1 rounded">C. Ava (Seed Fake)</span>
                            </div>
                        </div>
                    </div>
                    <div class="pt-2 flex justify-end text-xs">
                        <a href="manual.php" class="text-slate-400 hover:text-white">Read Facilitator Manual &rarr;</a>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <?php require_once __DIR__ . '/footer.php'; ?>

<?php else: ?>
    <!-- Interactive Game View / Join lobby / Voting (Mobile Widescreen Boilerplate) -->
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
        <title>First Job | Game Client</title>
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
            <div class="absolute w-[500px] h-[500px] bg-indigo-650 rounded-full blur-[140px] opacity-10 top-[-10%] left-[-10%]"></div>
            <div class="absolute w-[500px] h-[500px] bg-purple-650 rounded-full blur-[140px] opacity-10 bottom-[-10%] right-[-10%]"></div>
        </div>

        <div id="app" class="relative z-10 w-full max-w-md bg-slate-800/80 backdrop-blur-xl p-8 rounded-3xl shadow-2xl border border-white/10 space-y-6">
            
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

        </div>

        <!-- Pass configurations to JS -->
        <script>
            window.SESSION_CODE = <?php echo json_encode($session_code); ?>;
            window.SESSION_ID = <?php echo json_encode($session ? $session['id'] : null); ?>;
            window.CSRF_TOKEN = <?php echo json_encode(csrf_token()); ?>;
        </script>
        <script src="/first-job/assets/js/app.js"></script>
    </body>
    </html>
<?php endif; ?>
