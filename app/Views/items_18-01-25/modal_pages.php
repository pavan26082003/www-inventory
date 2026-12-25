<?php echo form_open_multipart(get_uri("items/save_pages"), array("id" => "file-form2", "class" => "general-form", "role" => "form")); ?>

<div id="form-items-container">
  <div id="form-items" style="display: flex; gap: 20px; align-items: center; margin-bottom: 10px;">
    <div class="form-group" style="flex: 1;">
      <label for="input-box-1">Page Name</label>
      <input 
        type="text" 
        name="input_box[]" 
        id="input-box-1" 
        class="form-control" 
        placeholder="Enter Page Name" 
        required 
        style="width: 100%;"
      >
    </div>

    <div class="form-group" style="flex: 1;">
      <label for="dropdown-1">ext</label>
      <select 
        name="dropdown[]" 
        id="dropdown-1" 
        class="form-control" 
        required 
        style="width: 100%;"
      >
        <option value="test">test</option>
        <option value="config">config</option>
        <option value="paring">pairing</option>
        <option value="operation">operation</option>
      </select>
    </div>
  </div>
</div>

<button type="button" id="add-more" class="btn btn-secondary">Add Page</button>
<button type="submit" class="btn btn-primary">Submit</button>

<?php echo form_close(); ?>

<style>
.general-form {
  max-width: 600px;
  margin: 0 auto;
  padding: 20px;
  border: 1px solid #ddd;
  border-radius: 8px;
  background-color: #f9f9f9;
}

.general-form .form-group {
  margin-bottom: 15px;
}

.general-form .form-group label {
  font-weight: 600;
  color: #333;
  display: block;
  margin-bottom: 8px;
}

.general-form .form-control {
  width: 100%;
  padding: 10px;
  font-size: 14px;
  border: 1px solid #ccc;
  border-radius: 4px;
  box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.1);
}

.general-form .form-control:focus {
  border-color: #007bff;
  box-shadow: 0 0 0 0.2rem rgba(38, 143, 255, 0.25);
}

.general-form button {
  padding: 10px;
  background-color: #007bff;
  color: white;
  border: none;
  border-radius: 4px;
  font-size: 16px;
  cursor: pointer;
  transition: background-color 0.3s;
}

.general-form button:hover {
  background-color: #0056b3;
}

#add-more {
  margin-top: 20px;
  margin-bottom: 20px;
  padding: 8px 12px;
  font-size: 20px;
  background-color: #28a745;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
}

#add-more:hover {
  background-color: #218838;
}
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
  $(document).ready(function() {
    var counter = 1;
    $('#add-more').click(function() {
      counter++;
      var newFormGroup = `
        <div id="form-items" style="display: flex; gap: 20px; align-items: center; margin-bottom: 10px;">
          <div class="form-group" style="flex: 1;">
            <label for="input-box-${counter}">Page Name</label>
            <input 
              type="text" 
              name="input_box[]" 
              id="input-box-${counter}" 
              class="form-control" 
              placeholder="Enter Page Name" 
              required 
              style="width: 100%;"
            >
          </div>

          <div class="form-group" style="flex: 1;">
            <label for="dropdown-${counter}">ext</label>
            <select 
              name="dropdown[]" 
              id="dropdown-${counter}" 
              class="form-control" 
              required 
              style="width: 100%;"
            >
              <option value="test">test</option>
              <option value="config">config</option>
              <option value="paring">pairing</option>
              <option value="operation">operation</option>
            </select>
          </div>
        </div>
      `;

      $('#form-items-container').append(newFormGroup);
    });
  });
</script>
