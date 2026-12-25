<div id="page-content" class="page-wrapper clearfix scrollable-page">
  <div class="card">
    <div class="page-title clearfix">
      <h1><?php echo 'APIS'; ?></h1>
    </div>
    <div class="table-responsive">
      <table id="item-table" class="display" cellspacing="0" width="100%"></table>
    </div>
  </div>
</div>

<!-- Full-Screen Modal -->
<div id="rowModal">
  <div class="modal-content">
    <span class="close-btn">&times;</span>
    <h3>Row Details</h3>
    <table id="rowDetailsTable" border="1" width="100%"></table>
  </div>
</div>

<style>
.scrollable-page {
  max-height: 500px;
  overflow-y: auto;
}

/* Modal overlay */
#rowModal {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0,0,0,0.7);
  display: none;
  z-index: 9999;
}

/* Full screen modal content */
.modal-content {
  position: relative;
  background: #fff;
  width: 100%;
  height: 100%;
  margin: 0;
  padding: 20px;
  overflow-y: auto;
  border-radius: 0;
}

.close-btn {
  position: absolute;
  top: 15px;
  right: 20px;
  cursor: pointer;
  font-size: 24px;
  font-weight: bold;
}

#rowDetailsTable td {
  padding: 6px;
  border: 1px solid #ccc;
}
#rowDetailsTable tr:nth-child(odd) {
  background: #f9f9f9;
}

/* Prevent double confirmation */
.delete-confirm {
  pointer-events: none;
}
</style>

<script>
// Global flag to prevent double confirmation
var deleteInProgress = false;

function buildDetailsTable(headers, row){
  let html = "";
  for (let i=0; i<headers.length; i++){
    let param = headers[i] || ("Column "+(i+1));
    let value = row[i] || "";

    if(param && value){
      if(param === "User Id" && value.toLowerCase().includes("edit")){
        html += `<tr style="background:#ffecec; color:black; font-weight:bold;">
                  <td><b>${param}</b></td>
                  <td>${value}</td>
                </tr>`;
      }
      else if(param === "User Id" && value.toLowerCase().includes("delete")){
        html += `<tr style="background:#fff0f0; color:black; font-weight:bold;">
                  <td><b>${param}</b></td>
                  <td>${value}</td>
                </tr>`;
      }
      else {
        html += `<tr><td><b>${param}</b></td><td>${value}</td></tr>`;
      }
    }
  }
  return html;
}

$(document).ready(function(){
  var $tbl = $('#item-table');

  $tbl.appTable({
    source: '<?php echo_uri("items/list_data2/".$itemid) ?>',
    order: [[0, 'desc']],
    columns: [
      // Column 0
      {title: "Brand Name", visible:false},
      // Column 1
      {title: "Brand logo", visible:false},
      // Column 2
      {title: "Product Name", visible:false},
      // Column 3
      {title: "Device Image", visible:false},
      // Column 4
      {title: "Model Name", visible:false},
      // Column 5
      {title: "Product Description", visible:false},
      // Column 6
      {title: "Number of pages", visible:false},
      // Column 7
      {title: "Date", visible:false},
      // Column 8
      {title: "itemid", visible:false},
      // Column 9
      {title: "filename", visible:false},
      // Column 10
      {title: "apidate", visible:false},
      // Column 11 - Parameter Name
      {
        title: "Parameter Name",
        class: "text-left",
        render: function(data, type, row){
          return '<b>' + data + '</b>';
        }
      },
      // Column 12 - Action
      {
        title: "Action",
        class: "text-center",
        orderable: false,
        print_details: false,
        render: function(){
          return '<button class="btn btn-sm btn-info view-btn">View</button>';
        }
      },
      // Column 13-94 (82 hidden columns)
      {title: "Command Dataflow", visible:false},
      {title: "Command framesize", visible:false},
      {title: "Command no of rows", visible:false},
      {title: "Command frametrigger", visible:false},
      {title: "Command multipleui", visible:false},
      {title: "Command triggerui", visible:false},
      {title: "Response Dataflow", visible:false},
      {title: "Response Framesize", visible:false},
      {title: "Response no of rows", visible:false},
      {title: "Response Frametrigger", visible:false},
      {title: "Response multipleui", visible:false},
      {title: "Response triggerui", visible:false},
      {title: "Error Dataflow", visible:false},
      {title: "Error Framesize", visible:false},
      {title: "Error no of rows", visible:false},
      {title: "Error Frametrigger", visible:false},
      {title: "Error multipleui", visible:false},
      {title: "Error triggerui", visible:false},
      {title: "Command startBytePosition", visible:false},
      {title: "Command endBytePosition", visible:false},
      {title: "Command fieldDescription", visible:false},
      {title: "Command numberOfBytes", visible:false},
      {title: "Command bitSize", visible:false},
      {title: "Command dataType", visible:false},
      {title: "Command valueDefinition", visible:false},
      {title: "Command displayValueMin", visible:false},
      {title: "Command displayValueMax", visible:false},
      {title: "Command valueInHexMin", visible:false},
      {title: "Command valueInHexMax", visible:false},
      {title: "Command uiType", visible:false},
      {title: "Command uiId", visible:false},
      {title: "Command uiPageNo", visible:false},
      {title: "Command asperUI", visible:false},
      {title: "Command Serial Number asperUI", visible:false},
      {title: "Command asperuivalue", visible:false},
      {title: "Command uiDescriptionInOut", visible:false},
      {title: "Command sliderStepValue", visible:false},
      {title: "Command defaultvalue", visible:false},
      {title: "Command developerNotes", visible:false},
      {title: "Response startBytePosition", visible:false},
      {title: "Response endBytePosition", visible:false},
      {title: "Response fieldDescription", visible:false},
      {title: "Response numberOfBytes", visible:false},
      {title: "Response bitSize", visible:false},
      {title: "Response dataType", visible:false},
      {title: "Response valueDefinition", visible:false},
      {title: "Response displayValueMin", visible:false},
      {title: "Response displayValueMax", visible:false},
      {title: "Response valueInHexMin", visible:false},
      {title: "Response valueInHexMax", visible:false},
      {title: "Response uiType", visible:false},
      {title: "Response uiId", visible:false},
      {title: "Response uiPageNo", visible:false},
      {title: "Response asperUI", visible:false},
      {title: "Response Serial Number asperUI", visible:false},
      {title: "Response asperuivalue", visible:false},
      {title: "Response uiDescriptionInOut", visible:false},
      {title: "Response sliderStepValue", visible:false},
      {title: "Response defaultvalue", visible:false},
      {title: "Response developerNotes", visible:false},
      {title: "Error startBytePosition", visible:false},
      {title: "Error endBytePosition", visible:false},
      {title: "Error fieldDescription", visible:false},
      {title: "Error numberOfBytes", visible:false},
      {title: "Error bitSize", visible:false},
      {title: "Error dataType", visible:false},
      {title: "Error valueDefinition", visible:false},
      {title: "Error displayValueMin", visible:false},
      {title: "Error displayValueMax", visible:false},
      {title: "Error valueInHexMin", visible:false},
      {title: "Error valueInHexMax", visible:false},
      {title: "Error uiType", visible:false},
      {title: "Error uiId", visible:false},
      {title: "Error uiPageNo", visible:false},
      {title: "Error asperUI", visible:false},
      {title: "Error Serial Number asperUI", visible:false},
      {title: "Error asperuivalue", visible:false},
      {title: "Error uiDescriptionInOut", visible:false},
      {title: "Error sliderStepValue", visible:false},
      {title: "Error defaultvalue", visible:false},
      {title: "Error developerNotes", visible:false},
      // Column 95 - Update (LAST COLUMN - index 95)
      {
        title: "Update",
        class: "text-center",
        orderable: false,
        // Remove the data parameter to prevent accessing column 95
        // Let it use the default column index which should be correct
        render: function(data, type, row){
          // data will automatically be the correct column value
          return data || "";
        }
      }
      // REMOVED: {title: "Options", visible:false} - This was column 96 causing the error
    ]
  });

  var dt = $tbl.DataTable();

  // Debug: Check column count
  console.log("Total columns defined:", dt.columns().count());
  
  // View button
  $('#item-table tbody').on('click', '.view-btn', function(e){
    e.stopPropagation(); // Prevent event bubbling
    var row = dt.row($(this).closest('tr')).data();
    var headers = dt.columns().header().to$().map(function(){return $(this).text();}).get();
    $('#rowDetailsTable').html(buildDetailsTable(headers, row));
    $('#rowModal').fadeIn(200);
  });

  // Close view modal
  $(document).on('click', '.close-btn', function(){
    $('#rowModal').fadeOut(200);
  });

  // SINGLE DELETE HANDLER - Prevents double execution
  $(document).off('click', '.delete, a.delete, [href*="delete"]').on('click', '.delete, a.delete, [href*="delete"]', function(e) {
    // Prevent multiple triggers
    if (deleteInProgress) {
      e.preventDefault();
      e.stopImmediatePropagation();
      return false;
    }
    
    e.preventDefault();
    e.stopPropagation();
    
    var $this = $(this);
    var deleteUrl = $this.attr('href');
    
    if (!deleteUrl) {
      return false;
    }
    
    // Set flag to prevent double execution
    deleteInProgress = true;
    
    // Single confirmation dialog
    if (confirm("Are you sure you want to delete this item?")) {
      // Add loading class to prevent further clicks
      $this.addClass('delete-confirm');
      
      // Submit via form for proper DELETE method
      var form = document.createElement('form');
      form.method = 'POST';
      form.action = deleteUrl;
      form.style.display = 'none';
      
      // Add CSRF token if available
      var csrfToken = document.querySelector('meta[name="csrf-token"]');
      if (csrfToken) {
        var csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = csrfToken.getAttribute('content');
        form.appendChild(csrfInput);
      }
      
      // Add method spoofing for DELETE
      var methodInput = document.createElement('input');
      methodInput.type = 'hidden';
      methodInput.name = '_method';
      methodInput.value = 'DELETE';
      form.appendChild(methodInput);
      
      document.body.appendChild(form);
      form.submit();
    } else {
      // Reset flag if user cancels
      deleteInProgress = false;
    }
    
    return false;
  });

  // Reset delete flag after form submission
  $(window).on('beforeunload', function() {
    deleteInProgress = false;
  });

  // Also close modal when clicking outside
  $(document).on('click', function(e) {
    if ($(e.target).is('#rowModal')) {
      $('#rowModal').fadeOut(200);
    }
  });

  // Prevent modal close when clicking inside
  $('.modal-content').on('click', function(e) {
    e.stopPropagation();
  });
});
</script>
