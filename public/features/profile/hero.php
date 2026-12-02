<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = strtolower((string) ($role ?? 'patient'));
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$fallbackInitial = $heroName !== '' ? strtoupper(substr($heroName, 0, 1)) : 'U';
$defaultKicker = $role === 'patient' ? 'Patient record' : ($role === 'pediatrician' ? 'Pediatrician profile' : ($role === 'administrator' ? 'Administrator profile' : 'Staff profile'));
$kickerText = !empty($kicker) ? $kicker : $defaultKicker;

$defaultUsername = $role === 'patient' ? 'Patient' : ($role === 'pediatrician' ? 'Pediatrician' : ($role === 'administrator' ? 'Administrator' : 'Staff'));
$accountUsername = !empty($heroAccount['username']) ? $heroAccount['username'] : \PediaCare\Core\Session::get('username', $defaultUsername);
$accountStatus = !empty($heroAccount['status']) ? $heroAccount['status'] : 'Active';
?>

<section class="profile-hero" aria-labelledby="profileHeroTitle">
    <div class="profile-hero-main">
        <?php if (!empty($heroPhotoUrl)): ?>
            <img class="profile-avatar" src="<?= $escape($heroPhotoUrl) ?>" alt="Photo of <?= $escape($heroName) ?>">
        <?php else: ?>
            <div class="profile-avatar profile-avatar-fallback" aria-hidden="true">
                <?= $escape($fallbackInitial) ?>
            </div>
        <?php endif; ?>
        <div class="profile-hero-copy">
            <span class="profile-hero-kicker"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> <?= $escape($kickerText) ?></span>
            <h2 id="profileHeroTitle"><?= $escape($heroName) ?></h2>
            <div class="profile-hero-tags">
                <?php foreach (($heroTags ?? []) as $tag): ?>
                    <span>
                        <?php if (!empty($tag['icon'])): ?>
                            <i class="bi <?= $escape($tag['icon']) ?>" aria-hidden="true"></i>
                        <?php endif; ?>
                        <?= $escape($tag['text'] ?? '') ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="profile-hero-aside">
        <strong><?= $escape($accountUsername) ?></strong>
        <span class="profile-account-status"><i aria-hidden="true"></i><?= $escape($accountStatus) ?></span>
        <?php if (!empty($heroCreated) && $heroCreated !== false): ?>
            <span class="profile-account-created">Member since <?= $escape(date('M Y', (int) $heroCreated)) ?></span>
        <?php endif; ?>
    </div>
</section>
