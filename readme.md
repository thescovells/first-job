# First Job - EVP & Team Rapport Guessing Game

"First Job" is a real-time, Kahoot-style quiz application designed to build team rapport during workshops and strategy offsites. It encourages people to learn about their colleagues' backgrounds and level hierarchical structures by guessing who performed what first job early in their lives.

## The Unscrapable Insight
> Building rapport with workmates when building employee value propositions (EVPs) together is key. The "First Job" game creates a safe, high-energy opportunity to learn about workmates and get an insight into their background and personality, bypassing typical superficial office talk.

---

## 1. Gameplay Mechanics

1. **Facilitator Lobby:** The presenter creates a session, which generates a unique 5-character **Game Room Code** (e.g., `FG82K`). The Presenter projects the **Big Screen** (visual scoreboard) onto the room wall, displaying a QR code.
2. **Participant Joining:** Players scan the QR code or go to the site, type in the Game Room Code, and register with their Name and a single sentence describing their very first job (e.g., "Delivering newspapers at 5am in Auckland").
3. **Guessing Rounds:** When the presenter clicks **Start Game**, the screen displays rounds featuring one colleague at a time.
   - A timer runs down from 20 seconds.
   - The screen shows 3 options: the colleague's actual first job and 2 "lies/fakes" submitted by other players.
   - All other players submit their guesses on their mobile devices.
4. **Reveal:** The correct answer is revealed, displaying how many players guessed correctly. Correct answers award 10 base points, plus up to 10 speed bonus points depending on how fast they voted.
5. **Leaderboard:** A visual, scrolling scoreboard is projected at the end of each round to track players' standings.

---

## 2. Technical Architecture

- **Backend:** PHP 8+
- **Database Routing:** 
  - Supports MySQL in production (using shared settings in `../api/db-config.php`).
  - Supports an automated SQLite connection (`data/local_dev.sqlite`) for local development environments.
- **Data Isolation:** All sessions and local player IDs are isolated by the specific `session_code` to ensure different workshop rooms do not interfere.
- **Auto-Seeding Fallback:** If a workshop has only 2 or 3 players, the database automatically pulls "lies" or "fakes" from a system seed pool (ID 999) populated with 50 diverse Kiwified/funny synthetic entries.

---

## 3. Workshop Facilitation Tips

- **Pause for Stories:** When a round reveals the correct colleague, pause the game for 1 minute. Ask that colleague to share a brief story about that job. This is where the real rapport-building happens!
- **Leveling Hierarchies:** Ensure senior leaders participate and enter their actual first jobs. Sharing stories of washing dishes or cleaning shelves breaks down professional filters, humanizing leaders to their teams.
