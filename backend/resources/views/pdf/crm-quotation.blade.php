<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Quotation {{ $q->quotation_no }}</title>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    /* dompdf takes every page's margin from <html> (see pdf/invoice.blade.php). */
    html { margin: 0 0 40pt 0; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #1e293b; }
    .wrap { padding: 0 38pt; }

    .band { background: #0f172a; color: #fff; padding: 22pt 38pt 18pt 38pt; }
    .band table { width: 100%; border-collapse: collapse; }
    .band .co-name { font-size: 17px; font-weight: bold; letter-spacing: .6px; }
    .band .co-meta { font-size: 8px; color: #cbd5e1; line-height: 1.6; margin-top: 4px; }
    .band .doc-label { font-size: 24px; font-weight: bold; letter-spacing: 3px; text-align: right; color: #fff; }
    .band .doc-no { text-align: right; font-size: 9.5px; color: #a5b4fc; margin-top: 3px; letter-spacing: 1px; }
    .accent { height: 4px; background: #6366f1; }

    .cover { width: 100%; height: 190pt; overflow: hidden; }
    .cover img { width: 100%; }

    .meta { width: 100%; border-collapse: collapse; margin-top: 18pt; }
    .meta td { vertical-align: top; }
    .lbl { font-size: 7.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 1.2px; color: #6366f1; margin-bottom: 4px; }
    .to-name { font-size: 13px; font-weight: bold; color: #0f172a; }
    .to-line { font-size: 9px; color: #475569; line-height: 1.6; }
    .kv { width: 100%; border-collapse: collapse; }
    .kv td { padding: 3.5pt 0; font-size: 9px; border-bottom: 1px solid #eef2f7; }
    .kv td.k { color: #64748b; }
    .kv td.v { text-align: right; font-weight: bold; color: #0f172a; }

    .title { font-size: 15px; font-weight: bold; color: #0f172a; margin-top: 18pt; }
    .intro { font-size: 9.5px; color: #475569; line-height: 1.65; margin-top: 6pt; }

    .items { width: 100%; border-collapse: collapse; margin-top: 14pt; }
    .items th { background: #f1f5f9; color: #475569; font-size: 7.5px; text-transform: uppercase; letter-spacing: 1px; padding: 7pt 8pt; text-align: left; border-bottom: 1.5px solid #cbd5e1; }
    .items th.r, .items td.r { text-align: right; }
    .items td { padding: 9pt 8pt; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    .items .thumb { width: 70pt; }
    .items .thumb img { width: 66pt; height: 52pt; border: 1px solid #e2e8f0; }
    .items .desc { font-size: 10.5px; font-weight: bold; color: #0f172a; }
    .items .specs { font-size: 8.5px; color: #64748b; line-height: 1.55; margin-top: 3pt; }
    .items .num { font-size: 9.5px; color: #0f172a; white-space: nowrap; }

    .totals { width: 46%; margin-left: 54%; border-collapse: collapse; margin-top: 10pt; }
    .totals td { padding: 5pt 8pt; font-size: 9.5px; }
    .totals td.r { text-align: right; }
    .totals .grand td { background: #0f172a; color: #fff; font-size: 12px; font-weight: bold; padding: 9pt 8pt; }

    .section { margin-top: 18pt; page-break-inside: avoid; }
    .terms { font-size: 8.5px; color: #475569; line-height: 1.7; }

    .sign { width: 100%; border-collapse: collapse; margin-top: 34pt; page-break-inside: avoid; }
    .sign td { width: 50%; vertical-align: bottom; font-size: 8.5px; color: #475569; }
    .sign .line { border-top: 1px solid #94a3b8; width: 70%; padding-top: 4pt; }

    .footer { position: fixed; bottom: -28pt; left: 0; right: 0; text-align: center; font-size: 7.5px; color: #94a3b8; }
</style>
</head>
<body>
@php
    $lead = $q->lead;
    $rep = $lead?->assignee ?? $q->creator;
    $money = fn ($v) => 'Rs. ' . number_format((float) $v, 2);
@endphp

<div class="footer">
    {{ $q->footer_text ?: ($company['name'] . ($company['phone'] ? ' · ' . $company['phone'] : '') . ($company['email'] ? ' · ' . $company['email'] : '')) }}
</div>

<div class="band">
    <table>
        <tr>
            <td style="vertical-align:middle">
                @if($logo)
                    <img src="{{ $logo }}" style="height:38px; max-width:170px; background:#fff; padding:4px 6px; border-radius:4px;">
                    <div class="co-meta">
                @else
                    <div class="co-name">{{ strtoupper($company['name']) }}</div>
                    <div class="co-meta">
                @endif
                    @if($company['address']){{ $company['address'] }}@if($company['city']), {{ $company['city'] }}@endif<br>@endif
                    @if($company['phone'])Tel: {{ $company['phone'] }}@endif
                    @if($company['email']) &nbsp;·&nbsp; {{ $company['email'] }}@endif
                </div>
            </td>
            <td style="vertical-align:middle">
                <div class="doc-label">QUOTATION</div>
                <div class="doc-no">{{ $q->quotation_no }}</div>
            </td>
        </tr>
    </table>
</div>
<div class="accent"></div>

@if($cover)
    <div class="cover"><img src="{{ $cover }}"></div>
@endif

<div class="wrap">
    <table class="meta">
        <tr>
            <td style="width:55%; padding-right:24pt">
                <div class="lbl">Prepared for</div>
                <div class="to-name">{{ $lead?->customer_name }}</div>
                <div class="to-line">
                    @if($lead?->business_name){{ $lead->business_name }}<br>@endif
                    @if($lead?->address){{ $lead->address }}<br>@endif
                    @if($lead?->city || $lead?->district){{ collect([$lead->city, $lead->district])->filter()->implode(', ') }}<br>@endif
                    @if($lead?->contact_no)Tel: {{ $lead->contact_no }}@endif
                </div>
            </td>
            <td style="width:45%">
                <table class="kv">
                    <tr><td class="k">Quotation No.</td><td class="v">{{ $q->quotation_no }}</td></tr>
                    <tr><td class="k">Date</td><td class="v">{{ $q->quotation_date?->format('d M Y') }}</td></tr>
                    @if($q->valid_until)<tr><td class="k">Valid Until</td><td class="v">{{ $q->valid_until->format('d M Y') }}</td></tr>@endif
                    @if($lead?->lead_code)<tr><td class="k">Reference</td><td class="v">{{ $lead->lead_code }}</td></tr>@endif
                    @if($rep)<tr><td class="k">Sales Contact</td><td class="v">{{ $rep->name }}</td></tr>@endif
                </table>
            </td>
        </tr>
    </table>

    <div class="title">{{ $q->title }}</div>
    @if($q->intro_text)
        <div class="intro">{!! nl2br(e($q->intro_text)) !!}</div>
    @endif

    @php $hasImages = $q->items->contains(fn ($i) => !empty($images[$i->id])); @endphp
    <table class="items">
        <thead>
            <tr>
                @if($hasImages)<th class="thumb"></th>@endif
                <th>Description</th>
                <th class="r" style="width:40pt">Qty</th>
                <th class="r" style="width:78pt">Unit Price</th>
                <th class="r" style="width:84pt">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($q->items as $item)
                <tr>
                    @if($hasImages)
                        <td class="thumb">@if(!empty($images[$item->id]))<img src="{{ $images[$item->id] }}">@endif</td>
                    @endif
                    <td>
                        <div class="desc">{{ $item->description }}</div>
                        @if($item->specs)<div class="specs">{!! nl2br(e($item->specs)) !!}</div>@endif
                    </td>
                    <td class="r num">{{ rtrim(rtrim(number_format((float) $item->qty, 2), '0'), '.') }}</td>
                    <td class="r num">{{ $money($item->unit_price) }}</td>
                    <td class="r num"><strong>{{ $money($item->line_total) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="r">{{ $money($q->subtotal) }}</td></tr>
        @if((float) $q->discount > 0)
            <tr><td>Discount</td><td class="r" style="color:#dc2626">− {{ $money($q->discount) }}</td></tr>
        @endif
        <tr class="grand"><td>Total</td><td class="r">{{ $money($q->total) }}</td></tr>
    </table>

    @if($q->terms_text)
        <div class="section">
            <div class="lbl">Terms &amp; Conditions</div>
            <div class="terms">{!! nl2br(e($q->terms_text)) !!}</div>
        </div>
    @endif

    <table class="sign">
        <tr>
            <td>
                <div style="margin-bottom:26pt">Thank you for considering {{ $company['name'] }}.</div>
                <div class="line">Authorised Signature<br><strong style="color:#0f172a">{{ $rep?->name }}</strong></div>
            </td>
            <td style="text-align:right">
                <div class="line" style="margin-left:30%">Customer Acceptance<br>Name / Signature / Date</div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
