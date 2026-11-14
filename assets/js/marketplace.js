/* Community Marketplace & Enterprise Order Booking Desk
   Handles tabs, catalogue filters, product selection and the live order calculator. */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var root = document.querySelector('[data-marketplace]');
        if (!root) return;

        var money = function (value) {
            var n = Math.round(Number(value) || 0);
            return 'UGX ' + n.toLocaleString('en-UG');
        };

        /* ---- Tabs ---- */
        var tabs = root.querySelectorAll('[data-mp-tab]');
        var panels = root.querySelectorAll('[data-mp-panel]');
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var target = tab.getAttribute('data-mp-tab');
                tabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); t.setAttribute('aria-selected', String(t === tab)); });
                panels.forEach(function (panel) {
                    panel.hidden = panel.getAttribute('data-mp-panel') !== target;
                });
            });
        });

        /* ---- Catalogue filters ---- */
        var filters = root.querySelectorAll('[data-mp-filter]');
        var products = root.querySelectorAll('[data-mp-product]');
        var empty = root.querySelector('[data-mp-empty]');
        var applyFilters = function () {
            var active = root.querySelector('[data-mp-filter].is-active');
            var cat = active ? active.getAttribute('data-mp-filter') : 'all';
            var visible = 0;
            products.forEach(function (card) {
                var match = cat === 'all' || card.getAttribute('data-mp-product') === cat;
                card.hidden = !match;
                if (match) visible += 1;
            });
            if (empty) empty.hidden = visible !== 0;
        };
        filters.forEach(function (filter) {
            filter.addEventListener('click', function () {
                filters.forEach(function (f) { f.classList.toggle('is-active', f === filter); f.setAttribute('aria-pressed', String(f === filter)); });
                applyFilters();
            });
        });

        /* ---- Live order calculator ---- */
        var form = root.querySelector('[data-mp-form]');
        var productId = root.querySelector('[data-mp-input="product_id"]');
        var productName = root.querySelector('[data-mp-input="product_title"]');
        var productCat = root.querySelector('[data-mp-input="category"]');
        var productUnit = root.querySelector('[data-mp-input="unit"]');
        var unitPrice = root.querySelector('[data-mp-input="unit_price"]');
        var deliveryFee = root.querySelector('[data-mp-input="delivery_fee"]');
        var qtyInput = root.querySelector('[data-mp-qty]');
        var minQty = root.querySelector('[data-mp-min]');
        var spec = root.querySelector('[data-mp-spec]');
        var specTitle = spec ? spec.querySelector('[data-mp-spec-title-text]') : null;
        var specPrice = spec ? spec.querySelector('[data-mp-spec-price]') : null;
        var specBody = spec ? spec.querySelector('[data-mp-spec-body]') : null;
        var specPlaceholder = root.querySelector('[data-mp-spec-placeholder]');
        var subtotalOut = root.querySelector('[data-mp-subtotal]');
        var transportOut = root.querySelector('[data-mp-transport]');
        var totalOut = root.querySelector('[data-mp-total]');
        var submitBtn = root.querySelector('[data-mp-submit]');
        var selectedLabel = root.querySelector('[data-mp-selected-name]');

        var catalog = {};
        products.forEach(function (card) {
            catalog[card.getAttribute('data-mp-product-id')] = {
                title: card.getAttribute('data-mp-title') || '',
                unit: card.getAttribute('data-mp-unit') || 'Units',
                price: parseFloat(card.getAttribute('data-mp-price') || '0') || 0,
                fee: parseFloat(card.getAttribute('data-mp-fee') || '0') || 0,
                min: parseInt(card.getAttribute('data-mp-qmin') || '1', 10) || 1,
                category: card.getAttribute('data-mp-product') || '',
                detail: card.getAttribute('data-mp-detail') || ''
            };
        });

        var currentMode = 'delivery';
        var deliveryInputs = root.querySelectorAll('[data-mp-mode]');

        var syncChoices = function () {
            deliveryInputs.forEach(function (input) {
                var choice = input.closest('.mp-choice');
                if (choice) choice.classList.toggle('is-active', input.checked);
            });
        };

        var recalc = function () {
            var price = parseFloat(unitPrice.value || '0') || 0;
            var min = parseInt(minQty.value || '1', 10) || 1;
            var qty = parseInt(qtyInput.value || '0', 10) || 0;
            if (qty < min) qty = min;
            var subtotal = price * qty;
            var transport = currentMode === 'delivery' ? (parseFloat(deliveryFee.value || '0') || 0) : 0;
            if (subtotalOut) subtotalOut.textContent = money(subtotal) + ' (' + qty.toLocaleString('en-UG') + ' ' + (productUnit.value || '') + ')';
            if (transportOut) transportOut.textContent = transport > 0 ? money(transport) : 'Free';
            if (totalOut) totalOut.textContent = money(subtotal + transport);
        };

        var selectProduct = function (id, card) {
            var item = catalog[id];
            if (!item) return;
            products.forEach(function (c) { c.classList.toggle('is-selected', c === card); });
            if (productId) productId.value = id;
            if (productName) productName.value = item.title;
            if (productCat) productCat.value = item.category;
            if (productUnit) productUnit.value = item.unit;
            if (unitPrice) unitPrice.value = item.price.toFixed(2);
            if (deliveryFee) deliveryFee.value = item.fee.toFixed(2);
            if (minQty) minQty.value = item.min;
            if (qtyInput) { qtyInput.value = item.min; qtyInput.min = item.min; qtyInput.placeholder = 'Min: ' + item.min; }
            if (selectedLabel) selectedLabel.textContent = item.title;
            if (spec) {
                spec.hidden = false;
                if (specTitle) specTitle.textContent = item.title;
                if (specPrice) specPrice.innerHTML = money(item.price) + ' <span>/ ' + item.unit + '</span>';
                if (specBody) specBody.textContent = item.detail;
            }
            if (specPlaceholder) specPlaceholder.hidden = true;
            if (submitBtn) submitBtn.disabled = false;
            recalc();
        };

        root.querySelectorAll('[data-mp-select]').forEach(function (button) {
            button.addEventListener('click', function () {
                selectProduct(button.getAttribute('data-mp-select'), button.closest('[data-mp-product]'));
                var calc = root.querySelector('[data-mp-calc]');
                if (calc && window.matchMedia('(max-width: 1040px)').matches) {
                    calc.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        root.querySelectorAll('[data-mp-qty-preset]').forEach(function (preset) {
            preset.addEventListener('click', function () {
                if (qtyInput) qtyInput.value = preset.getAttribute('data-mp-qty-preset');
                recalc();
            });
        });

        if (qtyInput) qtyInput.addEventListener('input', recalc);
        deliveryInputs.forEach(function (input) {
            input.addEventListener('change', function () {
                currentMode = input.getAttribute('data-mp-mode') === 'pickup' ? 'pickup' : 'delivery';
                syncChoices();
                recalc();
            });
        });

        syncChoices();
        if (products.length) {
            var first = root.querySelector('[data-mp-product]');
            if (first) selectProduct(first.getAttribute('data-mp-product-id'), first);
        }
    });
})();
