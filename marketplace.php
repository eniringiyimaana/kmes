<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$categories = public_marketplace_categories();
$products = public_marketplace_products();
$recentOrders = public_marketplace_recent_orders(6);

$token = public_csrf_token();
$errors = [];
$success = false;
$newReference = '';
$old = ['client_name' => '', 'phone' => '', 'village' => 'Luwuuna Central', 'required_date' => '', 'instructions' => ''];
$trackResult = null;
$trackError = '';
$trackQuery = '';

// --- Order submission -----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['mp_action'] ?? '') === 'submit_order') {
    foreach (array_keys($old) as $field) {
        $limit = $field === 'instructions' ? 1000 : 160;
        $old[$field] = public_clean_text($_POST[$field] ?? '', $limit);
    }
    if (!public_csrf_is_valid((string) ($_POST['public_csrf_token'] ?? ''))) {
        $errors[] = 'Your session expired. Please review the form and submit again.';
    }
    if (($_POST['website'] ?? '') !== '') {
        header('Location: ' . public_url('marketplace.php?placed=1'));
        exit;
    }
    if (!empty($_SESSION['mp_last_order']) && time() - (int) $_SESSION['mp_last_order'] < 20) {
        $errors[] = 'Please wait a moment before submitting another order.';
    }

    $productId = (int) ($_POST['product_id'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $deliveryMode = ($_POST['delivery_mode'] ?? 'delivery') === 'pickup' ? 'pickup' : 'delivery';
    $category = public_clean_text($_POST['category'] ?? 'brick', 40);
    if (!isset($categories[$category])) {
        $category = 'brick';
    }

    // Re-validate product and pricing against the catalogue (never trust the client).
    $catalogueProduct = null;
    foreach ($products as $candidate) {
        if ($candidate['id'] === $productId) {
            $catalogueProduct = $candidate;
            break;
        }
    }

    if ($old['client_name'] === '' || public_text_length($old['client_name']) > 160) {
        $errors[] = 'Please enter the client or institution name.';
    }
    if ($old['phone'] === '' || public_text_length($old['phone']) > 50) {
        $errors[] = 'Please enter an active phone contact.';
    }
    if ($old['village'] === '') {
        $errors[] = 'Please select the village location.';
    }
    if ($catalogueProduct === null) {
        $errors[] = 'Please choose an item from the catalogue.';
    } else {
        if ($quantity < $catalogueProduct['min_qty']) {
            $quantity = $catalogueProduct['min_qty'];
        }
        $unitPrice = $catalogueProduct['price'];
        $deliveryFee = $catalogueProduct['delivery_fee'];
        $unit = $catalogueProduct['unit'];
        $productTitle = $catalogueProduct['title'];
        $category = $catalogueProduct['category'];
    }

    $database = public_db();
    if (!$errors && (!$database || !public_table_exists($database, 'public_marketplace_orders'))) {
        $errors[] = 'The booking service is temporarily unavailable. Please try again later.';
    }
    if (!$errors && $database) {
        $subtotal = round($unitPrice * $quantity, 2);
        $transport = $deliveryMode === 'delivery' ? $deliveryFee : 0.0;
        $total = round($subtotal + $transport, 2);
        $consent = 1;
        $requiredDate = $old['required_date'] !== '' ? $old['required_date'] : null;
        $instructions = $old['instructions'] !== '' ? $old['instructions'] : null;
        $boundProductId = $productId > 0 ? $productId : null;

        $statement = $database->prepare(
            'INSERT INTO public_marketplace_orders
                (order_reference, product_id, product_title, category, unit, quantity, unit_price, subtotal,
                 delivery_mode, delivery_fee, total_amount, client_name, phone, village, required_date, instructions, consent_given, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'received\')'
        );

        if ($statement) {
            $reference = public_marketplace_generate_reference($database);
            $statement->bind_param(
                'sisssiddsddsssssi',
                $reference,
                $boundProductId,
                $productTitle,
                $category,
                $unit,
                $quantity,
                $unitPrice,
                $subtotal,
                $deliveryMode,
                $transport,
                $total,
                $old['client_name'],
                $old['phone'],
                $old['village'],
                $requiredDate,
                $instructions,
                $consent
            );

            if ($statement->execute()) {
                $_SESSION['mp_last_order'] = time();
                $_SESSION['public_csrf_token'] = bin2hex(random_bytes(32));
                $token = $_SESSION['public_csrf_token'];
                $success = true;
                $newReference = $reference;
                $old = ['client_name' => '', 'phone' => '', 'village' => 'Luwuuna Central', 'required_date' => '', 'instructions' => ''];
                $recentOrders = public_marketplace_recent_orders(6);
            } else {
                error_log('Marketplace order insert failed: ' . ($database->error ?? 'unknown error'));
                $errors[] = 'We could not record your order right now. Please try again later.';
            }
        } else {
            $errors[] = 'We could not record your order right now. Please try again later.';
        }
    }
}

// --- Order tracking -------------------------------------------------------
if (isset($_GET['track']) || (($_POST['mp_action'] ?? '') === 'track_order')) {
    $trackQuery = public_clean_text($_GET['track'] ?? $_POST['track'] ?? '', 40);
    if ($trackQuery === '') {
        $trackError = 'Please enter your order reference code.';
    } else {
        $trackResult = public_marketplace_order_by_reference($trackQuery);
        if ($trackResult === null) {
            $trackError = 'We could not find an order with that reference code. Please check it and try again.';
        }
    }
}

if (isset($_GET['placed']) && !$success) {
    $success = true;
}

$ugx = static fn ($value): string => 'UGX ' . number_format((float) $value);

$villages = ['Luwuuna Central', 'Luwuuna East', 'Luwuuna West', 'Kasozi', 'Buleega', 'Kisala Trading Centre', 'Ntwetwe Town'];
?>
<?php
render_public_header(
    'Community Marketplace & Booking Desk',
    'Order burnt clay bricks, farm labour brigades, table eggs and digital bureau services directly from KYEDI youth enterprises in Luwuuna Parish.',
    'marketplace',
    'marketplace.php',
    ['assets/css/marketplace.css'],
    ['assets/js/marketplace.js']
);
?>
<section class="mp-hero">
    <div class="container">
        <span class="mp-badge" data-reveal>🛒 KYEDI Community Marketplace &amp; Booking Desk</span>
        <h1 data-reveal>Procure Community Products &amp; Contract Youth Labour</h1>
        <p class="mp-hero-lead" data-reveal>Directly purchase burnt clay bricks, fresh table eggs, farm labour brigades, digital secretarial services, and handicrafts. Every order provides direct, verified wages to youth workers across <strong>Luwuuna Parish, Kyankwanzi District.</strong></p>
        <ul class="mp-trust" data-reveal>
            <li><span class="mp-check" aria-hidden="true">✓</span> 70% Direct Youth Remuneration (EX-RES-2026-012)</li>
            <li><span class="mp-check" aria-hidden="true">✓</span> Transparent Delivery in Kyankwanzi</li>
            <li><span class="mp-check" aria-hidden="true">✓</span> Official Tracking Reference Code</li>
        </ul>
    </div>
</section>
<div class="mp-strip">
    <div class="container mp-strip-inner">
        <div class="mp-strip-item"><span class="mp-strip-icon" aria-hidden="true">▦</span><span><strong>Lu-wuuna Kiln</strong><br>14,000-brick pallets ready</span></div>
        <div class="mp-strip-item"><span class="mp-strip-icon" aria-hidden="true">◍</span><span><strong>250-Layer Unit</strong><br>Weekly egg reservations</span></div>
        <div class="mp-strip-item"><span class="mp-strip-icon" aria-hidden="true">⚒</span><span><strong>Farm Brigades</strong><br>5–15 youth per contract</span></div>
        <div class="mp-strip-item"><span class="mp-strip-icon" aria-hidden="true">▤</span><span><strong>Digital Bureau</strong><br>e-Citizen submissions</span></div>
    </div>
</div>

<div class="mp-mission">
    <div class="container">
        <p><strong>How this supports our mission.</strong> KYEDI operates this booking desk as part of its non-profit youth-enterprise mission. Orders pay direct, verified wages to youth workers; any income retained by KYEDI is used to sustain the training, savings and enterprise activities described on this site. Governance documents and certified extracts are available in the <a href="<?php echo e(public_url('program-dashboard.php') . '#registry'); ?>">Public Accountability Registry</a>.</p>
    </div>
</div>

<section class="mp-body" data-marketplace>
    <div class="container">
        <?php if ($success): ?>
        <div class="mp-confirm" role="status" data-reveal>
            <span class="mp-confirm-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
            <div class="mp-confirm-copy">
                <strong>Your order has been received.</strong>
                <?php if ($newReference !== ''): ?>
                <p>Your official tracking reference is <span class="mp-confirm-ref"><?php echo e($newReference); ?></span>. Keep it safe — a KYEDI supervisor will confirm by phone, and you can follow progress any time on the tracking tab.</p>
                <?php else: ?>
                <p>Thank you. A KYEDI supervisor will confirm your order by phone shortly.</p>
                <?php endif; ?>
            </div>
            <div class="mp-confirm-actions">
                <?php if ($newReference !== ''): ?>
                <a class="mp-track-submit" href="<?php echo e(public_url('marketplace.php?track=' . rawurlencode($newReference))); ?>">Track this order</a>
                <?php endif; ?>
                <a class="mp-track-submit" style="background: var(--forest);" href="<?php echo e(public_url('marketplace.php')); ?>">Place another order</a>
            </div>
        </div>
        <?php endif; ?>

        <div class="mp-tabs" role="tablist" aria-label="Marketplace sections">
            <button class="mp-tab is-active" type="button" role="tab" data-mp-tab="desk" aria-selected="true">📋 Order &amp; Booking Desk</button>
            <button class="mp-tab" type="button" role="tab" data-mp-tab="track" aria-selected="false">🔎 Track Existing Order <span class="mp-count"><?php echo count($recentOrders); ?></span></button>
        </div>

        <?php if ($errors): ?>
        <div class="mp-alert mp-alert-error" role="alert">
            <span aria-hidden="true">⚠</span>
            <span><?php echo e(implode(' ', $errors)); ?></span>
        </div>
        <?php endif; ?>

        <!-- ============================ ORDER DESK PANEL ============================ -->
        <div class="mp-panel" data-mp-panel="desk">
            <div class="mp-desk" id="desk">
                <div class="mp-catalog">
                    <div class="mp-catalog-head">
                        <div class="mp-filters" role="group" aria-label="Filter enterprises">
                            <button class="mp-filter is-active" type="button" data-mp-filter="all" aria-pressed="true"><span class="mp-ficon" aria-hidden="true">✳</span> All Enterprises</button>
                            <?php foreach ($categories as $key => $category): ?>
                            <button class="mp-filter" type="button" data-mp-filter="<?php echo e($key); ?>" aria-pressed="false"><span class="mp-ficon" aria-hidden="true"><?php echo e($category['icon']); ?></span> <?php echo e($category['label']); ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mp-grid">
                        <?php if ($products): ?>
                            <?php foreach ($products as $product): ?>
                            <?php $cat = $categories[$product['category']] ?? ['label' => 'Enterprise', 'icon' => '✳']; ?>
                            <article class="mp-product" data-mp-product="<?php echo e($product['category']); ?>"
                                data-mp-product-id="<?php echo (int) $product['id']; ?>"
                                data-mp-title="<?php echo e($product['title']); ?>"
                                data-mp-unit="<?php echo e($product['unit']); ?>"
                                data-mp-price="<?php echo e($product['price']); ?>"
                                data-mp-fee="<?php echo e($product['delivery_fee']); ?>"
                                data-mp-qmin="<?php echo (int) $product['min_qty']; ?>"
                                data-mp-detail="<?php echo e($product['detail']); ?>" data-reveal>
                                <span class="mp-cat mp-cat-<?php echo e($product['category']); ?>"><span aria-hidden="true"><?php echo e($cat['icon']); ?></span> <?php echo e($cat['label']); ?></span>
                                <h3><?php echo e($product['title']); ?></h3>
                                <p class="mp-product-desc"><?php echo e($product['short_desc']); ?></p>
                                <div class="mp-product-foot">
                                    <span class="mp-price"><?php echo e($ugx($product['price'])); ?> <span>/ <?php echo e($product['unit']); ?></span></span>
                                    <button class="mp-choose" type="button" data-mp-select="<?php echo (int) $product['id']; ?>">Choose Item</button>
                                </div>
                            </article>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="mp-empty">The product catalogue is being prepared. Please check back soon or <a href="<?php echo e(public_url('contact.php')); ?>" style="color: var(--forest); font-weight: 800;">contact the secretariat</a>.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <!-- ==================== LIVE ORDER CALCULATOR ==================== -->
                <aside class="mp-calc" data-mp-calc data-reveal>
                    <form data-mp-form method="post" action="<?php echo e(public_url('marketplace.php')); ?>">
                        <input type="hidden" name="public_csrf_token" value="<?php echo e($token); ?>">
                        <input type="hidden" name="mp_action" value="submit_order">
                        <input type="hidden" name="product_id" value="" data-mp-input="product_id">
                        <input type="hidden" name="product_title" value="" data-mp-input="product_title">
                        <input type="hidden" name="category" value="brick" data-mp-input="category">
                        <input type="hidden" name="unit" value="Units" data-mp-input="unit">
                        <input type="hidden" name="unit_price" value="0" data-mp-input="unit_price">
                        <input type="hidden" name="delivery_fee" value="0" data-mp-input="delivery_fee">
                        <div class="honeypot" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                        <div class="mp-calc-head">
                            <span class="mp-calc-step">Step 2 of 2</span>
                            <span class="mp-calc-eyebrow">Live Order Calculator</span>
                            <h2>Customize Quantity &amp; Delivery</h2>
                        </div>

                        <div class="mp-calc-body">
                            <div class="mp-field">
                                <label for="mp-quantity">Select Quantity <span class="mp-hint" data-mp-min-hint>Min: 1</span></label>
                                <input id="mp-quantity" type="text" inputmode="numeric" name="quantity" value="1" min="1" data-mp-qty>
                                <input type="hidden" value="1" data-mp-min>
                                <div class="mp-qty-presets">
                                    <button class="mp-qty-preset" type="button" data-mp-qty-preset="1">1</button>
                                    <button class="mp-qty-preset" type="button" data-mp-qty-preset="3">3</button>
                                    <button class="mp-qty-preset" type="button" data-mp-qty-preset="6">6</button>
                                    <button class="mp-qty-preset" type="button" data-mp-qty-preset="12">12</button>
                                </div>
                            </div>

                            <div class="mp-field">
                                <label>Delivery &amp; Logistics Preference</label>
                                <div class="mp-choices">
                                    <label class="mp-choice is-active">
                                        <input type="radio" name="delivery_mode" value="delivery" data-mp-mode="delivery" checked>
                                        <span><strong>District Delivery</strong><small id="mp-delivery-fee-note">+ UGX 30,000 (Tractor/Van)</small></span>
                                    </label>
                                    <label class="mp-choice">
                                        <input type="radio" name="delivery_mode" value="pickup" data-mp-mode="pickup">
                                        <span><strong>Self Pickup</strong><small class="mp-choice-free">Free at Quarry/Compound</small></span>
                                    </label>
                                </div>
                            </div>

                            <div class="mp-field">
                                <label for="mp-client">Client / Institution Name</label>
                                <input id="mp-client" type="text" name="client_name" value="<?php echo e($old['client_name']); ?>" maxlength="160" placeholder="e.g. St. Jude Primary School or Mr. Mukasa Denis" autocomplete="name" required>
                            </div>

                            <div class="mp-row">
                                <div class="mp-field">
                                    <label for="mp-phone">Phone Contact</label>
                                    <input id="mp-phone" type="tel" name="phone" value="<?php echo e($old['phone']); ?>" maxlength="50" placeholder="+256 772 ..." autocomplete="tel" required>
                                </div>
                                <div class="mp-field">
                                    <label for="mp-village">Village Location</label>
                                    <select id="mp-village" name="village" required>
                                        <?php foreach ($villages as $village): ?>
                                        <option value="<?php echo e($village); ?>" <?php echo $old['village'] === $village ? 'selected' : ''; ?>><?php echo e($village); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mp-field">
                                <label for="mp-date">Required Date on Site</label>
                                <input id="mp-date" type="date" name="required_date" value="<?php echo e($old['required_date']); ?>">
                            </div>

                            <div class="mp-field">
                                <label for="mp-instructions">Special Instructions or Batch Requirements <span class="mp-hint">(Optional)</span></label>
                                <textarea id="mp-instructions" name="instructions" maxlength="1000" placeholder="Specific size preferences, offloading instructions, or soil condition notes..."><?php echo e($old['instructions']); ?></textarea>
                            </div>

                            <div class="mp-totals" aria-live="polite">
                                <div class="mp-totals-row"><span>Items Subtotal (<span data-mp-subtotal-qty>1</span>)</span><strong data-mp-subtotal>UGX 0</strong></div>
                                <div class="mp-totals-row"><span>Logistics Transport</span><strong data-mp-transport>UGX 0</strong></div>
                                <div class="mp-totals-row mp-totals-total"><span>Estimated Total</span><strong data-mp-total>UGX 0</strong></div>
                            </div>

                            <button class="mp-submit" type="submit" data-mp-submit disabled>Submit Order &amp; Generate Reference Code <span aria-hidden="true">→</span></button>

                            <p class="mp-calc-note">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                                Payment verified on physical inspection / delivery voucher under KYEDI Constitution.
                            </p>
                        </div>
                    </form>
                </aside>
            </div><!-- /.mp-desk -->
            <!-- Active enterprise specification -->
            <div class="mp-spec" style="margin-top: 30px;" data-mp-spec hidden data-reveal>
                <span class="mp-spec-eyebrow">Active Enterprise Specification</span>
                <div class="mp-spec-title">
                    <h2 data-mp-spec-title-text>—</h2>
                    <span class="mp-spec-price" data-mp-spec-price></span>
                </div>
                <p data-mp-spec-body></p>
            </div>
            <div class="mp-spec" style="margin-top: 30px; background: var(--paper);" data-mp-spec-placeholder>
                <span class="mp-spec-eyebrow">Active Enterprise Specification</span>
                <div class="mp-spec-title"><h2>Select an item to see its full specification</h2></div>
                <p>Choose any product or service above and its detailed specification, pricing basis and delivery notes will appear here.</p>
            </div>
        </div><!-- /.mp-panel desk -->

        <!-- ============================ TRACK PANEL ============================ -->
        <div class="mp-panel" data-mp-panel="track" hidden>
            <div class="mp-card" data-reveal>
                <h2>Track Your Enterprise Order Status</h2>
                <p class="mp-card-sub">Enter your order reference code (e.g. <strong>KYEDI-ORD-2026-0089</strong>) to check preparation status, dispatch schedule, and assigned supervisor.</p>
                <form class="mp-track-form" method="get" action="<?php echo e(public_url('marketplace.php')); ?>">
                    <div class="mp-track-field">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <label class="sr-only" for="mp-track-input">Order reference code</label>
                        <input id="mp-track-input" type="text" name="track" value="<?php echo e($trackQuery); ?>" placeholder="e.g. KYEDI-ORD-2026-0089" autocomplete="off">
                    </div>
                    <button class="mp-track-submit" type="submit">Verify Status</button>
                </form>

                <?php if ($trackError !== ''): ?>
                <div class="mp-alert mp-alert-error" style="margin: 22px 0 0;" role="alert"><span aria-hidden="true">⚠</span><span><?php echo e($trackError); ?></span></div>
                <?php endif; ?>

                <?php if ($trackResult): ?>
                <div class="mp-result" data-reveal>
                    <div class="mp-result-head">
                        <span class="mp-result-ref"><?php echo e($trackResult['order_reference']); ?></span>
                        <span class="mp-status mp-status-<?php echo e($trackResult['status']); ?>"><?php echo e(public_marketplace_status_label((string) $trackResult['status'])); ?></span>
                    </div>
                    <div class="mp-result-grid">
                        <div><span>Item</span><strong><?php echo e($trackResult['product_title']); ?></strong></div>
                        <div><span>Quantity</span><strong><?php echo e(number_format((int) $trackResult['quantity']) . ' ' . e($trackResult['unit'])); ?></strong></div>
                        <div><span>Delivery</span><strong><?php echo ($trackResult['delivery_mode'] ?? '') === 'pickup' ? 'Self Pickup' : 'District Delivery'; ?></strong></div>
                        <div><span>Village</span><strong><?php echo e($trackResult['village']); ?></strong></div>
                        <div><span>Total</span><strong><?php echo e($ugx($trackResult['total_amount'])); ?></strong></div>
                        <div><span>Placed</span><strong><?php echo e(public_date($trackResult['created_at'] ?? null, 'd M Y')); ?></strong></div>
                    </div>
                    <p class="mp-result-note">Payment is verified on physical inspection or against a delivery voucher under the KYEDI Constitution. For questions, contact the assigned brigade supervisor through the <a href="<?php echo e(public_url('contact.php')); ?>" style="color: var(--forest); font-weight: 800;">secretariat</a>.</p>
                </div>
                <?php endif; ?>
            </div>

            <div class="mp-card" data-reveal>
                <h2>Recent Public Order Dispatches &amp; Requests</h2>
                <p class="mp-card-sub">A live, anonymised view of community orders moving through the enterprise desk.</p>
                <?php if ($recentOrders): ?>
                <div class="mp-dispatch-list">
                    <?php foreach ($recentOrders as $order): ?>
                    <article class="mp-dispatch">
                        <div>
                            <span class="mp-dispatch-ref"><?php echo e($order['reference']); ?></span>
                            <span class="mp-dispatch-client"><?php echo e(public_marketplace_client_label($order['client_name'])); ?><?php if ($order['village'] !== ''): ?><span class="mp-tag">· <?php echo e($order['village']); ?></span><?php endif; ?></span>
                            <p class="mp-dispatch-item"><?php echo e($order['product_title']); ?></p>
                        </div>
                        <div class="mp-dispatch-meta">
                            <div class="mp-dispatch-amount"><?php echo e($ugx($order['total_amount'])); ?></div>
                            <div class="mp-dispatch-status"><span class="mp-status mp-status-<?php echo e($order['status']); ?>"><?php echo e(public_marketplace_status_label($order['status'])); ?></span></div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="mp-card-sub" style="margin: 0;">No public orders have been dispatched yet. New orders will appear here once the desk is live.</p>
                <?php endif; ?>
            </div>
        </div><!-- /.mp-panel track -->
    </div><!-- /.container -->
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><span class="eyebrow">Partner with the desk</span><h2>Bulk, institutional or recurring orders?</h2><p>Schools, SACCOs and contractors can arrange standing contracts, pallet pricing and scheduled brigade deployments directly with the KYEDI secretariat.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Contact the secretariat <span aria-hidden="true">↗</span></a>
    </div>
</section>

<?php render_public_footer(); ?>

