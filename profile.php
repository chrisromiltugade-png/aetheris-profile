<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $slug = strtolower(trim((string)($_GET['u'] ?? '')));
    $stmt = $pdo->prepare('SELECT * FROM profiles WHERE slug = ?');
    $stmt->execute([$slug]);
    $profile = $stmt->fetch();
    if (!$profile) {
        http_response_code(404);
        exit('Profile not found.');
    }
    $photoStmt = $pdo->prepare('SELECT photo_path FROM profile_photos WHERE profile_id = ? ORDER BY sort_order');
    $photoStmt->execute([$profile['id']]);
    $photos = $photoStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {
    http_response_code(503);
    exit('Database unavailable. I-import muna ang schema.sql.');
}
?>
<!doctype html>
<html lang="tl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($profile['display_name']) ?></title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="public-body">
  <main class="public-wrap <?= htmlspecialchars($profile['theme']) ?>">
    <nav class="landing-nav" aria-label="Profile page navigation">
      <a href="index.php?edit=<?= rawurlencode($profile['slug']) ?>">Edit profile</a>
    </nav>
    <?php include __DIR__ . '/profile-card.php'; ?>
  </main>
  <div class="lightbox" id="lightbox" aria-hidden="true"><img alt="Photo preview"></div>
  <script src="assets/app.js"></script>
</body>
</html>
