<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Config</title>
    <style>
        /* ... (keep existing styles) ... */
        #operationsLog {
            margin-top: 20px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            max-height: 200px;
            overflow-y: auto;
        }
        .log-entry {
            padding: 5px;
            margin: 3px 0;
            font-family: monospace;
        }
        .success { color: #2ecc71; }
        .error { color: #e74c3c; }
    </style>
</head>
<body>
    <h1>Product Config</h1>
    <div id="status">Next popup in: <span id="countdown">30</span> seconds</div>
    <div id="operationsLog"></div>

    <div id="popupOverlay">
        <div id="popupContent">
            <div class="input-group">
                <input type="text" id="userInput" placeholder="Enter required value">
                <button onclick="submitInput()">Submit</button>
            </div>
        </div>
    </div>

    <script>
        let countdownInterval;
        const API_URL = 'https://efactor.tech/v8/api.php?action=Product_config&model_number=EF-003FMN03';
        const SAVE_CONFIG_URL = 'items/saveconfig'; // Replace with your actual endpoint

        async function performOperations(input) {
            const timestamp = new Date().toLocaleTimeString();
            const operations = [
                { name: 'Popup Display', func: () => Promise.resolve('Popup shown') },
                { 
                    name: 'Save Config', 
                    func: () => fetch(SAVE_CONFIG_URL, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ value: input })
                    })
                },
                { 
                    name: 'API Call', 
                    func: () => fetch(API_URL)
                }
            ];

            // Execute all operations in parallel
            const results = await Promise.allSettled(operations.map(op => op.func()));
            
            // Log results
            results.forEach((result, index) => {
                const status = result.status === 'fulfilled' ? 'Success' : 'Failed';
                const className = status === 'Success' ? 'success' : 'error';
                const details = result.reason || result.value;
                
                logOperation({
                    operation: operations[index].name,
                    status,
                    timestamp,
                    details,
                    className
                });
            });
        }

        function logOperation({ operation, status, timestamp, details, className }) {
            const logEntry = document.createElement('div');
            logEntry.className = `log-entry ${className}`;
            logEntry.innerHTML = `
                [${timestamp}] ${operation}: ${status}<br>
                <small>${typeof details === 'object' ? JSON.stringify(details) : details}</small>
            `;
            document.getElementById('operationsLog').prepend(logEntry);
        }

        async function submitInput() {
            const input = document.getElementById('userInput').value;
            if(input) {
                try {
                    await performOperations(input);
                } catch (error) {
                    logOperation({
                        operation: 'All Operations',
                        status: 'Failed',
                        timestamp: new Date().toLocaleTimeString(),
                        details: error.message,
                        className: 'error'
                    });
                } finally {
                    closePopup();
                    startCountdown();
                }
            }
        }

        // Rest of the existing functions (showPopup, closePopup, startCountdown) remain the same
        function showPopup() {
            const overlay = document.getElementById('popupOverlay');
            document.getElementById('userInput').value = '';
            overlay.style.display = 'flex';
        }

        function closePopup() {
            document.getElementById('popupOverlay').style.display = 'none';
        }

        function startCountdown() {
            let seconds = 30;
            const countdownElement = document.getElementById('countdown');
            countdownElement.textContent = seconds;
            
            clearInterval(countdownInterval);
            
            countdownInterval = setInterval(() => {
                seconds--;
                countdownElement.textContent = seconds;
                
                if(seconds <= 0) {
                    clearInterval(countdownInterval);
                    showPopup();
                }
            }, 1000);
        }

        document.getElementById('userInput').addEventListener('keypress', (e) => {
            if(e.key === 'Enter') submitInput();
        });

        document.addEventListener('DOMContentLoaded', startCountdown);
    </script>
</body>
</html>