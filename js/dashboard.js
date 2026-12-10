/* ==============================
   DATE & TIME
================================ */

function updateDateTime() {

    const dateTimeElement = document.getElementById("dateTime");

    if (!dateTimeElement) return;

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

    dateTimeElement.textContent = date + ", " + time;
}

updateDateTime();
setInterval(updateDateTime, 1000);

/* ==============================
   DYNAMIC DAYS LEFT
================================ */

function updateDaysLeft() {

    const now = new Date();

    const today = Date.UTC(
        now.getFullYear(),
        now.getMonth(),
        now.getDate()
    );

    document.querySelectorAll(".expiry-text[data-expiry]").forEach(item => {

        const [year, month, day] = item.dataset.expiry
            .split("-").map(Number);

        const expiryDate = Date.UTC(year, month - 1, day);

        const daysLeft = Math.round(
            (expiryDate - today) / (1000 * 60 * 60 * 24)
        );

        if (daysLeft < 0) {
            item.textContent = "Expired";
        } else if (daysLeft === 0) {
            item.textContent = "Expires Today";
        } else if (daysLeft === 1) {
            item.textContent = "1 Day";
        } else {
            item.textContent = daysLeft + " Days";
        }

    });
}

updateDaysLeft();
setInterval(updateDaysLeft, 60000);