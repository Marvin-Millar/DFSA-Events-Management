<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    /* Jost is an open Futura-alike; ships with the project so printing never
       depends on a font being installed on the machine that opens the PDF. */
    @font-face {
        font-family: 'jost';
        font-style: normal;
        font-weight: 400;
        src: url("{{ resource_path('fonts/Jost-Regular.ttf') }}") format('truetype');
    }
    @font-face {
        font-family: 'jost';
        font-style: normal;
        font-weight: 500;
        src: url("{{ resource_path('fonts/Jost-Medium.ttf') }}") format('truetype');
    }
    @font-face {
        font-family: 'jost';
        font-style: normal;
        font-weight: 700;
        src: url("{{ resource_path('fonts/Jost-Bold.ttf') }}") format('truetype');
    }

    @page { margin: 0; }

    * { margin: 0; padding: 0; }

    body {
        font-family: 'jost', sans-serif;
        color: #231f20;
    }

    .badge {
        position: relative;
        width: 100mm;
        height: 135mm;
        background: #ffffff;
        overflow: hidden;
        page-break-after: always;
    }
    .badge.last { page-break-after: auto; }

    .logo        { position: absolute; left: 8.8mm;  top: 10.3mm; width: 37.7mm; }
    .partner     { position: absolute; left: 8.8mm;  top: 37.5mm; width: 32mm; }
    .partner img { max-width: 32mm; max-height: 13mm; }
    .qr          { position: absolute; left: 54.5mm; top: 10.3mm; width: 39mm; height: 39mm; }

    .name {
        position: absolute; left: 5mm; top: 52.7mm; width: 90mm;
        text-align: center; color: #1d7f36; white-space: nowrap;
        font-weight: 500; line-height: 1.05; letter-spacing: .3pt;
    }
    .position {
        position: absolute; left: 8mm; top: 64.5mm; width: 84mm;
        text-align: center; font-weight: 500; white-space: nowrap;
        letter-spacing: .4pt; line-height: 1.1;
    }
    .rule {
        position: absolute; left: 6mm; top: 76.5mm; width: 88mm;
        border-top: .7pt solid #231f20;
    }
    /* Two fixed rows, because the artwork sets the headline and its lighter
       second line on an exact baseline. Leave badge_subtitle blank and the
       headline block simply wraps on its own. */
    .event-headline {
        position: absolute; left: 7mm; top: 78.1mm; width: 86mm;
        text-align: center; font-weight: 700;
        letter-spacing: .2pt; line-height: 1.15;
    }
    .event-subtitle {
        position: absolute; left: 7mm; top: 83.0mm; width: 86mm;
        text-align: center; font-size: 11.5pt; font-weight: 400;
        letter-spacing: .2pt; line-height: 1.15;
    }

    .stripe     { position: absolute; top: 95.8mm; height: 5.9mm; }
    .stripe-red { left: 0;      width: 30.7mm; background: #c62530; }
    .stripe-amb { left: 30.7mm; width: 38.8mm; background: #de9d42; }
    .stripe-nav { left: 69.5mm; width: 30.5mm; background: #10496a; }

    .band {
        position: absolute; left: 0; top: 101.7mm;
        width: 100mm; height: 33.3mm; background: #1d7f36;
    }

    .type {
        position: absolute; left: 5mm; top: 98.7mm; width: 90mm;
        text-align: center; color: #ffffff;
        font-size: 32pt; font-weight: 500; letter-spacing: .6pt; line-height: 1.05;
    }
    .company-top {
        position: absolute; left: 17.8mm; top: 116.4mm; width: 64.4mm;
        border-top: .8pt solid #ffffff;
    }
    /* Each company line is its own absolute row — see BadgeRenderer::companyType. */
    .company {
        position: absolute; left: 14.8mm; width: 70.4mm;
        text-align: center; color: #ffffff; white-space: nowrap;
        font-weight: 500; letter-spacing: .5pt; line-height: 1;
    }
    .company-bottom {
        position: absolute; left: 17.8mm; top: 124.2mm; width: 64.4mm;
        border-top: .8pt solid #ffffff;
    }
</style>
</head>
<body>

@foreach ($badges as $i => $badge)
    <div class="badge {{ $loop->last ? 'last' : '' }}">

        <img class="logo" src="{{ \App\Support\BadgeRenderer::dfsaLogo() }}" alt="DFSA">

        @if ($badge['partner_logo'])
            <div class="partner"><img src="{{ $badge['partner_logo'] }}" alt=""></div>
        @endif

        <img class="qr" src="{{ $badge['qr'] }}" alt="">

        <div class="name" style="font-size: {{ $badge['name_size'] }};">{{ $badge['name'] }}</div>

        @if ($badge['position'])
            <div class="position" style="font-size: {{ $badge['position_size'] }};">{{ $badge['position'] }}</div>
        @endif

        <div class="rule"></div>

        <div class="event-headline" style="font-size: {{ $badge['headline_size'] }};">{{ $badge['headline'] }}</div>
        @if ($badge['subtitle'])
            <div class="event-subtitle">{{ $badge['subtitle'] }}</div>
        @endif

        <div class="stripe stripe-red"></div>
        <div class="stripe stripe-amb"></div>
        <div class="stripe stripe-nav"></div>
        <div class="band"></div>

        <div class="type">{{ $badge['type'] }}</div>

        @if ($badge['company_rows'])
            <div class="company-top"></div>
            @foreach ($badge['company_rows'] as $row)
                <div class="company" style="top: {{ $row['top'] }}; font-size: {{ $badge['company_size'] }};">{{ $row['text'] }}</div>
            @endforeach
            <div class="company-bottom"></div>
        @endif

    </div>
@endforeach

</body>
</html>
