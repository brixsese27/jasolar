<?php
declare(strict_types=1);

$csrf = admin_csrf_token();
?>
<div class="admin-split">
    <section class="admin-card">
        <div class="admin-card__head">
            <h2>Change Password &amp; Admin Profile</h2>
        </div>
        <p class="admin-hint">Update your login username, email, or password directly — no email verification code required.</p>
        <form method="POST" action="<?= e(url('/admin/account')) ?>" class="admin-form">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="change_password">

            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="acc-user">Admin Username</label>
                    <input type="text" id="acc-user" name="username" value="<?= e((string) ($adminUser['username'] ?? '')) ?>" required>
                </div>
                <div class="admin-field">
                    <label for="acc-email">Admin Email</label>
                    <input type="email" id="acc-email" name="email" value="<?= e((string) ($adminUser['email'] ?? '')) ?>" required>
                </div>
            </div>
            <div class="admin-field">
                <label for="acc-cur">Current Password *</label>
                <input type="password" id="acc-cur" name="current_password" autocomplete="current-password" required>
            </div>
            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="acc-new">New Password (leave blank to keep current)</label>
                    <input type="password" id="acc-new" name="new_password" autocomplete="new-password" minlength="8">
                </div>
                <div class="admin-field">
                    <label for="acc-confirm">Confirm New Password</label>
                    <input type="password" id="acc-confirm" name="confirm_password" autocomplete="new-password" minlength="8">
                </div>
            </div>
            <button type="submit" class="admin-btn admin-btn--gold">Update Password &amp; Profile</button>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>3 Security Questions (Forgot Password)</h2>
        </div>
        <p class="admin-hint">Used on <code>/admin/forgot-password</code> (3 active recovery questions). Pick any 3 from the dropdown list or type your own custom questions. Answers match both <strong>uppercase and lowercase</strong> letters automatically.</p>
        <form method="POST" action="<?= e(url('/admin/account')) ?>" class="admin-form">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="update_security_questions">

            <div class="admin-field">
                <label for="sq-cur-pass">Current Password *</label>
                <input type="password" id="sq-cur-pass" name="current_password_sq" autocomplete="current-password" required>
            </div>
<?php for ($i = 1; $i <= 3; $i++): ?>
<?php
    $curQ = (string) ($adminUser['sec_q' . $i] ?? ($presets[$i - 1] ?? ''));
    $isCustom = $curQ !== '' && !in_array($curQ, $presets ?? [], true);
?>
            <div class="admin-grid-2">
                <div class="admin-field">
                    <label for="sq-q<?= $i ?>">Security Question <?= $i ?></label>
                    <select id="sq-q<?= $i ?>" name="sec_q<?= $i ?>_select" data-sq-select="#sq-q<?= $i ?>-custom" required>
<?php foreach ($presets ?? [] as $p): ?>
                        <option value="<?= e($p) ?>"<?= (!$isCustom && $curQ === $p) ? ' selected' : '' ?>><?= e($p) ?></option>
<?php endforeach; ?>
                        <option value="__custom__"<?= $isCustom ? ' selected' : '' ?>>Write my own custom question&hellip;</option>
                    </select>
                    <input type="text" id="sq-q<?= $i ?>-custom" name="sec_q<?= $i ?>_custom" class="<?= $isCustom ? '' : 'is-hidden' ?>" value="<?= $isCustom ? e($curQ) : '' ?>" placeholder="Type your custom security question"<?= $isCustom ? ' required' : '' ?>>
                </div>
                <div class="admin-field">
                    <label for="sq-a<?= $i ?>">New Answer <?= $i ?></label>
                    <input type="text" id="sq-a<?= $i ?>" name="sec_a<?= $i ?>" autocomplete="off" placeholder="Enter answer (case-insensitive)" required>
                </div>
            </div>
<?php endfor; ?>
            <button type="submit" class="admin-btn admin-btn--navy">Save 3 Security Questions</button>
        </form>
    </section>
</div>
