<?php
declare(strict_types=1);

$showCtaBand = false;
require APP_PATH . '/includes/header.php';
?>
        <section class="section" aria-labelledby="not-found-heading">
            <div class="container">
                <div class="not-found-box">
                    <span class="not-found-box__code">HTTP 404</span>
                    <span class="accent-rule" aria-hidden="true"></span>
                    <h1 id="not-found-heading">Page Not Found</h1>
                    <p class="section-lead">The page you requested could not be located or may have moved. Use the links below to continue exploring JASOLAR&rsquo;s solar energy solutions.</p>
                    <div class="hero__actions">
                        <a class="btn btn--primary" href="<?= e(url('/')) ?>">
                            <span>Return to Home</span>
                            <?= icon('arrow-right') ?>
                        </a>
                        <a class="btn btn--gold" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
                            <span>Request a Quote</span>
                        </a>
                        <a class="btn btn--outline" href="<?= e(url('/services')) ?>">
                            <span>View Services</span>
                        </a>
                        <a class="btn btn--outline" href="<?= e(url('/contact')) ?>">
                            <span>Contact Us</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
<?php
require APP_PATH . '/includes/footer.php';
