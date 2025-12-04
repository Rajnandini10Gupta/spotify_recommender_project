<?php
// api/api.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');

$DB_HOST = '127.0.0.1';
$DB_NAME = 'spotify_project2';   // FIXED DB NAME
$DB_USER = 'root';
$DB_PASS = '';  // empty password

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'DB connection failed', 'msg' => $e->getMessage()]);
    exit;
}

// Correct table name
$TABLE = "cleaned_dataset";  

$action = $_GET['action'] ?? '';

function json_exit($data) {
    echo json_encode($data);
    exit;
}

/* ─────────────────────────────────────────────
   1. TOP TRACKS 
─────────────────────────────────────────────── */
if ($action === 'top_tracks') {
    $limit = intval($_GET['limit'] ?? 12);

    $stmt = $pdo->prepare("
        SELECT Artist, Track, Views, Likes, Danceability, Energy, Valence, Tempo
        FROM $TABLE 
        ORDER BY Views DESC 
        LIMIT :limit
    ");

    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    json_exit($stmt->fetchAll(PDO::FETCH_ASSOC));
}

/* ─────────────────────────────────────────────
   2. SEARCH 
─────────────────────────────────────────────── */
if ($action === 'search') {
    $q = trim($_GET['q'] ?? '');
    if ($q === '') json_exit([]);

    $like = "%$q%";

    $stmt = $pdo->prepare("
        SELECT Artist, Track, Views, Likes, Danceability, Energy, Valence, Tempo
        FROM $TABLE
        WHERE Track LIKE :q OR Artist LIKE :q
        ORDER BY Views DESC
        LIMIT 50
    ");

    $stmt->execute([':q' => $like]);

    json_exit($stmt->fetchAll(PDO::FETCH_ASSOC));
}

/* ─────────────────────────────────────────────
   3. MOOD FILTER (Happy / Chill / Gym)
─────────────────────────────────────────────── */
if ($action === 'mood') {
    $type = $_GET['type'] ?? 'happy';
    $limit = intval($_GET['limit'] ?? 30);

    if ($type === 'happy') {
        $sql = "SELECT Track, Artist, Danceability, Energy, Valence, Views
                FROM $TABLE
                WHERE Danceability >= 0.6 AND Energy >= 0.6 AND Valence >= 0.55
                ORDER BY Views DESC
                LIMIT :limit";
    } elseif ($type === 'chill') {
        $sql = "SELECT Track, Artist, Acousticness, Energy, Valence, Likes
                FROM $TABLE
                WHERE Acousticness >= 0.6 AND Energy <= 0.45
                ORDER BY Likes DESC
                LIMIT :limit";
    } elseif ($type === 'gym') {
        $sql = "SELECT Track, Artist, Tempo, Energy, Danceability, Views
                FROM $TABLE
                WHERE Energy >= 0.7 AND Danceability >= 0.6
                ORDER BY Tempo DESC
                LIMIT :limit";
    } else {
        json_exit([]);
    }

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    json_exit($stmt->fetchAll(PDO::FETCH_ASSOC));
}

/* ─────────────────────────────────────────────
   4. RECOMMEND SIMILAR (Based on features)
─────────────────────────────────────────────── */
if ($action === 'recommend_similar') {
    $seedTrack = $_GET['track'] ?? '';
    $seedArtist = $_GET['artist'] ?? '';

    if ($seedTrack === '') json_exit(['error' => 'need seed track']);

    // Get seed track features
    $stmt = $pdo->prepare("
        SELECT Danceability, Energy, Valence, Tempo
        FROM $TABLE
        WHERE Track = :track AND Artist = :artist
        LIMIT 1
    ");
    $stmt->execute([':track' => $seedTrack, ':artist' => $seedArtist]);
    $seed = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$seed) json_exit(['error' => 'seed not found']);

    // Tolerances
    $dTol = 0.12; 
    $eTol = 0.12; 
    $vTol = 0.12; 
    $tTol = 10;

    // Similarity score query
    $sql = "
        SELECT Track, Artist, Danceability, Energy, Valence, Tempo, Views,
        (
            (ABS(Danceability - :sd) / :dTol) +
            (ABS(Energy - :se) / :eTol) +
            (ABS(Valence - :sv) / :vTol) +
            (ABS(Tempo - :st) / :tTol)
        ) AS score
        FROM $TABLE
        WHERE NOT (Track = :seedTrack AND Artist = :seedArtist)
          AND ABS(Danceability - :sd) <= :dTol
          AND ABS(Energy - :se) <= :eTol
          AND ABS(Valence - :sv) <= :vTol
          AND ABS(Tempo - :st) <= :tTol
        ORDER BY score ASC, Views DESC
        LIMIT 25
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':sd' => $seed['Danceability'],
        ':se' => $seed['Energy'],
        ':sv' => $seed['Valence'],
        ':st' => $seed['Tempo'],
        ':seedTrack' => $seedTrack,
        ':seedArtist' => $seedArtist,
        ':dTol' => $dTol,
        ':eTol' => $eTol,
        ':vTol' => $vTol,
        ':tTol' => $tTol
    ]);

    json_exit($stmt->fetchAll(PDO::FETCH_ASSOC));
}

/* ─────────────────────────────────────────────
   DEFAULT
─────────────────────────────────────────────── */
json_exit(['error' => 'unknown action']);
