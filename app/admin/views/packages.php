<?php
declare(strict_types=1);

$csrf = admin_csrf_token();
$isEdit = is_array($editPkg);
$groupLabels = [
    'hybrid' => 'Hybrid Solar Package',
    'grid_tie' => 'Grid-Tie Solar Package',
    'custom_epc' => 'Custom EPC Tier',
];
?>
<section class="admin-card admin-card--spaced">
    <div class="admin-card__head">
        <h2>Pricing Display &amp; Package Disclaimer</h2>
        <a class="admin-link" href="<?= e(url('/packages')) ?>" target="_blank" rel="noopener noreferrer">View /packages &rarr;</a>
    </div>
    <form method="POST" action="<?= e(url('/admin/packages')) ?>" class="admin-form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="save_options">
        <label class="admin-toggle">
            <input type="checkbox" name="show_pricing" value="1"<?= !empty($showPricing) ? ' checked' : '' ?>>
            <span><strong>Show Package Prices on Public Website</strong> (Displays the Price field for each package that has one filled in; leave blank for "Custom Quote" tiers.)</span>
        </label>
        <div class="admin-field">
            <label for="pkg-disclaimer">Official Package Disclaimer</label>
            <textarea id="pkg-disclaimer" name="disclaimer" rows="2"><?= e($disclaimer) ?></textarea>
        </div>
        <button type="submit" class="admin-btn admin-btn--gold">Save Display Settings</button>
    </form>
</section>

<div class="admin-split">
    <section class="admin-card">
        <div class="admin-card__head">
            <h2><?= $isEdit ? 'Edit Package Tier' : 'Add New Package Tier' ?></h2>
<?php if ($isEdit): ?>
            <a class="admin-link" href="<?= e(url('/admin/packages')) ?>">+ Add New</a>
<?php endif; ?>
        </div>
        <form method="POST" action="<?= e(url('/admin/packages')) ?>" enctype="multipart/form-data" class="admin-form">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save_package">
            <input type="hidden" name="id" value="<?= e((string) ($isEdit ? $editPkg['id'] : 0)) ?>">

            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="pkg-group">Category</label>
                    <select id="pkg-group" name="group_key">
<?php foreach ($groupLabels as $gk => $gl): ?>
                        <option value="<?= e($gk) ?>"<?= ((string) ($editPkg['group_key'] ?? 'hybrid')) === $gk ? ' selected' : '' ?>><?= e($gl) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-field">
                    <label for="pkg-name">Package Name *</label>
                    <input type="text" id="pkg-name" name="name" value="<?= e((string) ($editPkg['name'] ?? '')) ?>" placeholder="e.g. 6 kW Hybrid — Most Popular" required>
                </div>
                <div class="admin-field">
                    <label for="pkg-price">Optional Display Price</label>
                    <input type="text" id="pkg-price" name="price_display" value="<?= e((string) ($editPkg['price_display'] ?? '')) ?>" placeholder="e.g. ₱265,000 or Starting at ₱245,000">
                </div>
                <div class="admin-field">
                    <label for="pkg-promo">Optional Promo / Tag Badge</label>
                    <input type="text" id="pkg-promo" name="promo_label" value="<?= e((string) ($editPkg['promo_label'] ?? '')) ?>" placeholder="e.g. Most Popular or Summer Promo">
                </div>
                <div class="admin-field">
                    <label for="pkg-bill">Ideal Monthly Bill (Hybrid / Grid-Tie)</label>
                    <input type="text" id="pkg-bill" name="ideal_bill" value="<?= e((string) ($editPkg['ideal_bill'] ?? '')) ?>" placeholder="e.g. ₱7,000–₱12,000/mo">
                </div>
                <div class="admin-field">
                    <label for="pkg-order">Sort Order</label>
                    <input type="number" id="pkg-order" name="sort_order" value="<?= e((string) ($editPkg['sort_order'] ?? 1)) ?>">
                </div>
            </div>

            <div class="admin-field">
                <label for="pkg-powers">What It Powers (Hybrid)</label>
                <input type="text" id="pkg-powers" name="powers" value="<?= e((string) ($editPkg['powers'] ?? '')) ?>" placeholder="e.g. Whole-home baseline + 1–2 inverter aircons">
            </div>

            <div class="admin-grid-3">
                <div class="admin-field">
                    <label for="pkg-panels">Panels Spec</label>
                    <input type="text" id="pkg-panels" name="panels_spec" value="<?= e((string) ($editPkg['panels_spec'] ?? '')) ?>" placeholder="10 × 620W Tier-1 panels">
                </div>
                <div class="admin-field">
                    <label for="pkg-inv">Inverter Spec</label>
                    <input type="text" id="pkg-inv" name="inverter_spec" value="<?= e((string) ($editPkg['inverter_spec'] ?? '')) ?>" placeholder="6kW hybrid inverter">
                </div>
                <div class="admin-field">
                    <label for="pkg-bat">Battery Spec (Hybrid)</label>
                    <input type="text" id="pkg-bat" name="battery_spec" value="<?= e((string) ($editPkg['battery_spec'] ?? '')) ?>" placeholder="10 kWh LiFePO4 battery">
                </div>
            </div>

            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="pkg-cap">Capacity Range (Custom EPC)</label>
                    <input type="text" id="pkg-cap" name="capacity_range" value="<?= e((string) ($editPkg['capacity_range'] ?? '')) ?>" placeholder="15 kW to 500 kW+ Custom EPC">
                </div>
                <div class="admin-field">
                    <label for="pkg-cta">Button Label</label>
                    <input type="text" id="pkg-cta" name="cta_label" value="<?= e((string) ($editPkg['cta_label'] ?? 'Get a Free Custom Quote')) ?>">
                </div>
            </div>

            <div class="admin-field">
                <label for="pkg-desc">Summary (Custom EPC)</label>
                <textarea id="pkg-desc" name="description" rows="2"><?= e((string) ($editPkg['description'] ?? '')) ?></textarea>
            </div>

            <div class="admin-field">
                <label for="pkg-detail">Technical Detail (Custom EPC)</label>
                <textarea id="pkg-detail" name="detail" rows="2"><?= e((string) ($editPkg['detail'] ?? '')) ?></textarea>
            </div>

            <div class="admin-field">
                <label for="pkg-img">Optional Custom Photo (Custom EPC only)</label>
                <input type="file" id="pkg-img" name="image_file" accept="image/jpeg,image/png,image/webp">
            </div>

            <div class="admin-checks-row">
                <label class="admin-check"><input type="checkbox" name="popular" value="1"<?= !empty($editPkg['popular']) ? ' checked' : '' ?>> Highlight as Most Popular</label>
                <label class="admin-check"><input type="checkbox" name="active" value="1"<?= (!$isEdit || !empty($editPkg['active'])) ? ' checked' : '' ?>> Active on Website</label>
            </div>

            <button type="submit" class="admin-btn admin-btn--gold"><?= $isEdit ? 'Update Package' : 'Add Package' ?></button>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>All Packages (<?= e((string) count($packages)) ?>)</h2>
            <input type="search" class="admin-search" placeholder="Filter packages..." data-table-filter="#packages-list">
        </div>
        <div class="admin-list" id="packages-list">
<?php foreach ($packages as $p): ?>
            <article class="admin-list-item" data-filter-item>
                <div class="admin-list-item__body">
                    <div class="admin-list-item__meta">
                        <span class="admin-pill admin-pill--navy"><?= e((string) ($groupLabels[$p['group_key']] ?? $p['group_key'])) ?></span>
<?php if (!empty($p['price_display'])): ?>
                        <span class="admin-pill admin-pill--gold"><?= e((string) $p['price_display']) ?></span>
<?php endif; ?>
<?php if (empty($p['active'])): ?>
                        <span class="admin-pill admin-pill--off">Hidden</span>
<?php endif; ?>
                    </div>
                    <h3><?= e((string) $p['name']) ?></h3>
                    <p><?= e((string) ($p['ideal_bill'] ?: $p['capacity_range'])) ?> <?= !empty($p['panels_spec']) ? '· ' . e((string) $p['panels_spec']) : '' ?></p>
                </div>
                <div class="admin-list-item__actions">
                    <a class="admin-btn admin-btn--outline admin-btn--sm" href="<?= e(url('/admin/packages?edit=' . (int) $p['id'])) ?>">Edit</a>
                    <form method="POST" action="<?= e(url('/admin/packages')) ?>" data-confirm="Delete package '<?= e((string) $p['name']) ?>'?">
                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="delete_package">
                        <input type="hidden" name="id" value="<?= e((string) $p['id']) ?>">
                        <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Delete</button>
                    </form>
                </div>
            </article>
<?php endforeach; ?>
        </div>
    </section>
</div>

<section class="admin-card admin-card--spaced-top">
    <div class="admin-card__head">
        <h2>Turnkey Package Inclusions (<?= e((string) count($inclusions)) ?>)</h2>
    </div>
    <div class="admin-list">
<?php foreach ($inclusions as $inc): ?>
        <form method="POST" action="<?= e(url('/admin/packages')) ?>" class="admin-inline-card">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save_inclusion">
            <input type="hidden" name="id" value="<?= e((string) $inc['id']) ?>">
            <div class="admin-grid-3">
                <div class="admin-field">
                    <label>Title</label>
                    <input type="text" name="title" value="<?= e((string) $inc['title']) ?>" required>
                </div>
                <div class="admin-field">
                    <label>Description</label>
                    <input type="text" name="description" value="<?= e((string) $inc['description']) ?>">
                </div>
                <div class="admin-field">
                    <label>Order</label>
                    <input type="number" name="sort_order" value="<?= e((string) $inc['sort_order']) ?>">
                </div>
            </div>
            <input type="hidden" name="icon" value="<?= e((string) $inc['icon']) ?>">
            <div class="admin-inline-actions">
                <button type="submit" class="admin-btn admin-btn--outline admin-btn--sm">Save Inclusion</button>
            </div>
        </form>
<?php endforeach; ?>
    </div>
</section>
