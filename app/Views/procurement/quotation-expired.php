<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quotation Link Closed</title>
    <link rel="stylesheet" href="<?= base_url('ProcurementAssets/css/procurement.css'); ?>">
    <style>
        .qlc-page,
        .qlc-page * {
            box-sizing: border-box;
        }

        body.proc-public-body {
            min-height: 100vh;
            margin: 0;
            background:
                radial-gradient(circle at top left, color-mix(in srgb, var(--red, #dc2626) 8%, transparent), transparent 34%),
                var(--bg, #f6f8fb);
            color: var(--text, #0f172a);
            font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif;
        }

        .qlc-page {
            width: 100%;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 18px;
        }

        .qlc-card {
            width: min(460px, 100%);
            border: 1px solid var(--line, #e2e8f0);
            border-radius: 8px;
            background: var(--card, #ffffff);
            box-shadow: var(--shadow, 0 18px 42px rgba(15, 23, 42, .08));
            overflow: hidden;
        }

        .qlc-card-head {
            display: grid;
            gap: 10px;
            justify-items: center;
            padding: 26px 24px 18px;
            text-align: center;
            background: color-mix(in srgb, var(--red, #dc2626) 5%, var(--card, #ffffff));
            border-bottom: 1px solid var(--line, #e2e8f0);
        }

        .qlc-icon {
            width: 44px;
            height: 44px;
            display: inline-grid;
            place-items: center;
            border-radius: 8px;
            border: 1px solid color-mix(in srgb, var(--red, #dc2626) 24%, var(--line, #e2e8f0));
            background: color-mix(in srgb, var(--red, #dc2626) 9%, var(--card, #ffffff));
            color: var(--red, #dc2626);
            font-size: 22px;
            line-height: 1;
            font-weight: 650;
        }

        .qlc-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 24px;
            padding: 5px 9px;
            border-radius: 999px;
            border: 1px solid color-mix(in srgb, var(--red, #dc2626) 26%, var(--line, #e2e8f0));
            background: color-mix(in srgb, var(--red, #dc2626) 8%, var(--card, #ffffff));
            color: var(--red, #dc2626);
            font-size: 10.5px;
            line-height: 1.1;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .qlc-title {
            margin: 0;
            color: var(--text, #0f172a);
            font-size: clamp(20px, 4vw, 25px);
            line-height: 1.15;
            font-weight: 650;
            letter-spacing: -.025em;
        }

        .qlc-body {
            display: grid;
            gap: 14px;
            padding: 18px 24px 24px;
            text-align: center;
        }

        .qlc-body p {
            margin: 0;
            color: var(--muted, #64748b);
            font-size: 13px;
            line-height: 1.55;
            font-weight: 400;
        }

        .qlc-note {
            border: 1px solid var(--line, #e2e8f0);
            border-radius: 8px;
            background: color-mix(in srgb, var(--card, #ffffff) 92%, var(--bg, #f6f8fb));
            padding: 10px 12px;
            color: var(--muted, #64748b);
            font-size: 12px;
            line-height: 1.45;
        }

        @media (max-width: 560px) {
            .qlc-page {
                padding: 12px;
                align-items: center;
            }

            .qlc-card-head {
                padding: 22px 16px 16px;
                gap: 9px;
            }

            .qlc-body {
                padding: 16px;
                gap: 12px;
            }

            .qlc-icon {
                width: 40px;
                height: 40px;
                font-size: 20px;
            }
        }
    </style>
</head>
<body class="proc-public-body">
    <main class="qlc-page" aria-label="Quotation link closed">
        <section class="qlc-card" role="status" aria-live="polite">
            <div class="qlc-card-head">
                <span class="qlc-icon" aria-hidden="true">!</span>
                <span class="qlc-pill">Closed</span>
                <h1 class="qlc-title">Quotation link is not available</h1>
            </div>
            <div class="qlc-body">
                <p>This link is invalid, expired, or already submitted.</p>
                <div class="qlc-note">Please contact the Procurement team if you need a fresh quotation submission link.</div>
            </div>
        </section>
    </main>
</body>
</html>
