
/* =========================================
   MEDICARE CUSTOMER MEMBERSHIP
   JAVASCRIPT
========================================= */


/* =========================================
   1. CUSTOMER DATA
========================================= */

const defaultMembers = [
    {
        id: "MEM001",
        name: "Tan Mei Ling",
        phone: "012-8839210",
        status: "Active Member"
    }
];

let members = JSON.parse(
    localStorage.getItem("medicareMembers")
) || defaultMembers;

let selectedMemberId = "MEM001";


/* =========================================
   2. GET HTML ELEMENTS
========================================= */

const searchInput = document.getElementById("searchInput");
const searchButton = document.getElementById("searchButton");

const customerName = document.getElementById("customerName");
const customerPhone = document.getElementById("customerPhone");

const fullName = document.getElementById("fullName");
const phoneNumber = document.getElementById("phoneNumber");

const membershipForm = document.getElementById("membershipForm");
const membershipFormSection = document.getElementById("membershipFormSection");

const registerButton = document.getElementById("registerButton");
const editButton = document.getElementById("editButton");

const themeToggle = document.getElementById("themeToggle");
const themeIcon = document.getElementById("themeIcon");


/* =========================================
   3. SAVE CUSTOMER DATA
========================================= */

function saveMembers() {

    localStorage.setItem(
        "medicareMembers",
        JSON.stringify(members)
    );

}


/* =========================================
   4. DISPLAY CUSTOMER
========================================= */

function displayCustomer(member) {

    customerName.replaceChildren();

    customerName.appendChild(
        document.createTextNode(member.name + " ")
    );

    const idBadge = document.createElement("span");

    idBadge.className = "member-id";

    idBadge.textContent = "ID: " + member.id;

    customerName.appendChild(idBadge);

    customerPhone.textContent = member.phone;

    selectedMemberId = member.id;

}


/* =========================================
   5. SEARCH CUSTOMER
========================================= */

function searchCustomer() {

    const searchValue = searchInput.value.trim().toLowerCase();

    if (searchValue === "") {

        alert("Please enter customer phone number or name.");

        searchInput.focus();

        return;

    }

    const foundMember = members.find(function(member) {

        return (
            member.phone.toLowerCase() === searchValue ||
            member.name.toLowerCase() === searchValue
        );

    });


    if (foundMember) {

        displayCustomer(foundMember);

        alert("Customer found successfully!");

    } else {

        alert("Customer not found. Please check the details.");

    }

}


/* SEARCH BUTTON */

searchButton.addEventListener("click", searchCustomer);


/* SEARCH USING ENTER */

searchInput.addEventListener("keydown", function(event) {

    if (event.key === "Enter") {

        event.preventDefault();

        searchCustomer();

    }

});


/* =========================================
   6. REGISTER NEW MEMBER
========================================= */

registerButton.addEventListener("click", function() {

    membershipForm.reset();

    selectedMemberId = null;

    fullName.focus();

    membershipFormSection.scrollIntoView({

        behavior: "smooth",
        block: "center"

    });

});


/* =========================================
   7. EDIT CUSTOMER PROFILE
========================================= */

editButton.addEventListener("click", function() {

    if (!selectedMemberId) {

        alert("Please search for a customer first.");

        return;

    }

    const member = members.find(function(item) {

        return item.id === selectedMemberId;

    });

    if (!member) {

        alert("Customer record not found.");

        return;

    }

    fullName.value = member.name;

    phoneNumber.value = member.phone;

    membershipFormSection.scrollIntoView({

        behavior: "smooth",
        block: "center"

    });

    fullName.focus();

});


/* =========================================
   8. VALIDATE PHONE NUMBER
========================================= */

function isValidPhone(phone) {

    const phonePattern = /^01[0-9]-?\d{7,8}$/;

    return phonePattern.test(phone);

}


/* =========================================
   9. GENERATE MEMBER ID
========================================= */

function generateMemberId() {

    const highestNumber = members.reduce(
        function(max, member) {

            const number = parseInt(
                member.id.replace("MEM", "")
            ) || 0;

            return Math.max(max, number);

        },
        0
    );

    return "MEM" + String(highestNumber + 1).padStart(3, "0");

}


/* =========================================
   10. SAVE / UPDATE MEMBER
========================================= */

membershipForm.addEventListener("submit", function(event) {

    event.preventDefault();

    const name = fullName.value.trim();

    const phone = phoneNumber.value.trim();


    /* CHECK EMPTY INPUT */

    if (name === "" || phone === "") {

        alert("Please fill in all required fields.");

        return;

    }


    /* CHECK PHONE FORMAT */

    if (!isValidPhone(phone)) {

        alert("Please enter a valid Malaysian phone number.\nExample: 012-8839210");

        phoneNumber.focus();

        return;

    }


    /* CHECK DUPLICATE PHONE NUMBER */

    const duplicate = members.find(function(member) {

        return (
            member.phone === phone &&
            member.id !== selectedMemberId
        );

    });

    if (duplicate) {

        alert("This phone number is already registered.");

        phoneNumber.focus();

        return;

    }


    /* UPDATE EXISTING CUSTOMER */

    if (selectedMemberId) {

        const member = members.find(function(item) {

            return item.id === selectedMemberId;

        });

        if (!member) {

            alert("Customer record not found.");

            return;

        }

        member.name = name;

        member.phone = phone;

        displayCustomer(member);

        alert("Member details updated successfully!");

    }


    /* REGISTER NEW CUSTOMER */

    else {

        const newMember = {

            id: generateMemberId(),

            name: name,

            phone: phone,

            status: "Active Member"

        };

        members.push(newMember);

        displayCustomer(newMember);

        alert("New member registered successfully!");

    }


    /* SAVE TO LOCAL STORAGE */

    saveMembers();

    /* UPDATE SEARCH INPUT */

    searchInput.value = customerPhone.textContent;

    /* RESET FORM */

    membershipForm.reset();

});


/* =========================================
   11. RESET FORM
========================================= */

membershipForm.addEventListener("reset", function() {

    selectedMemberId = null;

});


/* =========================================
   12. LIGHT / DARK MODE
========================================= */

function updateThemeIcon() {

    const isDark = document.body.classList.contains("dark-mode");

    themeIcon.setAttribute(
        "data-lucide",
        isDark ? "sun" : "moon"
    );

    lucide.createIcons();

}


themeToggle.addEventListener("click", function() {

    document.body.classList.toggle("dark-mode");

    const isDark = document.body.classList.contains("dark-mode");

    localStorage.setItem(
        "medicareTheme",
        isDark ? "dark" : "light"
    );

    updateThemeIcon();

});


/* RESTORE THEME */

const savedTheme = localStorage.getItem("medicareTheme");

if (savedTheme === "dark") {

    document.body.classList.add("dark-mode");

}

updateThemeIcon();


/* =========================================
   13. CURRENT DATE AND TIME
========================================= */

function updateDateTime() {

    const now = new Date();

    const date = now.toLocaleDateString("en-GB", {

        weekday: "short",
        day: "2-digit",
        month: "2-digit",
        year: "numeric"

    });

    const time = now.toLocaleTimeString("en-US", {

        hour: "2-digit",
        minute: "2-digit",
        hour12: true

    });

    document.getElementById("currentDate").textContent =
        date + " • " + time;

}

updateDateTime();

setInterval(updateDateTime, 60000);


/* =========================================
   14. SIGN OUT
========================================= */

document.getElementById("signOutButton")
    .addEventListener("click", function() {

        const confirmSignOut = confirm(
            "Are you sure you want to sign out?"
        );

        if (confirmSignOut) {

            alert("Sign out function will be connected to the login system.");

        }

    });


/* =========================================
   15. INITIALIZE PAGE
========================================= */

function initializePage() {

    /* SAVE DEFAULT DATA IF FIRST VISIT */

    if (!localStorage.getItem("medicareMembers")) {

        saveMembers();

    }

    /* DISPLAY DEFAULT CUSTOMER */

    const initialMember = members.find(function(member) {

        return member.id === "MEM001";

    });

    if (initialMember) {

        displayCustomer(initialMember);

    }

    /* INITIALIZE LUCIDE ICONS */

    lucide.createIcons();

}

initializePage();
