<?php
session_start();
require 'dbconfig.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
$user = $_SESSION['user'];

// Fetch products
try {
    $stmt = $pdo->query("SELECT product_id, product_name, price, image_path FROM products ORDER BY product_name ASC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $products = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>POS Terminal — AlpineJS</title>

    <!-- AlpineJS -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-900 text-white min-h-screen" x-data="posApp()">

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

                <a href="logout.php">
                    <button class="bg-red-600 px-3 py-2 rounded">Logout</button>
                </a>
            </div>
        </div>
        <?php include 'navbar.php'; ?>
    </header>

    <!-- MAIN LAYOUT -->
    <div class="flex flex-col lg:flex-row">

        <!-- PRODUCTS -->
        <section class="flex-1 p-4">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold">Product Menu</h2>
                <a href="add_product.php" class="hidden sm:inline-block bg-sky-600 px-3 py-2 rounded">+ Add Product</a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 max-h-[750px] overflow-y-auto p-1">
                <?php if (empty($products)): ?>
                    <div class="col-span-full text-center text-gray-400 py-10">No products found.</div>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <?php
                        $pid = (int) $p['product_id'];
                        $pname = htmlspecialchars($p['product_name'], ENT_QUOTES);
                        $pprice = number_format((float) $p['price'], 2, '.', '');
                        $img = $p['image_path'] ?: 'https://placehold.co/128x128/374151/ffffff?text=ITEM';
                        ?>

                        <div class="bg-gray-800 rounded-xl shadow-lg cursor-pointer overflow-hidden"
                            @click="addToCart(<?= $pid ?>, '<?= $pname ?>', <?= $pprice ?>)">
                            <img src="<?= $img ?>" onerror="this.src='https://placehold.co/128x128/374151/ffffff?text=ITEM'"
                                class="h-32 w-full object-cover">
                            <div class="p-3">
                                <h3 class="font-bold text-lg truncate"><?= $pname ?></h3>
                                <p class="text-green-400 font-extrabold">₱<?= number_format((float) $p['price'], 2) ?></p>
                            </div>
                        </div>

                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </section>

        <!-- CART -->
        <aside class="lg:w-1/3 bg-gray-800 p-4 flex flex-col">

            <h2 class="text-2xl font-bold text-sky-400 mb-4">🛒 Active Order</h2>

            <form method="POST" action="process_checkout.php" @submit="validateCheckout($event)"
                class="flex flex-col flex-1">

                <div class="flex-1 overflow-y-auto border-b border-gray-700 mb-4">
                    <table class="w-full text-base">
                        <thead class="sticky top-0 bg-gray-800">
                            <tr class="border-b text-gray-400 uppercase text-xs">
                                <th class="text-left py-2">Item</th>
                                <th class="text-center py-2">Qty</th>
                                <th class="text-right py-2">Price</th>
                                <th class="text-right py-2">Total</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody>
                            <template x-if="cart.length === 0">
                                <tr>
                                    <td colspan="5" class="text-center py-6 text-gray-400">
                                        Click a product to start an order.
                                    </td>
                                </tr>
                            </template>

                            <template x-for="item in cart" :key="item.id">
                                <tr class="border-b">
                                    <td class="py-2" x-text="item.name"></td>

                                    <td class="py-2 text-center">
                                        <input type="number" min="1" x-model.number="item.qty" @change="updateCart()"
                                            class="w-16 border text-center rounded text-black">
                                    </td>

                                    <td class="py-2 text-right">₱<span x-text="item.price.toFixed(2)"></span></td>

                                    <td class="py-2 text-right font-semibold">
                                        ₱<span x-text="(item.price * item.qty).toFixed(2)"></span>
                                    </td>

                                    <td class="py-2 text-center">
                                        <button type="button" @click="removeItem(item.id)"
                                            class="text-red-600 hover:underline">✖
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="mt-auto pt-4 space-y-4">
                    <div class="flex justify-between text-2xl font-extrabold">
                        <span>GRAND TOTAL:</span>
                        <span class="text-green-400">₱<span x-text="total.toFixed(2)"></span></span>
                    </div>

                    <div class="space-y-3">
                        <label class="block text-gray-300">Amount Paid (₱)</label>
                        <input type="number" x-model.number="amountPaid" @input="computeChange()"
                            class="w-full text-black px-3 py-2 rounded">

                        <label class="block text-gray-300">Change (₱)</label>
                        <input type="text" readonly :value="changeDisplay"
                            class="w-full bg-gray-200 text-black px-3 py-2 rounded">
                    </div>

                    <input type="hidden" name="cart_data" :value="JSON.stringify(cart)">
                    <input type="hidden" name="change" :value="change">

                    <button type="submit" :disabled="!canCheckout"
                        class="w-full bg-green-500 text-black py-4 rounded text-2xl font-bold disabled:opacity-60">
                        COMPLETE CHECKOUT
                    </button>
                </div>

            </form>

        </aside>

    </div>

    <!-- ALPINE LOGIC -->
    <script>
        function posApp() {
            return {
                cart: [],
                amountPaid: 0,
                total: 0,
                change: 0,

                get canCheckout() {
                    return this.cart.length > 0 && this.amountPaid >= this.total;
                },

                get changeDisplay() {
                    if (this.amountPaid === 0) return "Enter payment";
                    if (this.amountPaid < this.total) return "Insufficient payment";
                    return "₱" + this.change.toFixed(2);
                },

                addToCart(id, name, price) {
                    let item = this.cart.find(i => i.id === id);
                    if (item) {
                        item.qty++;
                    } else {
                        this.cart.push({
                            id,
                            name,
                            price,
                            qty: 1
                        });
                    }
                    this.updateCart();
                },

                removeItem(id) {
                    this.cart = this.cart.filter(i => i.id !== id);
                    this.updateCart();
                },

                updateCart() {
                    this.total = this.cart
                        .reduce((sum, item) => sum + (item.price * item.qty), 0);
                    this.computeChange();
                },

                computeChange() {
                    this.change = this.amountPaid - this.total;
                },

                validateCheckout(e) {
                    if (!this.canCheckout) {
                        e.preventDefault();
                        alert("Insufficient payment.");
                    }
                }
            }
        }
    </script>

</body>

</html>