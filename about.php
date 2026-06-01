<?php
require_once 'config.php';

$app_slug = 'first-job';
$page_title = 'About - First Job';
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
            <h2 class="text-5xl font-black text-white font-display uppercase tracking-tight">The Philosophy of First Job</h2>
            <p class="text-xl text-slate-400 max-w-2xl mx-auto font-light leading-relaxed">Why we believe the best strategic team-building is rooted in discovering where we all started.</p>
        </div>

        <!-- The Unscrapable Insight Callout -->
        <div class="bg-indigo-600/10 border-2 border-indigo-500/30 p-8 rounded-3xl backdrop-blur-md relative overflow-hidden">
            <div class="absolute -right-8 -bottom-8 w-24 h-24 bg-indigo-500/10 rounded-full blur-xl"></div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-indigo-400 mb-2">The Unscrapable Insight</h3>
            <p class="text-lg md:text-xl text-slate-200 leading-relaxed font-light font-sans italic">
                "Building rapport with workmates when building employee value propositions (EVPs) together is key. The 'First Job' game creates a safe, high-energy opportunity to learn about workmates and get an insight into their background and personality, bypassing typical superficial office talk."
            </p>
        </div>

        <!-- Columns -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 pt-4">
            <div class="bg-slate-800/40 border border-white/10 p-8 rounded-2xl space-y-4">
                <h4 class="text-lg font-bold text-white font-display">Bypassing the Corporate Filter</h4>
                <p class="text-slate-450 text-sm leading-relaxed font-sans">
                    Traditional team-building icebreakers often feel forced or superficial, yielding rehearsed answers that add little depth. Asking about a colleague's first job breaks through professional filters, surfacing stories of paper routes, fast-food counters, lawn mowing, and agricultural labor.
                </p>
            </div>
            <div class="bg-slate-800/40 border border-white/10 p-8 rounded-2xl space-y-4">
                <h4 class="text-lg font-bold text-white font-display">Connecting Through Humility</h4>
                <p class="text-slate-450 text-sm leading-relaxed font-sans">
                    Nothing humanizes a leadership team or a newly assembled project group faster than sharing stories of early, humble work. First Job creates an immediate sense of shared perspective and leveling, which is the perfect environment for collaborative strategy design.
                </p>
            </div>
        </div>

        <!-- How it works CTA -->
        <div class="pt-6 border-t border-white/10 flex flex-col sm:flex-row justify-between items-center gap-6">
            <p class="text-slate-400 text-sm">Want to run a session at your next workshop?</p>
            <div class="flex gap-4">
                <a href="manual.php" class="bg-slate-800 hover:bg-slate-750 text-white font-bold px-6 py-3 rounded-xl text-xs uppercase tracking-wider transition-all">Read Facilitator Manual</a>
                <a href="login.php" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-6 py-3 rounded-xl text-xs uppercase tracking-wider transition-all">Present a Session &rarr;</a>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
