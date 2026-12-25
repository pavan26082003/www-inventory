<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quotation Submitted</title>
    <link rel="stylesheet" href="<?= base_url('ProcurementAssets/css/procurement.css'); ?>">
    <style>
        .proc-public-body,
        .proc-public-body * {
            box-sizing: border-box;
        }

        .proc-public-body {
            margin: 0;
            min-height: 100dvh;
            background: var(--bg, #f6f8fb);
            color: var(--text, #0f172a);
            font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, Helvetica, sans-serif;
            font-size: 14px;
            line-height: 1.45;
            -webkit-text-size-adjust: 100%;
        }

        .proc-public-wrap {
            width: 100%;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: clamp(14px, 3vw, 28px);
        }

        .proc-card.proc-center {
            width: min(460px, 100%);
            min-width: 0;
            display: grid;
            justify-items: center;
            gap: 10px;
            margin: 0 auto;
            padding: clamp(20px, 4vw, 30px);
            border: 1px solid var(--line, #e2e8f0);
            border-radius: 8px;
            background: var(--card, #ffffff);
            box-shadow: var(--shadow, 0 16px 40px rgba(15, 23, 42, .08));
            text-align: center;
            overflow: hidden;
        }

        .proc-pill.green {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            max-width: 100%;
            min-height: 26px;
            padding: 5px 9px;
            border-radius: 999px;
            border: 1px solid color-mix(in srgb, var(--green, #16a34a) 28%, var(--line, #e2e8f0));
            background: color-mix(in srgb, var(--green, #16a34a) 8%, var(--card, #ffffff));
            color: var(--green, #16a34a);
            font-size: 11px;
            line-height: 1.15;
            font-weight: 600;
            letter-spacing: .025em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .proc-card.proc-center h2 {
            max-width: 100%;
            margin: 2px 0 0;
            color: var(--text, #0f172a);
            font-size: clamp(19px, 3.8vw, 24px);
            line-height: 1.16;
            font-weight: 650;
            letter-spacing: -.025em;
            overflow-wrap: anywhere;
        }

        .proc-card.proc-center p {
            max-width: 390px;
            margin: 0;
            color: var(--muted, #64748b);
            font-size: clamp(12.5px, 2.8vw, 13.5px);
            line-height: 1.55;
            font-weight: 400;
            overflow-wrap: anywhere;
        }

        @media (max-width: 480px) {
            .proc-public-wrap {
                align-items: center;
                padding: 12px;
            }

            .proc-card.proc-center {
                gap: 8px;
                padding: 18px 14px;
            }
        }
    </style>
</head>
<body class="proc-public-body">
    <div class="proc-public-wrap">
        <div class="proc-card proc-center" role="status" aria-live="polite">
            <span class="proc-pill green">Submitted</span>
            <h2>Quotation submitted successfully</h2>
            <p>The Procurement team can now compare your quotation with other vendor responses.</p>
        </div>
    </div>
</body>
</html>
