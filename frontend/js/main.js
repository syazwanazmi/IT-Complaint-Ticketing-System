// This function sends JSON data to /backend/api/tickets.php using fetch.
// It logs success or error messages to the console for evaluation.

function sendTicketData(data) {
    fetch('/backend/api/tickets.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
    })
    .then(async response => {
        if (!response.ok) {
            // Try to get error details from response body
            let errorMsg = await response.text();
            throw new Error(`HTTP ${response.status}: ${errorMsg}`);
        }
        return response.json();
    })
    .then(result => {
        console.log("Success! Response from backend:", result);
    })
    .catch(error => {
        console.error("Error sending ticket data:", error.message);
    });
}

// Example usage: tie this to your form submit handler
document.addEventListener("DOMContentLoaded", function () {
    const ticketForm = document.getElementById('ticketForm');
    ticketForm.addEventListener('submit', function (event) {
        event.preventDefault();

        // Gather form data
        const category = document.getElementById('category').value;
        const urgency = document.getElementById('urgency').value;
        const description = document.getElementById('description').value;
        const attachmentInput = document.getElementById('attachment');
        const attachmentFile = attachmentInput.files[0] || null;

        const data = {
            category: category,
            urgency: urgency,
            description: description,
            attachment: attachmentFile ? attachmentFile.name : null
        };

        // Output JSON to console for debugging
        console.log("Form data as JSON:", JSON.stringify(data, null, 2));

        // Send the JSON data to backend (tickets.php)
        sendTicketData(data);
    });
});

