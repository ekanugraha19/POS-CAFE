<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk #{{ $order->id }} — Smart Cafe</title>

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ─── Variables ─────────────────────────────── */
        :root {
            --page-bg: #f1f5f9;
            --paper:   #ffffff;
            --ink:     #0f172a;
            --muted:   #64748b;
            --line:    #e2e8f0;
            --dashed:  #94a3b8;
            --accent:  #10b981;
            --danger:  #ef4444;
            --shadow:  0 20px 60px rgba(15,23,42,.10), 0 4px 12px rgba(15,23,42,.06);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            background: var(--page-bg);
            color: var(--ink);
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
            min-height: 100vh;
        }

        /* ─── Page Wrapper ──────────────────────────── */
        .page {
            width: 100%;
            min-height: 100vh;
            padding: 24px 12px 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }

        /* ─── Action Buttons ────────────────────────── */
        .actions {
            display: flex;
            gap: 10px;
            width: 100%;
            max-width: 360px;
        }

        .btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 46px;
            border: none;
            border-radius: 12px;
            padding: 0 18px;
            font-family: inherit;
            font-size: 0.875rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: opacity .15s, transform .1s;
        }

        .btn:active { transform: scale(.97); }

        .btn-print  { background: var(--accent); color: #fff; box-shadow: 0 4px 14px rgba(16,185,129,.3); }
        .btn-back   { background: #fff; color: #475569; border: 1px solid var(--line); box-shadow: 0 2px 6px rgba(15,23,42,.06); }

        /* ─── Receipt Card ──────────────────────────── */
        .receipt {
            width: 100%;
            max-width: 360px;
            background: var(--paper);
            border-radius: 18px;
            box-shadow: var(--shadow);
            overflow: hidden;
            position: relative;
        }

        /* Ticket tear-line notches */
        .receipt::before,
        .receipt::after {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            background: var(--page-bg);
            border-radius: 50%;
            top: 50%;
            transform: translateY(-50%);
            z-index: 2;
        }
        .receipt::before { left: -10px; }
        .receipt::after  { right: -10px; }

        /* ─── Receipt Header (Brand) ────────────────── */
        .receipt-header {
            background: linear-gradient(135deg, #064e3b 0%, #047857 60%, #10b981 100%);
            padding: 22px 20px 18px;
            text-align: center;
            color: #fff;
        }

        .receipt-logo {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            background: rgba(255,255,255,.15);
            border-radius: 14px;
            margin-bottom: 8px;
            font-size: 20px;
        }

        .receipt-brand { font-size: 1.05rem; font-weight: 800; letter-spacing: -.01em; }
        .receipt-address { font-size: 0.75rem; opacity: .8; margin-top: 2px; }
        .receipt-phone { font-size: 0.73rem; opacity: .7; margin-top: 1px; }

        /* ─── Ticket Number Banner ───────────────────── */
        .receipt-ticket {
            background: #f8fafc;
            border-bottom: 1px dashed var(--dashed);
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .ticket-label { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); }
        .ticket-value { font-size: 1rem; font-weight: 800; color: var(--ink); font-family: 'Courier New', monospace; }

        /* ─── Meta Section ──────────────────────────── */
        .receipt-meta {
            padding: 14px 20px;
            border-bottom: 1px dashed var(--dashed);
            font-size: 0.8rem;
        }

        .meta-row {
            display: flex;
            align-items: flex-start;
            gap: 6px;
            margin-bottom: 5px;
        }
        .meta-row:last-child { margin-bottom: 0; }

        .meta-label { flex: 0 0 80px; color: var(--muted); font-weight: 600; }
        .meta-sep   { flex: 0 0 8px;  color: var(--muted); }
        .meta-value { flex: 1; font-weight: 700; color: var(--ink); word-break: break-word; }

        /* ─── Items Section ─────────────────────────── */
        .receipt-items {
            padding: 14px 20px;
            border-bottom: 1px dashed var(--dashed);
        }

        .items-heading {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .07em;
            color: var(--muted);
            margin-bottom: 10px;
        }

        .item {
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--line);
        }
        .item:last-child { margin-bottom: 0; padding-bottom: 0; border-bottom: none; }

        .item-name-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 3px;
        }

        .item-name { font-size: 0.85rem; font-weight: 700; color: var(--ink); word-break: break-word; flex: 1; }
        .item-unit { font-size: 0.7rem; font-weight: 600; color: var(--muted); white-space: nowrap; }

        .item-calc-row {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 0.78rem;
            color: var(--muted);
        }

        .item-qty, .item-times, .item-price { font-weight: 600; }
        .item-subtotal {
            margin-left: auto;
            font-size: 0.82rem;
            font-weight: 800;
            color: var(--ink);
        }

        .item-note {
            margin-top: 3px;
            font-size: 0.74rem;
            color: var(--muted);
            font-style: italic;
            word-break: break-word;
        }

        /* ─── Totals Section ────────────────────────── */
        .receipt-totals {
            padding: 14px 20px;
        }

        .total-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 5px;
            font-size: 0.82rem;
        }
        .total-row:last-child { margin-bottom: 0; }

        .total-label { color: var(--muted); font-weight: 600; }
        .total-value { font-weight: 700; color: var(--ink); text-align: right; }

        .total-row.grand {
            font-size: 1rem;
            font-weight: 800;
            border-top: 2px solid var(--ink);
            border-bottom: 1px solid var(--line);
            padding: 8px 0;
            margin-bottom: 8px;
        }
        .total-row.grand .total-label,
        .total-row.grand .total-value { color: var(--ink); font-weight: 800; }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 999px;
            background: #dcfce7;
            color: #166534;
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        /* ─── Footer ────────────────────────────────── */
        .receipt-footer {
            background: #f8fafc;
            padding: 12px 20px;
            text-align: center;
            border-top: 1px dashed var(--dashed);
        }

        .receipt-footer p { font-size: 0.74rem; color: var(--muted); line-height: 1.6; }
        .receipt-footer .thanks { font-size: 0.82rem; font-weight: 700; color: var(--ink); margin-bottom: 2px; }

        /* ─── QR / Barcode Placeholder ───────────────── */
        .receipt-qr {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            padding: 14px 20px;
            border-top: 1px dashed var(--dashed);
        }

        .qr-block {
            width: 64px;
            height: 64px;
            background: repeating-conic-gradient(var(--ink) 0% 25%, transparent 0% 50%) 0 0 / 8px 8px;
            border-radius: 4px;
            opacity: .12;
        }

        .qr-label { font-size: 0.68rem; color: var(--muted); font-weight: 600; }

        /* ─── Print Styles ──────────────────────────── */
        @page { size: 58mm auto; margin: 2mm 1mm 3mm; }

        @media print {
            html, body { background: #fff !important; }

            .page { padding: 0 !important; background: #fff !important; }
            .actions { display: none !important; }

            .receipt {
                max-width: 100% !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }
            .receipt::before, .receipt::after { display: none !important; }

            .receipt-header { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="page">
        {{-- Action Buttons (hidden on print) --}}
        <div class="actions">
            <button type="button" class="btn btn-print" onclick="window.print()">
                🖨&nbsp; Cetak Struk
            </button>
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('menu.index') }}"
               class="btn btn-back">
                ← Kembali
            </a>
        </div>

        {{-- Receipt --}}
        <div class="receipt">

            {{-- Brand Header --}}
            <div class="receipt-header">
                <div class="receipt-logo">☕</div>
                <p class="receipt-brand">{{ $cafeName ?? 'Smart Cafe' }}</p>
                <p class="receipt-address">{{ $cafeAddress ?? 'Jl. Contoh No. 123, Jakarta' }}</p>
                <p class="receipt-phone">Telp: {{ $cafePhone ?? '0812-0000-0000' }}</p>
            </div>

            {{-- Ticket Number --}}
            <div class="receipt-ticket">
                <div>
                    <p class="ticket-label">No. Invoice</p>
                    <p class="ticket-value">INV{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}</p>
                </div>
                <div style="text-align:right">
                    <p class="ticket-label">Meja</p>
                    <p class="ticket-value" style="font-size:.88rem">{{ $order->table_number ?: '—' }}</p>
                </div>
            </div>

            {{-- Order Metadata --}}
            <div class="receipt-meta">
                <div class="meta-row">
                    <span class="meta-label">Tanggal</span>
                    <span class="meta-sep">:</span>
                    <span class="meta-value">{{ optional($order->created_at)->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Kasir</span>
                    <span class="meta-sep">:</span>
                    <span class="meta-value">{{ $cashierName ?? 'KAFE' }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Pelanggan</span>
                    <span class="meta-sep">:</span>
                    <span class="meta-value">{{ $order->customer_name ?: 'UMUM' }}</span>
                </div>
            </div>

            {{-- Items --}}
            <div class="receipt-items">
                <p class="items-heading">Detail Pesanan</p>

                @foreach ($order->items as $item)
                    @php
                        $menuName = $item->menu?->name ?? 'Menu dihapus';
                        $price    = (float) $item->price;
                        $qty      = (int)   $item->quantity;
                        $subtotal = $price * $qty;
                        $note     = data_get($item->notes, 'request');
                    @endphp
                    <div class="item">
                        <div class="item-name-row">
                            <span class="item-name">{{ \Illuminate\Support\Str::lower($menuName) }}</span>
                            <span class="item-unit">{{ $item->menu?->unit ?? 'PCS' }}</span>
                        </div>
                        <div class="item-calc-row">
                            <span class="item-qty">{{ $qty }}</span>
                            <span class="item-times">×</span>
                            <span class="item-price">{{ number_format($price, 0, ',', '.') }}</span>
                            <span class="item-subtotal">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if (filled($note))
                            <p class="item-note">catatan: {{ \Illuminate\Support\Str::lower($note) }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Totals --}}
            <div class="receipt-totals">
                <div class="total-row grand">
                    <span class="total-label">TOTAL</span>
                    <span class="total-value">Rp {{ number_format((float) $order->total_price, 0, ',', '.') }}</span>
                </div>
                <div class="total-row">
                    <span class="total-label">Dibayar</span>
                    <span class="total-value">Rp {{ number_format((float) ($paidAmount ?? $order->total_price), 0, ',', '.') }}</span>
                </div>
                <div class="total-row">
                    <span class="total-label">Kembali</span>
                    <span class="total-value">Rp {{ number_format((float) (($paidAmount ?? $order->total_price) - (float) $order->total_price), 0, ',', '.') }}</span>
                </div>
                <div class="total-row" style="margin-top:8px;">
                    <span class="total-label">Metode</span>
                    <span class="total-value" style="text-transform:uppercase; font-size:.78rem;">{{ $paymentMethod ?? 'DIGITAL' }}</span>
                </div>
                <div class="total-row">
                    <span class="total-label">Status</span>
                    <span class="total-value">
                        <span class="status-badge">✓ {{ $paymentStatus ?? 'LUNAS' }}</span>
                    </span>
                </div>
            </div>

            {{-- QR Placeholder --}}
            <div class="receipt-qr">
                <div class="qr-block"></div>
                <p class="qr-label">Scan untuk verifikasi</p>
            </div>

            {{-- Footer --}}
            <div class="receipt-footer">
                <p class="thanks">Terima kasih atas kunjungan Anda!</p>
                <p>Simpan struk ini sebagai bukti pembayaran.</p>
                <p>{{ $footerText ?? 'Semoga harimu menyenangkan 😊' }}</p>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', () => {
            window.print();
        });
    </script>
</body>
</html>
