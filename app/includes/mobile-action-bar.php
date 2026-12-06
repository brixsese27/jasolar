<?php
declare(strict_types=1);

$contact = site_config('contact', []);
?>
<nav class="mobile-action-bar" id="mobile-action-bar" aria-label="Quick contact actions">
    <a class="btn btn--outline-light btn--sm tabular-nums" href="<?= e((string) $contact['globe_href']) ?>">
        <?= icon('phone') ?>
        <span>Call Now</span>
    </a>
    <a class="btn btn--gold btn--sm" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
        <span>Get a Quote</span>
        <?= icon('arrow-right') ?>
    </a>
</nav>
