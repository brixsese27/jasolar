<?php
declare(strict_types=1);

$csrf = admin_csrf_token();
$isEdit = is_array($editItem);
$existingGallery = ($isEdit && !empty($editItem['gallery_json']))
    ? (array) json_decode((string) $editItem['gallery_json'], true)
    : [];
?>
<div class="admin-split">
    <section class="admin-card">
        <div class="admin-card__head">
            <h2><?= $isEdit ? 'Edit Project' : 'Upload Completed Project' ?></h2>
<?php if ($isEdit): ?>
            <a class="admin-link" href="<?= e(url('/admin/projects')) ?>">+ New Project</a>
<?php endif; ?>
        </div>
        <p class="admin-hint">Photos are automatically compressed and converted to fast WebP format. Publishing at least 1 project automatically populates your live Portfolio &amp; Homepage showcase.</p>

        <form method="POST" action="<?= e(url('/admin/projects')) ?>" enctype="multipart/form-data" class="admin-form">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e((string) ($isEdit ? $editItem['id'] : 0)) ?>">

            <div class="admin-field">
                <label for="proj-title">Project Title *</label>
                <input type="text" id="proj-title" name="title" value="<?= e((string) ($editItem['title'] ?? '')) ?>" placeholder="e.g. 8 kW Hybrid Residential Installation — Naga City" required>
            </div>

            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="proj-category">Category</label>
                    <select id="proj-category" name="category">
<?php
    $selectedCategory = (string) ($editItem['category'] ?? 'Hybrid Solar');
    $categoryOptions = ['Hybrid Solar', 'Solar Installation', 'Residential', 'Commercial', 'Agricultural / Farm', 'Off-Grid'];
    if ($selectedCategory !== '' && !in_array($selectedCategory, $categoryOptions, true)) {
        array_unshift($categoryOptions, $selectedCategory);
    }
    foreach ($categoryOptions as $cat):
?>
                        <option value="<?= e($cat) ?>"<?= $selectedCategory === $cat ? ' selected' : '' ?>><?= e($cat) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-field">
                    <label for="proj-type">System Type</label>
                    <input type="text" id="proj-type" name="project_type" value="<?= e((string) ($editItem['project_type'] ?? 'Hybrid Solar')) ?>" placeholder="e.g. Hybrid Solar + 10 kWh LiFePO4">
                </div>
                <div class="admin-field">
                    <label for="proj-location">Location</label>
                    <input type="text" id="proj-location" name="location" value="<?= e((string) ($editItem['location'] ?? '')) ?>" placeholder="e.g. Concepcion Pequeña, Naga City">
                </div>
                <div class="admin-field">
                    <label for="proj-capacity">Capacity</label>
                    <input type="text" id="proj-capacity" name="capacity" value="<?= e((string) ($editItem['capacity'] ?? '')) ?>" placeholder="e.g. 8 kW Hybrid">
                </div>
                <div class="admin-field">
                    <label for="proj-date">Completion Month / Year</label>
                    <input type="text" id="proj-date" name="completion_date" value="<?= e((string) ($editItem['completion_date'] ?? '')) ?>" placeholder="e.g. December 2026">
                </div>
                <div class="admin-field">
                    <label for="proj-layout">Display Layout</label>
                    <select id="proj-layout" name="layout">
                        <option value="wide"<?= ((string) ($editItem['layout'] ?? 'wide')) === 'wide' ? ' selected' : '' ?>>Wide Card</option>
                        <option value="panoramic"<?= ((string) ($editItem['layout'] ?? '')) === 'panoramic' ? ' selected' : '' ?>>Panoramic Banner</option>
                        <option value="case-study"<?= ((string) ($editItem['layout'] ?? '')) === 'case-study' ? ' selected' : '' ?>>Multi-Photo Case Study</option>
                    </select>
                </div>
            </div>

            <div class="admin-field">
                <label for="proj-desc">Project Summary</label>
                <textarea id="proj-desc" name="description" rows="4" placeholder="Describe the roof type, solar hardware installed, and system highlights."><?= e((string) ($editItem['description'] ?? '')) ?></textarea>
            </div>

            <div class="admin-field">
                <label for="proj-image">Primary Project Photo (JPG, PNG, WebP · max 8 MB)</label>
                <input type="file" id="proj-image" name="image_file" accept="image/jpeg,image/png,image/webp" data-image-preview-input="#proj-preview-img">
                <div class="admin-preview-box">
                    <img id="proj-preview-img" class="admin-preview-img<?= empty($editItem['image_path']) ? ' is-hidden' : '' ?>" src="<?= !empty($editItem['image_path']) ? e(asset_url((string) $editItem['image_path'])) : '' ?>" alt="Project photo preview">
                </div>
            </div>

            <div class="admin-field">
                <label for="proj-gallery">Additional Gallery Photos (Optional, up to 8)</label>
                <input type="file" id="proj-gallery" name="gallery_files[]" accept="image/jpeg,image/png,image/webp" multiple>
<?php if (!empty($existingGallery)): ?>
                <div class="admin-thumb-list">
<?php foreach ($existingGallery as $gPath): ?>
                    <label class="admin-thumb-check">
                        <img src="<?= e(asset_url((string) $gPath)) ?>" alt="Gallery photo">
                        <span><input type="checkbox" name="remove_gallery[]" value="<?= e((string) $gPath) ?>"> Remove</span>
                    </label>
<?php endforeach; ?>
                </div>
<?php endif; ?>
            </div>

            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="proj-alt">Photo Alt Text (SEO)</label>
                    <input type="text" id="proj-alt" name="image_alt" value="<?= e((string) ($editItem['image_alt'] ?? '')) ?>" placeholder="Auto-filled from title if left blank">
                </div>
                <div class="admin-field">
                    <label for="proj-order">Display Order (lower = first)</label>
                    <input type="number" id="proj-order" name="sort_order" value="<?= e((string) ($editItem['sort_order'] ?? 0)) ?>">
                </div>
            </div>

            <div class="admin-checks-row">
                <label class="admin-check"><input type="checkbox" name="published" value="1"<?= (!$isEdit || !empty($editItem['published'])) ? ' checked' : '' ?>> Published on Live Site</label>
                <label class="admin-check"><input type="checkbox" name="featured" value="1"<?= (!$isEdit || !empty($editItem['featured'])) ? ' checked' : '' ?>> Feature on Homepage</label>
            </div>

            <button type="submit" class="admin-btn admin-btn--gold"><?= $isEdit ? 'Save Project Changes' : 'Upload & Publish Project' ?></button>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>Saved Projects (<?= e((string) count($projects)) ?>)</h2>
            <a class="admin-link" href="<?= e(url('/projects')) ?>" target="_blank" rel="noopener noreferrer">View Public Page &rarr;</a>
        </div>
<?php if (empty($projects)): ?>
        <p class="admin-empty">No completed projects uploaded yet. Use the form on the left to add your first installation with photos.</p>
<?php else: ?>
        <div class="admin-list">
<?php foreach ($projects as $proj): ?>
            <article class="admin-list-item">
                <div class="admin-list-item__media">
<?php if (!empty($proj['image_path'])): ?>
                    <img src="<?= e(asset_url((string) $proj['image_path'])) ?>" alt="<?= e((string) $proj['title']) ?>">
<?php else: ?>
                    <span class="admin-list-item__placeholder"><?= icon('sun') ?></span>
<?php endif; ?>
                </div>
                <div class="admin-list-item__body">
                    <div class="admin-list-item__meta">
                        <span class="admin-pill <?= !empty($proj['published']) ? 'admin-pill--on' : 'admin-pill--off' ?>"><?= !empty($proj['published']) ? 'Live' : 'Draft' ?></span>
<?php if (!empty($proj['featured'])): ?>
                        <span class="admin-pill admin-pill--gold">Homepage</span>
<?php endif; ?>
                        <span><?= e((string) $proj['category']) ?></span>
<?php if (!empty($proj['capacity'])): ?>
                        <span>&bull; <?= e((string) $proj['capacity']) ?></span>
<?php endif; ?>
                    </div>
                    <h3><?= e((string) $proj['title']) ?></h3>
                    <p><?= e((string) $proj['location']) ?><?= !empty($proj['completion_date']) ? ' · ' . e((string) $proj['completion_date']) : '' ?></p>
                </div>
                <div class="admin-list-item__actions">
                    <a class="admin-btn admin-btn--outline admin-btn--sm" href="<?= e(url('/admin/projects?edit=' . (int) $proj['id'])) ?>">Edit</a>
                    <form method="POST" action="<?= e(url('/admin/projects')) ?>" data-confirm="Delete this project and its uploaded photos?">
                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= e((string) $proj['id']) ?>">
                        <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Delete</button>
                    </form>
                </div>
            </article>
<?php endforeach; ?>
        </div>
<?php endif; ?>
    </section>
</div>
