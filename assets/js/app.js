/**
 * FirstJob Client Logic - Multi-Tenant Session Isolated
 */

const App = {
    state: null,
    sessionCode: window.SESSION_CODE || null,
    sessionId: window.SESSION_ID || null,
    participantId: null,
    username: null,
    currentView: null,
    currentBigView: null,
    timerInterval: null,
    hasVoted: false,
    isBigScreen: false,

    init() {
        console.log('FirstJob Init. Code:', this.sessionCode, 'ID:', this.sessionId);
        
        // Detection: Big Screen has a qrcode div
        this.isBigScreen = !!document.getElementById('qrcode');
        console.log('Is Big Screen:', this.isBigScreen);

        // Load isolated participant data from localStorage
        if (this.sessionCode) {
            this.participantId = localStorage.getItem('firstjob_participantId_' + this.sessionCode) || null;
            this.username = localStorage.getItem('firstjob_username_' + this.sessionCode) || null;
        }

        this.poll();
        setInterval(() => this.poll(), 2000);

        if (!this.isBigScreen) {
            this.setupMobileEvents();
            if (this.participantId) {
                this.showView('view-lobby');
                this.safeSetText('display-name', this.username);
            }
        } else {
            this.setupAdminEvents();
        }
    },

    async poll() {
        try {
            let url = `api.php?action=get_state&t=${Date.now()}`;
            if (this.participantId) url += `&participant_id=${this.participantId}`;
            if (this.sessionCode) url += `&code=${this.sessionCode}`;
            if (this.sessionId) url += `&sid=${this.sessionId}`;
            
            const res = await fetch(url);
            const data = await res.json();
            if (data.success) {
                this.handleStateUpdate(data);
            }
        } catch (e) {
            console.error('Poll failed', e);
        }
    },

    handleStateUpdate(data) {
        const oldStatus = this.state?.session?.status;
        const oldTarget = this.state?.session?.current_participant_id;
        this.state = data;

        // Sync local join state
        if (data.is_joined) {
            this.participantId = data.me.id;
            this.username = data.me.username;
            if (this.sessionCode) {
                localStorage.setItem('firstjob_participantId_' + this.sessionCode, this.participantId);
                localStorage.setItem('firstjob_username_' + this.sessionCode, this.username);
            }
        } else if (data.id_rejected && this.participantId == data.rejected_id) {
            console.warn('Clearing local state - ID rejected by server', data.rejected_id);
            this.participantId = null;
            this.username = null;
            if (this.sessionCode) {
                localStorage.removeItem('firstjob_participantId_' + this.sessionCode);
                localStorage.removeItem('firstjob_username_' + this.sessionCode);
            }
        }

        // Sync "Voted" state from server if rounding is active
        if (data.my_vote) {
            this.hasVoted = data.my_vote.voted;
        }

        // View Updates
        if (this.isBigScreen) {
            this.updateBigScreenUI();
        } else {
            this.updateMobileUI();
        }

        // Detect Round Transition
        if (data.session && data.session.status === 'active' && data.session.current_participant_id !== oldTarget) {
            console.log("Detecting new round transition...");
            this.onNewRound();
        }
        
        // Detect Game End transition for Big Screen
        if (data.session && data.session.status === 'results' && oldStatus !== 'results') {
            clearInterval(this.timerInterval);
            if (this.isBigScreen) {
                this.setBigView('state-results');
                if (typeof confetti === 'function') {
                    confetti({
                        particleCount: 150,
                        spread: 70,
                        origin: { y: 0.6 }
                    });
                }
            }
        }
    },

    // --- MOBILE LOGIC ---

    setupMobileEvents() {
        const joinForm = document.getElementById('join-form');
        const joinBtn = document.getElementById('btn-join');
        if (joinForm) {
            joinForm.onsubmit = async (e) => {
                e.preventDefault();
                if (joinBtn) {
                    joinBtn.disabled = true;
                    joinBtn.innerText = "JOINING...";
                }
                const formData = new FormData(joinForm);
                formData.append('action', 'join');
                if (this.sessionCode) formData.append('code', this.sessionCode);
                if (this.sessionId) formData.append('sid', this.sessionId);
                if (this.participantId) formData.append('participant_id', this.participantId);

                const res = await fetch('api.php', { method: 'POST', headers: { 'X-CSRF-Token': window.CSRF_TOKEN || '' }, body: formData });
                const result = await res.json();
                if (result.success) {
                    this.participantId = result.participant_id;
                    this.username = result.username; // Use the name returned by server (might be numbered)
                    if (this.sessionCode) {
                        localStorage.setItem('firstjob_participantId_' + this.sessionCode, this.participantId);
                        localStorage.setItem('firstjob_username_' + this.sessionCode, this.username);
                    }
                    this.showView('view-lobby');
                    this.safeSetText('display-name', this.username);
                } else {
                    alert(result.error);
                    if (joinBtn) {
                        joinBtn.disabled = false;
                        joinBtn.innerText = "READY TO PLAY";
                    }
                }
            };
        }
    },

    updateMobileUI() {
        if (!this.state || !this.state.session) return;
        const status = this.state.session.status;
        
        if (!this.participantId) {
            this.showView('view-join');
            return;
        }

        if (status === 'lobby') {
            this.showView('view-lobby');
            this.safeSetText('display-name', this.username);
        } else if (status === 'active') {
            if (this.hasVoted && this.state.my_vote && this.state.my_vote.voted) {
                this.showView('view-feedback');
                this.renderFeedback(this.state.my_vote.is_correct);
            } else if (this.state.session.current_participant_id == this.participantId) {
                // Subject view (cannot vote on yourself)
                if (!this.hasVoted) {
                    this.showView('view-feedback');
                    this.safeSetText('feedback-title', "YOU'RE THE SUBJECT!");
                    this.safeSetText('feedback-msg', "Sit back and watch your team guess your job.");
                    this.safeSetHTML('feedback-icon', '💼');
                    const icon = document.getElementById('feedback-icon');
                    if (icon) {
                        icon.className = "w-24 h-24 rounded-full mx-auto flex items-center justify-center text-6xl bg-indigo-500/20 text-indigo-400";
                    }
                }
            } else if (!this.hasVoted) {
                this.showView('view-voting');
                this.safeSetText('target-name', this.state.current_subject_name);
            }
        } else if (status === 'results') {
            this.showView('view-ended');
            const me = this.state.participants.find(p => p.id == this.participantId);
            if (me) {
                const rank = this.state.participants.indexOf(me) + 1;
                this.safeSetText('final-rank-text', `You finished #${rank} with ${me.score} points!`);
            }
        }

        // Always sync score if joined
        const me = this.state.participants.find(p => p.id == this.participantId);
        if (me) {
            this.safeSetText('current-score', me.score);
        }
    },

    async onNewRound() {
        console.log("New Round Started");
        this.hasVoted = false;
        clearInterval(this.timerInterval);
        
        if (this.isBigScreen) {
            this.setBigView('state-active');
            this.startTimer(this.state.session.question_duration, 'big-timer');
            
            const options = JSON.parse(this.state.session.current_options || "[]");
            let html = '';
            const borderColors = ['border-rose-500 text-rose-400', 'border-amber-500 text-amber-400', 'border-emerald-500 text-emerald-450', 'border-indigo-500 text-indigo-400'];
            const bgPills = ['bg-rose-500/20', 'bg-amber-500/20', 'bg-emerald-500/20', 'bg-indigo-500/20'];
            
            options.forEach((opt, i) => {
                html += `
                    <div class="bg-slate-900 border-2 ${borderColors[i % 4]} p-8 rounded-3xl flex items-center gap-6 transform hover:scale-[1.02] transition-all">
                        <span class="w-12 h-12 rounded-xl ${bgPills[i % 4]} flex items-center justify-center text-3xl font-black">${i+1}</span>
                        <span class="text-3xl font-bold text-white">${opt}</span>
                    </div>`;
            });
            this.safeSetHTML('big-options', html);
        } else {
            this.startTimer(this.state.session.question_duration, 'question-timer');
            const options = JSON.parse(this.state.session.current_options || "[]");
            this.renderOptions(options);
        }
    },

    renderOptions(options) {
        if (!options) return;
        const container = document.getElementById('options-container');
        if (!container) return;
        container.innerHTML = '';
        const colors = ['bg-rose-550 hover:bg-rose-500', 'bg-amber-550 hover:bg-amber-500', 'bg-emerald-550 hover:bg-emerald-500', 'bg-indigo-650 hover:bg-indigo-600'];
        
        options.forEach((opt, i) => {
            const btn = document.createElement('button');
            btn.className = `w-full ${colors[i % 4]} text-white font-bold py-5 px-6 rounded-2xl shadow-xl text-left text-lg flex items-center gap-4 active:scale-95 transition-all cursor-pointer`;
            btn.innerHTML = `<span class="bg-white/20 w-8 h-8 rounded-lg flex items-center justify-center font-black">${i+1}</span> <span class="font-medium">${opt}</span>`;
            btn.onclick = () => this.submitVote(opt);
            container.appendChild(btn);
        });
    },

    async submitVote(choice) {
        if (this.hasVoted) return;
        this.hasVoted = true;
        
        const startTime = new Date(this.state.session.round_start_time).getTime();
        const responseTime = Date.now() - startTime;

        const formData = new FormData();
        formData.append('action', 'submit_vote');
        formData.append('choice', choice);
        formData.append('response_time', responseTime);
        if (this.participantId) formData.append('participant_id', this.participantId);
        if (this.sessionCode) formData.append('code', this.sessionCode);
        if (this.sessionId) formData.append('sid', this.sessionId);

        // Show thinking state
        this.showView('view-feedback');
        this.safeSetText('feedback-title', "Locked In!");
        this.safeSetText('feedback-msg', "Sending your guess to the presenter screen...");
        this.safeSetHTML('feedback-icon', '🔒');
        const icon = document.getElementById('feedback-icon');
        if (icon) {
            icon.className = "w-24 h-24 rounded-full mx-auto flex items-center justify-center text-5xl bg-slate-700/50 text-slate-400";
        }

        const res = await fetch('api.php', { method: 'POST', headers: { 'X-CSRF-Token': window.CSRF_TOKEN || '' }, body: formData });
        const result = await res.json();
        
        if (result.success) {
            this.renderFeedback(result.is_correct);
            await this.poll(); 
        } else {
            alert(result.error);
            this.hasVoted = false; // Let them try again
            this.updateMobileUI();
        }
    },

    renderFeedback(isCorrect) {
        this.safeSetText('feedback-title', isCorrect ? "CORRECT!" : "AWWW, NOPE.");
        this.safeSetText('feedback-msg', isCorrect ? "You really know them!" : "That was one of the lies.");
        this.safeSetHTML('feedback-icon', isCorrect ? '✅' : '❌');
        const icon = document.getElementById('feedback-icon');
        if (icon) {
            icon.className = `w-24 h-24 rounded-full mx-auto flex items-center justify-center text-5xl ${isCorrect ? 'bg-green-500/20 text-green-500 border border-green-500/30' : 'bg-red-500/20 text-red-500 border border-red-500/30'}`;
        }
    },

    // --- ADMIN / BIG SCREEN LOGIC ---

    setupAdminEvents() {
        const btnStart = document.getElementById('btn-start-game');
        if (btnStart) btnStart.onclick = () => this.adminCommand('start');
        
        const btnNext = document.getElementById('btn-next-round');
        if (btnNext) btnNext.onclick = () => this.adminCommand('next');
    },

    async adminCommand(cmd) {
        const formData = new FormData();
        formData.append('action', 'admin_control');
        formData.append('command', cmd);
        if (this.sessionCode) formData.append('code', this.sessionCode);
        if (this.sessionId) formData.append('sid', this.sessionId);
        
        const res = await fetch('api.php', { method: 'POST', headers: { 'X-CSRF-Token': window.CSRF_TOKEN || '' }, body: formData });
        const result = await res.json();
        if (result.success) {
            await this.poll();
        } else {
            alert(result.error);
        }
    },

    updateBigScreenUI() {
        if (!this.state || !this.state.session) return;
        const status = this.state.session.status;
        
        this.safeSetText('participant-count', this.state.participant_count);

        if (status === 'lobby') {
            this.setBigView('state-lobby');
            const namesHTML = this.state.participants.map(p => 
                `<div class="bg-white/10 backdrop-blur-sm px-6 py-3 rounded-full border border-white/20 text-white font-bold animate-pop-in">${p.username}</div>`
            ).join('');
            this.safeSetHTML('lobby-participants', namesHTML);
        } else if (status === 'active') {
            if (this.currentBigView !== 'state-reveal') {
                this.setBigView('state-active');
            }
            this.safeSetText('active-target-name', this.state.current_subject_name);
            this.safeSetHTML('participant-count-pill', `<span class="text-white">${this.state.vote_count}</span>/${this.state.participant_count} VOTED`);
            
            // AUTO-REVEAL Logic (If everyone has voted, auto trigger reveal)
            if (this.state.vote_count >= this.state.participant_count && this.state.participant_count > 0) {
                if (this.currentBigView === 'state-active') {
                    console.log("All players voted. Auto-revealing...");
                    this.showReveal();
                }
            }
        } else if (status === 'results') {
            this.setBigView('state-results');
            const listHTML = this.state.participants.slice(0, 10).map((p, i) => `
                <div class="bg-slate-900/60 p-6 rounded-2xl flex items-center justify-between border border-white/10 shadow-lg">
                    <div class="flex items-center gap-6">
                        <span class="text-4xl font-black text-indigo-400">#${i+1}</span>
                        <span class="text-3xl font-bold text-white font-display">${p.username}</span>
                    </div>
                    <span class="text-4xl font-black text-white">${p.score} <span class="text-sm font-bold text-slate-500 uppercase tracking-widest ml-1">pts</span></span>
                </div>`).join('');
            this.safeSetHTML('leaderboard-list', listHTML);
        }

        // Sidebar
        const rankingsHTML = this.state.participants.slice(0, 5).map((p, i) => `
            <div class="flex justify-between items-center text-slate-300">
                <span class="font-bold text-sm"><span class="text-indigo-400 mr-1">#${i+1}</span> ${p.username}</span>
                <span class="text-xs font-mono font-bold bg-white/5 px-2 py-0.5 rounded border border-white/5">${p.score}</span>
            </div>`).join('');
        this.safeSetHTML('sidebar-rankings', rankingsHTML);
    },

    // --- HELPERS ---

    showView(id) {
        if (this.currentView === id) return;
        ['view-enter-code', 'view-join', 'view-lobby', 'view-voting', 'view-feedback', 'view-ended'].forEach(v => {
            const el = document.getElementById(v);
            if (el) el.classList.add('hidden');
        });
        const target = document.getElementById(id);
        if (target) target.classList.remove('hidden');
        this.currentView = id;
    },

    setBigView(id) {
        this.currentBigView = id;
        ['state-lobby', 'state-active', 'state-reveal', 'state-results'].forEach(v => {
            const el = document.getElementById(v);
            if (el) el.classList.add('hidden');
        });
        const target = document.getElementById(id);
        if (target) target.classList.remove('hidden');
    },

    startTimer(seconds, elementId) {
        let timeLeft = seconds;
        this.safeSetText(elementId, timeLeft);
        clearInterval(this.timerInterval);
        this.timerInterval = setInterval(() => {
            timeLeft--;
            this.safeSetText(elementId, timeLeft);
            if (timeLeft <= 0) {
                clearInterval(this.timerInterval);
                if (this.isBigScreen) this.showReveal();
            }
        }, 1000);
    },

    showReveal() {
        if (this.currentBigView === 'state-reveal') return;
        this.setBigView('state-reveal');
        
        const name = this.state.current_subject_name;
        const introText = `${name}'s first job was:`;
        
        this.safeSetText('correct-job-intro', introText);
        this.safeSetText('correct-job-text', this.state.correct_job);
        this.safeSetText('correct-count', this.state.correct_count);
        
        const btn = document.getElementById('btn-next-round');
        if (btn) {
            btn.innerText = this.state.is_last ? "SHOW LEADERBOARD 🏆" : "NEXT ROUND ➔";
        }
    },

    safeSetText(id, text) {
        const el = document.getElementById(id);
        if (el) el.innerText = text;
    },

    safeSetHTML(id, html) {
        const el = document.getElementById(id);
        if (el) el.innerHTML = html;
    }
};

document.addEventListener('DOMContentLoaded', () => {
    App.init();
});
