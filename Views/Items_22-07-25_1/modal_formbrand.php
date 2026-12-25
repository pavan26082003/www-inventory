<?php
// $email = "oyeaamir29@gmail.com"; // Replace with actual session or DB value
// $ip = $_SERVER['REMOTE_ADDR'];   // Automatically gets user's IP
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Brand Choice Form</title>
  <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>

  <style>
    body { background: #f7f9fc; font-family: 'Segoe UI', sans-serif; }
    .modal-body { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
    .hidden { display: none; }
    #otp-message { display: none; color: green; margin-top: 10px; }
    #otp-box { display: none; margin-top: 10px; }
  </style>
</head>
<body>

<div class="container mt-5">

  <!-- CHOICE SECTION -->
  <div id="choiceSection" class="text-center">
    <h3 class="mb-4">Brand have Server?</h3>
    <button class="btn btn-success mr-3" onclick="showForm('yes')"> Yes</button>
    <button class="btn btn-danger" onclick="showForm('no')"> No</button>
  </div>
<br><br>

  <!-- FORM FOR BRAND - YES -->
   <div id="items-dropzone" class="post-dropzone container mt-4">
  <div id="brandYesForm" class="hidden mt-4">
    <h4>Brand Have Server</h4>
    <?php echo form_open_multipart(get_uri("items/savebrand"), array("id" => "yes-form", "class" => "general-form", "role" => "form")); ?>

      <div class="modal-body clearfix">

        <input type="hidden" name="brand_choice" value="Yes">

        <!-- STEP 1: Email + IP -->

        <div id="step-email-ip">
          <label>Email:<br>
           <input type="email" id="input_email" placeholder="Enter your email" class="form-control" required>
          </label><br>

          <label>IP Address:<br>
            <input type="text" id="input_ip" placeholder="Enter IP address" class="form-control" required>
          </label><br>

          <button type="button" class="btn btn-info" onclick="sendOtp()">Send OTP</button>
        </div>

        <div id="otp-message">
          ✅ OTP sent successfully! Please check your email.
        </div>

        <!-- STEP 2: OTP -->
        <div id="otp-box">
          <label>Enter OTP:<br>
            <input type="text" id="input_otp" placeholder="Enter OTP" class="form-control">
          </label><br>
          <button type="button" class="btn btn-success" onclick="verifyOtp()">Verify OTP</button>
        </div>

        <!-- STEP 3: Brand Details -->
         
        <div id="step-brand-details" style="display:none;">
          <div class="form-group">
            <label for="name">Brand Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>

          <div class="form-group">
            <label for="brandlogo">Brand Logo</label>
            <input type="file" class="form-control" name="brandlogo" onchange="showImagePreview(this, 'brandlogo-preview-yes')">
            <img id="brandlogo-preview-yes" style="display:none; max-height:100px;">
          </div>

          <div class="form-group">
            <label for="brand_category">Brand Category</label>
            <input type="text" name="brand_category" class="form-control">
          </div>

          <div class="form-group">
            <label for="year_established">Year Established</label>
            <input type="number" name="year_established" class="form-control">
          </div>
       
<!-- DIGITAL PRESENCE -->
<div class="form-group">
  <a class="btn btn-link text-primary" data-toggle="collapse" href="#digitalPresence" role="button" aria-expanded="false" aria-controls="digitalPresence">
    1) Digital Presence
  </a>
  <div class="collapse" id="digitalPresence">
    <div class="card card-body">
      <div class="form-group"><label for="website_url">Official Website URL</label><input type="url" name="website_url" id="website_url" class="form-control" placeholder="Enter Official Website URL"></div>
      <div class="form-group"><label for="social_media">Social Media Profiles</label><input type="text" name="social_media" id="social_media" class="form-control" placeholder="Instagram, Twitter/X, Facebook, etc."></div>
      <div class="form-group"><label for="server_url">Server URL (if applicable)</label><input type="url" name="server_url" id="server_url" class="form-control" placeholder="Enter Server URL"></div>
      <div class="form-group"><label for="app_download_links">App Download Links (if applicable)</label><input type="url" name="app_download_links" id="app_download_links" class="form-control" placeholder="Enter App Download Links"></div>
    </div>
  </div>
</div>

<!-- SERVER INFORMATION -->
<div class="form-group">
  <a class="btn btn-link text-primary" data-toggle="collapse" href="#serverInfo" role="button" aria-expanded="false" aria-controls="serverInfo">
    2) Server-Specific Information (if brand has a server)
  </a>
  <div class="collapse" id="serverInfo">
    <div class="card card-body">
      <div class="form-group"><label for="server_name">Server Name</label><input type="text" name="server_name" id="server_name" class="form-control" placeholder="Enter Server Name"></div>
      <div class="form-group"><label for="server_type">Server Type</label><input type="text" name="server_type" id="server_type" class="form-control" placeholder="e.g., community, support, official, fan-made"></div>
      <div class="form-group"><label for="server_creation_date">Server Creation Date</label><input type="date" name="server_creation_date" id="server_creation_date" class="form-control"></div>
      <div class="form-group"><label for="server_member_count">Server Member Count (current)</label><input type="number" name="server_member_count" id="server_member_count" class="form-control" placeholder="Enter Current Member Count"></div>
      <div class="form-group"><label for="server_verification_status">Server Verification Status</label><input type="text" name="server_verification_status" id="server_verification_status" class="form-control" placeholder="Enter Verification Status"></div>
      <div class="form-group"><label for="server_invite_link">Server Invite Link (if public)</label><input type="url" name="server_invite_link" id="server_invite_link" class="form-control" placeholder="Enter Invite Link"></div>
    </div>
  </div>
</div>

<!-- ADDITIONAL INFORMATION -->
<div class="form-group">
  <a class="btn btn-link text-primary" data-toggle="collapse" href="#additionalInfo" role="button" aria-expanded="false" aria-controls="additionalInfo">
    3) Additional Useful Information
  </a>
  <div class="collapse" id="additionalInfo">
    <div class="card card-body">
      <div class="form-group"><label for="brand_description">Brand Description</label><textarea name="brand_description" id="brand_description" rows="3" class="form-control" placeholder="Enter Brand Description"></textarea></div>
      <div class="form-group"><label for="key_products">Key Products/Services</label><input type="text" name="key_products" id="key_products" class="form-control" placeholder="Enter Key Products/Services"></div>
      <div class="form-group"><label for="headquarters_location">Headquarters Location</label><input type="text" name="headquarters_location" id="headquarters_location" class="form-control" placeholder="Enter Headquarters Location"></div>
      <div class="form-group"><label for="parent_company">Parent Company</label><input type="text" name="parent_company" id="parent_company" class="form-control" placeholder="Enter Parent Company"></div>
      <div class="form-group"><label for="contact_email">Contact Email</label><input type="email" name="contact_email" id="contact_email" class="form-control" placeholder="Enter Contact Email"></div>
      <div class="form-group"><label for="partnerships">Partnerships/Collaborations</label><input type="text" name="partnerships" id="partnerships" class="form-control" placeholder="Enter Partnerships/Collaborations"></div>
    </div>
  </div>
</div>
 </div> 
      </div>



      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="goBack()">Back</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
 <?php echo form_close(); ?>

  </div>
</div>
  <!-- FORM FOR BRAND - NO -->
  <div id="brandNoForm" class="hidden mt-4">
    <h4>Brand Have No Server</h4>
    <?php echo form_open_multipart(get_uri("items/savebrand"), array("id" => "item-form", "class" => "general-form", "role" => "form")); ?>
    <div class="modal-body clearfix">
        <div class="form-group">
            <label for="name">Brand Name</label>
            <input type="text" id="name" name="name" class="form-control" required>
        </div>

        <div class="form-group">
            <label for="brandlogo">Brand Logo (Optional)</label>
            <input type="file" class="form-control" id="brandlogo" name="brandlogo" accept="image/*" onchange="showImagePreview(this, 'brandlogo-preview')">
            <img id="brandlogo-preview" style="display:none; max-height:100px;">
        </div>

        <div class="form-group">
            <label for="brand_category">Brand Category</label>
            <input type="text" id="brand_category" name="brand_category" class="form-control">
        </div>

        <div class="form-group">
            <label for="year_established">Year Established</label>
            <input type="number" id="year_established" name="year_established" class="form-control">
        </div>
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="goBack()">Back</button>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
    <?php echo form_close(); ?>
</div>


<script>
  function showForm(choice) {
    document.getElementById('choiceSection').style.display = 'none';
    if(choice === 'yes') {
      document.getElementById('brandYesForm').style.display = 'block';
    } else {
      document.getElementById('brandNoForm').style.display = 'block';
    }
  }

  function goBack() {
    document.getElementById('brandYesForm').style.display = 'none';
    document.getElementById('brandNoForm').style.display = 'none';
    document.getElementById('choiceSection').style.display = 'block';
  }

  function showImagePreview(input, previewId) {
    var preview = document.getElementById(previewId);
    var file = input.files[0];
    var reader = new FileReader();
    reader.onloadend = function () {
      preview.src = reader.result;
      preview.style.display = 'block';
    }
    if (file) {
      reader.readAsDataURL(file);
    } else {
      preview.src = '#';
      preview.style.display = 'none';
    }
  }

  function sendOtp() {
    const email = document.getElementById('input_email').value.trim();
    const ip = document.getElementById('input_ip').value.trim();

    if (!email || !ip) {
      alert("Please enter email and IP address.");
      return;
    }

    const payload = { email: email, ip_address: ip };

    fetch("http://localhost/call.php?action=send_otp", {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
      console.log("Send OTP Response:", data);
      if (data.status === 'success') {
        document.getElementById('step-email-ip').style.display = 'none';
        document.getElementById('otp-message').style.display = 'block';
        document.getElementById('otp-box').style.display = 'block';
      } else {
        alert(data.description || 'OTP sending failed!');
      }
    })
    .catch(err => {
      console.error("Send OTP Error:", err);
      alert('Something went wrong while sending OTP.');
    });
  }

  function verifyOtp() {
  const otp = document.getElementById('input_otp').value.trim();
  const email = document.getElementById('input_email').value.trim();

  if (!otp || !email) {
    alert('Please enter OTP and Email.');
    return;
  }

  const payload = {
    email: email,
    verification_code: otp
  };

  fetch('http://localhost/call.php?action=verify_otp', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  })
  .then(res => res.json())
  .then(data => {
    console.log("Verify OTP Response:", data);
    if (data.status === 'success') {
      alert("✅ OTP Verified!");
      document.getElementById('otp-box').style.display = 'none';
      document.getElementById('otp-message').style.display = 'none'; // ✅ Hides the OTP message
      document.getElementById('step-brand-details').style.display = 'block';
    } else {
      alert(data.description || '❌ Invalid OTP!');
    }
  })
  .catch(error => {
    console.error('Error verifying OTP:', error);
    alert('Verification failed!');
  });
}

</script>

</body>
</html>