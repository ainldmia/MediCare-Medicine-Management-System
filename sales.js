
document.addEventListener("DOMContentLoaded", function () {

    const cart = new Map();

    let paymentMethod = "cash";
    let customer = null;
    let activeCategory = "All Medicines";

    const $ = id => document.getElementById(id);

    const money = value =>
        "RM " + Number(value).toFixed(2);

    function updateDate() {

        $("currentDate").textContent =
            new Date().toLocaleString("en-MY", {
                weekday: "short",
                day: "2-digit",
                month: "short",
                year: "numeric",
                hour: "2-digit",
                minute: "2-digit",
                hour12: true
            });

    }

    updateDate();


    // ==================================
    // MEDICINE SEARCH AND CATEGORY
    // ==================================

    const cards = [
        ...document.querySelectorAll(".medicine-card")
    ];

    function filterMedicines() {

        const keyword =
            $("searchInput").value.toLowerCase().trim();

        let visible = 0;

        cards.forEach(card => {

            const text = [
                card.dataset.name,
                card.dataset.code,
                card.dataset.category,
                card.dataset.barcode
            ].join(" ").toLowerCase();

            const matchesSearch = text.includes(keyword);

            const matchesCategory =
                activeCategory === "All Medicines" ||
                card.dataset.category === activeCategory;

            const show =
                matchesSearch && matchesCategory;

            card.hidden = !show;

            if (show) visible++;

        });

        $("noResults").hidden = visible !== 0;

    }


    $("searchInput").addEventListener(
        "input",
        filterMedicines
    );


    document.querySelectorAll(".category-btn")
        .forEach(button => {

            button.addEventListener("click", function () {

                document.querySelectorAll(".category-btn")
                    .forEach(btn =>
                        btn.classList.remove("active")
                    );

                this.classList.add("active");

                activeCategory = this.dataset.category;

                filterMedicines();

            });

        });

    function addToCart(card) {

        const id = Number(card.dataset.id);

        const stock = Number(card.dataset.stock);

        const item = cart.get(id);

        const currentQuantity = item
            ? item.quantity
            : 0;

        if (currentQuantity >= stock) {

            alert("Insufficient stock!");

            return;

        }

        if (item) {

            item.quantity++;

        } else {

            cart.set(id, {

                id: id,

                name: card.dataset.name,

                code: card.dataset.code,

                price: Number(card.dataset.price),

                stock: stock,

                quantity: 1

            });

        }

        renderCart();

    }


    cards.forEach(card => {

        const button = card.querySelector(".add-btn");

        button.addEventListener("click", () => {

            addToCart(card);

        });

    });

    $("scanBtn").addEventListener("click", function () {

        const barcode = prompt(
            "Enter medicine barcode:"
        );

        if (!barcode) return;

        const found = cards.find(card =>

            card.dataset.barcode === barcode ||
            card.dataset.code.toLowerCase() === barcode.toLowerCase()

        );

        if (!found) {

            alert("Medicine not found.");

            return;

        }

        if (Number(found.dataset.stock) <= 0) {

            alert("Medicine is out of stock.");

            return;

        }

        addToCart(found);

    });

    function getMembership() {

        return document.querySelector(
            'input[name="membership"]:checked'
        ).value;

    }


    function getDiscountRate() {

        const membership = getMembership();

        if (membership === "member") return 5;

        if (membership === "staff") return 10;

        return 0;

    }


    document.querySelectorAll(
        'input[name="membership"]'
    ).forEach(radio => {

        radio.addEventListener("change", updateSummary);

    });

    function calculateTotals() {

        let subtotal = 0;

        cart.forEach(item => {

            subtotal += item.price * item.quantity;

        });

        const rate = getDiscountRate();

        const discount = Math.round(
            (subtotal * rate / 100 + Number.EPSILON) * 100
        ) / 100;

        const tax = 0;

        const total = Math.round(
            (subtotal - discount + tax + Number.EPSILON) * 100
        ) / 100;

        return {
            subtotal,
            rate,
            discount,
            tax,
            total
        };

    }

    function renderCart() {

        const container = $("cartItems");

        container.innerHTML = "";

        const items = [...cart.values()];

        const totalItems = items.reduce(
            (sum, item) => sum + item.quantity,
            0
        );

        $("cartCount").textContent =
            totalItems + " items";


        if (items.length === 0) {

            container.innerHTML = `
                <p class="empty-cart">
                    Your cart is empty.
                </p>
            `;

        }


        items.forEach(item => {

            const row = document.createElement("div");

            row.className = "cart-item";

            row.innerHTML = `

                <div class="cart-item-info">
                    <strong></strong>
                    <small></small>
                </div>

                <div class="quantity-control">

                    <button type="button" data-action="minus">−</button>

                    <strong>${item.quantity}</strong>

                    <button type="button" data-action="plus">+</button>

                </div>

                <strong class="cart-line-total">
                    ${money(item.price * item.quantity)}
                </strong>

                <button
                    type="button"
                    class="remove-item"
                    data-action="remove"
                    aria-label="Remove item"
                >
                    <i data-lucide="trash-2"></i>
                </button>

            `;

            row.querySelector(".cart-item-info strong")
                .textContent = item.name;

            row.querySelector(".cart-item-info small")
                .textContent = "Unit: " + money(item.price);


            row.querySelector('[data-action="minus"]')
                .addEventListener("click", () => {

                    changeQuantity(item.id, -1);

                });


            row.querySelector('[data-action="plus"]')
                .addEventListener("click", () => {

                    changeQuantity(item.id, 1);

                });


            row.querySelector('[data-action="remove"]')
                .addEventListener("click", () => {

                    cart.delete(item.id);

                    renderCart();

                });


            container.appendChild(row);

        });


        updateSummary();

        if (window.lucide) {
            window.lucide.createIcons();
        }

    }

    function changeQuantity(id, amount) {

        const item = cart.get(id);

        if (!item) return;

        const newQuantity =
            item.quantity + amount;

        if (newQuantity <= 0) {

            cart.delete(id);

        } else if (newQuantity <= item.stock) {

            item.quantity = newQuantity;

        } else {

            alert("Available stock: " + item.stock);

        }

        renderCart();

    }

    function updateSummary() {

        const totals = calculateTotals();

        $("subtotal").textContent =
            money(totals.subtotal);

        $("discountRate").textContent =
            totals.rate;

        $("discount").textContent =
            "- " + money(totals.discount);

        $("tax").textContent =
            money(totals.tax);

        $("total").textContent =
            money(totals.total);

        updateChange();

    }

    $("resetCart").addEventListener("click", function () {

        if (cart.size === 0) return;

        if (!confirm("Reset all cart items?")) return;

        cart.clear();

        renderCart();

    });

    $("checkMemberBtn").addEventListener(
        "click",
        async function () {

            const phone = $("phoneInput").value.trim();

            if (!phone) {

                $("memberMessage").textContent =
                    "Please enter customer phone number.";

                return;

            }

            try {

                const response = await fetch(
                    "sales_api.php?action=member",
                    {
                        method: "POST",

                        headers: {
                            "Content-Type": "application/json"
                        },

                        body: JSON.stringify({
                            phone: phone
                        })
                    }
                );

                const data = await response.json();

                if (!response.ok || !data.success) {

                    customer = null;

                    $("customerCard").hidden = true;

                    $("memberMessage").textContent =
                        data.message || "Customer not found.";

                    return;

                }

                customer = data.customer;

                $("customerCard").hidden = false;

                $("customerName").textContent =
                    customer.customer_name;

                $("customerPhone").textContent =
                    "Phone: " + customer.phone;


                const membership = customer.membership_type;

                const radio = document.querySelector(
                    `input[name="membership"][value="${membership}"]`
                );

                if (radio) {

                    radio.checked = true;

                    updateSummary();

                }

                $("memberMessage").textContent =
                    "Customer membership verified.";

            }

            catch (error) {

                $("memberMessage").textContent =
                    "Unable to connect to database.";

            }

        }
    );

    document.querySelectorAll(".payment-btn")
        .forEach(button => {

            button.addEventListener("click", function () {

                document.querySelectorAll(".payment-btn")
                    .forEach(btn =>
                        btn.classList.remove("active")
                    );

                this.classList.add("active");

                paymentMethod = this.dataset.method;

                $("cashRow").hidden =
                    paymentMethod !== "cash";

                updateChange();

            });

        });

    $("cashTendered").addEventListener(
        "input",
        updateChange
    );


    function updateChange() {

        const total = calculateTotals().total;

        const cash = Number(
            $("cashTendered").value || 0
        );

        let change = 0;

        if (paymentMethod === "cash") {

            change = Math.max(0, cash - total);

        }

        $("changeDue").textContent =
            money(change);

    }

    $("confirmBtn").addEventListener(
        "click",
        async function () {

            const items = [...cart.values()];

            if (items.length === 0) {

                $("transactionMessage").textContent =
                    "Please add medicine to cart.";

                return;

            }


            const totals = calculateTotals();

            const cash = Number(
                $("cashTendered").value || 0
            );


            if (
                paymentMethod === "cash" &&
                cash < totals.total
            ) {

                $("transactionMessage").textContent =
                    "Insufficient cash tendered.";

                return;

            }


            if (
                paymentMethod !== "cash" &&
                !confirm(
                    "Record " + paymentMethod.toUpperCase() +
                    " payment of " + money(totals.total) + "?"
                )
            ) {
                return;
            }


            if (
                paymentMethod === "cash" &&
                !confirm(
                    "Confirm payment of " + money(totals.total) + "?"
                )
            ) {
                return;
            }


            const button = $("confirmBtn");

            button.disabled = true;

            $("transactionMessage").textContent =
                "Processing transaction...";


            try {

                const response = await fetch(
                    "sales_api.php?action=checkout",
                    {
                        method: "POST",

                        headers: {
                            "Content-Type": "application/json"
                        },

                        body: JSON.stringify({

                            items: items.map(item => ({
                                id: item.id,
                                quantity: item.quantity
                            })),

                            phone: customer
                                ? customer.phone
                                : "",

                            payment_method: paymentMethod,

                            cash_tendered: cash

                        })
                    }
                );


                const data = await response.json();

                if (!response.ok || !data.success) {

                    throw new Error(
                        data.message || "Transaction failed."
                    );

                }


                alert(
                    "TRANSACTION SUCCESSFUL!\n\n" +
                    "Receipt: " + data.receipt_no + "\n" +
                    "Total: " + money(data.total) + "\n" +
                    "Change: " + money(data.change)
                );


                cart.clear();

                renderCart();

                customer = null;

                window.location.reload();

            }

            catch (error) {

                $("transactionMessage").textContent =
                    error.message;

            }

            finally {

                button.disabled = false;

            }

        }
    );

    $("cashRow").hidden = false;

    renderCart();

});
