<?php
// File: pos_corejs_jquery.php
session_start();
require 'dbconfig.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
$user = $_SESSION['user'];

// Fetch products safely
try {
    $stmt = $pdo->query("SELECT product_id, product_name, price, image_path FROM products ORDER BY product_name ASC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("DB Error: " . $e->getMessage());
    $products = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>POS Terminal — CoreJS + jQuery</title>

    <!-- CoreJS polyfills (provide ES features on older browsers) -->
    <!-- You can change the CDN/version if desired -->
    <script src="https://unpkg.com/core-js-bundle/minified.js"></script>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>

    <!-- Tailwind (optional; used for styling in examples) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .pos-scroll {
            scrollbar-width: thin;
            scrollbar-color: #3b82f6 #111827;
        }

        .pos-scroll::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .pos-scroll::-webkit-scrollbar-thumb {
            background-color: #3b82f6;
            border-radius: 10px;
        }

        .pos-scroll::-webkit-scrollbar-track {
            background: #111827;
        }
    </style>

    <script>
        // --- Cart logic (uses ES features polyfilled by core-js) + jQuery for DOM handling ---
        (function () {
            // Global cart
            window.cart = []; // keep global for debugging if needed

            function escapeHtml(unsafe) {
                return String(unsafe)
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            function addToCart(id, name, price) {
                id = Number(id);
                price = Number(price);
                if (!Number.isFinite(id) || !Number.isFinite(price)) return;

                const item = cart.find(i => i.id === id);
                if (item) {
                    item.qty++;
                } else {
                    cart.push({
                        id,
                        name,
                        price,
                        qty: 1
                    });
                }
                renderCart();
            }

            function removeItem(id) {
                id = Number(id);
                cart = cart.filter(i => i.id !== id);
                renderCart();
            }

            function changeQty(id, qty) {
                id = Number(id);
                qty = parseInt(qty, 10);
                if (isNaN(qty) || qty < 1) qty = 1;
                const item = cart.find(i => i.id === id);
                if (item) item.qty = qty;
                renderCart();
            }

            function renderCart() {
                const $tbody = $('#cart-body');
                $tbody.empty();
                let total = 0;

                if (cart.length === 0) {
                    $tbody.append(`
                    <tr>
                        <td colspan="5" class="text-center py-6 text-gray-400">Click a product to start an order.</td>
                    </tr>
                `);
                } else {
                    cart.forEach(item => {
                        const subtotal = item.price * item.qty;
                        total += subtotal;
                        $tbody.append(`
                        <tr class="border-b">
                            <td class="py-2">${escapeHtml(item.name)}</td>
                            <td class="py-2 text-center">
                                <input type="number" min="1" value="${item.qty}" data-id="${item.id}"
                                    class="cart-qty-input w-16 border text-center rounded text-black">
                            </td>
                            <td class="py-2 text-right">₱${Number(item.price).toFixed(2)}</td>
                            <td class="py-2 text-right font-semibold">₱${Number(subtotal).toFixed(2)}</td>
                            <td class="py-2 text-center">
                                <button type="button" class="remove-item-btn text-red-600 hover:underline" data-id="${item.id}">✖</button>
                            </td>
                        </tr>
                    `);
                    });
                }

                $('#total').text("₱" + total.toFixed(2));
                $('#cart-data').val(JSON.stringify(cart));
                updateChange();
            }

            function updateChange() {
                const totalText = $('#total').text().replace('₱', '').replace(',', '');
                const total = parseFloat(totalText) || 0;
                const paid = parseFloat($('#amount-paid').val()) || 0;
                const change = paid - total;

                const $checkoutButton = $('#checkout-button');
                const $changeDisplay = $('#change-display');
                const $changeValue = $('#change-value');

                if (cart.length === 0 || total === 0 || paid === 0) {
                    $checkoutButton.prop('disabled', true);
                    $changeDisplay.val("Enter payment");
                    $changeValue.val("");
                    return;
                }

                if (change < 0) {
                    $changeDisplay.val("Insufficient payment");
                    $changeValue.val("");
                    $checkoutButton.prop('disabled', true);
                } else {
                    $changeDisplay.val("₱" + change.toFixed(2));
                    $changeValue.val(change.toFixed(2));
                    $checkoutButton.prop('disabled', false);
                }
            }

            // Expose to window for direct calls (if needed)
            window.addToCart = addToCart;
            window.removeItem = removeItem;
            window.changeQty = changeQty;

            $(document).ready(function () {
                // delegate product clicks
                $('#product-grid').on('click', '.product-card', function () {
                    const $t = $(this);
                    addToCart($t.data('id'), $t.data('name'), $t.data('price'));
                });

                // qty change
                $('#cart-body').on('input change', '.cart-qty-input', function () {
                    const id = $(this).data('id');
                    changeQty(id, $(this).val());
                });

                // remove item
                $('#cart-body').on('click', '.remove-item-btn', function () {
                    const id = $(this).data('id');
                    removeItem(id);
                });

                // amount paid
                $('#amount-paid').on('input', updateChange);

                // form submit guard
                $('#checkout-form').on('submit', function (e) {
                    const totalText = $('#total').text().replace('₱', '').replace(',', '');
                    const total = parseFloat(totalText) || 0;
                    const paid = parseFloat($('#amount-paid').val()) || 0;
                    if (cart.length === 0 || total === 0) {
                        e.preventDefault();
                        alert('Cart is empty.');
                        return;
                    }
                    if (paid < total) {
                        e.preventDefault();
                        alert('Insufficient payment.');
                        return;
                    }
                    // allow submit (cart_data updated)
                });

                renderCart();
            });
        })();
    </script>
</head>

<body class="bg-gray-900 text-white min-h-screen">
    <?php if (isset($_SESSION['message'])): ?>
        <div class="fixed top-4 right-4 bg-green-600 text-white px-4 py-2 rounded shadow z-50">
            <?= htmlspecialchars($_SESSION['message']) ?>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <header class="bg-gray-800 sticky top-0 z-50">
        <div class="flex justify-between items-center px-6 py-4">
            <h1 class="text-2xl font-extrabold text-sky-400">POS Super Admin</h1>
            <div class="flex items-center space-x-4">
                <span class="hidden md:block text-gray-300">Cashier:
                    <?= htmlspecialchars($user['full_name'] ?? 'Guest') ?></span>
                <a href="logout.php"><button class="bg-red-600 px-3 py-2 rounded">Logout</button></a>
            </div>
        </div>
        <?php include 'navbar.php'; ?>
    </header>

    <div class="flex flex-col lg:flex-row lg:h-[calc(100vh-64px)] relative">
        <section class="flex-1 lg:w-2/3 p-4">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold">Product Menu</h2>
                <a href="add_product.php" class="hidden sm:inline-block bg-sky-600 px-3 py-2 rounded">+ Add Product</a>
            </div>

            <div id="product-grid"
                class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 max-h-[720px] overflow-y-auto pos-scroll p-1">
                <?php if (empty($products)): ?>
                    <div class="col-span-full text-center text-gray-400 py-10">No products found.</div>
                <?php else: ?>
                    <?php foreach ($products as $p):
                        $pid = (int) $p['product_id'];
                        $pname = $p['product_name'];
                        $pprice = is_numeric($p['price']) ? number_format((float) $p['price'], 2, '.', '') : "0.00";
                        $img = !empty($p['image_path']) ? htmlspecialchars($p['image_path'], ENT_QUOTES) : '';
                        ?>
                        <div class="bg-gray-800 rounded-xl shadow-lg product-card cursor-pointer overflow-hidden"
                            data-id="<?= $pid ?>" data-name="<?= htmlspecialchars($pname, ENT_QUOTES) ?>"
                            data-price="<?= $pprice ?>">
                            <img src="<?= $img ?: 'https://placehold.co/128x128/374151/ffffff?text=ITEM' ?>"
                                onerror="this.onerror=null;this.src='https://placehold.co/128x128/374151/ffffff?text=ITEM'"
                                alt="<?= htmlspecialchars($pname) ?>" class="h-32 w-full object-cover rounded-t">
                            <div class="p-3">
                                <h3 class="font-bold text-lg truncate"><?= htmlspecialchars($pname) ?></h3>
                                <p class="text-green-400 font-extrabold">₱<?= number_format((float) $p['price'], 2) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <aside class="lg:w-1/3 bg-gray-800 p-4 flex flex-col lg:sticky lg:top-[64px] lg:h-[calc(100vh-64px)]">
            <h2 class="text-2xl font-bold text-sky-400 mb-4">🛒 Active Order</h2>

            <form id="checkout-form" method="POST" action="process_checkout.php" class="flex flex-col flex-1 min-h-0">
                <div class="flex-1 overflow-y-auto pos-scroll border-b border-gray-700 mb-4">
                    <table class="w-full text-base">
                        <thead class="sticky top-0 bg-gray-800">
                            <tr class="border-b text-gray-400 uppercase text-xs">
                                <th class="text-left py-2">Item</th>
                                <th class="text-center py-2">Qty</th>
                                <th class="text-right py-2">Price</th>
                                <th class="text-right py-2">Total</th>
                                <th class="py-2"></th>
                            </tr>
                        </thead>
                        <tbody id="cart-body"></tbody>
                    </table>
                </div>

                <div class="mt-auto pt-4 space-y-4 border-t border-gray-700">
                    <div class="flex justify-between text-2xl font-extrabold">
                        <span>GRAND TOTAL:</span>
                        <span id="total" class="text-green-400">₱0.00</span>
                    </div>

                    <div class="space-y-3">
                        <label class="block text-gray-300">Amount Paid (₱)</label>
                        <input id="amount-paid" name="amount_paid" type="number" step="0.01" min="0"
                            class="w-full text-black px-3 py-2 rounded" placeholder="Enter amount received">

                        <label class="block text-gray-300">Change (₱)</label>
                        <input id="change-display" type="text" readonly
                            class="w-full bg-gray-200 text-black px-3 py-2 rounded">
                    </div>

                    <input type="hidden" id="cart-data" name="cart_data" value="">
                    <input type="hidden" id="change-value" name="change" value="">

                    <button id="checkout-button" type="submit" disabled
                        class="w-full bg-green-500 text-black py-4 rounded text-2xl font-bold disabled:opacity-60">COMPLETE
                        CHECKOUT</button>
                </div>
            </form>
        </aside>
    </div>
</body>

</html>