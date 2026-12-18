
const form = document.getElementById("complaintForm");

form.addEventListener("submit", async function(e) {
    e.preventDefault();

    const complaint = {
        name: document.getElementById("name").value.trim(),
        email: document.getElementById("email").value.trim(),
        mobile: document.getElementById("mobile").value.trim(),
        address: document.getElementById("address").value.trim(),
        category: document.getElementById("category").value,
        description: document.getElementById("description").value.trim()
    };

    const result = document.getElementById("result");

    try {
        const response = await fetch("register_complaint.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(complaint)
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || "Submission failed");
        }

        result.innerHTML = `
            <div class="success">
                ${data.message}<br>
                Complaint ID: <strong>${data.complaint_id}</strong>
            </div>
        `;

        form.reset();

    } catch (error) {
        result.innerHTML = `
            <div class="error">${error.message}</div>
        `;
    }
});


async function trackComplaint() {
    const id = document.getElementById("trackId").value.trim();
    const output = document.getElementById("trackResult");

    if (!id) {
        output.textContent = "Please enter complaint ID.";
        return;
    }

    try {
        const response = await fetch(
            "get_complaint.php?id=" + encodeURIComponent(id)
        );

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message);
        }

        output.innerHTML = `
            <div class="success">
                <strong>Complaint ID:</strong> ${data.complaint_id}<br>
                <strong>Name:</strong> ${data.name}<br>
                <strong>Category:</strong> ${data.category}<br>
                <strong>Status:</strong> ${data.status}<br>
                <strong>Date:</strong> ${data.created_at}
            </div>
        `;

    } catch (error) {
        output.innerHTML =
            `<div class="error">${error.message}</div>`;
    }
}
