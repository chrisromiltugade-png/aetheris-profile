<?php
$previewName = $profile['display_name'] ?: 'Pangalan Mo';
$previewHandle = $profile['handle'] ?: '@username';
$previewBio = $profile['bio'] ?: 'Content Creator • Digital Builder';
$previewAvatar = $profile['avatar_path'] ?: 'https://api.dicebear.com/9.x/avataaars/svg?seed=Creator';
?>
<article class="profile-card">
  <img class="avatar" src="<?= htmlspecialchars($previewAvatar) ?>" alt="Profile picture">
  <h2><?= htmlspecialchars($previewName) ?></h2>
  <p class="handle"><?= htmlspecialchars($previewHandle) ?></p>
  <p class="bio"><?= htmlspecialchars($previewBio) ?></p>

  <div class="social-links">
    <?php if (!empty($profile['facebook_url'])): ?>
      <a class="social-btn fb" href="<?= htmlspecialchars($profile['facebook_url']) ?>" target="_blank" rel="noopener">Facebook</a>
    <?php endif; ?>
    <?php if (!empty($profile['tiktok_url'])): ?>
      <a class="social-btn tiktok" href="<?= htmlspecialchars($profile['tiktok_url']) ?>" target="_blank" rel="noopener">TikTok</a>
    <?php endif; ?>
    <?php if (!empty($profile['instagram_url'])): ?>
      <a class="social-btn ig" href="<?= htmlspecialchars($profile['instagram_url']) ?>" target="_blank" rel="noopener">Instagram</a>
    <?php endif; ?>
  </div>

  <?php if (!empty($profile['spotify_embed_url'])): ?>
    <section class="favorite-section" aria-label="Favorite song">
      <div class="favorite-heading spotify-heading">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 1.5A10.5 10.5 0 1 0 12 22.5 10.5 10.5 0 0 0 12 1.5Zm4.83 15.16a.66.66 0 0 1-.91.22c-2.48-1.52-5.61-1.86-9.3-1.02a.66.66 0 1 1-.3-1.29c4.03-.92 7.49-.53 10.29 1.19.31.19.41.59.22.9Zm1.3-2.88a.82.82 0 0 1-1.14.27c-2.84-1.74-7.18-2.25-10.54-1.23a.82.82 0 1 1-.48-1.58c3.84-1.16 8.59-.6 11.89 1.4.39.24.51.74.27 1.14Zm.11-3a15.22 15.22 0 0 0-12.29-1.22.99.99 0 1 1-.58-1.9c3.73-1.13 9.94-.91 13.88 1.43a.99.99 0 0 1-1.01 1.69Z"/>
        </svg>
        <h3>Favorite Song</h3>
      </div>
      <iframe class="spotify" src="<?= htmlspecialchars($profile['spotify_embed_url']) ?>" allow="encrypted-media" loading="lazy"></iframe>
    </section>
  <?php endif; ?>

  <?php if (!empty($photos)): ?>
    <section class="favorite-section" aria-label="Favorite photos">
      <div class="favorite-heading">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <rect x="3" y="5" width="18" height="14" rx="3"/>
          <circle cx="8.5" cy="10" r="1.5"/>
          <path d="M3 16l4.5-4.5 3.5 3.5 2.5-2.5 7.5 7" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <h3>Favorite Photos</h3>
      </div>
      <div class="photo-grid">
        <?php foreach ($photos as $index => $photo): ?>
          <img src="<?= htmlspecialchars($photo) ?>" alt="Favorite photo <?= $index + 1 ?>" data-lightbox>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if (!empty($profile['map_url'])): ?>
    <a class="map-card" href="<?= htmlspecialchars($profile['map_url']) ?>" target="_blank" rel="noopener">
      <span>MAP LOCATION</span>
      <strong><?= htmlspecialchars($profile['map_label'] ?: 'Open in Google Maps') ?></strong>
    </a>
  <?php endif; ?>
</article>
