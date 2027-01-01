
// =====================================
// TOP 10 BEST-SELLING MEDICINES
// Sample data - database integration later
// =====================================

const bestSellingMedicines = [

    {
        name: "Panadol ActiFast 500mg",
        detail: "Caplets • Paracetamol 500mg",
        category: "Analgesics & Pain Relief",
        price: 14.50,
        quantity: 840
    },

    {
        name: "Gaviscon Double Action Liquid",
        detail: "Suspension 150ml • Antacid",
        category: "Gastrointestinal",
        price: 21.00,
        quantity: 620
    },

    {
        name: "Amoxicillin 500mg Capsules",
        detail: "Strip of 10 • Antibiotic (Prescription)",
        category: "Anti-Infective",
        price: 12.00,
        quantity: 510
    },

    {
        name: "Zyrtec Cetirizine 10mg",
        detail: "Blister pack 10s • Antihistamine",
        category: "Allergy & Immune",
        price: 16.50,
        quantity: 480
    },

    {
        name: "Omeprazole 20mg Capsules",
        detail: "Box of 14 • Proton Pump Inhibitor",
        category: "Gastrointestinal",
        price: 18.00,
        quantity: 430
    },

    {
        name: "Ventolin Salbutamol Inhaler",
        detail: "100mcg/actuation 200 doses • Bronchodilator",
        category: "Respiratory Care",
        price: 24.50,
        quantity: 390
    },

    {
        name: "Metformin 500mg",
        detail: "Strip of 14 • Antidiabetic agent",
        category: "Endocrine & Diabetes",
        price: 5.50,
        quantity: 370
    },

    {
        name: "Difflam Forte Throat Spray",
        detail: "15ml • Benzydamine HCl",
        category: "ENT & Oral Care",
        price: 26.00,
        quantity: 340
    },

    {
        name: "Neurobion Forte Tablets",
        detail: "Box 30s • Vit B1 + B6 + B12",
        category: "Vitamins & Supplements",
        price: 32.00,
        quantity: 310
    },

    {
        name: "Betadine Sore Throat Gargle",
        detail: "Bottle 240ml • Povidone-Iodine 1%",
        category: "ENT & Oral Care",
        price: 17.50,
        quantity: 280
    }

];

// =====================================
// CURRENCY FORMAT
// =====================================

function formatMoney(value) {

    return "RM " + value.toLocaleString("en-MY", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

}

// =====================================
// DISPLAY RANKING TABLE
// =====================================

function renderBestSelling() {

    const body = document.getElementById("rankingBody");

    const count = document.getElementById("itemsCount");

    const empty = document.getElementById("emptyState");

    const sortedMedicines = [...bestSellingMedicines].sort(
        (a, b) => b.quantity - a.quantity
    );

    body.innerHTML = sortedMedicines.map((medicine, index) => {

        const totalRevenue = medicine.price * medicine.quantity;

        const rankClass = index < 3
            ? "rank-" + (index + 1)
            : "";

        return `
            <tr>

                <td class="rank-col">
                    <span class="rank-number ${rankClass}">
                        ${index + 1}
                    </span>
                </td>

                <td>
                    <span class="medicine-name">
                        ${medicine.name}
                    </span>

                    <span class="medicine-sub">
                        ${medicine.detail}
                    </span>
                </td>

                <td>
                    <span class="category-tag">
                        ${medicine.category}
                    </span>
                </td>

                <td class="numeric">
                    ${formatMoney(medicine.price)}
                </td>

                <td class="numeric">
                    <span class="quantity-value">
                        ${medicine.quantity.toLocaleString("en-MY")}
                    </span>

                    <span class="quantity-unit">units</span>
                </td>

                <td class="numeric">
                    <span class="revenue-value">
                        ${formatMoney(totalRevenue)}
                    </span>
                </td>

            </tr>
        `;

    }).join("");

    count.textContent =
        `Showing ${sortedMedicines.length} of ${bestSellingMedicines.length} items`;

    empty.hidden = sortedMedicines.length !== 0;

}

// =====================================
// DISPLAY CURRENT DATE AND TIME
// =====================================

function displayCurrentDate() {

    const dateElement = document.getElementById("currentDate");

    const now = new Date();

    dateElement.textContent = now.toLocaleString("en-GB", {
        weekday: "short",
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
        hour12: true
    });

}

// =====================================
// INITIALIZE PAGE
// =====================================

document.addEventListener("DOMContentLoaded", function () {

    const monthFilter = document.getElementById("monthFilter");

    const yearFilter = document.getElementById("yearFilter");

    monthFilter.value = "October";

    yearFilter.value = "2024";

    displayCurrentDate();

    renderBestSelling();

    if (window.lucide) {
        window.lucide.createIcons();
    }

});
