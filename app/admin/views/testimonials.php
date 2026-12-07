<?php
declare(strict_types=1);

$csrf = admin_csrf_token();
$isEdit = is_array($editItem);
$currentRating = 'none';
if ($isEdit && isset($editItem['rating']) && $editItem['rating'] !== null) {
    if ((int) $editItem['rating_max'] === 10) {
        $currentRating = '10-of-10';
    } elseif ((int) $editItem['rating'] === 4) {
        $currentRating = '4-of-5';
    } elseif ((int) $editItem['rating'] === 5) {
        $currentRating = '5-of-5';
    }
}
?>
<div class="admin-split">
    <section class="admin-card">
        <div class="admin-card__head">
            <h2><?= $isEdit ? 'Edit Testimonial #' . (int) $editItem['id'] : 'Add New Customer Testimonial' ?></h2>
<?php if ($isEdit): ?>
            <a class="admin-link" href="<?= e(url('/admin/testimonials')) ?>">+ Add New</a>
<?php endif; ?>
        </div>
        <p class="admin-hint">Add real customer names once approved, adjust ratings/badges, upload an optional photo, or feature reviews on the Homepage carousel and About Us page.</p>

        <form method="POST" action="<?= e(url('/admin/testimonials')) ?>" enctype="multipart/form-data" class="admin-form">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e((string) ($isEdit ? $editItem['id'] : 0)) ?>">

            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="test-name">Customer Name (Optional)</label>
                    <input type="text" id="test-name" name="reviewer_name" value="<?= e((string) ($editItem['reviewer_name'] ?? '')) ?>" placeholder="e.g. Roberto M. — Naga City (leave blank to use label)">
                </div>
                <div class="admin-field">
                    <label for="test-label">Fallback Attribution Label</label>
                    <input type="text" id="test-label" name="attribution_label" value="<?= e((string) ($editItem['attribution_label'] ?? 'Solar Installation Client')) ?>" required>
                </div>
                <div class="admin-field">
                    <label for="test-system">System Type (Optional)</label>
                    <input type="text" id="test-system" name="system_type" value="<?= e((string) ($editItem['system_type'] ?? '')) ?>" placeholder="e.g. 6 kW Hybrid or 8 kW Solar">
                </div>
                <div class="admin-field">
                    <label for="test-rating">Rating Display</label>
                    <select id="test-rating" name="rating_choice">
                        <option value="none"<?= $currentRating === 'none' ? ' selected' : '' ?>>No Star Rating (Show Highlight Badge)</option>
                        <option value="5-of-5"<?= $currentRating === '5-of-5' ? ' selected' : '' ?>>5 out of 5 Stars</option>
                        <option value="4-of-5"<?= $currentRating === '4-of-5' ? ' selected' : '' ?>>4 out of 5 Stars</option>
                        <option value="10-of-10"<?= $currentRating === '10-of-10' ? ' selected' : '' ?>>10 / 10 Score</option>
                    </select>
                </div>
                <div class="admin-field">
                    <label for="test-category">Filter Category</label>
                    <select id="test-category" name="category">
<?php foreach (['engineering' => 'Engineering & Safety', 'pricing' => 'Transparent Pricing', 'support' => 'Support & Consultation', 'satisfaction' => 'Customer Satisfaction'] as $ck => $cl): ?>
                        <option value="<?= e($ck) ?>"<?= ((string) ($editItem['category'] ?? 'satisfaction')) === $ck ? ' selected' : '' ?>><?= e($cl) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-field">
                    <label for="test-badge">Top Highlight Pill (when no rating)</label>
                    <input type="text" id="test-badge" name="highlight_badge" value="<?= e((string) ($editItem['highlight_badge'] ?? '')) ?>" placeholder="e.g. Safety-First, No White Labels">
                </div>
                <div class="admin-field">
                    <label for="test-theme">Theme Subtitle</label>
                    <input type="text" id="test-theme" name="theme" value="<?= e((string) ($editItem['theme'] ?? 'Customer Satisfaction')) ?>">
                </div>
                <div class="admin-field">
                    <label for="test-icon">Avatar Icon (if no photo)</label>
                    <select id="test-icon" name="avatar_icon">
<?php foreach (['home' => 'Home', 'sun' => 'Solar Sun', 'zap' => 'Power Zap', 'shield-check' => 'Safety Shield', 'clipboard-check' => 'Audit Clipboard', 'award' => 'Award Badge'] as $ik => $il): ?>
                        <option value="<?= e($ik) ?>"<?= ((string) ($editItem['avatar_icon'] ?? 'home')) === $ik ? ' selected' : '' ?>><?= e($il) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="admin-field">
                <label for="test-text">Review / Feedback Quote *</label>
                <textarea id="test-text" name="review_text" rows="4" required><?= e((string) ($editItem['review_text'] ?? '')) ?></textarea>
            </div>

            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="test-photo">Optional Customer / Site Avatar Photo</label>
                    <input type="file" id="test-photo" name="photo_file" accept="image/jpeg,image/png,image/webp" data-image-preview-input="#test-preview-img">
                    <div class="admin-preview-box">
                        <img id="test-preview-img" class="admin-preview-img admin-preview-img--avatar<?= empty($editItem['photo_path']) ? ' is-hidden' : '' ?>" src="<?= !empty($editItem['photo_path']) ? e(asset_url((string) $editItem['photo_path'])) : '' ?>" alt="Avatar preview">
                    </div>
<?php if (!empty($editItem['photo_path'])): ?>
                    <label class="admin-check"><input type="checkbox" name="remove_photo" value="1"> Remove uploaded photo</label>
<?php endif; ?>
                </div>
                <div class="admin-field">
                    <label for="test-order">Featured Order (lower = first)</label>
                    <input type="number" id="test-order" name="featured_order" value="<?= e((string) ($editItem['featured_order'] ?? 100)) ?>">
                </div>
            </div>

            <div class="admin-checks-row">
                <label class="admin-check"><input type="checkbox" name="publication_approved" value="1"<?= (!$isEdit || !empty($editItem['publication_approved'])) ? ' checked' : '' ?>> Approved &amp; Live</label>
                <label class="admin-check"><input type="checkbox" name="featured" value="1"<?= !empty($editItem['featured']) ? ' checked' : '' ?>> Homepage Carousel</label>
                <label class="admin-check"><input type="checkbox" name="about_featured" value="1"<?= !empty($editItem['about_featured']) ? ' checked' : '' ?>> About Us (Top 3)</label>
                <label class="admin-check"><input type="checkbox" name="is_pre_installation" value="1"<?= !empty($editItem['is_pre_installation']) ? ' checked' : '' ?>> Pre-Installation Inquiry</label>
            </div>

            <button type="submit" class="admin-btn admin-btn--gold"><?= $isEdit ? 'Save Testimonial' : 'Add Testimonial' ?></button>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>All Testimonials (<?= e((string) count($testimonials)) ?>)</h2>
            <input type="search" class="admin-search" placeholder="Search name or review..." data-table-filter="#testimonials-list">
        </div>
        <div class="admin-list" id="testimonials-list">
<?php foreach ($testimonials as $t): ?>
<?php $displayWho = trim((string) ($t['reviewer_name'] ?? '')) !== '' ? (string) $t['reviewer_name'] : (string) $t['attribution_label']; ?>
            <article class="admin-list-item" data-filter-item>
                <div class="admin-list-item__body">
                    <div class="admin-list-item__meta">
                        <span class="admin-pill <?= !empty($t['publication_approved']) ? 'admin-pill--on' : 'admin-pill--off' ?>"><?= !empty($t['publication_approved']) ? 'Live' : 'Hidden' ?></span>
<?php if (!empty($t['featured'])): ?>
                        <span class="admin-pill admin-pill--gold">Homepage</span>
<?php endif; ?>
<?php if (!empty($t['about_featured'])): ?>
                        <span class="admin-pill admin-pill--navy">About Us</span>
<?php endif; ?>
<?php if (!empty($t['rating'])): ?>
                        <span><?= e((string) $t['rating']) ?>/<?= e((string) $t['rating_max']) ?></span>
<?php endif; ?>
                    </div>
                    <h3><?= e($displayWho) ?><?= !empty($t['system_type']) ? ' · ' . e((string) $t['system_type']) : '' ?></h3>
                    <p>&ldquo;<?= e(mb_strimwidth((string) $t['review_text'], 0, 140, '…', 'UTF-8')) ?>&rdquo;</p>
                </div>
                <div class="admin-list-item__actions">
                    <a class="admin-btn admin-btn--outline admin-btn--sm" href="<?= e(url('/admin/testimonials?edit=' . (int) $t['id'])) ?>">Edit</a>
                    <form method="POST" action="<?= e(url('/admin/testimonials')) ?>" data-confirm="Delete this testimonial?">
                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= e((string) $t['id']) ?>">
                        <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Delete</button>
                    </form>
                </div>
            </article>
<?php endforeach; ?>
        </div>
    </section>
</div>
