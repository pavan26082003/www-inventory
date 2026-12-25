<?php
session_start();
$user_id = $login_user->id ?? null;
$_SESSION['user_id'] = $user_id;

// Example product details fallback
$product_details = $product_details ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --border-radius: 8px;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            color: #333;
        }
        
        .card {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            padding: 1.25rem;
            font-weight: 600;
            font-size: 1.25rem;
        }
        
        .card-body {
            padding: 2rem;
        }
        
        .detail-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--box-shadow);
        }
        
        .detail-card h3 {
            color: var(--primary-color);
            margin-bottom: 1.25rem;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .detail-item {
            display: flex;
            margin-bottom: 0.75rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #eee;
        }
        
        .detail-label {
            font-weight: 600;
            color: var(--dark-color);
            min-width: 200px;
        }
        
        .detail-value {
            color: #555;
            flex-grow: 1;
        }
        
        .table-container {
            display: flex;
            flex-direction: column;
            gap: 2rem;
            margin-top: 2rem;
        }
        
        @media (min-width: 992px) {
            .table-container {
                flex-direction: row;
            }
            
            .table-container > div {
                flex: 1;
            }
        }
        
        .dataTables_wrapper {
            background: white;
            border-radius: var(--border-radius);
            padding: 1rem;
            box-shadow: var(--box-shadow);
        }
        
        .badge-status {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 600;
            border-radius: 50rem;
        }
        
        .badge-online {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .badge-offline {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        
        .action-btns {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-action {
            padding: 0.375rem 0.75rem;
            border-radius: var(--border-radius);
            font-size: 0.875rem;
            transition: var(--transition);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-box-open me-2"></i>
                    Product Details
                </div>
                           </div>
            
                            
                           
                <!-- Tables Section -->
                <div class="table-container">
                    <div>
                        <h4 class="mb-3"><i class="fas fa-table me-2"></i>Product Attributes</h4>
                        <table id="item-table2" class="table table-hover" style="width:100%"></table>
                    </div>
                    
                    <div>
                        <h4 class="mb-3"><i class="fas fa-chart-bar me-2"></i>Performance Metrics</h4>
                        <table id="item-table6" class="table table-striped" style="width:100%"></table>
                    </div>
                </div>
                
                            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
    $(document).ready(function () {
        // Populate first table with product details
        const details = <?php echo json_encode($product_details); ?>;
        let table2Data = [];
        
        $.each(details, function (key, value) {
            table2Data.push([
                `<strong>${key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}</strong>`,
                value
            ]);
        });
        
        $('#item-table2').DataTable({
            data: table2Data,
            columns: [
                { title: "Attribute" },
                { title: "Value" }
            ],
            paging: false,
            searching: false,
            info: false,
            ordering: false,
            responsive: true
        });
        
        // Sample data for the second table (replace with your actual data)
        $('#item-table6').DataTable({
            data: [
                ["Uptime", "98.7%", "Last 30 days"],
                ["Response Time", "142ms", "Average"],
                ["Errors", "0.2%", "Last week"],
                ["Throughput", "1.2GB", "Daily average"],
                ["Power Consumption", "45W", "Peak"]
            ],
            columns: [
                { title: "Metric" },
                { title: "Value" },
                { title: "Period" }
            ],
            responsive: true,
            dom: '<"top"f>rt<"bottom"lip><"clear">',
            pageLength: 10
        });
    });
    </script>
</body>
</html>