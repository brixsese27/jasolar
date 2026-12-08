(function () {
  'use strict';

  const root = document.getElementById('solar-load-calculator');
  if (!root) {
    return;
  }

  const AC_WATTS = {
    '0.5': { inverter: 350, nonInverter: 550 },
    '0.75': { inverter: 480, nonInverter: 720 },
    '1.0': { inverter: 650, nonInverter: 950 },
    '1.5': { inverter: 900, nonInverter: 1400 },
    '2.0': { inverter: 1250, nonInverter: 1900 },
    '2.5': { inverter: 1550, nonInverter: 2400 },
  };

  const QUICK_PRESETS = {
    'ref-inv': {
      key: 'ref-inv',
      name: 'Refrigerator (Inverter)',
      category: 'cooling',
      watts: 120,
      dayHours: 12,
      nightHours: 12,
      isNonInverterAc: false,
      isShowerHeater: false,
      isSurge: false,
    },
    'ref-noninv': {
      key: 'ref-noninv',
      name: 'Refrigerator (Non-Inverter)',
      category: 'cooling',
      watts: 220,
      dayHours: 12,
      nightHours: 12,
      isNonInverterAc: false,
      isShowerHeater: false,
      isSurge: true,
    },
    'shower-heater': {
      key: 'shower-heater',
      name: 'Shower Water Heater',
      category: 'heating',
      watts: 3500,
      dayHours: 0.5,
      nightHours: 0.5,
      isNonInverterAc: false,
      isShowerHeater: true,
      isSurge: false,
    },
    'led-tv': {
      key: 'led-tv',
      name: 'LED TV (43"-65")',
      category: 'entertainment',
      watts: 100,
      dayHours: 3,
      nightHours: 4,
      isNonInverterAc: false,
      isShowerHeater: false,
      isSurge: false,
    },
    'electric-fan': {
      key: 'electric-fan',
      name: 'Electric Fan (Stand / Ceiling)',
      category: 'cooling',
      watts: 65,
      dayHours: 6,
      nightHours: 8,
      isNonInverterAc: false,
      isShowerHeater: false,
      isSurge: false,
    },
    'led-lights': {
      key: 'led-lights',
      name: 'LED Lights (Whole Home)',
      category: 'lighting',
      watts: 100,
      dayHours: 1,
      nightHours: 6,
      isNonInverterAc: false,
      isShowerHeater: false,
      isSurge: false,
    },
    'wifi-cctv': {
      key: 'wifi-cctv',
      name: 'Wi-Fi Router & CCTV',
      category: 'electronics',
      watts: 30,
      dayHours: 12,
      nightHours: 12,
      isNonInverterAc: false,
      isShowerHeater: false,
      isSurge: false,
    },
    'rice-cooker': {
      key: 'rice-cooker',
      name: 'Rice Cooker',
      category: 'kitchen',
      watts: 700,
      dayHours: 1,
      nightHours: 1,
      isNonInverterAc: false,
      isShowerHeater: false,
      isSurge: false,
    },
    'washing-machine': {
      key: 'washing-machine',
      name: 'Washing Machine',
      category: 'laundry',
      watts: 500,
      dayHours: 1.5,
      nightHours: 0,
      isNonInverterAc: false,
      isShowerHeater: false,
      isSurge: false,
    },
    'water-pump': {
      key: 'water-pump',
      name: 'Water Pump (0.5-1 HP)',
      category: 'utility',
      watts: 750,
      dayHours: 1,
      nightHours: 0.5,
      isNonInverterAc: false,
      isShowerHeater: false,
      isSurge: true,
    },
    'pc-laptop': {
      key: 'pc-laptop',
      name: 'Desktop PC / Laptop',
      category: 'electronics',
      watts: 250,
      dayHours: 6,
      nightHours: 2,
      isNonInverterAc: false,
      isShowerHeater: false,
      isSurge: false,
    },
    'induction-cooker': {
      key: 'induction-cooker',
      name: 'Induction Cooker / Microwave',
      category: 'kitchen',
      watts: 1500,
      dayHours: 1,
      nightHours: 0.5,
      isNonInverterAc: false,
      isShowerHeater: false,
      isSurge: false,
    },
  };

  const HOUSEHOLD_PRESETS = {
    starter: [
      { key: 'ac-1.0-inv', name: 'Aircon 1.0 HP (Inverter)', category: 'aircon', qty: 1, watts: 650, dayHours: 0, nightHours: 8, isNonInverterAc: false, isShowerHeater: false, isSurge: false },
      { key: 'ref-inv', qty: 1 },
      { key: 'led-tv', qty: 1 },
      { key: 'electric-fan', qty: 2 },
      { key: 'led-lights', qty: 1 },
      { key: 'wifi-cctv', qty: 1 },
    ],
    family: [
      { key: 'ac-1.5-inv', name: 'Aircon 1.5 HP (Inverter)', category: 'aircon', qty: 2, watts: 900, dayHours: 2, nightHours: 8, isNonInverterAc: false, isShowerHeater: false, isSurge: false },
      { key: 'ref-inv', qty: 1 },
      { key: 'shower-heater', qty: 1 },
      { key: 'led-tv', qty: 1 },
      { key: 'electric-fan', qty: 3 },
      { key: 'led-lights', qty: 1 },
      { key: 'rice-cooker', qty: 1 },
      { key: 'wifi-cctv', qty: 1 },
    ],
    heavy: [
      { key: 'ac-1.5-inv', name: 'Aircon 1.5 HP (Inverter)', category: 'aircon', qty: 2, watts: 900, dayHours: 6, nightHours: 8, isNonInverterAc: false, isShowerHeater: false, isSurge: false },
      { key: 'ac-2.0-inv', name: 'Aircon 2.0 HP (Inverter)', category: 'aircon', qty: 1, watts: 1250, dayHours: 4, nightHours: 8, isNonInverterAc: false, isShowerHeater: false, isSurge: false },
      { key: 'ref-inv', qty: 1 },
      { key: 'shower-heater', qty: 1 },
      { key: 'pc-laptop', qty: 2, dayHours: 8, nightHours: 2 },
      { key: 'water-pump', qty: 1 },
      { key: 'induction-cooker', qty: 1 },
      { key: 'led-lights', qty: 1, dayHours: 2, nightHours: 6 },
      { key: 'wifi-cctv', qty: 1 },
    ],
  };

  let systemGoal = 'hybrid';
  let acType = 'inverter';
  let nextItemId = 1;
  let items = [];
  let latestRecommendation = null;

  const acHpSelect = document.getElementById('load-ac-hp');
  const acQtyInput = document.getElementById('load-ac-qty');
  const acPreviewEl = document.getElementById('load-ac-watts-preview');
  const acAddBtn = document.getElementById('load-add-ac-btn');
  const acTypeButtons = Array.from(root.querySelectorAll('[data-ac-type]'));
  const goalButtons = Array.from(root.querySelectorAll('[data-goal]'));
  const presetButtons = Array.from(root.querySelectorAll('[data-preset]'));
  const clearAllBtn = document.getElementById('load-clear-all-btn');

  const customNameInput = document.getElementById('load-custom-name');
  const customWattsInput = document.getElementById('load-custom-watts');
  const customQtyInput = document.getElementById('load-custom-qty');
  const customUsageSelect = document.getElementById('load-custom-usage');
  const customErrorEl = document.getElementById('load-custom-error');
  const customAddBtn = document.getElementById('load-add-custom-btn');
  const customDetailsEl = document.getElementById('load-custom-details');

  const selectedCountEl = document.getElementById('load-selected-count');
  const selectedEmptyEl = document.getElementById('load-selected-empty');
  const selectedListEl = document.getElementById('load-selected-list');

  const summaryEmptyEl = document.getElementById('load-summary-empty');
  const metricDayKwhEl = document.getElementById('load-metric-day-kwh');
  const metricNightKwhEl = document.getElementById('load-metric-night-kwh');
  const metricTotalKwhEl = document.getElementById('load-metric-total-kwh');
  const metricMonthlyKwhEl = document.getElementById('load-metric-monthly-kwh');
  const metricPeakKwEl = document.getElementById('load-metric-peak-kw');
  const metricConnectedWEl = document.getElementById('load-metric-connected-w');
  const ratioDayLabelEl = document.getElementById('load-ratio-day-label');
  const ratioNightLabelEl = document.getElementById('load-ratio-night-label');
  const ratioBarEl = document.getElementById('load-calc-ratio-bar');

  const sizingBoxEl = document.getElementById('load-sizing-box');
  const recPackageEl = document.getElementById('load-rec-package');
  const recInverterEl = document.getElementById('load-rec-inverter');
  const recArrayEl = document.getElementById('load-rec-array');
  const recBatteryEl = document.getElementById('load-rec-battery');
  const recAdvisoriesEl = document.getElementById('load-rec-advisories');
  const applyPackageBtn = document.getElementById('load-apply-package-btn');
  const applyNoteEl = document.getElementById('load-apply-note');

  const mobileBarEl = document.getElementById('load-mobile-bar');
  const mobileKwhEl = document.getElementById('load-mobile-kwh');
  const mobileRecEl = document.getElementById('load-mobile-rec');

  const quotePackageSelect = document.getElementById('quote-package');
  const hiddenPayloadInput = document.getElementById('quote-load-profile-json');

  function clampNumber(value, min, max, fallback) {
    const parsed = Number(value);
    if (!Number.isFinite(parsed)) {
      return fallback;
    }
    return Math.min(max, Math.max(min, parsed));
  }

  function roundToOne(val) {
    return Math.round(val * 10) / 10;
  }

  function formatWatts(watts) {
    return Math.round(watts).toLocaleString('en-US') + ' W';
  }

  function updateAcPreview() {
    if (!acHpSelect || !acPreviewEl) return;
    const hp = acHpSelect.value || '1.5';
    const spec = AC_WATTS[hp] || AC_WATTS['1.5'];
    if (acType === 'non-inverter') {
      acPreviewEl.textContent = '~' + formatWatts(spec.nonInverter) + ' avg · High start surge';
    } else {
      acPreviewEl.textContent = '~' + formatWatts(spec.inverter) + ' avg running (Inverter)';
    }
  }

  function getScheduleMode(item) {
    if (item.dayHours > 0 && item.nightHours > 0) return 'both';
    if (item.dayHours > 0) return 'day';
    if (item.nightHours > 0) return 'night';
    return 'night';
  }

  function computeMetrics() {
    let dayKwh = 0;
    let nightKwh = 0;
    let connectedWatts = 0;
    let maxSingleUnitWatts = 0;
    let hasNonInverterAc = false;
    let hasShowerHeater = false;
    let hasMotorSurge = false;

    items.forEach(function (item) {
      const unitConnected = item.qty * item.watts;
      connectedWatts += unitConnected;
      dayKwh += (unitConnected * item.dayHours) / 1000;
      nightKwh += (unitConnected * item.nightHours) / 1000;
      if (item.watts > maxSingleUnitWatts) {
        maxSingleUnitWatts = item.watts;
      }
      if (item.isNonInverterAc) hasNonInverterAc = true;
      if (item.isShowerHeater || item.watts >= 3000) hasShowerHeater = true;
      if (item.isNonInverterAc || item.isSurge) hasMotorSurge = true;
    });

    const totalDailyKwh = dayKwh + nightKwh;
    const estMonthlyKwh = Math.round(totalDailyKwh * 30);
    const peakWatts = Math.max(connectedWatts * 0.75, maxSingleUnitWatts);
    const peakKw = peakWatts / 1000;
    const dayPct = totalDailyKwh > 0 ? Math.round((dayKwh / totalDailyKwh) * 100) : 50;
    const nightPct = totalDailyKwh > 0 ? (100 - dayPct) : 50;

    // Sizing formula aligned with JASOLAR catalog (620W panels, 4.0 PSH, 80% eff, 5.12 kWh LiFePO4 modules)
    const targetKwp = totalDailyKwh / (4.0 * 0.80);
    const rawPanels = totalDailyKwh > 0 ? Math.max(6, Math.ceil((targetKwp * 1000) / 620)) : 6;
    const neededBatteryKwh = nightKwh / (0.80 * 0.90);
    const batteryModules = totalDailyKwh > 0 ? Math.max(1, Math.ceil(neededBatteryKwh / 5.12)) : 1;

    let invDemandKw = Math.max(peakKw * 1.15, totalDailyKwh / 4.2);
    if (hasNonInverterAc) {
      invDemandKw += 0.8;
    }
    if (hasShowerHeater && invDemandKw < 5.5) {
      invDemandKw = 5.5;
    }

    let recSlug = '';
    let recPackage = '';
    let recInverter = '';
    let recPanels = 6;
    let recBatteryLabel = '';

    if (items.length > 0) {
      if (totalDailyKwh > 48 || peakKw > 10.0 || invDemandKw > 12.0) {
        recSlug = 'commercial-epc';
        recPackage = 'Commercial & Industrial Solar EPC (15 kW–500 kW+)';
        recInverter = systemGoal === 'grid-tie'
          ? '15 kW+ Three-Phase Grid-Tie EPC'
          : '15 kW+ Custom Hybrid / Storage EPC';
        recPanels = Math.max(24, rawPanels);
        recBatteryLabel = systemGoal === 'grid-tie'
          ? 'No Battery (Grid-Tie Daytime Savings)'
          : (batteryModules * 5.12).toFixed(2) + ' kWh (' + batteryModules + ' x 5.12 kWh LiFePO4)';
      } else if (systemGoal === 'grid-tie') {
        if (totalDailyKwh <= 12 && invDemandKw <= 3.7) {
          recSlug = 'grid-tie-3-7kw';
          recPackage = '3.7 kW Grid-Tie';
          recInverter = '3.7 kW Grid-Tie Inverter';
          recPanels = Math.max(6, rawPanels);
        } else if (totalDailyKwh <= 22 && invDemandKw <= 6.0) {
          recSlug = 'grid-tie-6kw';
          recPackage = '6 kW Grid-Tie';
          recInverter = '6 kW Grid-Tie Inverter';
          recPanels = Math.max(10, rawPanels);
        } else if (totalDailyKwh <= 32 && invDemandKw <= 8.0) {
          recSlug = 'grid-tie-8kw';
          recPackage = '8 kW Grid-Tie';
          recInverter = '8 kW Grid-Tie Inverter';
          recPanels = Math.max(14, rawPanels);
        } else {
          recSlug = 'grid-tie-10kw';
          recPackage = '10 kW Grid-Tie';
          recInverter = '10 kW Grid-Tie Inverter';
          recPanels = Math.max(16, rawPanels);
        }
        recBatteryLabel = 'No Battery (Grid-Tie Daytime Savings)';
      } else {
        if (totalDailyKwh <= 12 && invDemandKw <= 3.7 && batteryModules <= 1) {
          recSlug = 'hybrid-3-7kw';
          recPackage = '3.7 kW Hybrid — Starter Home';
          recInverter = '3.6–5 kW Hybrid Inverter';
          recPanels = Math.max(6, rawPanels);
        } else if (totalDailyKwh <= 22 && invDemandKw <= 6.0 && batteryModules <= 2) {
          recSlug = 'hybrid-6kw';
          recPackage = '6 kW Hybrid — Most Popular';
          recInverter = '6 kW Hybrid Inverter';
          recPanels = Math.max(10, rawPanels);
        } else if (totalDailyKwh <= 32 && invDemandKw <= 8.0 && batteryModules <= 3) {
          recSlug = 'hybrid-8kw';
          recPackage = '8 kW Hybrid — Large Family Home';
          recInverter = '8 kW Hybrid Inverter';
          recPanels = Math.max(14, rawPanels);
        } else {
          recSlug = 'hybrid-10kw-plus';
          recPackage = '10 kW+ Hybrid — Executive / Villa';
          recInverter = '10–12 kW Hybrid Inverter';
          recPanels = Math.max(16, rawPanels);
        }
        recBatteryLabel = (batteryModules * 5.12).toFixed(2) + ' kWh (' + batteryModules + ' x 5.12 kWh LiFePO4)';
      }
    }

    const advisories = [];
    if (totalDailyKwh > 0 && nightKwh > dayKwh) {
      if (systemGoal === 'grid-tie') {
        advisories.push(
          'Night-heavy profile (' + nightPct + '% nighttime) — note that Grid-Tie systems do not store backup power during brownouts or night hours; consider Hybrid if backup is needed.'
        );
      } else {
        advisories.push(
          'Night-heavy usage (' + nightPct + '% nighttime) — LiFePO4 battery storage is prioritized to sustain overnight aircon and baseline appliances.'
        );
      }
    }
    if (hasShowerHeater) {
      advisories.push(
        'High-wattage resistive load detected (e.g., Shower Water Heater >= 3,000W) — our engineers typically isolate instant heaters on a non-backup utility line or size the inverter >= 6–8 kW.'
      );
    }
    if (hasMotorSurge) {
      advisories.push(
        'High compressor/motor starting surge (Non-Inverter AC or Water Pump) — requires inverter surge headroom; upgrading to Inverter AC significantly extends battery runtime.'
      );
    }

    return {
      dayKwh: dayKwh,
      nightKwh: nightKwh,
      totalDailyKwh: totalDailyKwh,
      estMonthlyKwh: estMonthlyKwh,
      connectedWatts: connectedWatts,
      peakKw: peakKw,
      dayPct: dayPct,
      nightPct: nightPct,
      recSlug: recSlug,
      recPackage: recPackage,
      recInverter: recInverter,
      recPanels: recPanels,
      recArrayKwp: ((recPanels * 620) / 1000).toFixed(2),
      recBatteryLabel: recBatteryLabel,
      advisories: advisories,
    };
  }

  function renderSelectedItems() {
    if (!selectedListEl || !selectedCountEl || !selectedEmptyEl) return;

    selectedCountEl.textContent = String(items.length);
    selectedEmptyEl.classList.toggle('is-hidden', items.length > 0);
    if (clearAllBtn) {
      clearAllBtn.disabled = items.length === 0;
    }

    selectedListEl.innerHTML = '';

    items.forEach(function (item) {
      const itemKwh = ((item.qty * item.watts * (item.dayHours + item.nightHours)) / 1000).toFixed(2);
      const mode = getScheduleMode(item);

      const card = document.createElement('article');
      card.className = 'load-item';
      card.dataset.itemId = String(item.id);

      const topRow = document.createElement('div');
      topRow.className = 'load-item__top';

      const titleGroup = document.createElement('div');
      titleGroup.className = 'load-item__title-wrap';

      const titleEl = document.createElement('strong');
      titleEl.className = 'load-item__name';
      titleEl.textContent = item.name;
      titleGroup.appendChild(titleEl);

      if (item.isNonInverterAc) {
        const tag = document.createElement('span');
        tag.className = 'load-item__tag load-item__tag--warn';
        tag.textContent = 'Non-Inverter · High Surge';
        titleGroup.appendChild(tag);
      } else if (item.isShowerHeater || item.watts >= 3000) {
        const tag = document.createElement('span');
        tag.className = 'load-item__tag load-item__tag--warn';
        tag.textContent = 'High Peak Load';
        titleGroup.appendChild(tag);
      } else if (item.isSurge) {
        const tag = document.createElement('span');
        tag.className = 'load-item__tag load-item__tag--info';
        tag.textContent = 'Motor Surge';
        titleGroup.appendChild(tag);
      }

      const rightMeta = document.createElement('div');
      rightMeta.className = 'load-item__right';

      const kwhPill = document.createElement('span');
      kwhPill.className = 'load-item__kwh tabular-nums';
      kwhPill.textContent = itemKwh + ' kWh/day';

      const removeBtn = document.createElement('button');
      removeBtn.type = 'button';
      removeBtn.className = 'load-item__remove';
      removeBtn.setAttribute('aria-label', 'Remove ' + item.name);
      removeBtn.textContent = '×';
      removeBtn.addEventListener('click', function () {
        items = items.filter(function (entry) {
          return entry.id !== item.id;
        });
        refreshAll();
      });

      rightMeta.appendChild(kwhPill);
      rightMeta.appendChild(removeBtn);

      topRow.appendChild(titleGroup);
      topRow.appendChild(rightMeta);
      card.appendChild(topRow);

      const controls = document.createElement('div');
      controls.className = 'load-item__controls';

      // Qty stepper
      const qtyGroup = document.createElement('div');
      qtyGroup.className = 'load-item__control';
      const qtyLabel = document.createElement('span');
      qtyLabel.className = 'load-item__control-label';
      qtyLabel.textContent = 'Qty';
      const stepper = document.createElement('div');
      stepper.className = 'load-item__stepper';

      const decBtn = document.createElement('button');
      decBtn.type = 'button';
      decBtn.className = 'load-item__step-btn';
      decBtn.setAttribute('aria-label', 'Decrease quantity for ' + item.name);
      decBtn.textContent = '-';
      decBtn.addEventListener('click', function () {
        item.qty = Math.max(1, item.qty - 1);
        refreshAll();
      });

      const qtyVal = document.createElement('span');
      qtyVal.className = 'load-item__step-val tabular-nums';
      qtyVal.textContent = String(item.qty);

      const incBtn = document.createElement('button');
      incBtn.type = 'button';
      incBtn.className = 'load-item__step-btn';
      incBtn.setAttribute('aria-label', 'Increase quantity for ' + item.name);
      incBtn.textContent = '+';
      incBtn.addEventListener('click', function () {
        item.qty = Math.min(50, item.qty + 1);
        refreshAll();
      });

      stepper.appendChild(decBtn);
      stepper.appendChild(qtyVal);
      stepper.appendChild(incBtn);
      qtyGroup.appendChild(qtyLabel);
      qtyGroup.appendChild(stepper);
      controls.appendChild(qtyGroup);

      // Editable watts
      const wattsGroup = document.createElement('div');
      wattsGroup.className = 'load-item__control';
      const wattsLabel = document.createElement('label');
      wattsLabel.className = 'load-item__control-label';
      const wattsId = 'load-item-watts-' + item.id;
      wattsLabel.setAttribute('for', wattsId);
      wattsLabel.textContent = 'Watts / unit';
      const wattsInput = document.createElement('input');
      wattsInput.type = 'number';
      wattsInput.id = wattsId;
      wattsInput.className = 'load-item__num-input tabular-nums';
      wattsInput.min = '10';
      wattsInput.max = '50000';
      wattsInput.step = '10';
      wattsInput.value = String(item.watts);
      wattsInput.addEventListener('change', function () {
        item.watts = Math.round(clampNumber(wattsInput.value, 10, 50000, item.watts));
        refreshAll();
      });
      wattsGroup.appendChild(wattsLabel);
      wattsGroup.appendChild(wattsInput);
      controls.appendChild(wattsGroup);

      // Schedule toggle (Day / Night / Both)
      const modeGroup = document.createElement('div');
      modeGroup.className = 'load-item__control load-item__control--wide';
      const modeLabel = document.createElement('span');
      modeLabel.className = 'load-item__control-label';
      modeLabel.textContent = 'When used';
      const modePills = document.createElement('div');
      modePills.className = 'load-item__pills';

      [
        { key: 'day', label: 'Day' },
        { key: 'night', label: 'Night' },
        { key: 'both', label: 'Both' },
      ].forEach(function (opt) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'load-item__pill' + (mode === opt.key ? ' is-active' : '');
        btn.textContent = opt.label;
        btn.addEventListener('click', function () {
          if (opt.key === 'day') {
            if (item.dayHours <= 0) {
              item.dayHours = item.nightHours > 0 ? Math.min(12, item.nightHours) : 6;
            }
            item.nightHours = 0;
          } else if (opt.key === 'night') {
            if (item.nightHours <= 0) {
              item.nightHours = item.dayHours > 0 ? Math.min(12, item.dayHours) : 8;
            }
            item.dayHours = 0;
          } else {
            if (item.dayHours <= 0) item.dayHours = 4;
            if (item.nightHours <= 0) item.nightHours = 4;
          }
          refreshAll();
        });
        modePills.appendChild(btn);
      });

      modeGroup.appendChild(modeLabel);
      modeGroup.appendChild(modePills);
      controls.appendChild(modeGroup);

      // Day hrs
      const dayGroup = document.createElement('div');
      dayGroup.className = 'load-item__control';
      const dayLabel = document.createElement('label');
      dayLabel.className = 'load-item__control-label';
      const dayId = 'load-item-day-' + item.id;
      dayLabel.setAttribute('for', dayId);
      dayLabel.textContent = 'Day hrs';
      const dayInput = document.createElement('input');
      dayInput.type = 'number';
      dayInput.id = dayId;
      dayInput.className = 'load-item__num-input tabular-nums';
      dayInput.min = '0';
      dayInput.max = '12';
      dayInput.step = '0.5';
      dayInput.value = String(item.dayHours);
      dayInput.addEventListener('change', function () {
        item.dayHours = roundToOne(clampNumber(dayInput.value, 0, 12, item.dayHours));
        refreshAll();
      });
      dayGroup.appendChild(dayLabel);
      dayGroup.appendChild(dayInput);
      controls.appendChild(dayGroup);

      // Night hrs
      const nightGroup = document.createElement('div');
      nightGroup.className = 'load-item__control';
      const nightLabel = document.createElement('label');
      nightLabel.className = 'load-item__control-label';
      const nightId = 'load-item-night-' + item.id;
      nightLabel.setAttribute('for', nightId);
      nightLabel.textContent = 'Night hrs';
      const nightInput = document.createElement('input');
      nightInput.type = 'number';
      nightInput.id = nightId;
      nightInput.className = 'load-item__num-input tabular-nums';
      nightInput.min = '0';
      nightInput.max = '12';
      nightInput.step = '0.5';
      nightInput.value = String(item.nightHours);
      nightInput.addEventListener('change', function () {
        item.nightHours = roundToOne(clampNumber(nightInput.value, 0, 12, item.nightHours));
        refreshAll();
      });
      nightGroup.appendChild(nightLabel);
      nightGroup.appendChild(nightInput);
      controls.appendChild(nightGroup);

      card.appendChild(controls);
      selectedListEl.appendChild(card);
    });
  }

  function renderSummary(metrics) {
    const hasItems = items.length > 0;
    latestRecommendation = metrics.recSlug ? metrics : null;

    if (summaryEmptyEl) {
      summaryEmptyEl.classList.toggle('is-hidden', hasItems);
    }
    if (metricDayKwhEl) metricDayKwhEl.textContent = metrics.dayKwh.toFixed(2) + ' kWh';
    if (metricNightKwhEl) metricNightKwhEl.textContent = metrics.nightKwh.toFixed(2) + ' kWh';
    if (metricTotalKwhEl) metricTotalKwhEl.textContent = metrics.totalDailyKwh.toFixed(2) + ' kWh/day';
    if (metricMonthlyKwhEl) {
      metricMonthlyKwhEl.textContent = '~' + metrics.estMonthlyKwh.toLocaleString('en-US') + ' kWh / month';
    }
    if (metricPeakKwEl) metricPeakKwEl.textContent = metrics.peakKw.toFixed(2) + ' kW';
    if (metricConnectedWEl) {
      metricConnectedWEl.textContent = Math.round(metrics.connectedWatts).toLocaleString('en-US') + ' W connected';
    }

    if (ratioDayLabelEl) ratioDayLabelEl.textContent = 'Day: ' + metrics.dayPct + '%';
    if (ratioNightLabelEl) ratioNightLabelEl.textContent = 'Night: ' + metrics.nightPct + '%';
    if (ratioBarEl) ratioBarEl.value = metrics.dayPct;

    if (sizingBoxEl) {
      sizingBoxEl.classList.toggle('is-hidden', !hasItems);
    }
    if (hasItems) {
      if (recPackageEl) recPackageEl.textContent = metrics.recPackage;
      if (recInverterEl) recInverterEl.textContent = metrics.recInverter;
      if (recArrayEl) {
        recArrayEl.textContent = metrics.recArrayKwp + ' kWp (' + metrics.recPanels + ' x 620W Panels)';
      }
      if (recBatteryEl) recBatteryEl.textContent = metrics.recBatteryLabel;

      if (recAdvisoriesEl) {
        recAdvisoriesEl.innerHTML = '';
        if (metrics.advisories.length > 0) {
          metrics.advisories.forEach(function (note) {
            const li = document.createElement('li');
            li.textContent = note;
            recAdvisoriesEl.appendChild(li);
          });
          recAdvisoriesEl.classList.remove('is-hidden');
        } else {
          recAdvisoriesEl.classList.add('is-hidden');
        }
      }
    }

    if (mobileBarEl && mobileKwhEl && mobileRecEl) {
      mobileBarEl.classList.toggle('is-hidden', !hasItems);
      if (hasItems) {
        mobileKwhEl.textContent = metrics.totalDailyKwh.toFixed(2) + ' kWh/day';
        mobileRecEl.textContent = metrics.recPackage;
      }
    }

    if (applyNoteEl && !hasItems) {
      applyNoteEl.classList.add('is-hidden');
      applyNoteEl.textContent = '';
    }
  }

  function syncHiddenPayload() {
    if (!hiddenPayloadInput) return;
    if (items.length === 0) {
      hiddenPayloadInput.value = '';
      return;
    }

    const payload = {
      system_goal: systemGoal,
      items: items.slice(0, 30).map(function (item) {
        return {
          name: item.name,
          category: item.category,
          qty: item.qty,
          watts: item.watts,
          day_hours: item.dayHours,
          night_hours: item.nightHours,
          is_non_inverter_ac: Boolean(item.isNonInverterAc),
          is_shower_heater: Boolean(item.isShowerHeater),
          is_surge: Boolean(item.isSurge),
        };
      }),
    };
    hiddenPayloadInput.value = JSON.stringify(payload);
  }

  function refreshAll() {
    renderSelectedItems();
    const metrics = computeMetrics();
    renderSummary(metrics);
    syncHiddenPayload();
  }

  function addItem(spec) {
    const existing = items.find(function (entry) {
      return entry.key && spec.key && entry.key === spec.key && entry.watts === spec.watts;
    });
    if (existing) {
      existing.qty = Math.min(50, existing.qty + (spec.qty || 1));
    } else {
      if (items.length >= 30) {
        return;
      }
      items.push({
        id: nextItemId++,
        key: spec.key || '',
        name: spec.name,
        category: spec.category || 'general',
        qty: Math.round(clampNumber(spec.qty || 1, 1, 50, 1)),
        watts: Math.round(clampNumber(spec.watts || 100, 10, 50000, 100)),
        dayHours: roundToOne(clampNumber(spec.dayHours, 0, 12, 0)),
        nightHours: roundToOne(clampNumber(spec.nightHours, 0, 12, 0)),
        isNonInverterAc: Boolean(spec.isNonInverterAc),
        isShowerHeater: Boolean(spec.isShowerHeater),
        isSurge: Boolean(spec.isSurge),
      });
    }
    refreshAll();
  }

  goalButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const nextGoal = btn.dataset.goal === 'grid-tie' ? 'grid-tie' : 'hybrid';
      systemGoal = nextGoal;
      goalButtons.forEach(function (other) {
        const active = other.dataset.goal === nextGoal;
        other.classList.toggle('is-active', active);
        other.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      refreshAll();
    });
  });

  acTypeButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      acType = btn.dataset.acType === 'non-inverter' ? 'non-inverter' : 'inverter';
      acTypeButtons.forEach(function (other) {
        const active = other.dataset.acType === acType;
        other.classList.toggle('is-active', active);
        other.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      updateAcPreview();
    });
  });

  if (acHpSelect) {
    acHpSelect.addEventListener('change', updateAcPreview);
  }

  if (acAddBtn) {
    acAddBtn.addEventListener('click', function () {
      const hp = acHpSelect ? acHpSelect.value : '1.5';
      const qty = acQtyInput ? Math.round(clampNumber(acQtyInput.value, 1, 20, 1)) : 1;
      const spec = AC_WATTS[hp] || AC_WATTS['1.5'];
      const isNonInv = acType === 'non-inverter';
      const watts = isNonInv ? spec.nonInverter : spec.inverter;
      const typeLabel = isNonInv ? 'Non-Inverter' : 'Inverter';

      addItem({
        key: 'ac-' + hp + '-' + (isNonInv ? 'noninv' : 'inv'),
        name: 'Aircon ' + hp + ' HP (' + typeLabel + ')',
        category: 'aircon',
        qty: qty,
        watts: watts,
        dayHours: 0,
        nightHours: 8,
        isNonInverterAc: isNonInv,
        isShowerHeater: false,
        isSurge: isNonInv,
      });
    });
  }

  root.querySelectorAll('[data-add-preset]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      const presetKey = chip.dataset.addPreset || '';
      const spec = QUICK_PRESETS[presetKey];
      if (!spec) return;
      addItem({
        key: spec.key,
        name: spec.name,
        category: spec.category,
        qty: 1,
        watts: spec.watts,
        dayHours: spec.dayHours,
        nightHours: spec.nightHours,
        isNonInverterAc: spec.isNonInverterAc,
        isShowerHeater: spec.isShowerHeater,
        isSurge: spec.isSurge,
      });
    });
  });

  presetButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const presetName = btn.dataset.preset || '';
      const defs = HOUSEHOLD_PRESETS[presetName];
      if (!defs) return;

      items = [];
      defs.forEach(function (def) {
        if (QUICK_PRESETS[def.key]) {
          const base = QUICK_PRESETS[def.key];
          addItem({
            key: base.key,
            name: base.name,
            category: base.category,
            qty: def.qty || 1,
            watts: base.watts,
            dayHours: def.dayHours !== undefined ? def.dayHours : base.dayHours,
            nightHours: def.nightHours !== undefined ? def.nightHours : base.nightHours,
            isNonInverterAc: base.isNonInverterAc,
            isShowerHeater: base.isShowerHeater,
            isSurge: base.isSurge,
          });
        } else {
          addItem(def);
        }
      });
    });
  });

  if (clearAllBtn) {
    clearAllBtn.addEventListener('click', function () {
      items = [];
      refreshAll();
    });
  }

  if (customAddBtn) {
    customAddBtn.addEventListener('click', function () {
      const rawName = customNameInput ? customNameInput.value.trim() : '';
      const rawWatts = customWattsInput ? Number(customWattsInput.value) : 0;
      const rawQty = customQtyInput ? Number(customQtyInput.value) : 1;
      const usage = customUsageSelect ? customUsageSelect.value : 'both';

      if (!rawName) {
        if (customErrorEl) customErrorEl.textContent = 'Please enter an appliance name.';
        if (customNameInput) customNameInput.focus();
        return;
      }
      if (!Number.isFinite(rawWatts) || rawWatts < 10 || rawWatts > 50000) {
        if (customErrorEl) customErrorEl.textContent = 'Enter a valid wattage between 10 W and 50,000 W.';
        if (customWattsInput) customWattsInput.focus();
        return;
      }

      if (customErrorEl) customErrorEl.textContent = '';
      const lower = rawName.toLowerCase();
      const dayHours = usage === 'night' ? 0 : (usage === 'day' ? 6 : 4);
      const nightHours = usage === 'day' ? 0 : (usage === 'night' ? 6 : 4);

      addItem({
        key: 'custom-' + lower + '-' + Math.round(rawWatts),
        name: rawName,
        category: 'custom',
        qty: Math.round(clampNumber(rawQty, 1, 50, 1)),
        watts: Math.round(rawWatts),
        dayHours: dayHours,
        nightHours: nightHours,
        isNonInverterAc: lower.indexOf('non-inverter') !== -1 || lower.indexOf('non inverter') !== -1,
        isShowerHeater: rawWatts >= 3000 || lower.indexOf('shower') !== -1,
        isSurge: lower.indexOf('pump') !== -1 || lower.indexOf('compressor') !== -1,
      });

      if (customNameInput) customNameInput.value = '';
      if (customWattsInput) customWattsInput.value = '';
      if (customQtyInput) customQtyInput.value = '1';
      if (customDetailsEl) customDetailsEl.open = false;
    });
  }

  if (applyPackageBtn && quotePackageSelect) {
    applyPackageBtn.addEventListener('click', function () {
      if (!latestRecommendation || !latestRecommendation.recSlug) return;
      quotePackageSelect.value = latestRecommendation.recSlug;
      quotePackageSelect.dispatchEvent(new Event('change', { bubbles: true }));
      if (applyNoteEl) {
        applyNoteEl.textContent = 'Applied to Step 2: ' + latestRecommendation.recPackage;
        applyNoteEl.classList.remove('is-hidden');
      }
    });
  }

  document.addEventListener('jasolar:form-success', function (event) {
    if (!event || !event.detail || event.detail.formType !== 'quote') return;
    items = [];
    if (applyNoteEl) {
      applyNoteEl.textContent = '';
      applyNoteEl.classList.add('is-hidden');
    }
    refreshAll();
  });

  updateAcPreview();
  refreshAll();
})();
