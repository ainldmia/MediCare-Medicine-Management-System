/* ==============================
   DATE & TIME
================================ */

function updateDateTime() {

    const dateTimeElement = document.getElementById("dateTime");

    if (!dateTimeElement) return;

    const now = new Date();

    const options = {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
        hour12: true
    };

    dateTimeElement.textContent = now
        .toLocaleString("en-MY", options)
        .replace(/\b(am|pm)\b/gi, match => match.toUpperCase());
}

updateDateTime();

setInterval(updateDateTime, 1000);
