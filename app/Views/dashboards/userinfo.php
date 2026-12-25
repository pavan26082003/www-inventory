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
  <div id="step-email-ip">
          <label>Email:<br>
           <input type="email" id="input_email" placeholder="Enter your email" class="form-control" required>
          </label><br>
           <button type="button" class="btn btn-info" onclick="sendOtp()">Send OTP</button>
        </div>

        <div id="otp-message">
          ✅ OTP sent successfully! Please check your email.
        </div>
         <div id="otp-box">
          <label>Enter OTP:<br>
            <input type="text" id="input_otp" placeholder="Enter OTP" class="form-control">
          </label><br>
          <button type="button" class="btn btn-success" onclick="verifyOtp()">Verify OTP</button>
        </div>
<script>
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

</body>
</html>
</script>
