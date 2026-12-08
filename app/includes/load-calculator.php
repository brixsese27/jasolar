<?php
declare(strict_types=1);

$quickPresets = [
    [
        'key' => 'ref-inv',
        'name' => 'Refrigerator (Inverter)',
        'short' => 'Ref (Inverter)',
        'watts' => 120,
        'meta' => '120W avg · 24h',
    ],
    [
        'key' => 'ref-noninv',
        'name' => 'Refrigerator (Non-Inverter)',
        'short' => 'Ref (Non-Inverter)',
        'watts' => 220,
        'meta' => '220W avg · 24h',
    ],
    [
        'key' => 'shower-heater',
        'name' => 'Shower Water Heater',
        'short' => 'Shower Heater',
        'watts' => 3500,
        'meta' => '3,500W · Peak',
    ],
    [
        'key' => 'led-tv',
        'name' => 'LED TV (43"–65")',
        'short' => 'LED TV',
        'watts' => 100,
        'meta' => '100W · 7h',
    ],
    [
        'key' => 'electric-fan',
        'name' => 'Electric Fan (Stand / Ceiling)',
        'short' => 'Electric Fan',
        'watts' => 65,
        'meta' => '65W · 14h',
    ],
    [
        'key' => 'led-lights',
        'name' => 'LED Lights (Whole Home)',
        'short' => 'LED Lights',
        'watts' => 100,
        'meta' => '100W · 7h',
    ],
    [
        'key' => 'wifi-cctv',
        'name' => 'Wi-Fi Router & CCTV',
        'short' => 'Wi-Fi & CCTV',
        'watts' => 30,
        'meta' => '30W · 24h',
    ],
    [
        'key' => 'rice-cooker',
        'name' => 'Rice Cooker',
        'short' => 'Rice Cooker',
        'watts' => 700,
        'meta' => '700W · 2h',
    ],
    [
        'key' => 'washing-machine',
        'name' => 'Washing Machine',
        'short' => 'Washing Machine',
        'watts' => 500,
        'meta' => '500W · Day',
    ],
    [
        'key' => 'water-pump',
        'name' => 'Water Pump (0.5–1 HP)',
        'short' => 'Water Pump',
        'watts' => 750,
        'meta' => '750W · Surge',
    ],
    [
        'key' => 'pc-laptop',
        'name' => 'Desktop PC / Laptop',
        'short' => 'PC / Laptop',
        'watts' => 250,
        'meta' => '250W · 8h',
    ],
    [
        'key' => 'induction-cooker',
        'name' => 'Induction Cooker / Microwave',
        'short' => 'Induction / Micro',
        'watts' => 1500,
        'meta' => '1,500W · Peak',
    ],
];
?>
<section class="form-panel load-calc-panel" id="solar-load-calculator" aria-labelledby="load-calc-heading">
    <div class="load-calc__header">
        <div class="load-calc__step-row">
            <span class="eyebrow">Step 1 &middot; Optional Load Estimator</span>
            <span class="load-calc__opt-badge">Helps Speed Up Your Quote</span>
        </div>
        <h2 id="load-calc-heading">Appliance Load Profile (Daytime &amp; Nighttime)</h2>
        <p class="form-panel__subtitle">Select the appliances you run during the day and night so our engineers can size the right inverter, 620W Tier-1 panels, and LiFePO4 battery before your free on-site audit&mdash;or skip directly to Step 2 below.</p>
    </div>

    <div class="load-calc__controls-top">
        <div class="load-calc__block">
            <span class="load-calc__block-label" id="load-goal-label">System Priority</span>
            <div class="load-calc__goal-toggle" role="radiogroup" aria-labelledby="load-goal-label">
                <button type="button" class="load-calc__goal-btn is-active" data-goal="hybrid" aria-pressed="true">
                    <?= icon('battery-charging') ?>
                    <span>
                        <strong>Hybrid (Backup + Savings)</strong>
                        <small>Recommended for Bicol brownouts</small>
                    </span>
                </button>
                <button type="button" class="load-calc__goal-btn" data-goal="grid-tie" aria-pressed="false">
                    <?= icon('sun') ?>
                    <span>
                        <strong>Grid-Tie (Daytime Savings)</strong>
                        <small>No battery backup</small>
                    </span>
                </button>
            </div>
        </div>

        <div class="load-calc__block">
            <div class="load-calc__block-head">
                <span class="load-calc__block-label">1-Click Household Starter Presets</span>
                <button type="button" class="load-calc__clear-btn" id="load-clear-all-btn" disabled>Clear All</button>
            </div>
            <div class="load-calc__presets">
                <button type="button" class="load-calc__preset-btn" data-preset="starter">
                    <strong>Starter Home</strong>
                    <span>1&times; 1.0HP AC &bull; Ref &bull; TV &bull; Fans</span>
                </button>
                <button type="button" class="load-calc__preset-btn" data-preset="family">
                    <strong>Family Home (2 ACs)</strong>
                    <span>2&times; 1.5HP AC &bull; Heater &bull; Ref &bull; Cooker</span>
                </button>
                <button type="button" class="load-calc__preset-btn" data-preset="heavy">
                    <strong>Heavy Load / Home Office</strong>
                    <span>3&times; AC &bull; 2&times; PC &bull; Pump &bull; Induction</span>
                </button>
            </div>
        </div>
    </div>

    <div class="load-calc__ac-box" aria-labelledby="load-ac-heading">
        <div class="load-calc__ac-head">
            <div>
                <h3 id="load-ac-heading">Air Conditioner Builder</h3>
                <p>Specify horsepower (HP), Inverter vs. Non-Inverter compressor type, and quantity.</p>
            </div>
            <span class="load-calc__ac-preview tabular-nums" id="load-ac-watts-preview">~900 W avg running (Inverter)</span>
        </div>

        <div class="load-calc__ac-grid">
            <div class="form-field">
                <label class="form-label" for="load-ac-hp">Horsepower (HP)</label>
                <select class="form-select" id="load-ac-hp">
                    <option value="0.5">0.5 HP (Small Bedroom)</option>
                    <option value="0.75">0.75 HP (Bedroom)</option>
                    <option value="1.0">1.0 HP (Standard Room)</option>
                    <option value="1.5" selected>1.5 HP (Master / Living)</option>
                    <option value="2.0">2.0 HP (Large Living Area)</option>
                    <option value="2.5">2.5 HP (Open Hall / Office)</option>
                </select>
            </div>

            <div class="form-field">
                <span class="form-label" id="load-ac-type-label">Compressor Type</span>
                <div class="load-calc__segmented" role="group" aria-labelledby="load-ac-type-label">
                    <button type="button" class="load-calc__seg-btn is-active" data-ac-type="inverter" aria-pressed="true">Inverter</button>
                    <button type="button" class="load-calc__seg-btn" data-ac-type="non-inverter" aria-pressed="false">Non-Inverter</button>
                </div>
            </div>

            <div class="form-field load-calc__ac-qty-field">
                <label class="form-label" for="load-ac-qty">Units</label>
                <input class="form-input tabular-nums" type="number" id="load-ac-qty" min="1" max="20" step="1" value="1">
            </div>

            <div class="load-calc__ac-action">
                <button type="button" class="btn btn--primary" id="load-add-ac-btn">
                    <?= icon('plus') ?>
                    <span>Add Aircon</span>
                </button>
            </div>
        </div>
    </div>

    <div class="load-calc__block">
        <span class="load-calc__block-label">Quick-Add Household Appliances</span>
        <div class="load-calc__chips">
<?php foreach ($quickPresets as $preset): ?>
            <button type="button" class="load-calc__chip" data-add-preset="<?= e($preset['key']) ?>">
                <span class="load-calc__chip-title"><?= e($preset['short']) ?></span>
                <span class="load-calc__chip-meta tabular-nums"><?= e($preset['meta']) ?></span>
            </button>
<?php endforeach; ?>
        </div>
    </div>

    <details class="load-calc__custom" id="load-custom-details">
        <summary class="load-calc__custom-summary">
            <?= icon('plus') ?>
            <span>Add Custom Appliance (Specify Exact Wattage)</span>
        </summary>
        <div class="load-calc__custom-body">
            <div class="load-calc__custom-grid">
                <div class="form-field">
                    <label class="form-label" for="load-custom-name">Appliance Name</label>
                    <input class="form-input" type="text" id="load-custom-name" placeholder="e.g. Chest Freezer or Deep Well Pump" maxlength="80">
                </div>
                <div class="form-field">
                    <label class="form-label" for="load-custom-watts">Wattage (W)</label>
                    <input class="form-input tabular-nums" type="number" id="load-custom-watts" placeholder="e.g. 200" min="10" max="50000" step="10">
                </div>
                <div class="form-field">
                    <label class="form-label" for="load-custom-qty">Qty</label>
                    <input class="form-input tabular-nums" type="number" id="load-custom-qty" min="1" max="50" step="1" value="1">
                </div>
                <div class="form-field">
                    <label class="form-label" for="load-custom-usage">Primary Time of Use</label>
                    <select class="form-select" id="load-custom-usage">
                        <option value="both" selected>Day &amp; Night (Split)</option>
                        <option value="day">Daytime Only (6AM–6PM)</option>
                        <option value="night">Nighttime Only (6PM–6AM)</option>
                    </select>
                </div>
            </div>
            <p class="form-error" id="load-custom-error" role="alert"></p>
            <div class="load-calc__custom-actions">
                <button type="button" class="btn btn--primary btn--sm" id="load-add-custom-btn">
                    <?= icon('plus') ?>
                    <span>Add Custom Appliance</span>
                </button>
            </div>
        </div>
    </details>

    <div class="load-calc__selected">
        <div class="load-calc__selected-head">
            <h3>Your Selected Appliances (<span id="load-selected-count" class="tabular-nums">0</span>)</h3>
            <span class="load-calc__selected-hint">Adjust Daytime (6AM–6PM) &amp; Nighttime (6PM–6AM) hours per appliance</span>
        </div>

        <div class="load-calc__empty" id="load-selected-empty">
            <?= icon('zap') ?>
            <div>
                <strong>No appliances added yet</strong>
                <p>Choose a Household Preset above, add an Aircon, or tap any appliance chip to estimate your daily kWh and recommended JASOLAR setup.</p>
            </div>
        </div>

        <div class="load-calc__list" id="load-selected-list"></div>
    </div>
</section>
