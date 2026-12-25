<?php
// config.php - First Job App Database Connection & Session Setup
// Timezone: Pacific/Auckland

date_default_timezone_set('Pacific/Auckland');

$is_local_dev = isset($_SERVER['HTTP_HOST']) && (
    in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', 'localhost:8080', '127.0.0.1:8080']) || 
    strpos($_SERVER['HTTP_HOST'], '.local') !== false
);

// Session Cookie Isolation strictly to `/first-job/`
$app_path = '/first-job/';
$cookie_path = $is_local_dev ? '/' : $app_path;

session_name('first_job_session');
session_set_cookie_params([
    'path' => $cookie_path,
    'secure' => !$is_local_dev,      // secure=false for HTTP local dev testing
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Optional local configuration override (gitignored)
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

// Master Admins configuration (loaded from config.local.php or MASTER_ADMINS env var)
if (!defined('MASTER_ADMINS')) {
    $envAdmins = getenv('MASTER_ADMINS');
    $parsedAdmins = $envAdmins ? array_values(array_filter(array_map(function ($e) {
        return strtolower(trim($e));
    }, explode(',', $envAdmins)))) : [];
    define('MASTER_ADMINS', $parsedAdmins);
}

function isMasterAdmin($email) {
    return in_array(strtolower(trim((string)$email)), MASTER_ADMINS, true);
}

// CSRF Protection Helpers
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf_token($token = null) {
    $expected = $_SESSION['csrf_token'] ?? '';
    if ($expected === '') {
        return false;
    }
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    }
    return is_string($token) && $token !== '' && hash_equals($expected, $token);
}

// Database Connection
try {
    if ($is_local_dev) {
        $db_path = __DIR__ . '/data/local_dev.sqlite';
        if (!is_dir(dirname($db_path))) {
            mkdir(dirname($db_path), 0755, true);
        }
        $pdo = new PDO("sqlite:" . $db_path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        
        // Auto-create SQLite tables for local testing
        $pdo->exec("CREATE TABLE IF NOT EXISTS `firstjob_users` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `email` TEXT NOT NULL UNIQUE,
            `login_token` TEXT NULL,
            `login_token_expires` DATETIME NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS `firstjob_sessions` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `user_id` INTEGER NULL,
            `session_code` TEXT NULL UNIQUE,
            `name` TEXT NOT NULL,
            `status` TEXT NOT NULL DEFAULT 'lobby',
            `current_participant_id` INTEGER DEFAULT NULL,
            `current_options` TEXT DEFAULT NULL,
            `round_start_time` DATETIME DEFAULT NULL,
            `question_duration` INTEGER DEFAULT 20,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS `firstjob_participants` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `session_id` INTEGER NOT NULL,
            `username` TEXT NOT NULL,
            `first_job_text` TEXT NOT NULL,
            `score` INTEGER DEFAULT 0,
            `last_active` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS `firstjob_votes` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `session_id` INTEGER NOT NULL,
            `target_participant_id` INTEGER NOT NULL,
            `voter_participant_id` INTEGER NOT NULL,
            `selected_choice_text` TEXT NOT NULL,
            `is_correct` INTEGER DEFAULT 0,
            `response_time_ms` INTEGER DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(`session_id`, `target_participant_id`, `voter_participant_id`)
        )");

        // Check if global seed pool (session 999) already exists, if not, create and seed it
        $stmt = $pdo->prepare("SELECT id FROM firstjob_sessions WHERE id = 999");
        $stmt->execute();
        if (!$stmt->fetch()) {
            $pdo->exec("INSERT INTO firstjob_sessions (id, name, status) VALUES (999, 'Global Seed Pool', 'finished')");
            
            $seed_participants = [
                ['Aria', 'Checkout operator at Pak\'nSave Albany'],
                ['Liam', 'Picking cherries in Central Otago during summer'],
                ['Maya', 'Flipping burgers at Maccas in Hamilton'],
                ['Noah', 'Milking cows on a dairy farm in Taranaki'],
                ['Zoe', 'Delivering the local community newspaper on my bike'],
                ['Ethan', 'Lifeguard at Mission Bay beach during the holidays'],
                ['Sophia', 'Making flat whites at a busy Ponsonby cafe'],
                ['Lucas', 'Stacking shelves at The Warehouse in Manukau'],
                ['Ava', 'Planting pine trees in the Kaingaroa Forest'],
                ['Mason', 'Dishwasher at a seafood restaurant in Nelson'],
                ['Isabella', 'Dog walking for the elderly in my neighbourhood'],
                ['Oliver', 'Babysitting the twin terrors next door'],
                ['Mia', 'Mowing lawns for pocket money in Christchurch'],
                ['Elijah', 'Selling popcorn and tickets at Event Cinemas'],
                ['Amelia', 'Vineyard hand in Marlborough during pruning season'],
                ['James', 'Fruit thinning in an orchard in Hawke\'s Bay'],
                ['Harper', 'Warehouse assistant for a tech company in Wellington'],
                ['Benjamin', 'Call centre operator for a power company'],
                ['Evelyn', 'Washing cars at the local petrol station'],
                ['William', 'Helper at the local SPCA animal shelter'],
                ['Charlotte', 'Waitressing at a pizza parlour in Dunedin'],
                ['Michael', 'Labourer for a fencing contractor in the Waikato'],
                ['Abigail', 'Picking blueberries in Ohaupo'],
                ['Alexander', 'Selling Tip Top ice creams at the beach in Tauranga'],
                ['Emily', 'Assistant at the local public library'],
                ['Daniel', 'Working in a plant nursery in New Plymouth'],
                ['Madison', 'Tutor for primary school kids in maths and English'],
                ['Jacob', 'Packing boxes at a courier company'],
                ['Elizabeth', 'Giving out food samples at the supermarket'],
                ['Jackson', 'Helping my uncle shear sheep in the Wairarapa'],
                ['Sofia', 'Cleaning holiday homes in Queenstown'],
                ['Sebastian', 'Marshaling for a paintball field'],
                ['Avery', 'Sorting mail at the local post office'],
                ['Jack', 'Groundsman assistant at a local rugby club'],
                ['Ella', 'Camp counselor at a kids\' summer camp in Rotorua'],
                ['Aiden', 'Collecting golf balls at the driving range'],
                ['Scarlett', 'Stapling posters for a local theatre company'],
                ['Owen', 'Shoveling snow in Methven during winter'],
                ['Victoria', 'Handing out flyers for a new gym'],
                ['Samuel', 'Working in the stockroom at Cotton On'],
                ['Rangi', 'Professional Zorb test pilot in Rotorua'],
                ['Hina', 'Sheep drenching specialist near Te Kuiti'],
                ['Tama', 'Pukeko wrangler at a local wetland'],
                ['Kiri', 'Professional Pavlova judge at the school gala'],
                ['Wiremu', 'Kiwi fruit fuzzy-skin inspector in Te Puke'],
                ['Marama', 'Professional bungee jumper assistant in Queenstown'],
                ['Tane', 'Cloud counter on the West Coast'],
                ['Kahurangi', 'Professional jandal tester for a local footwear brand'],
                ['Pania', 'Marmite vs Vegemite debate mediator'],
                ['Rawiri', 'Underarm bowl inspector at the local cricket club']
            ];
            
            $stmt = $pdo->prepare("INSERT INTO firstjob_participants (session_id, username, first_job_text) VALUES (999, ?, ?)");
            foreach ($seed_participants as $p) {
                $stmt->execute($p);
            }
        }
    } else {
        // Load live database settings
        require_once __DIR__ . '/../api/db-config.php';
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Generate unique session codes (e.g., uppercase 5-char alphanumeric)
function generateSessionCode($pdo) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // Excluded similar looking characters: I, O, 1, 0
    $codeLength = 5;
    
    do {
        $code = '';
        for ($i = 0; $i < $codeLength; $i++) {
            $code .= $chars[rand(0, strlen($chars) - 1)];
        }
        
        // Ensure unique
        $stmt = $pdo->prepare("SELECT id FROM firstjob_sessions WHERE session_code = ?");
        $stmt->execute([$code]);
        $exists = $stmt->fetch();
    } while ($exists);
    
    return $code;
}
?>
