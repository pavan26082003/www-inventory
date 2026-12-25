
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'MESSAGES' ?></title>
    <!-- Your existing stylesheets -->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/vendor/bootstrap/css/bootstrap.min.css">
    <!-- ... other stylesheets ... -->






<!--link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/vendor/bootstrap/css/bootstrap.min.css"-->
    <!-- Font Awesome CSS-->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/vendor/font-awesome/css/font-awesome.min.css">
    <!-- Fontastic Custom icon font-->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/css/fontastic.css">
    <!-- Google fonts - Roboto -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto:300,400,500,700">
    <!-- jQuery Circle-->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/css/grasp_mobile_progress_circle-1.0.0.min.css">
    <!-- Custom Scrollbar-->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.css">
    <!-- theme stylesheet-->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/css/style.default.css" id="theme-stylesheet">
    <!-- Custom stylesheet - for your changes-->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/css/custom.css">
    <!-- Favicon-->
    <link rel="shortcut icon" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/img/favicon.ico">





<div id="page-content" class="page-wrapper clearfix">
          
    <div class="row">

        <div class="box">
            <div class="box-content message-button-list">
                <ul class="list-group ">
                    <?php echo modal_anchor(get_uri("messages/modal_form"), app_lang('compose'), array("class" => "list-group-item", "title" => app_lang('send_message'))); ?> 

                    <?php echo anchor(get_uri("messages/inbox"), app_lang('inbox'), array("class" => "list-group-item")); ?>

                    <?php echo anchor(get_uri("messages/sent_items"), app_lang('sent_items'), array("class" => "list-group-item")); ?>
                </ul>
            </div>


            <div class="box-content message-view ps-3" >
                <div class="row">
                    <div class="col-sm-12 col-md-5">
                        <div id="message-list-box" class="card">
                            <div class="card-header p10 clearfix no-border">
                                <div class="float-start p5">
                                    <?php
                                    if ($mode === "inbox") {
                                        echo "<i data-feather='inbox' class='icon-16'></i> " . app_lang('inbox');
                                    } else if ($mode === "sent_items") {
                                        echo "<i data-feather='send' class='icon-16'></i> " . app_lang('sent_items');
                                    }
                                    ?>
                                </div>
                                <div class="float-end">
                                    <input type="text" id="search-messages" class="datatable-search" placeholder="<?php echo app_lang('search') ?>">
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table id="message-table" class="display no-thead no-padding clickable" cellspacing="0" width="100%">            
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-12 col-md-7">
                        <div id="message-details-section" class="card"> 
                            <div id="empty-message" class="text-center mb15 box">
                                <div class="box-content" style="vertical-align: middle; height: 100%"> 
                                    <div><?php echo app_lang("select_a_message"); ?></div>
                                    <i data-feather="mail" width="10rem" height="10rem" style="color:rgba(128, 128, 128, 0.1)"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


    </div>
</div>



<style type="text/css">
/* --- 1. GLOBAL UI & BACKGROUND --- */
body {
    background-color: #f4f6f9 !important;
    font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
    color: #334155;
}

#page-content { padding: 25px; }

/* --- 2. SIDEBAR & COMPOSE (MODERATED DESIGN) --- */
.message-button-list .list-group-item {
    border: none !important;
    padding: 12px 18px !important;
    font-weight: 600;
    border-radius: 10px !important;
    margin-bottom: 5px;
    transition: all 0.2s ease;
}

/* COMPOSE: Changed to a Lighter, Soft Slate Blue */
.message-button-list a.list-group-item:first-child {
    background: #64748b !important; /* Lighter slate color */
    color: #ffffff !important;
    height: 46px !important;
    display: flex !important;
    justify-content: center;
    align-items: center;
    font-size: 17px !important;
    font-weight:20px;
    margin-bottom: 25px !important;
    box-shadow: 0 4px 10px rgba(100, 116, 139, 0.2) !important;
}

.message-button-list a.list-group-item:first-child:hover {
    background: #475569 !important; /* Slightly darker on hover */
    transform: translateY(-1px);
}

/* INBOX: Lighter appearance with soft blue text */
.message-button-list a[href*="messages/inbox"] {
    color: #64748b !important;
    background: transparent !important;
}

/* SENT ITEMS: Lighter appearance with soft emerald text */
.message-button-list a[href*="messages/sent_items"] {
    
    background: transparent !important;
}

/* Sidebar Hover - Lightweight Black Theme */
.message-button-list a.list-group-item:not(:first-child):hover {
    background: rgba(0, 0, 0, 0.03) !important; /* Very subtle smoke hover */
    color: #334155 !important;
}

/* Active State for Inbox/Sent items */
.message-button-list a.active {
    background: rgba(100, 116, 139, 0.08) !important; /* Light tint for active state */
    color: #1e293b !important;
}

/* --- 3. MIDDLE PANEL: THE ONE-ROW HEADER FIX --- */
#message-list-box {
    border: none !important;
    border-radius: 16px !important;
    background: #ffffff !important;
    box-shadow: 0 2px 15px rgba(0, 0, 0, 0.04);
}

/* Force Sent Items Title & Search into ONE ROW */
.card-header {
    background: transparent !important;
    padding: 15px 20px !important;
    border-bottom: 1px solid #f1f5f9 !important;
    display: flex !important;           
    flex-direction: row !important;
    align-items: center !important;      
    justify-content: space-between !important; 
}

.card-header .float-start {
    font-size: 17px !important;
    font-weight: 800 !important;
    color: #1e293b !important;
    margin: 0 !important;
    white-space: nowrap; /* Prevents title from wrapping */
}

/* Adjusting the Search Container in the Row */
.card-header .float-end {
    float: none !important; 
    flex-grow: 1;           
    max-width: 220px;       /* Controlled width for a clean look */
    margin-left: 15px;
}

/* Search Box Styling */
.datatable-search {
    background-color: #f8fafc !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 10px !important;
    height: 36px !important; 
    width: 100% !important;
    padding-left: 35px !important;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.5'%3E%3Ccircle cx='11' cy='11' r='8'%3E%3C/circle%3E%3Cline x1='21' y1='21' x2='16.65' y2='16.65'%3E%3C/line%3E%3C/svg%3E") !important;
    background-repeat: no-repeat !important;
    background-position: 12px center !important;
}

//* --- 4. CHAT LIST: PREMIUM MINIMALIST SELECTION --- */
#message-table tr {
    transition: all 0.2s ease;
    border-bottom: 1px solid #f1f5f9 !important;
}

/* Very light smoke hover */
#message-table tr:hover {
    background-color: rgba(0, 0, 0, 0.02) !important; 
}

/* ACTIVE STATE: Light Slate with a Bold Left Indicator */
#message-table tr.active {
    background-color: #f8fafc !important; /* Softest blue-grey */
    border-left: 4px solid #64748b !important; /* Matches your Compose button */
}

/* Fix for the text inside the active row */
#message-table tr.active td, 
#message-table tr.active span {
    background: transparent !important;
    color: #1e293b !important; /* Keeps text crisp and dark */
    font-weight: 600 !important;
}

/* --- 5. RIGHT CHAT PANE --- */
#message-details-section {
    border: none !important;
    border-radius: 16px !important;
    background: #ffffff !important;
    padding-right: 50px !important;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
}

/* Timestamp Alignment Fix */
#message-details-section .text-off {
    display: block !important;
    text-align: right !important;
    padding-right: 10px !important;
    margin-bottom: 15px !important;
}

#message-details-section .text-off span {
    font-size: 11px !important;
    font-weight: 700 !important;
    color: #94a3b8 !important;
    text-transform: uppercase;
}

/* --- 6. CLEANUP --- */
.datatable-tools, .dataTables_info, .dataTables_length { display: none !important; }

/* --- 8. THE MASTER LOGO FIX (STAYS ON CLICK & IN DETAILS) --- */

/* 1. Target all profile images in the list and right pane */
#message-table img, 
#message-details-section img {
    width: 37px !important;
    height: 37px !important;
    border-radius: 50% !important;
    object-fit: cover !important;
    /* Use the URL as a background so it shows even if the image is broken */
    background: url("https://pxraja.com/wp-content/uploads/2024/07/no-dp_16.webp") no-repeat center !important;
    background-size: cover !important;
    /* Hide the 'broken' icon in the corner */
    color: transparent !important;
    text-indent: 10000px !important;
    overflow: hidden !important;
}

/* 2. Fix for Right Side Detail Pane Header */
#message-details-section .card-header img {
    margin-right: 15px !important;
    float: left !important;
}

/* 3. Ensure Logo stays when clicking (Active State) */
#message-table tr.active img {
    background: url("https://pxraja.com/wp-content/uploads/2024/07/no-dp_16.webp") no-repeat center !important;
    background-size: cover !important;
    visibility: visible !important;
}

/* 4. Force hide the browser's 'broken' border */
img:not([src]), img[src=""] {
    border: none !important;
    outline: none !important;
}


/* --- 10. RIGHT SIDE: ZERO GAP ALIGNMENT --- */

/* 1. Completely remove the broken img tag so it takes up zero space */
#message-details-section img {
    display: none !important;
}

/* 2. Reset the header container to have zero internal padding */
#message-details-section .card-header, 
#message-details-section .media-left,
#message-details-section .d-flex {
    position: relative !important;
    padding-left: 40px !important; /* 37px logo width + 3px tiny gap */
    padding-top: 0 !important;
    margin-left: 0px !important;
    display: flex !important;
    align-items: center !important;
}

/* 3. Anchor the logo to the far left corner */
#message-details-section .card-header::before,
#message-details-section .media-left::before,
#message-details-section .d-flex::before {
    content: "" !important;
    position: absolute !important;
    left: 0px !important;
    top: 0px !important;
    width: 37px !important;
    height: 37px !important;
    background-image: url("https://pxraja.com/wp-content/uploads/2024/07/no-dp_16.webp") !important;
    background-size: cover !important;
    background-position: center !important;
    border-radius: 50% !important;
    z-index: 10 !important;
}

/* 4. Remove all margins/paddings from the 'admin' text */
#message-details-section .float-start, 
#message-details-section .media-body,
#message-details-section .text-truncate {
    margin-left: 0 !important;
    padding-left: 0 !important;
    position: relative !important;
    left: 0 !important;
}

/* 5. Specifically target the 'To:' or name labels to prevent shifting */
#message-details-section .label, 
#message-details-section strong {
    margin-right: 2px !important;
}


</style>




<script type="text/javascript">
    $(document).ready(function () {
        var autoSelectIndex = "<?php echo $auto_select_index; ?>";
        $("#message-table").appTable({
            source: '<?php echo_uri("messages/list_data/" . $mode) ?>',
            order: [[1, "desc"]],
            columns: [
                {title: '<?php echo app_lang("message") ?>'},
                {targets: [1], visible: false},
                {targets: [2], visible: false}
            ],
            onInitComplete: function () {
                if (autoSelectIndex) {
                    //automatically select the message
                    var $tr = $("[data-index=" + autoSelectIndex + "]").closest("tr");
                    if ($tr.length)
                        $tr.trigger("click");
                }

                var $message_list = $("#message-list-box"),
                        $empty_message = $("#empty-message");
                if ($empty_message.length && $message_list.length) {
                    $empty_message.height($message_list.height());
                }
            }
        });

        var messagesTable = $('#message-table').DataTable();
        $('#search-messages').keyup(function () {
            messagesTable.search($(this).val()).draw();
        });


        /*load a message details*/
        $("body").on("click", "tr", function () {
            //remove unread class
            $(this).find(".unread").removeClass("unread");

            //don't load this message if already has selected.
            if (!$(this).hasClass("active")) {
                var message_id = $(this).find(".message-row").attr("data-id"),
                        reply = $(this).find(".message-row").attr("data-reply");
                if (message_id) {
                    $("tr.active").removeClass("active");
                    $(this).addClass("active");
                    $.ajax({
                        url: "<?php echo get_uri("messages/view"); ?>/" + message_id + "/<?php echo $mode ?>/" + reply,
                        dataType: "json",
                        success: function (result) {
                            if (result.success) {
                                $("#message-details-section").html(result.data);
                            } else {
                                appAlert.error(result.message);
                            }
                        }
                    });
                }

                //add index with tr for dlete the message
                $(this).addClass("message-container-" + $(this).find(".message-row").attr("data-index"));

            }
        });

    });
</script>



</head>
