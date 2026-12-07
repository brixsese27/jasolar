<?php
declare(strict_types=1);

$csrf = admin_csrf_token();
$isEdit = is_array($editFaq);
?>
<div class="admin-split">
    <section class="admin-card">
        <div class="admin-card__head">
            <h2><?= $isEdit ? 'Edit FAQ' : 'Add New FAQ' ?></h2>
<?php if ($isEdit): ?>
            <a class="admin-link" href="<?= e(url('/admin/faqs')) ?>">+ Add New</a>
<?php endif; ?>
        </div>
        <p class="admin-hint">FAQ updates automatically sync to the public accordion, Google <code>FAQPage</code> structured data, and AI search <code>/llms-full.txt</code>.</p>

        <form method="POST" action="<?= e(url('/admin/faqs')) ?>" class="admin-form">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e((string) ($isEdit ? $editFaq['id'] : 0)) ?>">

            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="faq-scope">Page Section</label>
                    <select id="faq-scope" name="scope">
                        <option value="home"<?= ((string) ($editFaq['scope'] ?? 'home')) === 'home' ? ' selected' : '' ?>>Homepage FAQs</option>
                        <option value="packages"<?= ((string) ($editFaq['scope'] ?? '')) === 'packages' ? ' selected' : '' ?>>Solar Packages FAQs</option>
                    </select>
                </div>
                <div class="admin-field">
                    <label for="faq-order">Sort Order</label>
                    <input type="number" id="faq-order" name="sort_order" value="<?= e((string) ($editFaq['sort_order'] ?? 1)) ?>">
                </div>
            </div>

            <div class="admin-field">
                <label for="faq-q">Question *</label>
                <input type="text" id="faq-q" name="question" value="<?= e((string) ($editFaq['question'] ?? '')) ?>" required>
            </div>
            <div class="admin-field">
                <label for="faq-a">Answer *</label>
                <textarea id="faq-a" name="answer" rows="6" required><?= e((string) ($editFaq['answer'] ?? '')) ?></textarea>
            </div>

            <div class="admin-checks-row">
                <label class="admin-check"><input type="checkbox" name="active" value="1"<?= (!$isEdit || !empty($editFaq['active'])) ? ' checked' : '' ?>> Active on Website</label>
            </div>

            <button type="submit" class="admin-btn admin-btn--gold"><?= $isEdit ? 'Save FAQ' : 'Add FAQ' ?></button>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>All FAQs (<?= e((string) count($faqs)) ?>)</h2>
            <input type="search" class="admin-search" placeholder="Filter FAQs..." data-table-filter="#faqs-list">
        </div>
        <div class="admin-list" id="faqs-list">
<?php foreach ($faqs as $f): ?>
            <article class="admin-list-item" data-filter-item>
                <div class="admin-list-item__body">
                    <div class="admin-list-item__meta">
                        <span class="admin-pill admin-pill--navy"><?= ((string) $f['scope']) === 'packages' ? 'Packages' : 'Homepage' ?></span>
                        <span class="admin-pill <?= !empty($f['active']) ? 'admin-pill--on' : 'admin-pill--off' ?>"><?= !empty($f['active']) ? 'Live' : 'Hidden' ?></span>
                    </div>
                    <h3><?= e((string) $f['question']) ?></h3>
                    <p><?= e(mb_strimwidth((string) $f['answer'], 0, 140, '…', 'UTF-8')) ?></p>
                </div>
                <div class="admin-list-item__actions">
                    <a class="admin-btn admin-btn--outline admin-btn--sm" href="<?= e(url('/admin/faqs?edit=' . (int) $f['id'])) ?>">Edit</a>
                    <form method="POST" action="<?= e(url('/admin/faqs')) ?>" data-confirm="Delete this FAQ?">
                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= e((string) $f['id']) ?>">
                        <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Delete</button>
                    </form>
                </div>
            </article>
<?php endforeach; ?>
        </div>
    </section>
</div>
