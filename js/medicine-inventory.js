const API_URL = "api/medicine-api.php";

let medicines = [];

// ==============================
// LUCIDE ICONS
// ==============================

function refreshIcons() {
  if (window.lucide) {
    window.lucide.createIcons();
  }
}

// ==============================
// TABLE ELEMENTS
// ==============================

const tableBody = document.getElementById("medicineTableBody");
const searchInput = document.getElementById("searchInput");
const categoryFilter = document.getElementById("categoryFilter");
const statusFilter = document.getElementById("statusFilter");
const showingRange = document.getElementById("showingRange");
const totalMedicines = document.getElementById("totalMedicines");

// ==============================
// STATUS BADGES
// ==============================

function getStatusBadgeHTML(status) {
  switch (status) {
    case "In Stock":
      return `<span class="status-badge badge-instock">In Stock</span>`;

    case "Low Stock":
      return `<span class="status-badge badge-low"><i data-lucide="arrow-down"></i><span>Low<br>Stock</span></span>`;

    case "Critically Low":
      return `<span class="status-badge badge-critical"><i data-lucide="alert-triangle"></i><span>Critically<br>Low</span></span>`;

    case "Out of Stock":
      return `<span class="status-badge badge-out"><i data-lucide="alert-triangle"></i><span>Out<br>of Stock</span></span>`;

    default:
      return `<span class="status-badge">${escapeHTML(status)}</span>`;
  }
}

function getBatchStatusBadge(statusText) {
  const normalized = String(statusText || "Valid")
    .trim()
    .toLowerCase();

  if (normalized.includes("expired")) {
    return `<span class="mvd-status-pill is-expired">Expired</span>`;
  }

  if (normalized.includes("out of stock")) {
    return `<span class="mvd-status-pill is-empty">Out of Stock</span>`;
  }

  if (normalized.includes("nearing")) {
    return `<span class="mvd-status-pill is-nearing">Nearing Expiry</span>`;
  }

  return `<span class="mvd-status-pill is-valid">Valid</span>`;
}

// ==============================
// ESCAPE HTML
// ==============================

function escapeHTML(value) {
  return String(value ?? "").replace(
    /[&<>"']/g,
    (c) =>
      ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;",
      })[c],
  );
}

// ==============================
// FORMAT DATE
// ==============================

function formatDateMY(isoDate) {
  if (!isoDate) return "—";

  const parts = String(isoDate).split("-");

  return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : isoDate;
}

// ==============================
// INVENTORY RECORDS
// ==============================

function mapDbRowToMedicine(row) {
  const fullId = String(row.medicine_id || "MED-000");

  const match = fullId.match(/^([A-Za-z]+-)(.*)$/);

  const idPrefix = match ? match[1] : "";
  const idNum = match ? match[2] : fullId;

  const form = row.dosage_form || "Tablet";
  const brand = row.brand_name || "—";

  const dosage =
    row.dosage && row.dosage !== "-"
      ? row.dosage.replace(/\s*\+\s*/g, " + ").replace(/\s+/g, " ")
      : "";

  const minimumStock = Number(row.minimum_stock ?? row.min_stock ?? 0);
  const safeMinStock = Number.isFinite(minimumStock) ? minimumStock : 0;
  const minReorder = safeMinStock;

  const stockUnit =
    form.toLowerCase() === "tablet"
      ? "tabs"
      : form.toLowerCase() === "capsule"
        ? "caps"
        : "units";

  const batches = Array.isArray(row.batches) ? row.batches : [];

  const item = {
    medicineName: row.medicine_name,
    dosage: row.dosage,
    form: row.dosage_form,
    brand: row.brand_name ?? "",
    idPrefix,
    idNum,
    name: `${row.medicine_name || ""} ${dosage}`.trim(),
    brandForm: `${brand} • ${form}`,
    category: row.category || "Uncategorized",
    stockQty: Number(row.total_stock ?? 0),
    stockUnit,
    minimum_stock: safeMinStock,
    minStock: safeMinStock,
    minText: `Min ${safeMinStock}`,
    minReorder,
    progressPercent: 0,
    progressColor: "fill-gray",
    price: Number(row.unit_price ?? 0).toFixed(2),
    batches,
    usableStock: Number(row.usable_stock ?? row.valid_stock ?? 0),
    status: "Out of Stock",
  };

  updateStockStatus(item);

  return item;
}

// ==============================
// LOAD MEDICINES FROM DATABASE
// ==============================

async function loadMedicines(focusId = "") {
  try {
    const res = await fetch(API_URL, {
      credentials: "same-origin",
      cache: "no-store",
    });
    const payload = await res.json();
    if (!res.ok || !payload.success)
      throw new Error(payload.message || "Unable to load inventory.");
    medicines = payload.data.map(mapDbRowToMedicine);
    refreshCategoryFilter();
    applyFilters(focusId);
  } catch (error) {
    medicines = [];
    renderTable([]);
    tableBody.rows[0].cells[0].textContent =
      "Unable to load inventory. Refresh the page or sign in again.";
    console.error(error);
  }
}

const pageSize = 8;
let currentPage = 1;

function renderPagination(count) {
  const nav = document.querySelector(".pagination-controls");
  nav.replaceChildren();
  const pages = Math.max(1, Math.ceil(count / pageSize));
  currentPage = Math.min(currentPage, pages);

  function addButton(label, page, description) {
    const button = document.createElement("button");
    button.type = "button";
    button.className = "page-btn";
    button.textContent = label;
    button.setAttribute("aria-label", description);
    button.disabled = page < 1 || page > pages;
    if (page === currentPage) {
      button.classList.add("active");
      button.setAttribute("aria-current", "page");
    }
    button.addEventListener("click", () => {
      currentPage = page;
      applyFilters();
      nav.querySelector(".active")?.focus();
    });
    nav.appendChild(button);
  }

  addButton("‹", currentPage - 1, "Previous page");
  const first = Math.max(1, Math.min(currentPage - 2, pages - 4));
  for (let page = first; page <= Math.min(pages, first + 4); page++) {
    addButton(String(page), page, "Page " + page);
  }
  addButton("›", currentPage + 1, "Next page");
}

function renderTable(data) {
  tableBody.innerHTML = "";
  renderPagination(data.length);

  totalMedicines.textContent = data.length.toLocaleString("en-MY");

  if (data.length === 0) {
    tableBody.innerHTML = `
      <tr>
        <td colspan="7"
            style="text-align:center; padding:32px; color:#94a3b8;">
          No medicines match your current search or filter criteria.
        </td>
      </tr>
    `;

    showingRange.textContent = "0";
    return;
  }

  const start = (currentPage - 1) * pageSize;
  const visible = data.slice(start, start + pageSize);
  showingRange.textContent = start + 1 + " to " + (start + visible.length);

  visible.forEach((med) => {
    const fullId = fullMedicineId(med);
    const rawMin =
      med.minimum_stock ?? med.minStock ?? med.min_stock ?? med.minReorder ?? 0;
    const minStock = Number.isFinite(Number(rawMin)) ? Number(rawMin) : 0;
    const minLabel = med.minText || `Min ${minStock}`;
    const isOk = med.status === "In Stock";

    const progressPct = Math.max(
      0,
      Math.min(100, Number(med.progressPercent) || 0),
    );

    const tr = document.createElement("tr");

    tr.innerHTML = `
      <td class="col-id">
        <span class="item-id-text">
          ${escapeHTML(med.idPrefix ?? "")}<br>${escapeHTML(med.idNum ?? "")}
        </span>
      </td>

      <td>
        <div class="med-title">${escapeHTML(med.name)}</div>
        <div class="med-sub">${escapeHTML(med.brandForm)}</div>
      </td>

      <td>
        <span class="category-pill">
          ${escapeHTML(med.category)}
        </span>
      </td>

      <td class="stock-cell">
        <div class="stock-header">
          <div class="stock-qty">
            ${escapeHTML(med.stockQty)}
            <span>${escapeHTML(med.stockUnit)}</span>
          </div>

          <span class="stock-min ${isOk ? "is-ok" : "is-low"}">
            ${escapeHTML(minLabel)}
          </span>
        </div>

        <div class="progress-track">
          <div class="progress-fill ${escapeHTML(med.progressColor || "")}"
               style="width:${progressPct}%;"></div>
        </div>
      </td>

      <td class="col-price">
        <span class="price-rm">RM</span>
        <span class="price-val">${escapeHTML(med.price)}</span>
      </td>

      <td class="col-status">
        ${getStatusBadgeHTML(med.status)}
      </td>

      <td class="col-actions">
        <div class="action-group">
          <button class="icon-btn"
                  type="button"
                  title="View Details" data-action="view">
            <i data-lucide="eye"></i>
          </button>

          <button class="icon-btn"
                  type="button"
                  title="Edit Medicine" data-action="edit">
            <i data-lucide="pencil"></i>
          </button>

          <button class="icon-btn delete"
                  type="button"
                  title="Delete Medicine" data-action="delete">
            <i data-lucide="trash-2"></i>
          </button>
        </div>
      </td>
    `;

    tr.querySelector('[data-action="view"]').onclick = () =>
      viewMedicine(fullId);
    tr.querySelector('[data-action="edit"]').onclick = () =>
      editMedicine(fullId);
    tr.querySelector('[data-action="delete"]').onclick = () =>
      deleteMedicine(fullId);
    tableBody.appendChild(tr);
  });

  refreshIcons();
}

// ==============================
// SEARCH & FILTER
// ==============================

function applyFilters(focusId = "") {
  const query = searchInput.value.toLowerCase().trim();

  const selectedCategory = categoryFilter.value;

  const selectedStatus = statusFilter.value;

  const filtered = medicines.filter((med) => {
    const fullId = `${med.idPrefix}${med.idNum}`.toLowerCase();

    const matchesQuery =
      med.name.toLowerCase().includes(query) ||
      med.brandForm.toLowerCase().includes(query) ||
      fullId.includes(query) ||
      med.batches.some((b) => b.batch_number.toLowerCase().includes(query));

    const matchesCategory =
      selectedCategory === "ALL" || med.category === selectedCategory;

    const matchesStatus =
      selectedStatus === "ALL" || med.status === selectedStatus;

    return matchesQuery && matchesCategory && matchesStatus;
  });

  const index = focusId
    ? filtered.findIndex((m) => fullMedicineId(m) === focusId)
    : -1;
  if (index >= 0) currentPage = 1 + Math.floor(index / pageSize);
  renderTable(filtered);
}

function resetPage() {
  currentPage = 1;
  applyFilters();
}
searchInput.addEventListener("input", resetPage);
categoryFilter.addEventListener("change", resetPage);
statusFilter.addEventListener("change", resetPage);

// ==============================
// MEDICINE STATUS LOGIC
// ==============================

function updateStockStatus(m) {
  const min = Number(m.minimum_stock ?? m.minStock ?? 0);
  const safeMin = Number.isFinite(min) ? min : 0;

  // Usable stock includes all unexpired batches.
  const usableQty = Number(m.usableStock ?? 0);

  if (usableQty <= 0) {
    m.status = "Out of Stock";
  } else if (safeMin > 0 && usableQty <= safeMin / 2) {
    m.status = "Critically Low";
  } else if (safeMin > 0 && usableQty < safeMin) {
    m.status = "Low Stock";
  } else {
    m.status = "In Stock";
  }

  m.minimum_stock = safeMin;
  m.minStock = safeMin;
  m.minReorder = safeMin;
  m.minText = `Min ${safeMin}`;

  m.progressPercent = Math.min(
    100,
    (usableQty / Math.max(safeMin * 2, usableQty, 1)) * 100,
  );

  m.progressColor =
    usableQty <= 0
      ? "fill-gray"
      : m.status === "In Stock"
        ? "fill-green"
        : "fill-red";
}

// ==============================
// ORIGINAL POPUP CONTROLS
// ==============================

const el = (id) => document.getElementById(id);

const fullMedicineId = (m) => m.idPrefix + m.idNum;

const findMedicine = (id) => medicines.find((m) => fullMedicineId(m) === id);

const popupIds = [
  "anmModalBackdrop",
  "ansModalBackdrop",
  "mvdModalBackdrop",
  "edmModalBackdrop",
  "dlmModalBackdrop",
];

function openPopup(id) {
  popupIds.forEach((key) => el(key).classList.remove("is-open"));

  el(id).classList.add("is-open");

  refreshIcons();
}

function closePopup(id) {
  el(id).classList.remove("is-open");
}

function backdropClick(e, id) {
  if (e.target === el(id)) {
    closePopup(id);
  }
}

function closeAddNewMedicineModal() {
  closePopup("anmModalBackdrop");
}
function closeAddStockModal() {
  closePopup("ansModalBackdrop");
}
function closeMedicineDossierModal() {
  closePopup("mvdModalBackdrop");
}
function closeEditMedicineModal() {
  closePopup("edmModalBackdrop");
}
function closeDeleteMedicineModal() {
  closePopup("dlmModalBackdrop");
}

function handleAnmBackdropClick(e) {
  backdropClick(e, "anmModalBackdrop");
}
function handleAnsBackdropClick(e) {
  backdropClick(e, "ansModalBackdrop");
}
function handleMvdBackdropClick(e) {
  backdropClick(e, "mvdModalBackdrop");
}
function handleEdmBackdropClick(e) {
  backdropClick(e, "edmModalBackdrop");
}
function handleDlmBackdropClick(e) {
  backdropClick(e, "dlmModalBackdrop");
}

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") {
    popupIds.forEach(closePopup);
  }
});

// ==============================
// HELPER FUNCTIONS
// ==============================

function setText(id, value) {
  const node = el(id);
  if (node) node.textContent = value;
}

function setValue(id, value) {
  const node = el(id);
  if (node) node.value = value;
}

function refreshCategoryFilter() {
  const selected = categoryFilter.value;
  const categories = new Set(medicines.map((m) => m.category));
  const options = [new Option("All Categories", "ALL")];
  for (const category of categories) {
    options.push(new Option(category, category));
  }
  categoryFilter.replaceChildren(...options);
  categoryFilter.value = categories.has(selected) ? selected : "ALL";
}

// ==============================
// INVENTORY WRITES
// ==============================

let saving = false;
async function saveInventory(method, body, closeModal, focusId = "") {
  if (saving) return;
  saving = true;
  try {
    const res = await fetch(API_URL, {
      method,
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]')
          .content,
      },
      credentials: "same-origin",
      body: JSON.stringify(body),
    });
    const payload = await res.json();
    if (!res.ok || !payload.success) {
      alert(payload.message || "Failed to save changes.");
      return;
    }
    closeModal();
    await loadMedicines(focusId);
  } catch (error) {
    console.error(error);
    alert(
      "Could not confirm the result. Refresh the page before trying again.",
    );
  } finally {
    saving = false;
  }
}

function submitMedicine(event, prefix) {
  event.preventDefault();
  const adding = prefix === "anm";
  const value = (field) => el(prefix + field).value.trim();
  const id = adding
    ? value("Id").toUpperCase()
    : fullMedicineId(editingMedicine);
  const form = value("FormType");
  const name = value("Name");
  const dosage = value("Dosage");
  const price = value("Price");
  const minimum = value("MinAlert");

  if (!/^MED-\d{3,16}$/.test(id))
    return alert("Enter a medicine ID such as MED-016.");
  if (adding && findMedicine(id)) return alert("Medicine ID already exists.");
  if (!name || !dosage || dosage === "-" || !form || !value("Category")) {
    return alert("Enter the medicine name, dosage, category and dosage form.");
  }
  if (!/^\d{1,8}(\.\d{1,2})?$/.test(price) || Number(price) <= 0) {
    return alert("Enter a positive price with up to two decimal places.");
  }
  if (!/^\d+$/.test(minimum) || Number(minimum) > 2147483647) {
    return alert("Minimum stock must be a non-negative whole number.");
  }
  const body = {
    medicine_id: id,
    medicine_name: name,
    dosage,
    category: value("Category"),
    brand_name: value("Brand"),
    dosage_form: form,
    unit_price: price,
    minimum_stock: minimum,
  };
  if (adding) body.action = "add_medicine";
  return saveInventory(
    adding ? "POST" : "PUT",
    body,
    adding ? closeAddNewMedicineModal : closeEditMedicineModal,
    id,
  );
}

function openAddNewMedicineModal() {
  el("anmForm").reset();

  const next =
    medicines.reduce((max, m) => {
      const number = /^\d+$/.test(m.idNum) ? BigInt(m.idNum) : 0n;
      return number > max ? number : max;
    }, 0n) + 1n;

  setValue("anmId", "MED-" + String(next).padStart(3, "0"));

  openPopup("anmModalBackdrop");
}

function handleAnmSubmit(event) {
  return submitMedicine(event, "anm");
}

// Add new stock
let selectedStock = null;
let editingMedicine = null;
let deletingMedicine = null;

function filterStockMedicine(query) {
  const q = query.trim().toLowerCase();

  const matches = medicines.filter(
    (m) =>
      fullMedicineId(m).toLowerCase().includes(q) ||
      m.name.toLowerCase().includes(q),
  );

  selectedStock = q
    ? matches.find((m) => fullMedicineId(m).toLowerCase() === q) ||
      (matches.length === 1 ? matches[0] : null)
    : null;

  setText(
    "ansSelectedName",
    selectedStock
      ? selectedStock.name
      : matches.length
        ? "Enter an exact medicine ID"
        : "No medicine found",
  );

  setText("ansSelectedId", selectedStock ? fullMedicineId(selectedStock) : "—");

  setText(
    "ansSelectedMeta",
    selectedStock
      ? "Brand: " +
          (selectedStock.brand || "—") +
          " • Category: " +
          selectedStock.category +
          " • Current Stock: " +
          selectedStock.stockQty
      : "Select one medicine by ID or name.",
  );

  document
    .querySelectorAll(".ans-badge-selected, .ans-check-ring")
    .forEach((badge) => {
      badge.style.visibility = selectedStock ? "visible" : "hidden";
    });
}

function openAddStockModal() {
  el("ansForm").reset();

  setValue("ansMedicineSearch", "");
  filterStockMedicine("");
  openPopup("ansModalBackdrop");
}

function isValidDate(dateString) {
  if (!dateString) return false;

  const date = new Date(dateString);

  return (
    !isNaN(date.getTime()) && date.toISOString().slice(0, 10) === dateString
  );
}

function getTodayDate() {
  const parts = new Intl.DateTimeFormat("en-GB", {
    timeZone: "Asia/Kuala_Lumpur",
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  }).formatToParts(new Date());
  const field = (type) => parts.find((p) => p.type === type).value;
  return [field("year"), field("month"), field("day")].join("-");
}

async function handleAnsSubmit(e) {
  e.preventDefault();

  // Recheck selection in case the browser filled the search field automatically.
  filterStockMedicine(el("ansMedicineSearch").value);
  if (!selectedStock) {
    alert("Select one medicine first.");
    return;
  }

  const medicineId = fullMedicineId(selectedStock);

  const batchNo = el("ansBatchNo").value.trim().toUpperCase();
  const quantityInput = el("ansQuantity").value.trim();
  const expiryDate = el("ansExpiryDate").value;
  const receivedDate = el("ansReceivedDate").value;

  // Required fields
  if (!batchNo || !quantityInput || !expiryDate || !receivedDate) {
    alert("Please complete all required stock information.");
    return;
  }

  // Batch Number format
  if (!/^[A-Z0-9-]+$/.test(batchNo)) {
    alert("Batch Number can only contain letters, numbers and hyphens.");
    return;
  }

  // A batch number belongs to just one batch across all medicines.
  if (!/[A-Z0-9]/.test(batchNo))
    return alert("Include at least one letter or digit.");
  if (
    medicines.some((m) =>
      m.batches.some(
        (batch) => batch.batch_number.trim().toUpperCase() === batchNo,
      ),
    )
  ) {
    alert("This batch number is already registered. Use a different number.");
    return;
  }

  // Stock Quantity
  const quantity = Number(quantityInput);

  if (!/^\d+$/.test(quantityInput) || quantity <= 0 || quantity > 2147483647) {
    alert("Stock Quantity must be a whole number greater than 0.");
    return;
  }

  // Date format
  if (!isValidDate(expiryDate) || !isValidDate(receivedDate)) {
    alert("Please enter valid dates.");
    return;
  }

  const today = getTodayDate();

  // Expiry Date cannot be in the past
  if (expiryDate < today) {
    alert("Expiry Date cannot be in the past.");
    return;
  }

  // Received Date cannot be in the future
  if (receivedDate > today) {
    alert("Stock Received Date cannot be in the future.");
    return;
  }

  // Expiry Date must be later than Received Date
  if (expiryDate <= receivedDate) {
    alert("Expiry Date must be later than Stock Received Date.");
    return;
  }

  const body = {
    action: "add_stock",
    medicine_id: medicineId,
    batch_number: batchNo,
    stock_quantity: quantity,
    expiry_date: expiryDate,
    date_received: receivedDate,
  };

  await saveInventory("POST", body, closeAddStockModal, medicineId);
}

function viewMedicine(id) {
  const m = findMedicine(id);
  if (!m) return;
  setText("mvdMedName", m.name);
  setText("mvdBrandPill", m.brand || "—");
  const container = el("mvdBatchDetails");
  const batchList = m.batches;
  openPopup("mvdModalBackdrop");
  if (!batchList.length) {
    container.innerHTML =
      '<div class="mvd-empty">No batch records available.</div>';
    return;
  }
  container.innerHTML = batchList
    .map((b) => {
      const batchNo = escapeHTML(b.batch_number || b.batch || "—");
      const qty = escapeHTML(b.quantity ?? b.stock_quantity ?? 0);

      const received = escapeHTML(
        b.date_received ? formatDateMY(b.date_received) : "—",
      );

      const expiry = escapeHTML(
        b.expiry_date ? formatDateMY(b.expiry_date) : "—",
      );

      const status = b.batch_status;

      return `
        <div class="mvd-batch-card">

          <div class="mvd-batch-row">
            <span class="mvd-batch-label">Batch Number:</span>
            <span class="mvd-batch-code">(${batchNo})</span>
          </div>

          <div class="mvd-batch-row">
            <span class="mvd-batch-label">Quantity:</span>
            <span class="mvd-batch-val">${qty}</span>
          </div>

          <div class="mvd-batch-row">
            <span class="mvd-batch-label">Date Received:</span>
            <span class="mvd-batch-val">${received}</span>
          </div>

          <div class="mvd-batch-row">
            <span class="mvd-batch-label">Expiry Date:</span>
            <span class="mvd-batch-val">${expiry}</span>
          </div>

          <div class="mvd-batch-row">
            <span class="mvd-batch-label">Status:</span>
            ${getBatchStatusBadge(status)}
          </div>

        </div>
      `;
    })
    .join("");
}

// ==============================
// EDIT MEDICINE
// ==============================

function editMedicine(id) {
  const m = findMedicine(id);

  if (!m) return;

  editingMedicine = m;

  el("edmForm").reset();
  setText("edmHeaderIdText", id);
  setValue("edmId", id);
  setValue("edmName", m.medicineName);
  setValue("edmDosage", m.dosage);
  const category = el("edmCategory");
  if (![...category.options].some((o) => o.value === m.category)) {
    category.add(new Option(m.category, m.category));
  }
  category.value = m.category;
  setValue("edmBrand", m.brand);
  // Preserve an older dosage form when editing another field.
  const forms = el("edmFormType");
  forms.querySelector("option[data-legacy]")?.remove();
  if (m.form && ![...forms.options].some((option) => option.value === m.form)) {
    const previous = new Option(m.form, m.form);
    previous.dataset.legacy = "true";
    forms.add(previous);
  }
  forms.value = m.form;
  setValue("edmMinAlert", m.minReorder);
  setValue("edmPrice", m.price);
  openPopup("edmModalBackdrop");
}

function handleEdmSubmit(event) {
  return submitMedicine(event, "edm");
}

// Delete medicine
function deleteMedicine(id) {
  deletingMedicine = findMedicine(id);

  if (!deletingMedicine) return;

  setText("dlmMedName", deletingMedicine.name);

  setText("dlmMedId", id);

  setText("dlmMedSub", deletingMedicine.brandForm);

  openPopup("dlmModalBackdrop");
}

function confirmDeleteMedicine() {
  if (!deletingMedicine) return;
  return saveInventory(
    "DELETE",
    {
      medicine_id: fullMedicineId(deletingMedicine),
    },
    closeDeleteMedicineModal,
  );
}

// ==============================
// INITIAL LOAD
// ==============================

loadMedicines();

// ==============================
// LIVE DATE & TIME
// ==============================

function updateDateTime() {
  const dateTime = document.getElementById("dateTime");

  if (!dateTime) return;

  const now = new Date();

  const options = {
    day: "2-digit",
    month: "2-digit",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    timeZone: "Asia/Kuala_Lumpur",
    hour12: true,
  };

  dateTime.textContent = now
    .toLocaleString("en-MY", options)
    .replace(/\b(am|pm)\b/gi, (match) => match.toUpperCase());
}

updateDateTime();

setInterval(updateDateTime, 1000);
