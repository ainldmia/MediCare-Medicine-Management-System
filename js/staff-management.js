// ==============================
// STAFF DATA FROM DATABASE
// ==============================

// Retrieve CSRF token
const csrfToken = document.querySelector(
    'meta[name="csrf-token"]'
).content;

let staffData = [];

// Retrieve staff records from API
async function loadStaffData() {

    try {

        const response = await fetch("api/staff-api.php", {
            method: "GET",
            cache: "no-store"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || "Unable to retrieve staff records."
            );
        }

        staffData = result.data;

        filterStaff();

    } catch (error) {

        console.error("Staff API Error:", error);

        document.getElementById("staffTableBody").innerHTML = `
            <tr>
                <td colspan="7" class="no-records">
                    Unable to load staff records.
                </td>
            </tr>
        `;

        document.getElementById("recordCount").textContent =
            "Displaying 0 of 0 pharmacy personnel records";
    }
}

// ==============================
// PAGINATION VARIABLES
// ==============================

let currentStaffPage = 1;
const staffPerPage = 10;

// ==============================
// ESCAPE HTML FOR SECURITY
// ==============================

function escapeHTML(value) {
    return String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

// FORMAT CREATED ON DATE & TIME

function formatStaffDate(value) {

    const date = new Date(String(value).replace(" ", "T"));

    if (isNaN(date.getTime())) return escapeHTML(value);

    const formattedDate = date.toLocaleDateString("en-GB", {
        day: "2-digit",
        month: "2-digit",
        year: "numeric"
    });

    const formattedTime = date.toLocaleTimeString("en-US", {
    hour: "2-digit",
    minute: "2-digit",
    hour12: true
});

    return `
        <span>${formattedDate}</span>
        <span>${formattedTime}</span>
    `;
}

// FORMAT STAFF DOSSIER DATE & TIME

function formatDossierDate(value) {
    if (!value) return "Not available";

    const date = new Date(String(value).replace(" ", "T"));
    if (isNaN(date.getTime())) return value;

    const formattedDate = date.toLocaleDateString("en-GB", {
        day: "2-digit",
        month: "2-digit",
        year: "numeric"
    });

    const formattedTime = date.toLocaleTimeString("en-US", {
        hour: "2-digit",
        minute: "2-digit",
        hour12: true
    });

    return formattedDate + ", " + formattedTime;
}

// DISPLAY STAFF RECORDS

function renderStaffTable(records = staffData) {

   const tableBody = document.getElementById("staffTableBody");
    tableBody.innerHTML = "";

    // Calculate total pages
    const totalPages = Math.max(
        1,
        Math.ceil(records.length / staffPerPage)
    );

    // Prevent invalid page number
    currentStaffPage = Math.max(
        1,
        Math.min(currentStaffPage, totalPages)
    );

    // Calculate records for current page
    const startIndex = (currentStaffPage - 1) * staffPerPage;
    const endIndex = startIndex + staffPerPage;
    const paginatedRecords = records.slice(
        startIndex,
        endIndex
    );

    paginatedRecords.forEach(function (staff) {

        // Generate avatar initials
        const initials = staff.full_name
            .split(" ")
            .map(name => name.charAt(0))
            .slice(0, 2)
            .join("");

        // Role class
        const roleClass = staff.role === "Pharmacy Admin"
            ? "admin"
            : "staff";

        // Status class
        const statusClass = staff.status.toLowerCase();

        // Display staff record
        tableBody.innerHTML += `
            <tr>

                <td>
                    <span class="staff-id ${roleClass} ${statusClass}">
                        ${escapeHTML(staff.staff_id)}
                    </span>
                </td>

                <td>
                    <div class="staff-name">

                       <div class="staff-avatar ${roleClass}">
                            ${escapeHTML(initials)}
                        </div>

                        <span>${escapeHTML(staff.full_name)}</span>

                    </div>
                </td>

                <td>@${escapeHTML(staff.username)}</td>

                <td>
                    <span class="role-badge ${roleClass}">

                        <i data-lucide="${roleClass === "admin"
                            ? "badge-check"
                            : "cross"}"></i>

                        <span>${staff.role}</span>

                    </span>
                </td>

                <td>
                    <span class="staff-status ${statusClass}">
                        ● ${staff.status}
                    </span>
                </td>

                <td class="staff-created ${statusClass}">
                    ${formatStaffDate(staff.created_at)}
                </td>

                <td>
                  <div class="staff-actions">

                    <!-- View Staff -->
                    <button type="button"
                        class="action-btn view-staff-btn"
                        data-id="${escapeHTML(staff.staff_id)}"
                        title="View Staff"
                        aria-label="View Staff">

                        <svg viewBox="0 0 24 24">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>

                    </button>

                   <!-- Edit Staff -->
                    <button type="button"
                        class="action-btn edit-staff-btn"
                        data-id="${escapeHTML(staff.staff_id)}"
                        title="Edit Staff"
                        aria-label="Edit Staff">

                        <svg viewBox="0 0 24 24">
                            <path d="M12 20H4V4h12"/>
                            <path d="m16 3 5 5-10 10-5 1 1-5z"/>
                        </svg>

                    </button>

                    <!-- Activate / Deactivate -->
                    <button type="button"
                        class="action-btn toggle-status-btn ${staff.status === "Inactive" ? "activate" : ""}"
                        data-id="${escapeHTML(staff.staff_id)}"
                        title="${staff.status === "Active" ? "Deactivate Account" : "Activate Account"}"
                        aria-label="${staff.status === "Active" ? "Deactivate Account" : "Activate Account"}">

                        ${staff.status === "Active" ? `
                            <svg viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M10 8v8M14 8v8"/>
                            </svg>
                        ` : `
                            <svg viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="m10 8 6 4-6 4z"/>
                            </svg>
                        `}

                    </button>

                    <!-- Delete Staff -->
                    <button type="button"
                        class="action-btn delete delete-staff-btn"
                        data-id="${escapeHTML(staff.staff_id)}"
                        title="Delete Staff"
                        aria-label="Delete Staff">

                        <svg viewBox="0 0 24 24">
                            <path d="M3 6h18"/>
                            <path d="M8 6V3h8v3"/>
                            <path d="M5 6l1 15h12l1-15"/>
                            <path d="M10 10v7M14 10v7"/>
                        </svg>

                    </button>

                </div>
                </td>

            </tr>
        `;
    });

    // Update total records
   const firstRecord = records.length === 0
    ? 0
    : startIndex + 1;

    const lastRecord = Math.min(
        endIndex,
        records.length
    );

    document.getElementById("recordCount").textContent =
        `Displaying ${firstRecord}–${lastRecord} of ${records.length} pharmacy personnel records`;

    // Update pagination buttons
    renderStaffPagination(totalPages);
    if (window.lucide) {
    window.lucide.createIcons();
    }
}

// ==============================
// RENDER STAFF PAGINATION
// ==============================

function renderStaffPagination(totalPages) {

    const prevButton = document.getElementById("prevStaffPage");
    const nextButton = document.getElementById("nextStaffPage");
    const pageNumbers = document.getElementById("staffPageNumbers");
    pageNumbers.innerHTML = "";

    // Generate page numbers
    for (let page = 1; page <= totalPages; page++) {

        const pageButton = document.createElement("button");
        pageButton.type = "button";
        pageButton.textContent = page;

        if (page === currentStaffPage) {
            pageButton.classList.add("active");
            pageButton.setAttribute("aria-current", "page");
        }

        pageButton.addEventListener("click", function () {
            currentStaffPage = page;
            filterStaff();
        });

        pageNumbers.appendChild(pageButton);
    }

    // Enable or disable navigation buttons
    prevButton.disabled = currentStaffPage === 1;
    nextButton.disabled = currentStaffPage >= totalPages;
}


// ==============================
// SEARCH AND FILTER STAFF
// ==============================

const staffSearch = document.getElementById("staffSearch");
const roleFilter = document.getElementById("roleFilter");
const statusFilter = document.getElementById("statusFilter");

function filterStaff() {

    const searchValue = staffSearch.value.toLowerCase().trim();
    const selectedRole = roleFilter.value;
    const selectedStatus = statusFilter.value;

    const filteredStaff = staffData.filter(function (staff) {

        // Search by Staff ID, Name or Username
        const matchesSearch =
            staff.staff_id.toLowerCase().includes(searchValue) ||
            staff.full_name.toLowerCase().includes(searchValue) ||
            staff.username.toLowerCase().includes(searchValue);

        // Filter by Role
        const matchesRole =
            selectedRole === "" ||
            staff.role === selectedRole;

        // Filter by Status
        const matchesStatus =
            selectedStatus === "" ||
            staff.status === selectedStatus;

        return matchesSearch && matchesRole && matchesStatus;
    });

    renderStaffTable(filteredStaff);

    // Display message if no records are found
    if (filteredStaff.length === 0) {

        document.getElementById("staffTableBody").innerHTML = `
            <tr>
                <td colspan="7" class="no-records">
                    No staff records found.
                </td>
            </tr>
        `;
    }
}

// Event Listeners
staffSearch.addEventListener("input", function () {
    currentStaffPage = 1;
    filterStaff();
});

roleFilter.addEventListener("change", function () {
    currentStaffPage = 1;
    filterStaff();
});

statusFilter.addEventListener("change", function () {
    currentStaffPage = 1;
    filterStaff();
});

// ==============================
// ADD NEW STAFF MODAL
// ==============================

const addStaffModal = document.getElementById("addStaffModal");
const openAddStaff = document.getElementById("openAddStaff");
const closeAddStaff = document.getElementById("closeAddStaff");
const cancelAddStaff = document.getElementById("cancelAddStaff");
const addStaffForm = document.getElementById("addStaffForm");

// Generate Temporary Staff ID
function generateStaffId() {

    const highestId = staffData.reduce(function (max, staff) {
        const match = String(staff.staff_id).match(/^STF(\d+)$/i);
        const number = match ? parseInt(match[1], 10) : 0;
        return Math.max(max, number);
    }, 0);

    return "STF" + String(highestId + 1).padStart(3, "0");
}

// Open Modal
function openStaffModal() {
    addStaffForm.reset();
    document.getElementById("staffFormError").textContent = "";
    document.getElementById("newStaffId").value = generateStaffId();
    addStaffModal.hidden = false;
    document.body.style.overflow = "hidden";
    document.getElementById("newStaffName").focus();
}

// Close Modal
function closeStaffModal() {
    addStaffModal.hidden = true;
    addStaffForm.reset();
    document.body.style.overflow = "";
    openAddStaff.focus();
}

// Event Listeners
openAddStaff.addEventListener("click", openStaffModal);
closeAddStaff.addEventListener("click", closeStaffModal);
cancelAddStaff.addEventListener("click", closeStaffModal);

// Close when clicking outside the modal
addStaffModal.addEventListener("click", function (event) {

    if (event.target === addStaffModal) {
        closeStaffModal();
    }

});

// Close using Escape key
document.addEventListener("keydown", function (event) {

    if (event.key === "Escape" && !addStaffModal.hidden) {
        closeStaffModal();
    }

});

// ==============================
// PASSWORD SHOW / HIDE
// ==============================

const staffEyeIcon = `
    <svg viewBox="0 0 24 24">
        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
        <circle cx="12" cy="12" r="3"/>
    </svg>
`;

const staffEyeOffIcon = `
    <svg viewBox="0 0 24 24">
        <path d="M3 3l18 18"/>
        <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
        <path d="M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a14 14 0 0 1-3 3.7"/>
        <path d="M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7c1.5 0 2.8-.3 4-.8"/>
    </svg>
`;

const passwordToggleButtons = document.querySelectorAll(
    ".modal-password-toggle"
);

passwordToggleButtons.forEach(function (button) {

    const passwordInput = document.getElementById(
        button.dataset.target
    );

    button.innerHTML = staffEyeIcon;

    button.addEventListener("click", function () {

        if (passwordInput.type === "password") {

            passwordInput.type = "text";
            button.innerHTML = staffEyeOffIcon;
            button.setAttribute("aria-label", "Hide password");

        } else {

            passwordInput.type = "password";
            button.innerHTML = staffEyeIcon;
            button.setAttribute("aria-label", "Show password");

        }

    });

});

// Reset password visibility when opening modal
openAddStaff.addEventListener("click", function () {

    passwordToggleButtons.forEach(function (button) {

        const passwordInput = document.getElementById(
            button.dataset.target
        );

        passwordInput.type = "password";
        button.innerHTML = staffEyeIcon;
        button.setAttribute("aria-label", "Show password");

    });

});

// ==============================
// ADD STAFF FORM VALIDATION
// ==============================

addStaffForm.addEventListener("submit", async function (event) {

    event.preventDefault();
    const fullName = document.getElementById("newStaffName").value.trim();
    const username = document.getElementById("newStaffUsername").value.trim();
    const password = document.getElementById("newStaffPassword").value;
    const confirmPassword = document.getElementById("confirmStaffPassword").value;
    const role = document.querySelector(
        'input[name="role"]:checked'
    ).value;
    const errorMessage = document.getElementById("staffFormError");
    errorMessage.textContent = "";

    // Check empty fields
    if (!fullName || !username || !password || !confirmPassword) {
        errorMessage.textContent = "Please complete all required fields.";
        return;
    }

    // Check duplicate username
    const usernameExists = staffData.some(function (staff) {
        return staff.username.toLowerCase() === username.toLowerCase();

    });

    if (usernameExists) {
        errorMessage.textContent = "This username already exists.";
        return;
    }

    // Check password requirements
    const passwordPattern = /^(?=.*[A-Za-z])(?=.*\d).{8,}$/;

    if (!passwordPattern.test(password)) {
        errorMessage.textContent =
            "Password must contain at least 8 characters, including 1 letter and 1 number.";
        return;
    }

    // Check confirm password
    if (password !== confirmPassword) {
        errorMessage.textContent = "Passwords do not match.";
        return;
    }

    // Submit new staff account to database
    const submitButton = addStaffForm.querySelector(
        'button[type="submit"]'
    );

    submitButton.disabled = true;

    try {

        const response = await fetch("api/staff-api.php", {

            method: "POST",

            headers: {
                "Content-Type": "application/json",
                "X-CSRF-Token": csrfToken
            },

            body: JSON.stringify({
                full_name: fullName,
                username: username,
                password: password,
                confirm_password: confirmPassword,
                role: role
            })

        });

        const result = await response.json();

        if (!response.ok || !result.success) {

            errorMessage.textContent =
                result.message || "Unable to create staff account.";

            return;
        }

        // Reset search and filters
        staffSearch.value = "";
        roleFilter.value = "";
        statusFilter.value = "";

        currentStaffPage = 1;

        // Reload staff records from database
        await loadStaffData();

        // Close modal
        closeStaffModal();

        // Success message
        alert("Staff account created successfully!");

    } catch (error) {

        console.error("Create Staff Error:", error);

        errorMessage.textContent =
            "Unable to connect to the server. Please try again.";

    } finally {

        submitButton.disabled = false;
    }

});

// ==============================
// VIEW STAFF DOSSIER
// ==============================

const viewStaffModal = document.getElementById("viewStaffModal");
const closeViewStaff = document.getElementById("closeViewStaff");
const doneViewStaff = document.getElementById("doneViewStaff");

let lastViewButton = null;

// Open Staff Dossier
function openStaffDossier(staffId) {

    const staff = staffData.find(function (record) {
        return record.staff_id === staffId;
    });

    if (!staff) {
        return;
    }

    // Generate avatar initials
    const initials = staff.full_name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(name => name.charAt(0))
        .join("")
        .toUpperCase();

    // Display staff information
    document.getElementById("viewStaffAvatar").textContent =
        initials;

    document.getElementById("viewStaffName").textContent =
        staff.full_name;

    document.getElementById("viewStaffRole").textContent =
        staff.role;

    document.getElementById("viewStaffId").textContent =
        staff.staff_id;

    document.getElementById("viewStaffUsername").textContent =
        "@" + staff.username;

    document.getElementById("viewStaffStatus").textContent =
        "● " + staff.status;

    document.getElementById("viewStaffCreated").textContent =
        formatDossierDate(staff.created_at);

    document.getElementById("viewStaffUpdated").textContent =
        formatDossierDate(staff.updated_at);

    // Change role and avatar colour
    const isStaff = staff.role === "Pharmacy Staff";

    document.getElementById("viewStaffRole")
        .classList.toggle("staff", isStaff);

    document.getElementById("viewStaffAvatar")
        .classList.toggle("staff", isStaff);

    // Change status colour
    document.getElementById("viewStaffStatus")
        .classList.toggle("inactive", staff.status === "Inactive");

    // Show modal
    viewStaffModal.hidden = false;

    document.body.style.overflow = "hidden";

    closeViewStaff.focus();
}

// View Staff Button
document.getElementById("staffTableBody")
    .addEventListener("click", function (event) {

        const viewButton = event.target.closest(".view-staff-btn");

        if (viewButton) {

            lastViewButton = viewButton;

            openStaffDossier(viewButton.dataset.id);

        }

    });

// Close Staff Dossier
function closeStaffDossier() {

    viewStaffModal.hidden = true;

    document.body.style.overflow = "";

    if (lastViewButton) {
        lastViewButton.focus();
    }
}

// Close and Done buttons
closeViewStaff.addEventListener("click", closeStaffDossier);

doneViewStaff.addEventListener("click", closeStaffDossier);

// Close when clicking outside modal
viewStaffModal.addEventListener("click", function (event) {

    if (event.target === viewStaffModal) {
        closeStaffDossier();
    }

});

// Close using Escape key
document.addEventListener("keydown", function (event) {

    if (event.key === "Escape" && !viewStaffModal.hidden) {
        closeStaffDossier();
    }

});

// ==============================
// EDIT STAFF MODAL
// ==============================

const editStaffModal = document.getElementById("editStaffModal");
const editStaffForm = document.getElementById("editStaffForm");
const closeEditStaff = document.getElementById("closeEditStaff");
const cancelEditStaff = document.getElementById("cancelEditStaff");

let selectedStaffId = null;
let lastEditButton = null;

// Open Edit Staff Modal
function openEditStaffModal(staffId) {

    const staff = staffData.find(function (record) {
        return record.staff_id === staffId;
    });

    if (!staff) {
        return;
    }

    selectedStaffId = staffId;

    // Reset form
    editStaffForm.reset();

    document.getElementById("editStaffError").textContent = "";
    document.getElementById("editPasswordMessage").textContent = "";

    // Display selected staff information
    document.getElementById("editStaffBadge").textContent =
        "● " + staff.staff_id;

    document.getElementById("editStaffId").value =
        staff.staff_id;

    document.getElementById("editStaffName").value =
        staff.full_name;

    document.getElementById("editStaffUsername").value =
        staff.username;

    document.getElementById("editStaffRole").value =
        staff.role;

    // Leave password fields empty
    document.getElementById("editNewPassword").value = "";
    document.getElementById("editConfirmPassword").value = "";

    // Reset password visibility
    document.querySelectorAll(".edit-password-toggle")
        .forEach(function (button) {

            const passwordInput = document.getElementById(
                button.dataset.target
            );

            passwordInput.type = "password";
            button.innerHTML = staffEyeIcon;
            button.setAttribute("aria-label", "Show password");

        });

    // Show modal
    editStaffModal.hidden = false;

    document.body.style.overflow = "hidden";

    document.getElementById("editStaffName").focus();
}

// Edit Staff Button
document.getElementById("staffTableBody")
    .addEventListener("click", function (event) {

        const editButton = event.target.closest(".edit-staff-btn");

        if (editButton) {

            lastEditButton = editButton;

            openEditStaffModal(editButton.dataset.id);

        }

    });

// Close Edit Staff Modal
function closeEditStaffModal() {

    editStaffModal.hidden = true;

    editStaffForm.reset();

    selectedStaffId = null;

    document.body.style.overflow = "";

    if (lastEditButton && lastEditButton.isConnected) {
        lastEditButton.focus();
    }
}

// Close and Cancel buttons
closeEditStaff.addEventListener("click", closeEditStaffModal);

cancelEditStaff.addEventListener("click", closeEditStaffModal);

// Close when clicking outside modal
editStaffModal.addEventListener("click", function (event) {

    if (event.target === editStaffModal) {
        closeEditStaffModal();
    }

});

// Close using Escape key
document.addEventListener("keydown", function (event) {

    if (event.key === "Escape" && !editStaffModal.hidden) {
        closeEditStaffModal();
    }

});

// ==============================
// EDIT STAFF PASSWORD SHOW / HIDE
// ==============================

const editPasswordToggleButtons = document.querySelectorAll(
    ".edit-password-toggle"
);

editPasswordToggleButtons.forEach(function (button) {

    const passwordInput = document.getElementById(
        button.dataset.target
    );

    button.innerHTML = staffEyeIcon;

    button.addEventListener("click", function () {

        if (passwordInput.type === "password") {

            passwordInput.type = "text";
            button.innerHTML = staffEyeOffIcon;
            button.setAttribute("aria-label", "Hide password");

        } else {

            passwordInput.type = "password";
            button.innerHTML = staffEyeIcon;
            button.setAttribute("aria-label", "Show password");

        }

    });

});

// ==============================
// SAVE EDIT STAFF CHANGES
// ==============================

editStaffForm.addEventListener("submit", async function (event) {

    event.preventDefault();

    const staff = staffData.find(function (record) {
        return record.staff_id === selectedStaffId;
    });

    if (!staff) {
        return;
    }

    // Get updated information
    const fullName = document.getElementById("editStaffName")
        .value.trim();
    const username = document.getElementById("editStaffUsername")
        .value.trim().replace(/^@+/, "");
    const role = document.getElementById("editStaffRole").value;
    const newPassword = document.getElementById("editNewPassword").value;
    const confirmPassword = document.getElementById("editConfirmPassword").value;
    const errorMessage = document.getElementById("editStaffError");
    const passwordMessage = document.getElementById("editPasswordMessage");

    // Clear previous error messages
    errorMessage.textContent = "";
    passwordMessage.textContent = "";

    // Check required fields
    if (!fullName || !username || !role) {

        errorMessage.textContent =
            "Please complete all required fields.";
        return;
    }

    // Check duplicate username
    const usernameExists = staffData.some(function (record) {
        return record.staff_id !== selectedStaffId &&
            record.username.toLowerCase() === username.toLowerCase();

    });

    if (usernameExists) {
        errorMessage.textContent =
            "This username already exists.";
        return;
    }

    // Optional password reset
    if (newPassword !== "" || confirmPassword !== "") {

        // Check both password fields
        if (!newPassword || !confirmPassword) {
            passwordMessage.textContent =
                "Please complete both password fields.";
            return;
        }

        // Check password requirements
        const passwordPattern = /^(?=.*[A-Za-z])(?=.*\d).{8,}$/;
        if (!passwordPattern.test(newPassword)) {
            passwordMessage.textContent =
                "Password must contain at least 8 characters, including 1 letter and 1 number.";
            return;
        }

        // Check matching passwords
        if (newPassword !== confirmPassword) {
            passwordMessage.textContent =
                "Passwords do not match.";
            return;
        }
    }

    // Check whether information has changed
    const informationChanged =
        staff.full_name !== fullName ||
        staff.username !== username ||
        staff.role !== role;
    const passwordRequested = newPassword !== "";

    if (!informationChanged && !passwordRequested) {
        closeEditStaffModal();
        return;
    }

    // Submit updated staff information to database
    const submitButton = editStaffForm.querySelector(
        'button[type="submit"]'
    );

    submitButton.disabled = true;

    try {

        const response = await fetch("api/staff-api.php", {

            method: "PUT",

            headers: {
                "Content-Type": "application/json",
                "X-CSRF-Token": csrfToken
            },

            body: JSON.stringify({
                staff_id: selectedStaffId,
                full_name: fullName,
                username: username,
                role: role,
                password: newPassword,
                confirm_password: confirmPassword
            })

        });

        const result = await response.json();

        if (!response.ok || !result.success) {

            errorMessage.textContent =
                result.message || "Unable to update staff account.";

            return;
        }

        // Reload staff records from database
        await loadStaffData();

        // Close edit modal
        closeEditStaffModal();

        // Success message
        alert("Staff information updated successfully!");

    } catch (error) {

        console.error("Update Staff Error:", error);

        errorMessage.textContent =
            "Unable to connect to the server. Please try again.";

    } finally {

        submitButton.disabled = false;
    }

});

// ==============================
// ACTIVATE / DEACTIVATE STAFF
// ==============================

document.getElementById("staffTableBody")
    .addEventListener("click", async function (event) {

        const statusButton = event.target.closest(
            ".toggle-status-btn"
        );

        if (!statusButton) {
            return;
        }

        const staffId = statusButton.dataset.id;

        const staff = staffData.find(function (record) {
            return record.staff_id === staffId;
        });

        if (!staff) {
            return;
        }

        // Count active pharmacy admins
        const activeAdminCount = staffData.filter(function (record) {
            return record.role === "Pharmacy Admin" &&
                record.status === "Active";
        }).length;

        // Prevent deactivation of the last active admin
        if (
            staff.role === "Pharmacy Admin" &&
            staff.status === "Active" &&
            activeAdminCount <= 1
        ) {
            alert("The last active Pharmacy Admin account cannot be deactivated.");
            return;
        }

        // Determine new account status
const newStatus = staff.status === "Active"
    ? "Inactive"
    : "Active";

statusButton.disabled = true;

try {

    const response = await fetch("api/staff-api.php", {

        method: "PATCH",

        headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": csrfToken
        },

        body: JSON.stringify({
            staff_id: staffId,
            status: newStatus
        })

    });

    const result = await response.json();

    if (!response.ok || !result.success) {

        alert(
            result.message ||
            "Unable to update staff status."
        );

        return;
    }

    // Reload staff records from database
    await loadStaffData();

    // Success message
    alert(result.message);

} catch (error) {

    console.error("Update Staff Status Error:", error);

    alert(
        "Unable to connect to the server. Please try again."
    );

} finally {

    statusButton.disabled = false;
}

    });

// ==============================
// DELETE STAFF MODAL
// ==============================

const deleteStaffModal = document.getElementById("deleteStaffModal");
const closeDeleteStaff = document.getElementById("closeDeleteStaff");
const cancelDeleteStaff = document.getElementById("cancelDeleteStaff");
const confirmDeleteStaff = document.getElementById("confirmDeleteStaff");

let selectedDeleteStaffId = null;
let lastDeleteButton = null;

// Open Delete Staff Modal
function openDeleteStaffModal(staffId) {

    const staff = staffData.find(function (record) {
        return record.staff_id === staffId;
    });

    if (!staff) {
        return;
    }

    selectedDeleteStaffId = staffId;

    // Generate avatar initials
    const initials = staff.full_name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(name => name.charAt(0))
        .join("")
        .toUpperCase();

    // Display selected staff information
    document.getElementById("deleteStaffAvatar").textContent =
        initials;

    document.getElementById("deleteStaffName").textContent =
        staff.full_name;

    document.getElementById("deleteStaffId").textContent =
        staff.staff_id;

    document.getElementById("deleteStaffUsername").textContent =
        "@" + staff.username;

    // Show modal
    deleteStaffModal.hidden = false;

    document.body.style.overflow = "hidden";

    cancelDeleteStaff.focus();
}

// Delete Staff Button
document.getElementById("staffTableBody")
    .addEventListener("click", function (event) {

        const deleteButton = event.target.closest(
            ".delete-staff-btn"
        );

        if (deleteButton) {

            lastDeleteButton = deleteButton;

            openDeleteStaffModal(deleteButton.dataset.id);

        }

    });

// Close Delete Staff Modal
function closeDeleteStaffModal() {

    deleteStaffModal.hidden = true;

    selectedDeleteStaffId = null;

    document.body.style.overflow = "";

    if (lastDeleteButton && lastDeleteButton.isConnected) {
        lastDeleteButton.focus();
    }
}

// Close and Cancel buttons
closeDeleteStaff.addEventListener(
    "click", closeDeleteStaffModal
);

cancelDeleteStaff.addEventListener(
    "click", closeDeleteStaffModal
);

// Close when clicking outside modal
deleteStaffModal.addEventListener("click", function (event) {

    if (event.target === deleteStaffModal) {
        closeDeleteStaffModal();
    }

});

// Close using Escape key
document.addEventListener("keydown", function (event) {

    if (event.key === "Escape" && !deleteStaffModal.hidden) {
        closeDeleteStaffModal();
    }

});

// ==============================
// CONFIRM DELETE STAFF ACCOUNT
// ==============================

confirmDeleteStaff.addEventListener("click", async function () {

    const staffIndex = staffData.findIndex(function (staff) {

        return staff.staff_id === selectedDeleteStaffId;

    });

    if (staffIndex === -1) {
        return;
    }

    const staff = staffData[staffIndex];

    // Count active pharmacy admins
    const activeAdminCount = staffData.filter(function (record) {

        return record.role === "Pharmacy Admin" &&
            record.status === "Active";

    }).length;

    // Prevent deletion of the last active admin
    if (
        staff.role === "Pharmacy Admin" &&
        staff.status === "Active" &&
        activeAdminCount <= 1
    ) {

        alert("The last active Pharmacy Admin account cannot be deleted.");

        return;
    }

    // Delete staff account from database
    if (confirmDeleteStaff.disabled) {
        return;
    }

    confirmDeleteStaff.disabled = true;

    try {

        const response = await fetch("api/staff-api.php", {

            method: "DELETE",

            headers: {
                "Content-Type": "application/json",
                "X-CSRF-Token": csrfToken
            },

            body: JSON.stringify({
                staff_id: staff.staff_id
            })

        });

        const result = await response.json();

        if (!response.ok || !result.success) {

            alert(
                result.message ||
                "Unable to delete staff account."
            );

            return;
        }

        // Close delete modal
        closeDeleteStaffModal();

        // Reset pagination
        currentStaffPage = 1;

        // Reload staff records from database
        await loadStaffData();

        staffSearch.focus();

        // Success message
        alert(result.message);

    } catch (error) {

        console.error("Delete Staff Error:", error);

        alert(
            "Unable to connect to the server. Please try again."
        );

    } finally {

        confirmDeleteStaff.disabled = false;
    }
    });

    // ==============================
    // PAGINATION NAVIGATION
    // ==============================

    document.getElementById("prevStaffPage")
        .addEventListener("click", function () {

            if (currentStaffPage > 1) {

                currentStaffPage--;

                filterStaff();

            }

        });

    document.getElementById("nextStaffPage")
        .addEventListener("click", function () {

            currentStaffPage++;

            filterStaff();

    });

// ==============================
// LIVE DATE & TIME
// ==============================

function updateStaffDateTime() {

    const dateTime = document.getElementById("dateTime");

    if (!dateTime) return;

    const now = new Date();

    const date = now.toLocaleDateString("en-GB", {
        day: "2-digit",
        month: "2-digit",
        year: "numeric"
    });

    const time = now.toLocaleTimeString("en-US", {
        hour: "2-digit",
        minute: "2-digit",
        hour12: true
    });

    dateTime.textContent = date + ", " + time;
}

updateStaffDateTime();
setInterval(updateStaffDateTime, 1000);

// Load staff records from database
loadStaffData();