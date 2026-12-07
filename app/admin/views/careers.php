<?php
declare(strict_types=1);

$csrf = admin_csrf_token();
$isEdit = is_array($editJob);
?>
<section class="admin-card admin-card--spaced">
    <div class="admin-card__head">
        <h2>Hiring &amp; Careers Settings</h2>
        <a class="admin-link" href="<?= e(url('/careers')) ?>" target="_blank" rel="noopener noreferrer">Preview /careers &rarr;</a>
    </div>
    <form method="POST" action="<?= e(url('/admin/careers')) ?>" class="admin-form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="save_settings">
        <label class="admin-toggle">
            <input type="checkbox" name="hiring_enabled" value="1"<?= !empty($careersData['enabled']) ? ' checked' : '' ?>>
            <span><strong>Enable Public "We Are Hiring" Page &amp; Footer Link</strong> (Automatically adds Careers link to Footer, About Us banner, Sitemap, and Google JobPosting SEO when at least 1 open role is active.)</span>
        </label>
        <div class="admin-grid-2">
            <div class="admin-field">
                <label for="car-email">HR / Application Recipient Email (Optional)</label>
                <input type="email" id="car-email" name="application_email" value="<?= e((string) ($careersData['application_email'] ?? '')) ?>" placeholder="Leave blank to use default FormSubmit email">
            </div>
            <div class="admin-field">
                <label for="car-link">Optional External Apply Link (e.g. Facebook Messenger / Google Form)</label>
                <input type="url" id="car-link" name="apply_link" value="<?= e((string) ($careersData['apply_link'] ?? '')) ?>" placeholder="https://m.me/...">
            </div>
            <div class="admin-field">
                <label for="car-headline">Careers Page Headline</label>
                <input type="text" id="car-headline" name="headline" value="<?= e((string) ($careersData['headline'] ?? 'Build Clean Energy Careers in Bicol.')) ?>">
            </div>
            <div class="admin-field">
                <label for="car-intro">Careers Page Intro</label>
                <input type="text" id="car-intro" name="intro" value="<?= e((string) ($careersData['intro'] ?? '')) ?>">
            </div>
        </div>
        <button type="submit" class="admin-btn admin-btn--gold">Save Hiring Settings</button>
    </form>
</section>

<div class="admin-split">
    <section class="admin-card">
        <div class="admin-card__head">
            <h2><?= $isEdit ? 'Edit Job Opening' : 'Post New Job Opening' ?></h2>
<?php if ($isEdit): ?>
            <a class="admin-link" href="<?= e(url('/admin/careers')) ?>">+ New Opening</a>
<?php endif; ?>
        </div>
        <form method="POST" action="<?= e(url('/admin/careers')) ?>" class="admin-form">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save_job">
            <input type="hidden" name="id" value="<?= e((string) ($isEdit ? $editJob['id'] : 0)) ?>">

            <div class="admin-field">
                <label for="job-title">Job Title *</label>
                <input type="text" id="job-title" name="title" value="<?= e((string) ($editJob['title'] ?? '')) ?>" placeholder="e.g. Licensed Electrical Engineer (REE / PEE) or TESDA Solar Installer" required>
            </div>
            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="job-dept">Department</label>
                    <input type="text" id="job-dept" name="department" value="<?= e((string) ($editJob['department'] ?? 'Engineering & Installation')) ?>">
                </div>
                <div class="admin-field">
                    <label for="job-loc">Location</label>
                    <input type="text" id="job-loc" name="location" value="<?= e((string) ($editJob['location'] ?? 'Naga City & Camarines Sur')) ?>">
                </div>
                <div class="admin-field">
                    <label for="job-type">Employment Type</label>
                    <select id="job-type" name="employment_type">
<?php foreach (['Full-Time', 'Part-Time', 'Project-Based', 'Contract'] as $et): ?>
                        <option value="<?= e($et) ?>"<?= ((string) ($editJob['employment_type'] ?? 'Full-Time')) === $et ? ' selected' : '' ?>><?= e($et) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-field">
                    <label for="job-salary">Salary Range (Optional)</label>
                    <input type="text" id="job-salary" name="salary_range" value="<?= e((string) ($editJob['salary_range'] ?? '')) ?>" placeholder="e.g. Competitive / Negotiable">
                </div>
            </div>
            <div class="admin-field">
                <label for="job-summary">Role Summary</label>
                <textarea id="job-summary" name="summary" rows="2"><?= e((string) ($editJob['summary'] ?? '')) ?></textarea>
            </div>
            <div class="admin-field">
                <label for="job-quals">Qualifications (one per line)</label>
                <textarea id="job-quals" name="qualifications" rows="4" placeholder="- PRC Licensed Electrical Engineer (REE/PEE) or TESDA PV Installation NC II&#10;- Experience in residential/commercial solar projects&#10;- Willing to work across Naga City and Bicol"><?= e((string) ($editJob['qualifications'] ?? '')) ?></textarea>
            </div>
            <div class="admin-field">
                <label for="job-resp">Responsibilities (one per line)</label>
                <textarea id="job-resp" name="responsibilities" rows="3"><?= e((string) ($editJob['responsibilities'] ?? '')) ?></textarea>
            </div>
            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="job-order">Sort Order</label>
                    <input type="number" id="job-order" name="sort_order" value="<?= e((string) ($editJob['sort_order'] ?? 0)) ?>">
                </div>
                <div class="admin-field admin-field--center">
                    <label class="admin-check"><input type="checkbox" name="active" value="1"<?= (!$isEdit || !empty($editJob['active'])) ? ' checked' : '' ?>> Open &amp; Accepting Applications</label>
                </div>
            </div>
            <button type="submit" class="admin-btn admin-btn--gold"><?= $isEdit ? 'Update Opening' : 'Publish Opening' ?></button>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>Job Openings (<?= e((string) count($jobs)) ?>)</h2>
        </div>
<?php if (empty($jobs)): ?>
        <p class="admin-empty">No job postings yet. Create an opening on the left and turn on the Hiring switch above whenever you need new engineers or installers.</p>
<?php else: ?>
        <div class="admin-list">
<?php foreach ($jobs as $j): ?>
            <article class="admin-list-item">
                <div class="admin-list-item__body">
                    <div class="admin-list-item__meta">
                        <span class="admin-pill <?= !empty($j['active']) ? 'admin-pill--on' : 'admin-pill--off' ?>"><?= !empty($j['active']) ? 'Open' : 'Closed' ?></span>
                        <span class="admin-pill admin-pill--gold"><?= e((string) $j['employment_type']) ?></span>
                    </div>
                    <h3><?= e((string) $j['title']) ?></h3>
                    <p><?= e((string) $j['department']) ?> · <?= e((string) $j['location']) ?></p>
                </div>
                <div class="admin-list-item__actions">
                    <a class="admin-btn admin-btn--outline admin-btn--sm" href="<?= e(url('/admin/careers?edit=' . (int) $j['id'])) ?>">Edit</a>
                    <form method="POST" action="<?= e(url('/admin/careers')) ?>" data-confirm="Delete job opening '<?= e((string) $j['title']) ?>'?">
                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="delete_job">
                        <input type="hidden" name="id" value="<?= e((string) $j['id']) ?>">
                        <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Delete</button>
                    </form>
                </div>
            </article>
<?php endforeach; ?>
        </div>
<?php endif; ?>
    </section>
</div>
