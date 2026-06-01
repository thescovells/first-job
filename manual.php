<?php
require_once 'config.php';

$app_slug = 'first-job';
$page_title = 'Facilitator Manual - First Job';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow bg-slate-900 text-slate-100 py-16 px-6 relative overflow-hidden">
    <!-- Background Decoration -->
    <div class="absolute inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none">
        <div class="absolute w-[600px] h-[600px] bg-indigo-650/10 rounded-full blur-[140px] top-[-10%] left-[-10%]"></div>
        <div class="absolute w-[600px] h-[600px] bg-purple-650/10 rounded-full blur-[140px] bottom-[-10%] right-[-10%]"></div>
    </div>

    <div class="relative z-10 max-w-4xl mx-auto space-y-12">
        
        <!-- Header -->
        <div class="text-center space-y-4">
            <h2 class="text-5xl font-black text-white font-display uppercase tracking-tight">Facilitator Manual</h2>
            <p class="text-xl text-slate-450 max-w-2xl mx-auto font-light leading-relaxed">How to host a First Job session to spark team rapport and set a foundation for strategic alignment.</p>
        </div>

        <!-- Steps Section -->
        <div class="space-y-8">
            <h3 class="text-2xl font-bold text-white font-display uppercase tracking-wider text-indigo-400">Running the Session</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Step 1 -->
                <div class="bg-slate-800/40 border border-white/10 p-8 rounded-2xl space-y-4">
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/10 border border-indigo-500/30 flex items-center justify-center text-indigo-400 font-bold font-mono">
                        01
                    </div>
                    <h4 class="text-lg font-bold text-white font-display">Create a Session</h4>
                    <p class="text-slate-400 text-sm leading-relaxed font-sans">
                        Log in to your facilitator account on the <a href="dashboard.php" class="text-indigo-400 hover:underline">Dashboard</a> and create a new session. An alphanumeric 5-character **Game Room Code** will be generated instantly.
                    </p>
                </div>

                <!-- Step 2 -->
                <div class="bg-slate-800/40 border border-white/10 p-8 rounded-2xl space-y-4">
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/10 border border-indigo-500/30 flex items-center justify-center text-indigo-400 font-bold font-mono">
                        02
                    </div>
                    <h4 class="text-lg font-bold text-white font-display">Project the Screen</h4>
                    <p class="text-slate-400 text-sm leading-relaxed font-sans">
                        Open the **Presenter (Big Screen)** page and project it onto the main projector or workshop screen. This page automatically displays the QR code and joining instructions for the participants.
                    </p>
                </div>

                <!-- Step 3 -->
                <div class="bg-slate-800/40 border border-white/10 p-8 rounded-2xl space-y-4">
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/10 border border-indigo-500/30 flex items-center justify-center text-indigo-400 font-bold font-mono">
                        03
                    </div>
                    <h4 class="text-lg font-bold text-white font-display">Gather First Jobs</h4>
                    <p class="text-slate-400 text-sm leading-relaxed font-sans">
                        Instruct players to scan the QR code (or visit `scovell.xyz/first-job/` and enter the code). They will type their name and a single, descriptive sentence of their first job before submitting it.
                    </p>
                </div>

                <!-- Step 4 -->
                <div class="bg-slate-800/40 border border-white/10 p-8 rounded-2xl space-y-4">
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/10 border border-indigo-500/30 flex items-center justify-center text-indigo-400 font-bold font-mono">
                        04
                    </div>
                    <h4 class="text-lg font-bold text-white font-display">Start & Guess</h4>
                    <p class="text-slate-400 text-sm leading-relaxed font-sans">
                        When everyone is in the lobby, click **Start Game**. The main screen shows a countdown. Players have 20 seconds to guess which first job belongs to the colleague featured on screen.
                    </p>
                </div>
            </div>
        </div>

        <!-- Facilitator Tips Callout -->
        <div class="bg-slate-800/40 border border-white/10 p-8 rounded-3xl space-y-4">
            <h3 class="text-xl font-bold text-white font-display uppercase tracking-wider text-indigo-400">💡 Facilitation Tips</h3>
            <ul class="space-y-3 text-slate-350 text-sm leading-relaxed font-sans list-disc list-inside">
                <li>**Encourage Elaborations:** When a round reveals the correct colleague, pause the game for 60 seconds. Ask that colleague to share a 1-minute story or memory about that job. This is where the real rapport-building happens!</li>
                <li>**Points and Speed:** Correct answers award 10 base points. An additional speed bonus of up to 10 points is awarded depending on how quickly the answer is submitted, creating a high-energy competition in the room.</li>
                <li>**No Player Count Constraints:** Our engine is robust. If you only have 2 or 3 players, the system automatically inserts "lie/fake" options from a pre-populated pool of 50 global seed jobs to keep the multiple-choice rounds working perfectly.</li>
            </ul>
        </div>

        <!-- Footer actions -->
        <div class="pt-6 border-t border-white/10 flex justify-between items-center">
            <a href="about.php" class="text-xs font-bold uppercase tracking-widest text-slate-400 hover:text-white">Learn the Philosophy</a>
            <a href="dashboard.php" class="bg-indigo-650 hover:bg-indigo-600 text-white font-bold px-6 py-3 rounded-xl text-xs uppercase tracking-wider transition-all">Go to Facilitator Dashboard &rarr;</a>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
