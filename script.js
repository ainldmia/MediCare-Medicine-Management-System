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

window.medicines = medicines;

const tableBody = document.getElementById("medicineTableBody");
const searchInput = document.getElementById("searchInput");
const categoryFilter = document.getElementById("categoryFilter");
const statusFilter = document.getElementById("statusFilter");
const showingRange = document.getElementById("showingRange");

function refreshIcons() {
  if (window.lucide && typeof window.lucide.createIcons === "function") {
    window.lucide.createIcons();
  }
}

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
      return `<span class="status-badge">${status}</span>`;
  }
}

function renderTable(data) {
  if (!tableBody) return;
  tableBody.innerHTML = "";

  if (data.length === 0) {
    tableBody.innerHTML = `
      <tr>
        <td colspan="8" style="text-align:center; padding: 32px; color: #94a3b8;">
          No medicines match your current search or filter criteria.
        </td>
      </tr>
    `;
    if (showingRange) showingRange.textContent = "0";
    return;
  }

  if (showingRange) showingRange.textContent = `1 to ${data.length}`;

  data.forEach((med) => {
    const fullId = `${med.idPrefix}${med.idNum}`;
    const tr = document.createElement("tr");

    tr.innerHTML = `
      <td class="col-id">
        <span class="item-id-text">${med.idPrefix}<br>${med.idNum}</span>
      </td>
      <td>
        <div class="med-title">${med.name}</div>
        <div class="med-sub">${med.brandForm}</div>
      </td>
      <td>
        <span class="category-pill">${med.category}</span>
      </td>
      <td class="stock-cell">
        <div class="stock-header">
          <div class="stock-qty">${med.stockQty} <span>${med.stockUnit}</span></div>
          ${med.minText ? `<span class="stock-min">${med.minText}</span>` : ""}
        </div>
        <div class="progress-track">
          <div class="progress-fill ${med.progressColor}" style="width: ${med.progressPercent}%;"></div>
        </div>
      </td>
      <td class="col-price">
        <span class="price-rm">RM</span><span class="price-val">${med.price}</span>
      </td>
      <td class="col-batch">
        <div class="expiry-date">${med.expiry}</div>
        <div class="batch-code">${med.batch}</div>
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
  const query = (searchInput ? searchInput.value : "").toLowerCase().trim();
  const selectedCategory = categoryFilter ? categoryFilter.value : "ALL";
  const selectedStatus = statusFilter ? statusFilter.value : "ALL";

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

if (searchInput) searchInput.addEventListener("input", applyFilters);
if (categoryFilter) categoryFilter.addEventListener("change", applyFilters);
if (statusFilter) statusFilter.addEventListener("change", applyFilters);

const themeToggle = document.getElementById("themeToggle");
if (themeToggle) {
  themeToggle.addEventListener("click", () => {
    document.body.classList.toggle("dark-mode");
  });
}

const modalOverlay = document.getElementById("modalOverlay");
const modalTitle = document.getElementById("modalTitle");
const modalBody = document.getElementById("modalBody");

function viewMedicine(fullId) {
  const med = medicines.find((m) => `${m.idPrefix}${m.idNum}` === fullId);
  if (!med) return;

  const parts = (med.brandForm || "").split("•").map((s) => s.trim());
  const brandName = parts[0] || med.brand || "-";
  const dosageForm = parts[1] || med.dosageForm || "-";

  const backdrop = document.getElementById("mvdModalBackdrop");
  if (!backdrop) return;

  document.getElementById("mvdMedName").textContent = med.name;
  document.getElementById("mvdBrandPill").textContent = brandName;
  document.getElementById("mvdBatchId").textContent = med.batch || "1";
  document.getElementById("mvdDosageForm").textContent = dosageForm;
  document.getElementById("mvdReceivedDate").textContent =
    med.receivedDate || med.expiry || "-";

  backdrop.classList.add("is-open");
  refreshIcons();
}

function closeMedicineDossierModal() {
  const backdrop = document.getElementById("mvdModalBackdrop");
  if (backdrop) backdrop.classList.remove("is-open");
}

function handleMvdBackdropClick(event) {
  if (event.target && event.target.id === "mvdModalBackdrop") {
    closeMedicineDossierModal();
  }
}

let editingMedicineFullId = null;

function editMedicine(fullId) {
  const med = medicines.find((m) => `${m.idPrefix}${m.idNum}` === fullId);
  if (!med) return;

  const backdrop = document.getElementById("edmModalBackdrop");
  if (!backdrop) return;

  editingMedicineFullId = fullId;
  const parts = (med.brandForm || "").split("•").map((s) => s.trim());

  document.getElementById("edmHeaderIdText").textContent = fullId;
  document.getElementById("edmId").value = fullId;
  document.getElementById("edmName").value = med.name || "";
  document.getElementById("edmCategory").value = med.category || "";
  document.getElementById("edmBrand").value = med.brand || parts[0] || "";
  document.getElementById("edmFormType").value =
    med.dosageForm || parts[1] || "Tablet";
  document.getElementById("edmMinAlert").value =
    med.minAlert ?? med.minStock ?? 30;
  document.getElementById("edmPrice").value = med.price ?? "";

  backdrop.classList.add("is-open");
  refreshIcons();
}

function closeEditMedicineModal() {
  const backdrop = document.getElementById("edmModalBackdrop");
  if (backdrop) backdrop.classList.remove("is-open");
  editingMedicineFullId = null;
}

function handleEdmBackdropClick(event) {
  if (event.target && event.target.id === "edmModalBackdrop") {
    closeEditMedicineModal();
  }
}

function handleEdmSubmit(event) {
  event.preventDefault();
  if (!editingMedicineFullId) return;

  const med = medicines.find(
    (m) => `${m.idPrefix}${m.idNum}` === editingMedicineFullId,
  );
  if (!med) return;

  const updatedId = document.getElementById("edmId").value.trim();
  const updatedName = document.getElementById("edmName").value.trim();
  const updatedCategory = document.getElementById("edmCategory").value.trim();
  const updatedBrand = document.getElementById("edmBrand").value.trim();
  const updatedForm = document.getElementById("edmFormType").value.trim();
  const updatedMinAlert = Number(
    document.getElementById("edmMinAlert").value || 0,
  );
  const updatedPrice = Number(
    document.getElementById("edmPrice").value || 0,
  ).toFixed(2);

  med.name = updatedName;
  med.category = updatedCategory;
  med.brand = updatedBrand;
  med.dosageForm = updatedForm;
  med.brandForm = updatedBrand
    ? `${updatedBrand} • ${updatedForm}`
    : updatedForm;
  med.minAlert = updatedMinAlert;
  med.minText = updatedMinAlert > 0 ? `Min ${updatedMinAlert}` : "";
  med.price = updatedPrice;

  if (updatedId.includes("-")) {
    const idx = updatedId.lastIndexOf("-") + 1;
    med.idPrefix = updatedId.slice(0, idx);
    med.idNum = updatedId.slice(idx);
  }

  closeEditMedicineModal();
  applyFilters();
}

function openAddModal(type) {
  if (!modalOverlay || !modalTitle || !modalBody) return;
  modalTitle.textContent =
    type === "medicine" ? "Add New Medicine" : "Add New Stock";
  modalBody.innerHTML = `<p>Ready to register a new <strong>${type}</strong> entry into MediCare Inventory.</p>`;
  modalOverlay.classList.remove("hidden");
  refreshIcons();
}

function closeModal() {
  if (modalOverlay) modalOverlay.classList.add("hidden");
}

if (modalOverlay) {
  modalOverlay.addEventListener("click", (e) => {
    if (e.target === modalOverlay) closeModal();
  });
}

let deletingMedicineFullId = null;

function deleteMedicine(fullId) {
  const med = medicines.find((m) => `${m.idPrefix}${m.idNum}` === fullId);
  if (!med) return;

  const backdrop = document.getElementById("dlmModalBackdrop");
  if (!backdrop) return;

  deletingMedicineFullId = fullId;
  document.getElementById("dlmMedName").textContent = med.name || "";
  document.getElementById("dlmMedId").textContent = fullId;
  document.getElementById("dlmMedSub").textContent =
    med.brandForm || med.category || "";

  backdrop.classList.add("is-open");
  refreshIcons();
}

function closeDeleteMedicineModal() {
  const backdrop = document.getElementById("dlmModalBackdrop");
  if (backdrop) backdrop.classList.remove("is-open");
  deletingMedicineFullId = null;
}

function handleDlmBackdropClick(event) {
  if (event.target && event.target.id === "dlmModalBackdrop") {
    closeDeleteMedicineModal();
  }
}

function confirmDeleteMedicine() {
  if (!deletingMedicineFullId) return;

  medicines = medicines.filter(
    (m) => `${m.idPrefix}${m.idNum}` !== deletingMedicineFullId,
  );
  window.medicines = medicines;

  closeDeleteMedicineModal();
  applyFilters();
}

/* =========================================
   ADD NEW MEDICINE MODAL CONTROLLERS
   ========================================= */
function openAddNewMedicineModal() {
  const backdrop = document.getElementById("anmModalBackdrop");
  if (!backdrop) return;
  backdrop.classList.add("is-open");
  refreshIcons();
}

function closeAddNewMedicineModal() {
  const backdrop = document.getElementById("anmModalBackdrop");
  if (backdrop) backdrop.classList.remove("is-open");
}

function handleAnmBackdropClick(event) {
  if (event.target && event.target.id === "anmModalBackdrop") {
    closeAddNewMedicineModal();
  }
}

function handleAnmSubmit(event) {
  event.preventDefault();
  closeAddNewMedicineModal();
}

/* =========================================
   ADD NEW STOCK MODAL CONTROLLERS
   ========================================= */
let activeStockMed = null;

function formatStockMeta(med) {
  const fullId = `${med.idPrefix}${med.idNum}`;
  const brand = (med.brandForm || "").split("•")[0].trim() || med.brand || "-";
  return {
    fullId,
    brand,
    metaHTML: `Brand: ${brand} &bull; Category: ${med.category} &bull; Current Stock: ${med.stockQty} ${med.stockUnit || "units"}`,
  };
}

function selectStockMedicine(med) {
  if (!med) return;
  activeStockMed = med;
  const info = formatStockMeta(med);

  const nameEl = document.getElementById("ansSelectedName");
  const idEl = document.getElementById("ansSelectedId");
  const metaEl = document.getElementById("ansSelectedMeta");

  if (nameEl) nameEl.textContent = med.name;
  if (idEl) idEl.textContent = info.fullId;
  if (metaEl) metaEl.innerHTML = info.metaHTML;
}

function openAddStockModal() {
  const backdrop = document.getElementById("ansModalBackdrop");
  if (!backdrop) return;

  const form = document.getElementById("ansForm");
  if (form) form.reset();

  const ansSearch = document.getElementById("ansMedicineSearch");
  if (ansSearch) ansSearch.value = "";

  selectStockMedicine(medicines[0]);
  backdrop.classList.add("is-open");
  refreshIcons();
}

function closeAddStockModal() {
  const backdrop = document.getElementById("ansModalBackdrop");
  if (backdrop) backdrop.classList.remove("is-open");
}

function handleAnsBackdropClick(event) {
  if (event.target && event.target.id === "ansModalBackdrop") {
    closeAddStockModal();
  }
}

function filterStockMedicine(query) {
  const q = (query || "").trim().toLowerCase();
  if (!q) {
    selectStockMedicine(medicines[0]);
    return;
  }

  const found = medicines.find((m) => {
    const fullId = `${m.idPrefix}${m.idNum}`.toLowerCase();
    return (
      m.name.toLowerCase().includes(q) ||
      fullId.includes(q) ||
      (m.brandForm || "").toLowerCase().includes(q)
    );
  });

  if (found) {
    selectStockMedicine(found);
  }
}

function handleAnsSubmit(event) {
  event.preventDefault();

  const batchNo = document
    .getElementById("ansBatchNo")
    .value.trim()
    .toUpperCase();
  const expiryDate = document.getElementById("ansExpiryDate").value;
  const qty = Number(document.getElementById("ansQuantity").value || 0);

  if (activeStockMed && qty > 0) {
    activeStockMed.stockQty = Number(activeStockMed.stockQty || 0) + qty;
    if (batchNo) activeStockMed.batch = batchNo;
    if (expiryDate) {
      const [y, mth, d] = expiryDate.split("-");
      if (y && mth && d) {
        activeStockMed.expiry = `${d}/${mth}/${y}`;
      }
    }
    applyFilters();
  }

  closeAddStockModal();
}

renderTable(medicines);
