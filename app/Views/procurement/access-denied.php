<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Procurement Access Denied</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            background: #f8fafd;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #202124;
        }
        .card {
            width: min(520px, calc(100% - 32px));
            background: #fff;
            border: 1px solid #dadce0;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 1px 2px rgba(60, 64, 67, 0.08);
        }
        .mark {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #fce8e6;
            color: #a50e0e;
            display: grid;
            place-items: center;
            font-weight: 700;
            margin-bottom: 16px;
        }
        h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 500;
        }
        p {
            color: #5f6368;
            line-height: 1.6;
        }
        .box {
            border: 1px solid #dadce0;
            border-radius: 12px;
            padding: 14px;
            background: #f8fafd;
            font-size: 13px;
            color: #3c4043;
        }
        a {
            display: inline-block;
            margin-top: 18px;
            background: #1a73e8;
            color: #fff;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 13px;
        }
    </style>
</head>
<body>
<div class="card">
    <div class="mark">!</div>
    <h1>Procurement access denied</h1>
    <p>Your main website account is valid, but this user has not been added to the Procurement access list yet.</p>
    <div class="box">
        User ID:
        <?php echo isset($main_user['id']) ? (int) $main_user['id'] : 0; ?>
        <br>
        Email:
        <?php echo isset($main_user['email']) ? htmlspecialchars($main_user['email']) : ''; ?>
    </div>
    <a href="<?= site_url('/') ?>">Back to dashboard</a>
</div>
</body>
</html>
