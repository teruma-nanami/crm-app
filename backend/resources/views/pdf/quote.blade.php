<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>{{ $quote->number }}</title>
    <style>
        body { font-family: ipaexg, sans-serif; font-size: 10pt; color: #1f2937; }
        h1 { font-size: 20pt; text-align: center; color: #3730a3; margin: 0 0 12pt 0; letter-spacing: 6pt; }
        table { border-collapse: collapse; width: 100%; }
        .meta td { padding: 1pt 0; vertical-align: top; }
        .right { text-align: right; }
        .center { text-align: center; }
        .customer-name { font-size: 14pt; border-bottom: 1pt solid #1f2937; padding-bottom: 2pt; }
        .subject { margin: 12pt 0 4pt 0; font-size: 11pt; }
        .grand-total { margin: 8pt 0 10pt 0; font-size: 13pt; }
        .items th { background-color: #e0e7ff; border: 0.5pt solid #9ca3af; padding: 4pt; }
        .items td { border: 0.5pt solid #9ca3af; padding: 4pt; }
        .totals { width: 45%; margin-left: 55%; margin-top: 8pt; }
        .totals td { border: 0.5pt solid #9ca3af; padding: 4pt; }
        .totals .label { background-color: #f3f4f6; }
        .section-title { margin: 14pt 0 3pt 0; font-weight: bold; color: #3730a3; }
        .box { border: 0.5pt solid #9ca3af; padding: 6pt; }
    </style>
</head>
<body>
    <h1>御見積書</h1>

    <table class="meta">
        <tr>
            <td style="width: 55%;">
                <div class="customer-name">{{ $quote->customer_name }} 御中</div>
                @if ($quote->customer_postal_code)
                    <div>〒{{ $quote->customer_postal_code }}</div>
                @endif
                @if ($quote->customer_address)
                    <div>{{ $quote->customer_address }}</div>
                @endif
            </td>
            <td class="right">
                <div>見積番号：{{ $quote->number }}</div>
                <div>発行日：{{ $quote->issue_date->format('Y年n月j日') }}</div>
                <div>有効期限：{{ $quote->valid_until->format('Y年n月j日') }}</div>
                <div style="margin-top: 8pt; font-size: 11pt;">{{ $quote->issuer_snapshot['name'] }}</div>
                @if ($quote->issuer_snapshot['postal_code'])
                    <div>〒{{ $quote->issuer_snapshot['postal_code'] }}</div>
                @endif
                @if ($quote->issuer_snapshot['address'])
                    <div>{{ $quote->issuer_snapshot['address'] }}</div>
                @endif
                @if ($quote->issuer_snapshot['phone'])
                    <div>TEL：{{ $quote->issuer_snapshot['phone'] }}</div>
                @endif
                @if ($quote->issuer_snapshot['invoice_registration_number'])
                    <div>登録番号：{{ $quote->issuer_snapshot['invoice_registration_number'] }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="subject">件名：{{ $quote->subject }}</div>
    <div class="grand-total">御見積金額（税込）：<strong>¥{{ number_format($quote->total) }}</strong></div>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 6%;">No.</th>
                <th>品名</th>
                <th style="width: 12%;">数量</th>
                <th style="width: 20%;">単価（税抜）</th>
                <th style="width: 22%;">金額（税抜）</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($quote->items as $item)
                <tr>
                    <td class="center">{{ $item->sort_order }}</td>
                    <td>{{ $item->name }}@if ($item->product_code)（{{ $item->product_code }}）@endif</td>
                    <td class="right">{{ number_format($item->quantity) }}</td>
                    <td class="right">¥{{ number_format($item->unit_price) }}</td>
                    <td class="right">¥{{ number_format($item->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="label">小計（税抜）</td>
            <td class="right">¥{{ number_format($quote->subtotal) }}</td>
        </tr>
        <tr>
            <td class="label">消費税（{{ $quote->tax_rate }}%）</td>
            <td class="right">¥{{ number_format($quote->tax_amount) }}</td>
        </tr>
        <tr>
            <td class="label">合計（税込）</td>
            <td class="right">¥{{ number_format($quote->total) }}</td>
        </tr>
    </table>

    @if ($quote->notes)
        <div class="section-title">備考</div>
        <div class="box">{!! nl2br(e($quote->notes)) !!}</div>
    @endif

    @if ($quote->issuer_snapshot['bank_account'])
        <div class="section-title">お振込先</div>
        <div class="box">{!! nl2br(e($quote->issuer_snapshot['bank_account'])) !!}</div>
    @endif
</body>
</html>
