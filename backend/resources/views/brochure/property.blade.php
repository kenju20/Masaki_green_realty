<!DOCTYPE html>
{{-- Property PDF brochure (B16, DEC-010, DEC-118). Made by dompdf: tables and simple CSS only. --}}
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{{ $title }} ({{ $reference }})</title>
<style>
    @page { margin: 13mm 14mm 24mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #16233a; line-height: 1.45; }
    table { border-collapse: collapse; width: 100%; }
    td { vertical-align: top; }
    h1 { font-size: 17pt; color: #07274e; margin: 0 0 3pt; line-height: 1.2; }
    h2 { font-size: 10.5pt; color: #07274e; margin: 12pt 0 5pt; padding-bottom: 3pt; border-bottom: 1.5pt solid #238411; text-transform: uppercase; letter-spacing: .5pt; }
    p { margin: 0 0 6pt; }
    .head td { vertical-align: middle; }
    .tx { color: #238411; font-weight: bold; font-size: 10pt; text-transform: uppercase; letter-spacing: .5pt; }
    .ref { color: #07274e; font-weight: bold; font-size: 12pt; }
    .status { display: inline-block; margin-top: 4pt; padding: 3pt 9pt; background: #9c2a1a; color: #fff; font-weight: bold; font-size: 10pt; text-transform: uppercase; letter-spacing: .5pt; }
    .status.reserved { background: #b36b00; }
    .hero img { width: 100%; display: block; }
    .thumbs td { padding: 4pt 4pt 0 0; } .thumbs td.last { padding-right: 0; }
    .thumbs img { width: 100%; display: block; }
    .note { font-size: 8pt; color: #6b7686; margin-top: 4pt; }
    .title-row { margin-top: 8pt; }
    .loc { color: #6b7686; }
    .price { text-align: right; font-size: 14pt; font-weight: bold; color: #07274e; white-space: nowrap; }
    .approx { display: block; font-size: 9pt; font-weight: normal; color: #6b7686; }
    .specs td { padding: 3.5pt 0; border-bottom: .5pt solid #dde3ea; }
    .specs td.k { color: #6b7686; width: 42%; }
    .specs td.v { font-weight: bold; }
    ul { margin: 0; padding-left: 13pt; }
    li { margin-bottom: 2pt; }
    .amen td { padding: 1.5pt 6pt 1.5pt 0; width: 50%; }
    .amen tr, .specs tr, p, h2 { page-break-inside: avoid; }
    h2 { page-break-after: avoid; }
    .contact { margin-top: 2pt; background: #eaf4e7; padding: 8pt 10pt; }
    .contact strong { color: #07274e; }
    .rate { font-size: 8pt; color: #6b7686; margin-top: 6pt; }
    .foot { position: fixed; bottom: -16mm; left: 0; right: 0; height: 12mm; border-top: 1.5pt solid #07274e; padding-top: 4pt; font-size: 8pt; color: #16233a; }
    .foot td { vertical-align: top; }
    .foot .r { text-align: right; color: #6b7686; }
</style>
</head>
<body>
<div class="foot">
    <table><tr>
        <td><strong>{{ $company['name'] }}</strong> · Tel {{ $company['phone'] }}@if ($company['whatsapp']) · WhatsApp {{ $company['whatsapp'] }}@endif<br>{{ $company['email'] }} · {{ $company['site'] }} · {{ $company['address'] }}</td>
        <td class="r" style="width:24%">{{ $reference }}<br>Made on {{ $made_on }}</td>
    </tr></table>
</div>

<table class="head"><tr>
    <td style="width:50%"><img src="{{ $logo }}" alt="{{ $company['name'] }}" style="width:42mm"></td>
    <td style="text-align:right">
        <div class="tx">{{ $transaction }}</div>
        <div class="ref">Ref {{ $reference }}</div>
        @if ($status)<div class="status {{ strtolower($status) }}">{{ $status }}</div>@endif
    </td>
</tr></table>

@if ($hero)
    <div class="hero" style="margin-top:8pt"><img src="{{ $hero }}" alt=""></div>
    @if ($thumbs)
        <table class="thumbs"><tr>
            @foreach ($thumbs as $i => $t)<td class="{{ $i === 2 ? 'last' : '' }}" style="width:33.33%"><img src="{{ $t }}" alt=""></td>@endforeach
            @for ($i = count($thumbs); $i < 3; $i++)<td style="width:33.33%"></td>@endfor
        </tr></table>
    @endif
    @if ($image_note)<p class="note">{{ $image_note }}</p>@endif
@endif

<table class="title-row"><tr>
    <td><h1>{{ $title }}</h1>@if ($location)<div class="loc">{{ $location }}</div>@endif</td>
    <td class="price" style="width:42%">{{ $price }}@if ($approx)<span class="approx">{{ $approx }}</span>@endif</td>
</tr></table>

<table style="margin-top:6pt"><tr>
    <td style="width:56%; padding-right:14pt">
        <h2>Specifications</h2>
        <table class="specs">
            @foreach ($specs as $k => $v)<tr><td class="k">{{ $k }}</td><td class="v">{{ $v }}</td></tr>@endforeach
        </table>
    </td>
    <td>
        <h2>Contact</h2>
        <div class="contact">
            @if ($agent)
                <strong>Your agent</strong><br>{{ $agent['name'] }}@isset($agent['specialty'])<br><span class="loc">{{ $agent['specialty'] }}</span>@endisset
                @isset($agent['phone'])<br>{{ $agent['phone'] }}@endisset
                @isset($agent['email'])<br>{{ $agent['email'] }}@endisset
                <br><span class="loc">with {{ $company['name'] }}</span>
            @else
                <strong>Listed by {{ $company['name'] }}</strong><br>{{ $company['phone'] }}<br>{{ $company['email'] }}
            @endif
        </div>
        <p class="rate">See this listing online:<br>{{ $url }}</p>
    </td>
</tr></table>
@if ($rate_note)<p class="rate">{{ $rate_note }}</p>@endif

@if ($description)
    <h2>Description</h2>
    @foreach ($description as $para)<p>{{ $para }}</p>@endforeach
@endif
@if ($highlights)
    <h2>Highlights</h2>
    <table class="amen">
        @foreach (array_chunk($highlights, 2) as $pair)<tr><td>• {{ $pair[0] }}</td><td>@isset($pair[1])• {{ $pair[1] }}@endisset</td></tr>@endforeach
    </table>
@endif
@if ($amenities)
    <h2>Amenities</h2>
    <table class="amen">
        @foreach (array_chunk($amenities, 3) as $row)<tr>@foreach ([0, 1, 2] as $i)<td style="width:33%">@isset($row[$i])• {{ $row[$i] }}@endisset</td>@endforeach</tr>@endforeach
    </table>
@endif
</body>
</html>
