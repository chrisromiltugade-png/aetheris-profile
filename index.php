<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

$profile = [
    'slug' => '',
    'display_name' => '',
    'handle' => '',
    'bio' => '',
    'avatar_path' => '',
    'facebook_url' => '',
    'tiktok_url' => '',
    'instagram_url' => '',
    'spotify_embed_url' => '',
    'map_url' => '',
    'map_label' => '',
    'theme' => 'dark',
];
$photos = [];
$message = '';
$savedSlug = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
        $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        if ($slug === '') {
            throw new RuntimeException('Kailangan ng valid na profile URL slug.');
        }

        $name = trim((string)($_POST['display_name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Kailangan ang pangalan.');
        }

        $pdo = db();
        $pdo->beginTransaction();

        $existing = $pdo->prepare('SELECT id FROM profiles WHERE slug = ?');
        $existing->execute([$slug]);
        $profileId = $existing->fetchColumn();

        $avatarPath = null;
        $photoPaths = [];
        $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $uploadDir = __DIR__ . '/uploads';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
            throw new RuntimeException('Hindi makagawa ng uploads folder.');
        }

        $saveUpload = function(array $file) use ($allowedTypes, $uploadDir): string {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('May error sa ina-upload na larawan.');
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if (!isset($allowedTypes[$mime])) {
                throw new RuntimeException('JPG, PNG, o WebP lang ang puwedeng i-upload.');
            }
            if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
                throw new RuntimeException('Maximum na 5 MB lang kada larawan.');
            }
            $extension = $allowedTypes[$mime];
            $filename = bin2hex(random_bytes(12)) . '.' . $extension;
            if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
                throw new RuntimeException('Hindi ma-save ang larawan.');
            }
            return 'uploads/' . $filename;
        };

        if (isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $avatarPath = $saveUpload($_FILES['avatar']);
        } elseif ($profileId) {
            $old = $pdo->prepare('SELECT avatar_path FROM profiles WHERE id = ?');
            $old->execute([$profileId]);
            $avatarPath = $old->fetchColumn() ?: null;
        }

        $profileData = [
            'slug' => $slug,
            'display_name' => $name,
            'handle' => trim((string)($_POST['handle'] ?? '')),
            'bio' => trim((string)($_POST['bio'] ?? '')),
            'avatar_path' => $avatarPath,
            'facebook_url' => trim((string)($_POST['facebook_url'] ?? '')),
            'tiktok_url' => trim((string)($_POST['tiktok_url'] ?? '')),
            'instagram_url' => trim((string)($_POST['instagram_url'] ?? '')),
            'spotify_embed_url' => trim((string)($_POST['spotify_embed_url'] ?? '')),
            'map_url' => trim((string)($_POST['map_url'] ?? '')),
            'map_label' => trim((string)($_POST['map_label'] ?? '')),
            'theme' => ($_POST['theme'] ?? 'dark') === 'light' ? 'light' : 'dark',
        ];

        if ($profileId) {
            $sql = 'UPDATE profiles SET slug=:slug, display_name=:display_name, handle=:handle, bio=:bio, avatar_path=:avatar_path,
                    facebook_url=:facebook_url, tiktok_url=:tiktok_url, instagram_url=:instagram_url,
                    spotify_embed_url=:spotify_embed_url, map_url=:map_url, map_label=:map_label, theme=:theme
                    WHERE id=:id';
            $profileData['id'] = $profileId;
            $pdo->prepare($sql)->execute($profileData);
        } else {
            $sql = 'INSERT INTO profiles (slug, display_name, handle, bio, avatar_path, facebook_url, tiktok_url,
                    instagram_url, spotify_embed_url, map_url, map_label, theme)
                    VALUES (:slug, :display_name, :handle, :bio, :avatar_path, :facebook_url, :tiktok_url,
                    :instagram_url, :spotify_embed_url, :map_url, :map_label, :theme)';
            $pdo->prepare($sql)->execute($profileData);
            $profileId = (int)$pdo->lastInsertId();
        }

        if (!empty($_FILES['photos']['name'][0])) {
            $stmt = $pdo->prepare('INSERT INTO profile_photos (profile_id, photo_path, sort_order) VALUES (?, ?, ?)');
            foreach ($_FILES['photos']['name'] as $index => $filename) {
                $file = [
                    'name' => $filename,
                    'tmp_name' => $_FILES['photos']['tmp_name'][$index],
                    'error' => $_FILES['photos']['error'][$index],
                    'size' => $_FILES['photos']['size'][$index],
                ];
                $photoPaths[] = $saveUpload($file);
                $stmt->execute([$profileId, $photoPaths[count($photoPaths) - 1], $index]);
            }
        }

        $pdo->commit();
        $savedSlug = $slug;
        $message = 'Na-save na ang profile.';
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = $e->getMessage();
    }
}

if (!$savedSlug && isset($_GET['edit'])) {
    $savedSlug = (string)$_GET['edit'];
}
if ($savedSlug !== '') {
    try {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT * FROM profiles WHERE slug = ?');
        $stmt->execute([$savedSlug]);
        $found = $stmt->fetch();
        if ($found) {
            $profile = array_merge($profile, $found);
            $photoStmt = $pdo->prepare('SELECT photo_path FROM profile_photos WHERE profile_id = ? ORDER BY sort_order');
            $photoStmt->execute([$found['id']]);
            $photos = $photoStmt->fetchAll(PDO::FETCH_COLUMN);
        }
    } catch (Throwable $e) {
        $message = 'Hindi makakonekta sa database. I-import muna ang schema.sql sa XAMPP.';
    }
}
?>
<!doctype html>
<html lang="tl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Digital Profile Builder</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <main class="builder">
    <section class="editor" aria-label="Profile editor">
      <div class="heading">
        <div>
          <p class="eyebrow">DIGITAL CARD</p>
          <h1>Profile Builder</h1>
        </div>
        <?php if ($profile['slug'] !== ''): ?>
          <?php
          if (BASE_URL !== '') {
              $publicUrl = rtrim(BASE_URL, '/') . '/profile.php?u=' . rawurlencode($profile['slug']);
          } else {
              $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
              $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
              $publicUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $basePath . '/profile.php?u=' . rawurlencode($profile['slug']);
          }
          ?>
          <a class="view-profile-link" href="<?= htmlspecialchars($publicUrl) ?>" target="_blank" rel="noopener">View landing page</a>
        <?php endif; ?>
        <label class="theme-toggle" title="Light or dark preview">
          <input type="checkbox" id="themeToggle" <?= $profile['theme'] === 'light' ? 'checked' : '' ?>>
          <span></span>
        </label>
      </div>

      <?php if ($message): ?>
        <p class="notice"><?= htmlspecialchars($message) ?></p>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data" id="profileForm">
        <input type="hidden" name="theme" id="themeInput" value="<?= htmlspecialchars($profile['theme']) ?>">
        <div class="field-grid">
          <label>Profile slug
            <input name="slug" required pattern="[A-Za-z0-9][A-Za-z0-9-]*" value="<?= htmlspecialchars($profile['slug']) ?>" placeholder="chris">
          </label>
          <label>Pangalan
            <input name="display_name" required value="<?= htmlspecialchars($profile['display_name']) ?>" placeholder="Chris Reyes">
          </label>
        </div>
        <label>Username / handle
          <input name="handle" value="<?= htmlspecialchars($profile['handle']) ?>" placeholder="@chris">
        </label>
        <label>Bio
          <textarea name="bio" maxlength="500" placeholder="Ikwento ang iyong about"><?= htmlspecialchars($profile['bio']) ?></textarea>
        </label>
        <div class="field-grid">
          <label>Profile photo
            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
          </label>
          <label>Favorite photos
            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
          </label>
        </div>
        <div class="field-grid">
          <label>Facebook URL
            <input type="url" name="facebook_url" value="<?= htmlspecialchars($profile['facebook_url']) ?>" placeholder="https://facebook.com/...">
          </label>
          <label>TikTok URL
            <input type="url" name="tiktok_url" value="<?= htmlspecialchars($profile['tiktok_url']) ?>" placeholder="https://tiktok.com/@...">
          </label>
        </div>
        <label>Instagram URL
          <input type="url" name="instagram_url" value="<?= htmlspecialchars($profile['instagram_url']) ?>" placeholder="https://instagram.com/...">
        </label>
        <label>Spotify embed URL
          <input type="url" name="spotify_embed_url" value="<?= htmlspecialchars($profile['spotify_embed_url']) ?>" placeholder="https://open.spotify.com/embed/track/ID">
        </label>
        <div class="field-grid">
          <label>Google Maps URL
            <input type="url" name="map_url" value="<?= htmlspecialchars($profile['map_url']) ?>" placeholder="https://maps.google.com/?q=...">
          </label>
          <label>Location label
            <input name="map_label" value="<?= htmlspecialchars($profile['map_label']) ?>" placeholder="Manila, Philippines">
          </label>
        </div>
        <button class="save-btn" type="submit">Save &amp; Generate QR</button>
      </form>
    </section>

  </main>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script>
    window.PUBLIC_PROFILE_URL = <?= json_encode($publicUrl) ?>;
  </script>
  <script src="assets/app.js"></script>
</body>
</html>
