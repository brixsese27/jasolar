<?php
declare(strict_types=1);

$csrf = admin_csrf_token();
$isEdit = is_array($editItem);
$groups = [
    'engineers' => 'PRC & PEE Licensed Engineers',
    'installers' => 'TESDA-Certified Solar Installers',
    'leadership' => 'Project Management & Operations',
];
?>
<div class="admin-split">
    <section class="admin-card">
        <div class="admin-card__head">
            <h2><?= $isEdit ? 'Edit Team Profile' : 'Add Engineer / Installer Photo' ?></h2>
<?php if ($isEdit): ?>
            <a class="admin-link" href="<?= e(url('/admin/team')) ?>">+ Add Another</a>
<?php endif; ?>
        </div>
        <p class="admin-hint">Upload portraits or crew photos of your PRC &amp; PEE Licensed Electrical Engineers and TESDA-Certified Solar Installers. Published profiles automatically display on the <strong>About Us</strong> page.</p>

        <form method="POST" action="<?= e(url('/admin/team')) ?>" enctype="multipart/form-data" class="admin-form">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e((string) ($isEdit ? $editItem['id'] : 0)) ?>">

            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="team-name">Full Name or Crew Name *</label>
                    <input type="text" id="team-name" name="full_name" value="<?= e((string) ($editItem['full_name'] ?? '')) ?>" placeholder="e.g. Engr. Juan Dela Cruz, PEE" required>
                </div>
                <div class="admin-field">
                    <label for="team-role">Role / Job Title *</label>
                    <input type="text" id="team-role" name="role_title" value="<?= e((string) ($editItem['role_title'] ?? '')) ?>" placeholder="e.g. Professional Electrical Engineer" required>
                </div>
                <div class="admin-field">
                    <label for="team-group">Team Group</label>
                    <select id="team-group" name="team_group">
<?php foreach ($groups as $gk => $gl): ?>
                        <option value="<?= e($gk) ?>"<?= ((string) ($editItem['team_group'] ?? 'engineers')) === $gk ? ' selected' : '' ?>><?= e($gl) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-field">
                    <label for="team-badge">Credential Badge</label>
                    <input type="text" id="team-badge" name="credential_badge" value="<?= e((string) ($editItem['credential_badge'] ?? '')) ?>" placeholder="e.g. PRC & PEE Licensed or TESDA Certified">
                </div>
            </div>

            <div class="admin-field">
                <label for="team-bio">Short Bio / Specialty (Optional)</label>
                <textarea id="team-bio" name="bio" rows="3" placeholder="e.g. Leads residential and commercial load audits, net-metering plans, and electrical safety commissioning across Camarines Sur."><?= e((string) ($editItem['bio'] ?? '')) ?></textarea>
            </div>

            <div class="admin-field">
                <label for="team-photo">Portrait or Team Photo (JPG, PNG, WebP · max 8 MB)</label>
                <input type="file" id="team-photo" name="photo_file" accept="image/jpeg,image/png,image/webp" data-image-preview-input="#team-preview-img">
                <div class="admin-preview-box">
                    <img id="team-preview-img" class="admin-preview-img<?= empty($editItem['photo_path']) ? ' is-hidden' : '' ?>" src="<?= !empty($editItem['photo_path']) ? e(asset_url((string) $editItem['photo_path'])) : '' ?>" alt="Team photo preview">
                </div>
            </div>

            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="team-order">Display Order</label>
                    <input type="number" id="team-order" name="sort_order" value="<?= e((string) ($editItem['sort_order'] ?? 0)) ?>">
                </div>
                <div class="admin-field admin-field--center">
                    <label class="admin-check"><input type="checkbox" name="published" value="1"<?= (!$isEdit || !empty($editItem['published'])) ? ' checked' : '' ?>> Published on About Us</label>
                </div>
            </div>

            <button type="submit" class="admin-btn admin-btn--gold"><?= $isEdit ? 'Save Profile' : 'Add Team Member' ?></button>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>Team Directory (<?= e((string) count($members)) ?>)</h2>
            <a class="admin-link" href="<?= e(url('/about#about-team')) ?>" target="_blank" rel="noopener noreferrer">View on About Us &rarr;</a>
        </div>
<?php if (empty($members)): ?>
        <p class="admin-empty">No team photos uploaded yet. Add your PRC/PEE engineers and TESDA installers on the left—the Team section on About Us automatically appears once you publish your first profile.</p>
<?php else: ?>
        <div class="admin-list">
<?php foreach ($members as $m): ?>
            <article class="admin-list-item">
                <div class="admin-list-item__media">
<?php if (!empty($m['photo_path'])): ?>
                    <img src="<?= e(asset_url((string) $m['photo_path'])) ?>" alt="<?= e((string) $m['full_name']) ?>">
<?php else: ?>
                    <span class="admin-list-item__placeholder"><?= icon('award') ?></span>
<?php endif; ?>
                </div>
                <div class="admin-list-item__body">
                    <div class="admin-list-item__meta">
                        <span class="admin-pill <?= !empty($m['published']) ? 'admin-pill--on' : 'admin-pill--off' ?>"><?= !empty($m['published']) ? 'Visible' : 'Hidden' ?></span>
<?php if (!empty($m['credential_badge'])): ?>
                        <span class="admin-pill admin-pill--gold"><?= e((string) $m['credential_badge']) ?></span>
<?php endif; ?>
                    </div>
                    <h3><?= e((string) $m['full_name']) ?></h3>
                    <p><?= e((string) $m['role_title']) ?> · <?= e((string) ($groups[$m['team_group']] ?? '')) ?></p>
                </div>
                <div class="admin-list-item__actions">
                    <a class="admin-btn admin-btn--outline admin-btn--sm" href="<?= e(url('/admin/team?edit=' . (int) $m['id'])) ?>">Edit</a>
                    <form method="POST" action="<?= e(url('/admin/team')) ?>" data-confirm="Remove <?= e((string) $m['full_name']) ?> from the website?">
                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= e((string) $m['id']) ?>">
                        <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Delete</button>
                    </form>
                </div>
            </article>
<?php endforeach; ?>
        </div>
<?php endif; ?>
    </section>
</div>
