// CUSTOMER MEMBERSHIP

const API_URL = "api/customer-api.php";

let currentCustomer = null;
let isSubmitting = false;
let searchVersion = 0;
// DOM ELEMENTS

const searchInput = document.getElementById("searchInput");
const searchButton = document.getElementById("searchButton");

const memberProfileCard = document.getElementById("memberProfileCard");
const customerName = document.getElementById("customerName");
const customerPhone = document.getElementById("customerPhone");

const fullNameInput = document.getElementById("fullName");
const phoneNumberInput = document.getElementById("phoneNumber");

const membershipForm = document.getElementById("membershipForm");
const membershipFormSection = document.getElementById("membershipFormSection");

const registerButton = document.getElementById("registerButton");
const editButton = document.getElementById("editButton");

const registrationModal = document.getElementById("registrationModal");
const registrationForm = document.getElementById("registrationForm");

const registerFullName = document.getElementById("registerFullName");
const registerPhoneNumber = document.getElementById("registerPhoneNumber");

const closeRegistrationModal =
    document.getElementById("closeRegistrationModal");

const cancelRegistration =
    document.getElementById("cancelRegistration");

const submitRegistration =
    document.getElementById("submitRegistration");

const dateTime = document.getElementById("dateTime");


// Keep the same local format for registration, edits, membership checks and checkout.
function cleanPhone(phone) {
    const local = String(phone ?? "").trim().replace(/[ ()-]/g, "").replace(/^\+?60(?=1)/, "0");
    return /^01[0-9]{8,9}$/.test(local) ? local : "";
}

function isValidPhone(phone) {
    return cleanPhone(phone) !== "";
}

// Match the stable Member ID before the separator, even if the phone changes.
function updateRecentMember(customer) {
    const expected = String(customer.member_id);
    for (const info of document.querySelectorAll(".recent-member-info")) {
        const details = info.querySelector("p");
        const separator = details?.querySelector(".recent-member-separator");
        if (!separator) continue;
        const label = details.firstChild?.textContent || "";
        const memberId = label.replace(/^\s*Member ID:\s*/i, "").trim();
        if (memberId !== expected) continue;
        info.querySelector("h3").textContent = customer.full_name;
        details.replaceChildren("Member ID: " + expected + " ", separator, " " + customer.phone_number);
        break;
    }
}

// Native Reset Form restores defaultValue, so keep the last saved values there.
function fillEditForm(customer) {
    fullNameInput.defaultValue = customer.full_name || "";
    phoneNumberInput.defaultValue = customer.phone_number || "";
    membershipForm.reset();
}


// API REQUEST

async function apiRequest(url, method = "GET", body = null) {

    const headers = {
        "Accept": "application/json"
    };

    const options = {
        method,
        headers,
        credentials: "same-origin"
    };

    if (method !== "GET") {

        headers["Content-Type"] = "application/json";

        headers["X-CSRF-Token"] =
            window.CUSTOMER_CSRF_TOKEN || "";

        options.body = JSON.stringify(body);
    }

    const response = await fetch(url, options);

    let result;

    try {

        result = await response.json();

    } catch (error) {

        throw new Error(
            "Invalid server response. Please check customer-api.php."
        );

    }

    if (response.status === 401) {

        alert("Your session has expired. Please login again.");

        window.location.href = "index.php";

        throw new Error("Session expired.");

    }

    if (!response.ok || !result.success) {

        throw new Error(
            result.message || "Request failed."
        );

    }

    return result;
}


// HIDE CUSTOMER

function hideCustomer() {

    memberProfileCard.hidden = true;

    membershipFormSection.hidden = true;

    currentCustomer = null;
}


// DISPLAY CUSTOMER

function displayCustomer(customer) {

    if (!customer) {

        hideCustomer();

        return;
    }

    currentCustomer = customer;

    customerName.replaceChildren();

    customerName.appendChild(
        document.createTextNode(customer.full_name || "")
    );

    const memberId = document.createElement("span");

    memberId.className = "member-id";

    memberId.textContent =
        "ID: " + (customer.member_id || "-");

    customerName.appendChild(memberId);

    customerPhone.textContent =
        customer.phone_number || "-";

    memberProfileCard.hidden = false;
    fillEditForm(customer);
    membershipFormSection.hidden = true;
}


// SEARCH CUSTOMER

async function searchCustomer() {
    if (isSubmitting) return;
    const version = ++searchVersion;
    hideCustomer();
    const keyword = searchInput.value.trim();

    if (!keyword) {

        hideCustomer();

        alert(
            "Please enter customer name, phone number or Member ID."
        );

        searchInput.focus();

        return;
    }

    try {

        searchButton.disabled = true;

        const result = await apiRequest(
            API_URL + "?search=" + encodeURIComponent(keyword)
        );

        if (version === searchVersion) displayCustomer(result.data);

    } catch (error) {

        if (version !== searchVersion) return;
        hideCustomer();

        if (error.message !== "Session expired.") {
            alert(error.message);
        }

    } finally {

        if (version === searchVersion) searchButton.disabled = false;

    }
}


// OPEN REGISTRATION MODAL

function openRegistrationModal() {

    registrationForm.reset();

    registrationModal.hidden = false;

    registerFullName.focus();

}


// CLOSE REGISTRATION MODAL

function closeModal() {

    registrationModal.hidden = true;

    registrationForm.reset();

}


// REGISTER CUSTOMER

async function registerCustomer() {

    if (isSubmitting) return;

    const name = registerFullName.value.trim();

    const phone = registerPhoneNumber.value.trim();

    if (!name || !phone) {

        alert("Please complete all required fields.");

        return;
    }

    if (!isValidPhone(phone)) {

        alert("Please enter a valid Malaysian phone number.");

        return;
    }

    try {

        isSubmitting = true;

        submitRegistration.disabled = true;

        const result = await apiRequest(
            API_URL,
            "POST",
            {
                full_name: name,
                phone_number: cleanPhone(phone)
            }
        );

        alert(
            result.message || "Customer registered successfully."
        );

        closeModal();

        // Refresh Recent Members
        window.location.reload();

    } catch (error) {

        if (error.message !== "Session expired.") {
            alert(error.message);
        }

    } finally {

        isSubmitting = false;

        submitRegistration.disabled = false;

    }
}

// UPDATE CUSTOMER

async function updateCustomer() {

    if (isSubmitting) return;

    if (!currentCustomer) {

        alert("Please search for a customer before updating.");

        return;
    }

    const editing = currentCustomer;
    const name = fullNameInput.value.trim();

    const phone = phoneNumberInput.value.trim();

    if (!name || !phone) {

        alert("Please complete all required fields.");

        return;
    }

    if (!isValidPhone(phone)) {

        alert("Please enter a valid Malaysian phone number.");

        return;
    }

    const saveButton = membershipForm.querySelector(
        'button[type="submit"]'
    );

    try {

        isSubmitting = true;
        searchButton.disabled = true;
        searchInput.readOnly = true;
        registerButton.disabled = true;
        editButton.disabled = true;
        if (saveButton) {
            saveButton.disabled = true;
        }

        const result = await apiRequest(
            API_URL,
            "PUT",
            {
                customer_id: editing.customer_id,
                full_name: name,
                phone_number: cleanPhone(phone)
            }
        );

        const saved = { ...editing, ...result.data };
        searchInput.value = saved.phone_number;
        displayCustomer(saved);
        updateRecentMember(saved);
        alert(result.message || "Customer updated successfully.");

    } catch (error) {

        if (error.message !== "Session expired.") {
            alert(error.message);
        }

    } finally {

        isSubmitting = false;
        searchButton.disabled = false;
        searchInput.readOnly = false;
        registerButton.disabled = false;
        editButton.disabled = false;
        if (saveButton) {
            saveButton.disabled = false;
        }

    }
}

// FORM SUBMISSION

membershipForm.addEventListener("submit", function(event) {

    event.preventDefault();

    updateCustomer();

});

registrationForm.addEventListener("submit", function(event) {

    event.preventDefault();

    registerCustomer();

});


// SEARCH EVENTS

searchButton.addEventListener("click", searchCustomer);

searchInput.addEventListener("input", () => {
    // A slow response for an old search must not replace the current profile.
    searchVersion++;
    searchButton.disabled = false;
    hideCustomer();
});
searchInput.addEventListener("keydown", function(event) {

    if (event.key === "Enter") {

        event.preventDefault();

        searchCustomer();

    }

});


// REGISTER BUTTON

registerButton.addEventListener("click", openRegistrationModal);


// CLOSE MODAL

closeRegistrationModal.addEventListener("click", closeModal);

cancelRegistration.addEventListener("click", closeModal);

registrationModal.addEventListener("click", function(event) {

    if (event.target === registrationModal) {

        closeModal();

    }

});

document.addEventListener("keydown", function(event) {

    if (
        event.key === "Escape" &&
        !registrationModal.hidden
    ) {

        closeModal();

    }

});


// EDIT PROFILE

editButton.addEventListener("click", function() {

    if (!currentCustomer) {

        alert("Please search for a customer first.");

        return;
    }

    fillEditForm(currentCustomer);

    membershipFormSection.hidden = false;

    membershipFormSection.scrollIntoView({
        behavior: "smooth",
        block: "center"
    });

});


// DATE AND TIME

function updateDateTime() {

    if (!dateTime) return;

    const now = new Date();

    const options = {
        day: "2-digit",
        month: "2-digit",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
        hour12: true
    };

    dateTime.textContent =
        now.toLocaleString("en-GB", options);

}

// INITIALIZE PAGE

function initializePage() {

    hideCustomer();

    searchInput.value = "";

    membershipForm.reset();

    membershipFormSection.hidden = true;

    registrationModal.hidden = true;

    updateDateTime();

    setInterval(updateDateTime, 60000);

    if (window.lucide) {
        lucide.createIcons();
    }

}

document.addEventListener(
    "DOMContentLoaded",
    initializePage
);
