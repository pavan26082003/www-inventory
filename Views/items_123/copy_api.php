<?php
echo form_open_multipart(get_uri("items/saveconfig"), [
    "id"    => "copy-api-form",
    "class" => "general-form",
    "role"  => "form"
]);

/* -----------------------
   Model Dropdown
------------------------ */
$model_options = ['' => 'Select Model'];

if (!empty($models)) {
    foreach ($models as $m) {
        if (!empty($m['modelname'])) {
            $model_options[$m['modelname']] = $m['modelname'];
        }
    }
}

/* -----------------------
   Product Dropdown
------------------------ */
$product_options = ['None' => 'None'];
$seen_products = [];

if (!empty($Products)) {
    foreach ($Products as $p) {
        $product = trim($p['product_type'] ?? '');
        if ($product === '') {
            continue;
        }
        $key = strtolower($product);
        if (!isset($seen_products[$key])) {
            $seen_products[$key] = true;
            $product_options[$product] = $product;
        }
    }
}

/* -----------------------
   Page Name Dropdown
------------------------ */
$page_options = ['' => 'Select Page'];
$seen_pages = [];

if (!empty($page_name)) {
    foreach ($page_name as $pg) {
        $page = trim($pg['page_names'] ?? '');
        if ($page === '' || $page === '1') {
            continue;
        }
        $key = strtolower($page);
        if (!isset($seen_pages[$key])) {
            $seen_pages[$key] = true;
            $page_options[$page] = $page;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Copy API Configuration</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --primary-light: #eef2ff;
            --secondary: #64748b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #1e293b;
            --light: #f8fafc;
            --border: #e2e8f0;
            --shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 20px 60px rgba(67, 97, 238, 0.12);
            --gradient: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .form-container {
            max-width: 700px;
            width: 100%;
            background: white;
            border-radius: 30px;
            box-shadow: var(--shadow);
            overflow: hidden;
            animation: slideUp 0.6s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-header {
            background: var(--gradient);
            padding: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .form-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .form-header h1 {
            color: white;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .form-header p {
            color: rgba(255,255,255,0.9);
            font-size: 16px;
            position: relative;
            z-index: 1;
        }

        .form-body {
            padding: 40px;
            background: white;
        }

        .form-row {
            margin-bottom: 25px;
            position: relative;
        }

        .form-row label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 14px;
            color: var(--dark);
            letter-spacing: 0.3px;
        }

        .form-row label i {
            color: var(--primary);
            margin-right: 8px;
            width: 20px;
        }

        .form-control {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid var(--border);
            border-radius: 16px;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: white;
            color: var(--dark);
            appearance: none;
            -webkit-appearance: none;
        }

        .form-control:hover {
            border-color: var(--primary);
            background: var(--primary-light);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
            background: white;
        }

        select.form-control {
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%234361ee' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 18px center;
            padding-right: 50px;
        }

        .input-icon {
            position: relative;
        }

        .input-icon i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 18px;
        }

        .input-icon input {
            padding-left: 50px;
        }

        .form-row-small {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .button-row {
            display: flex;
            gap: 15px;
            margin-top: 40px;
            justify-content: flex-end;
        }

        .btn {
            padding: 14px 32px;
            border: none;
            border-radius: 16px;
            font-size: 16px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            letter-spacing: 0.3px;
        }

        .btn-primary {
            background: var(--gradient);
            color: white;
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
            flex: 1;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(67, 97, 238, 0.4);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-secondary {
            background: var(--light);
            color: var(--dark);
            border: 2px solid var(--border);
        }

        .btn-secondary:hover {
            background: white;
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
        }

        .btn i {
            font-size: 18px;
        }

        .info-box {
            background: var(--primary-light);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            border-left: 5px solid var(--primary);
        }

        .info-box i {
            font-size: 24px;
            color: var(--primary);
        }

        .info-box p {
            color: var(--dark);
            font-size: 14px;
            line-height: 1.6;
            margin: 0;
        }

        .required-indicator {
            color: var(--danger);
            margin-left: 4px;
        }

        .floating-effect {
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
            100% { transform: translateY(0px); }
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--light);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }

        /* Responsive */
        @media (max-width: 640px) {
            .form-container {
                margin: 15px;
            }

            .form-header {
                padding: 30px 20px;
            }

            .form-header h1 {
                font-size: 24px;
            }

            .form-body {
                padding: 25px 20px;
            }

            .form-row-small {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .button-row {
                flex-direction: column-reverse;
            }

            .btn {
                width: 100%;
            }
        }

        /* Loading state */
        .btn-loading {
            position: relative;
            pointer-events: none;
            opacity: 0.8;
        }

        .btn-loading i {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Success animation */
        .success-check {
            animation: checkmark 0.5s ease-in-out;
        }

        @keyframes checkmark {
            0% { transform: scale(0); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
    </style>
</head>

<body>
    <div class="form-container">
        <div class="form-header">
            <h1><i class="fas fa-copy floating-effect"></i> Copy API</h1>
            <p>Copy API parameters between models</p>
        </div>

        <div class="form-body">
          

            <!-- Form Fields -->
            <div class="form-row">
                <label>
                    <i class="fas fa-database"></i>
                    From Model Name <span class="required-indicator">*</span>
                </label>
                <select name="from_model" class="form-control" required>
                    <?php foreach ($model_options as $k => $v): ?>
                        <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <label>
                    <i class="fas fa-arrow-right"></i>
                    To Model Name <span class="required-indicator">*</span>
                </label>
                <select name="to_model" class="form-control" required>
                    <?php foreach ($model_options as $k => $v): ?>
                        <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row input-icon">
                <label>
                    <i class="fas fa-pencil-alt"></i>
                    Existing Parameter <span class="required-indicator">*</span>
                </label>
                <i class="fas fa-search"></i>
                <input type="text" name="existing_param" class="form-control" 
                       placeholder="Enter existing parameter name" required>
            </div>

            <div class="form-row input-icon">
                <label>
                    <i class="fas fa-tag"></i>
                    New Parameter Name <span class="required-indicator">*</span>
                </label>
                <i class="fas fa-plus-circle"></i>
                <input type="text" name="new_param" class="form-control" 
                       placeholder="Enter new parameter name" required>
            </div>

            <div class="form-row">
                <label>
                    <i class="fas fa-box"></i>
                    New Product Name <span class="required-indicator">*</span>
                </label>
                <select name="new_product" class="form-control" required>
                    <?php foreach ($product_options as $k => $v): ?>
                        <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <label>
                    <i class="fas fa-file"></i>
                    Page Name <span class="required-indicator">*</span>
                </label>
                <select name="page_name" class="form-control" required>
                    <?php foreach ($page_options as $k => $v): ?>
                        <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Additional Options (Optional) -->
            <div class="form-row-small" style="margin-top: 30px;">
                <div class="form-row" style="margin-bottom: 0;">
                    <label style="margin-bottom: 0; display: flex; align-items: center;">
                        <input type="checkbox" name="overwrite_existing" value="1" 
                               style="width: 18px; height: 18px; margin-right: 10px; accent-color: var(--primary);">
                        <span style="font-weight: normal;">Overwrite existing parameters</span>
                    </label>
                </div>
                <div class="form-row" style="margin-bottom: 0;">
                    <label style="margin-bottom: 0; display: flex; align-items: center;">
                        <input type="checkbox" name="include_subparams" value="1" 
                               style="width: 18px; height: 18px; margin-right: 10px; accent-color: var(--primary);" checked>
                        <span style="font-weight: normal;">Include sub-parameters</span>
                    </label>
                </div>
            </div>

            <!-- Buttons -->
            <div class="button-row">
                <button type="button" class="btn btn-secondary" onclick="window.history.back()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-copy"></i> Copy Configuration
                </button>
            </div>
        </div>
    </div>

    <!-- JavaScript for enhanced functionality -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('copy-api-form');
            const submitBtn = document.getElementById('submitBtn');

            // Form submission with loading state
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Basic validation
                const required = form.querySelectorAll('[required]');
                let isValid = true;
                
                required.forEach(field => {
                    if (!field.value) {
                        field.style.borderColor = '#ef4444';
                        isValid = false;
                        
                        // Add shake animation
                        field.classList.add('shake');
                        setTimeout(() => field.classList.remove('shake'), 500);
                    } else {
                        field.style.borderColor = '';
                    }
                });

                if (!isValid) {
                    showNotification('Please fill in all required fields', 'error');
                    return;
                }

                // Show loading state
                submitBtn.classList.add('btn-loading');
                submitBtn.innerHTML = '<i class="fas fa-spinner"></i> Processing...';
                submitBtn.disabled = true;

                // Simulate form submission (replace with actual form submit)
                setTimeout(() => {
                    // Success state
                    submitBtn.classList.remove('btn-loading');
                    submitBtn.innerHTML = '<i class="fas fa-check"></i> Copied Successfully!';
                    
                    showNotification('Configuration copied successfully!', 'success');
                    
                    // Reset button after delay
                    setTimeout(() => {
                        submitBtn.innerHTML = '<i class="fas fa-copy"></i> Copy Configuration';
                        submitBtn.disabled = false;
                        
                        // Actually submit the form
                        form.submit();
                    }, 1500);
                }, 2000);
            });

            // Input validation on blur
            const inputs = document.querySelectorAll('input[required], select[required]');
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (!this.value) {
                        this.style.borderColor = '#ef4444';
                    } else {
                        this.style.borderColor = '';
                    }
                });

                input.addEventListener('input', function() {
                    this.style.borderColor = '';
                });
            });

            // Character counter for text inputs
            const textInputs = document.querySelectorAll('input[type="text"]');
            textInputs.forEach(input => {
                const counter = document.createElement('small');
                counter.style.cssText = 'position: absolute; right: 10px; bottom: -20px; font-size: 12px; color: #64748b;';
                input.parentNode.style.position = 'relative';
                
                input.addEventListener('input', function() {
                    counter.textContent = `${this.value.length} characters`;
                });
                
                input.parentNode.appendChild(counter);
            });

            // Confirmation for critical action
            form.addEventListener('submit', function(e) {
                const fromModel = form.querySelector('[name="from_model"]').value;
                const toModel = form.querySelector('[name="to_model"]').value;
                
                if (fromModel === toModel) {
                    e.preventDefault();
                    showNotification('Source and destination models cannot be the same', 'warning');
                }
            });

            // Add CSS for shake animation
            const style = document.createElement('style');
            style.textContent = `
                @keyframes shake {
                    0%, 100% { transform: translateX(0); }
                    10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
                    20%, 40%, 60%, 80% { transform: translateX(5px); }
                }
                .shake {
                    animation: shake 0.5s ease-in-out;
                }
            `;
            document.head.appendChild(style);
        });

        // Notification system
        function showNotification(message, type = 'info') {
            // Remove existing notification
            const existing = document.querySelector('.custom-notification');
            if (existing) existing.remove();

            // Create notification element
            const notification = document.createElement('div');
            notification.className = `custom-notification ${type}`;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 25px;
                border-radius: 12px;
                background: white;
                box-shadow: 0 5px 20px rgba(0,0,0,0.15);
                display: flex;
                align-items: center;
                gap: 12px;
                z-index: 9999;
                animation: slideInRight 0.3s ease;
                border-left: 4px solid ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#f59e0b'};
            `;

            let icon = '';
            if (type === 'success') icon = '✅';
            else if (type === 'error') icon = '❌';
            else if (type === 'warning') icon = '⚠️';

            notification.innerHTML = `
                <span style="font-size: 20px;">${icon}</span>
                <span style="color: #1e293b; font-weight: 500;">${message}</span>
                <button onclick="this.parentElement.remove()" style="border: none; background: none; cursor: pointer; font-size: 18px; margin-left: 10px;">&times;</button>
            `;

            document.body.appendChild(notification);

            // Auto remove after 3 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.style.animation = 'slideOutRight 0.3s ease';
                    setTimeout(() => notification.remove(), 300);
                }
            }, 3000);

            // Add animation styles
            const style = document.createElement('style');
            style.textContent = `
                @keyframes slideInRight {
                    from {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                    to {
                        transform: translateX(0);
                        opacity: 1;
                    }
                }
                @keyframes slideOutRight {
                    from {
                        transform: translateX(0);
                        opacity: 1;
                    }
                    to {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        }

        // Preview functionality
        function previewConfiguration() {
            const fromModel = document.querySelector('[name="from_model"]').value;
            const toModel = document.querySelector('[name="to_model"]').value;
            const existingParam = document.querySelector('[name="existing_param"]').value;
            const newParam = document.querySelector('[name="new_param"]').value;

            const previewHtml = `
                <div style="background: #f8fafc; padding: 20px; border-radius: 12px; margin-top: 20px;">
                    <h4 style="margin-bottom: 15px; color: #1e293b;">Configuration Preview</h4>
                    <div style="display: grid; gap: 10px;">
                        <div><strong>From:</strong> ${fromModel || 'Not selected'}</div>
                        <div><strong>To:</strong> ${toModel || 'Not selected'}</div>
                        <div><strong>Parameter:</strong> ${existingParam || 'Not specified'}</div>
                        <div><strong>New Name:</strong> ${newParam || 'Not specified'}</div>
                    </div>
                </div>
            `;

            const existingPreview = document.querySelector('.config-preview');
            if (existingPreview) existingPreview.remove();

            const previewDiv = document.createElement('div');
            previewDiv.className = 'config-preview';
            previewDiv.innerHTML = previewHtml;
            
            document.querySelector('.form-body').appendChild(previewDiv);
        }

        // Add preview button
        const previewBtn = document.createElement('button');
        previewBtn.type = 'button';
        previewBtn.className = 'btn btn-secondary';
        previewBtn.style.marginRight = '10px';
        previewBtn.innerHTML = '<i class="fas fa-eye"></i> Preview';
        previewBtn.onclick = previewConfiguration;
        
        const buttonRow = document.querySelector('.button-row');
        buttonRow.insertBefore(previewBtn, buttonRow.firstChild);
    </script>
</body>
</html>
<?php echo form_close(); ?>
