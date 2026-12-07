let medicines = [
  {
    idPrefix: "MED-",
    idNum: "001",
    name: "Paracetamol 500mg",
    brandForm: "Panadol ActiFast • Tablet",
    category: "Analgesic",
    stockQty: 240,
    stockUnit: "tabs",
    minText: "",
    progressPercent: 78,
    progressColor: "fill-green",
    price: "14.50",
    expiry: "20/05/2027",
    batch: "PAN001",
    status: "In Stock",
  },
  {
    idPrefix: "MED-",
    idNum: "002",
    name: "Gaviscon Double Action 500mg / 213mg",
    brandForm: "Gaviscon • Liquid",
    category: "Gastrointestinal",
    stockQty: 112,
    stockUnit: "units",
    minText: "",
    progressPercent: 56,
    progressColor: "fill-green",
    price: "21.00",
    expiry: "10/02/2027",
    batch: "GAV001",
    status: "Nearing Expiry",
  },
  {
    idPrefix: "MED-",
    idNum: "003",
    name: "Amoxicillin 500mg",
    brandForm: "Amoxil • Capsule",
    category: "Antibiotic",
    stockQty: 35,
    stockUnit: "caps",
    minText: "Min 50",
    progressPercent: 35,
    progressColor: "fill-red",
    price: "12.00",
    expiry: "15/06/2027",
    batch: "AMX001",
    status: "Low Stock",
  },
  {
    idPrefix: "MED-",
    idNum: "004",
    name: "Cetirizine 10mg",
    brandForm: "Zyrtec • Tablet",
    category: "Antihistamine",
    stockQty: 23,
    stockUnit: "tabs",
    minText: "Min 30",
    progressPercent: 26,
    progressColor: "fill-red",
    price: "16.50",
    expiry: "18/07/2027",
    batch: "CET001",
    status: "Low Stock",
  },
  {
    idPrefix: "MED-",
    idNum: "005",
    name: "Omeprazole 20mg",
    brandForm: "Losec • Capsule",
    category: "Gastrointestinal",
    stockQty: 180,
    stockUnit: "caps",
    minText: "",
    progressPercent: 72,
    progressColor: "fill-green",
    price: "18.00",
    expiry: "25/04/2027",
    batch: "OME001",
    status: "In Stock",
  },
  {
    idPrefix: "MED-",
    idNum: "006",
    name: "Salbutamol 100mcg",
    brandForm: "Ventolin • Inhaler",
    category: "Respiratory",
    stockQty: 8,
    stockUnit: "units",
    minText: "Min 20",
    progressPercent: 14,
    progressColor: "fill-red",
    price: "24.50",
    expiry: "25/02/2027",
    batch: "SAL001",
    status: "Critically Low",
  },
  {
    idPrefix: "MED-",
    idNum: "007",
    name: "Metformin 500mg",
    brandForm: "Glucophage • Tablet",
    category: "Antidiabetic",
    stockQty: 0,
    stockUnit: "tabs",
    minText: "",
    progressPercent: 0,
    progressColor: "fill-gray",
    price: "5.50",
    expiry: "15/03/2028",
    batch: "MET001",
    status: "Out of Stock",
  },
  {
    idPrefix: "MED-",
    idNum: "008",
    name: "Difflam Forte Throat",
    brandForm: "Difflam • Spray",
    category: "ENT & Oral Care",
    stockQty: 195,
    stockUnit: "units",
    minText: "",
    progressPercent: 75,
    progressColor: "fill-green",
    price: "26.00",
    expiry: "30/01/2027",
    batch: "DIF001",
    status: "In Stock",
  },
];

// ==============================
// LUCIDE ICONS
// ==============================

function refreshIcons() {
  if (window.lucide) {
    window.lucide.createIcons();
  }
}

const tableBody = document.getElementById("medicineTableBody");
const searchInput = document.getElementById("searchInput");
const categoryFilter = document.getElementById("categoryFilter");
const statusFilter = document.getElementById("statusFilter");
const showingRange = document.getElementById("showingRange");
const totalMedicines = document.getElementById("totalMedicines");

function getStatusBadgeHTML(status) {
  switch (status) {
    case "In Stock":
      return `<span class="status-badge badge-instock">In Stock</span>`;
    case "Nearing Expiry":
      return `<span class="status-badge badge-nearing"><i data-lucide="hourglass"></i><span>Nearing<br>Expiry</span></span>`;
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

function escapeHTML(value) {
  return String(value ?? "").replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );
}
function renderTable(data) {
  tableBody.innerHTML = "";
  totalMedicines.textContent = data.length.toLocaleString("en-MY");

  if (data.length === 0) {
    tableBody.innerHTML = `
      <tr>
        <td colspan="8" style="text-align:center; padding: 32px; color: #94a3b8;">
          No medicines match your current search or filter criteria.
        </td>
      </tr>
    `;
    showingRange.textContent = "0";
    return;
  }

  showingRange.textContent = `1 to ${data.length}`;

  data.forEach((med) => {
    const fullId = `${med.idPrefix}${med.idNum}`;
    const tr = document.createElement("tr");

    tr.innerHTML = `
      <td class="col-id">
        <span class="item-id-text">${escapeHTML(med.idPrefix)}<br>${escapeHTML(med.idNum)}</span>
      </td>
      <td>
        <div class="med-title">${escapeHTML(med.name)}</div>
        <div class="med-sub">${escapeHTML(med.brandForm)}</div>
      </td>
      <td>
        <span class="category-pill">${escapeHTML(med.category)}</span>
      </td>
      <td class="stock-cell">
        <div class="stock-header">
          <div class="stock-qty">${escapeHTML(med.stockQty)} <span>${escapeHTML(med.stockUnit)}</span></div>
          ${med.minText ? `<span class="stock-min">${escapeHTML(med.minText)}</span>` : ""}
        </div>
        <div class="progress-track">
          <div class="progress-fill ${med.progressColor}" style="width: ${med.progressPercent}%;"></div>
        </div>
      </td>
      <td class="col-price">
        <span class="price-rm">RM</span><span class="price-val">${escapeHTML(med.price)}</span>
      </td>
      <td class="col-batch">
        <div class="expiry-date">${escapeHTML(med.expiry)}</div>
        <div class="batch-code">${escapeHTML(med.batch)}</div>
      </td>
      <td class="col-status">
        ${getStatusBadgeHTML(med.status)}
      </td>
      <td class="col-actions">
        <div class="action-group">
          <button class="icon-btn" type="button" title="View Details" onclick="viewMedicine('${fullId}')">
            <i data-lucide="eye"></i>
          </button>
          <button class="icon-btn" type="button" title="Edit Medicine" onclick="editMedicine('${fullId}')">
            <i data-lucide="pencil"></i>
          </button>
          <button class="icon-btn delete" type="button" title="Delete Medicine" onclick="deleteMedicine('${fullId}')">
            <i data-lucide="trash-2"></i>
          </button>
        </div>
      </td>
    `;
    tableBody.appendChild(tr);
  });

  refreshIcons();
}

function applyFilters() {
  const query = searchInput.value.toLowerCase().trim();
  const selectedCategory = categoryFilter.value;
  const selectedStatus = statusFilter.value;

  const filtered = medicines.filter((med) => {
    const fullId = `${med.idPrefix}${med.idNum}`.toLowerCase();
    const matchesQuery =
      med.name.toLowerCase().includes(query) ||
      med.brandForm.toLowerCase().includes(query) ||
      fullId.includes(query) ||
      med.batch.toLowerCase().includes(query);

    const matchesCategory =
      selectedCategory === "ALL" || med.category === selectedCategory;

    const matchesStatus =
      selectedStatus === "ALL" || med.status === selectedStatus;

    return matchesQuery && matchesCategory && matchesStatus;
  });

  renderTable(filtered);
}

searchInput.addEventListener("input", applyFilters);
categoryFilter.addEventListener("change", applyFilters);
statusFilter.addEventListener("change", applyFilters);

// Original popup controls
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
  if (e.target === el(id)) closePopup(id);
}
function closeModal() {
  el("modalOverlay").classList.add("hidden");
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
  if (e.key === "Escape") popupIds.forEach(closePopup);
});
function setText(id, value) {
  el(id).textContent = value;
}
function setValue(id, value) {
  el(id).value = value;
}
function validId(id) {
  return /^MED-\d+$/.test(id);
}
function splitBrand(m) {
  return m.brandForm.split(" • ");
}
function addCategory(category) {
  if (![...categoryFilter.options].some((o) => o.value === category))
    categoryFilter.add(new Option(category, category));
}
function openAddNewMedicineModal() {
  el("anmForm").reset();
  const next = Math.max(0, ...medicines.map((m) => Number(m.idNum) || 0)) + 1;
  setValue("anmId", "MED-" + String(next).padStart(3, "0"));
  openPopup("anmModalBackdrop");
}
function handleAnmSubmit(e) {
  e.preventDefault();
  const id = el("anmId").value.trim().toUpperCase();
  if (!validId(id) || findMedicine(id)) {
    alert("Enter a unique Medicine ID, e.g. MED-009.");
    return;
  }
  const category = el("anmCategory").value.trim();
  const form = el("anmFormType").value.trim();
  medicines.push({
    idPrefix: "MED-",
    idNum: id.slice(4),
    name: el("anmName").value.trim(),
    brandForm: (el("anmBrand").value.trim() || "—") + " • " + form,
    category,
    stockQty: 0,
    stockUnit:
      form.toLowerCase() === "tablet"
        ? "tabs"
        : form.toLowerCase() === "capsule"
          ? "caps"
          : "units",
    minText: "",
    minReorder: Number(el("anmMinAlert").value),
    progressPercent: 0,
    progressColor: "fill-gray",
    price: Number(el("anmPrice").value).toFixed(2),
    expiry: "—",
    batch: "—",
    status: "Out of Stock",
  });
  addCategory(category);
  closeAddNewMedicineModal();
  applyFilters();
}
let selectedStock = null,
  editingMedicine = null,
  deletingMedicine = null;
function filterStockMedicine(query) {
  const q = query.trim().toLowerCase();
  const matches = medicines.filter(
    (m) =>
      fullMedicineId(m).toLowerCase().includes(q) ||
      m.name.toLowerCase().includes(q),
  );
  selectedStock = matches.length === 1 ? matches[0] : null;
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
          splitBrand(selectedStock)[0] +
          " • Category: " +
          selectedStock.category +
          " • Current Stock: " +
          selectedStock.stockQty
      : "Select one medicine by ID or name.",
  );
  document.querySelector(".ans-badge-selected").style.visibility = selectedStock
    ? "visible"
    : "hidden";
}
function openAddStockModal() {
  el("ansForm").reset();
  setValue(
    "ansMedicineSearch",
    medicines.length ? fullMedicineId(medicines[0]) : "",
  );
  filterStockMedicine(el("ansMedicineSearch").value);
  openPopup("ansModalBackdrop");
}
function handleAnsSubmit(e) {
  e.preventDefault();
  if (!selectedStock) {
    alert("Select one medicine first.");
    return;
  }
  // The demo table represents one batch per medicine; do not overwrite an existing batch.
  const batch = el("ansBatchNo").value.trim();
  if (selectedStock.batch !== "—" && selectedStock.batch !== batch) {
    alert(
      "Multiple batches require the database integration. Use the existing batch for this demo.",
    );
    return;
  }
  const expiry = el("ansExpiryDate").value.split("-").reverse().join("/");
  if (selectedStock.batch !== "—" && selectedStock.expiry !== expiry) {
    alert("Expiry date must match the existing batch.");
    return;
  }
  selectedStock.stockQty += Number(el("ansQuantity").value);
  selectedStock.batch = batch;
  selectedStock.expiry = expiry;
  selectedStock.receivedDate = el("ansReceivedDate")
    .value.split("-")
    .reverse()
    .join("/");
  updateStockStatus(selectedStock);
  closeAddStockModal();
  applyFilters();
}
function updateStockStatus(m) {
  const min = m.minReorder ?? (Number(m.minText.replace("Min ", "")) || 0);
  const qty = m.stockQty;
  m.status =
    qty === 0
      ? "Out of Stock"
      : min && qty <= min / 2
        ? "Critically Low"
        : min && qty < min
          ? "Low Stock"
          : "In Stock";
  const parts = m.expiry.split("/");
  if (m.status === "In Stock" && parts.length === 3) {
    const days =
      (new Date(+parts[2], +parts[1] - 1, +parts[0]) - new Date()) / 86400000;
    if (days >= 0 && days <= 90) m.status = "Nearing Expiry";
  }
  m.minText = min && qty < min ? "Min " + min : "";
  m.progressPercent = Math.min(100, (qty / Math.max(min * 2, qty, 1)) * 100);
  m.progressColor =
    qty === 0 ? "fill-gray" : min && qty < min ? "fill-red" : "fill-green";
}
function viewMedicine(id) {
  const m = findMedicine(id);
  if (!m) return;
  const [brand, form] = splitBrand(m);
  setText("mvdMedName", m.name);
  setText("mvdBrandPill", brand);
  setText("mvdBatchId", m.batch);
  setText("mvdDosageForm", form || "—");
  setText("mvdReceivedDate", m.receivedDate || "Not recorded");
  openPopup("mvdModalBackdrop");
}
function editMedicine(id) {
  const m = findMedicine(id);
  if (!m) return;
  editingMedicine = m;
  const [brand, form] = splitBrand(m);
  setText("edmHeaderIdText", id);
  setValue("edmId", id);
  el("edmId").readOnly = true;
  setValue("edmName", m.name);
  setValue("edmCategory", m.category);
  setValue("edmBrand", brand === "—" ? "" : brand);
  setValue("edmFormType", form || "");
  setValue(
    "edmMinAlert",
    m.minReorder ?? (Number(m.minText.replace("Min ", "")) || ""),
  );
  setValue("edmPrice", m.price);
  openPopup("edmModalBackdrop");
}
function handleEdmSubmit(e) {
  e.preventDefault();
  if (!editingMedicine) return;
  const m = editingMedicine;
  m.name = el("edmName").value.trim();
  m.category = el("edmCategory").value.trim();
  m.brandForm =
    (el("edmBrand").value.trim() || "—") +
    " • " +
    el("edmFormType").value.trim();
  m.price = Number(el("edmPrice").value).toFixed(2);
  if (el("edmMinAlert").value !== "") {
    const min = Number(el("edmMinAlert").value);
    if (
      min !== (m.minReorder ?? (Number(m.minText.replace("Min ", "")) || 0))
    ) {
      m.minReorder = min;
      updateStockStatus(m);
    }
  }
  addCategory(m.category);
  closeEditMedicineModal();
  applyFilters();
}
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
  medicines = medicines.filter((m) => m !== deletingMedicine);
  deletingMedicine = null;
  closeDeleteMedicineModal();
  applyFilters();
}
renderTable(medicines);
// ==============================
// LIVE DATE & TIME
// ==============================

function updateDateTime() {
  const dateTime = document.getElementById("dateTime");
  if (!dateTime) return;
  const now = new Date();
  const options = {
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    hour12: true,
  };

  dateTime.textContent = now
    .toLocaleString("en-MY", options)
    .replace(/\b(am|pm)\b/gi, (match) => match.toUpperCase());
}

updateDateTime();
setInterval(updateDateTime, 1000);
