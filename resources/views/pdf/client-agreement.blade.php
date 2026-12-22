<!DOCTYPE html>
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>{{ $doc['title'] }}</title>
<style>
  @page { margin: 34px 42px 46px; }
  body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 9pt; color: #1d1b22; line-height: 1.5; }
  .head { border-bottom: 3px solid #6A0DAD; padding-bottom: 10px; margin-bottom: 14px; }
  .head table { width: 100%; }
  .logo { height: 46px; }
  h1 { font-size: 16pt; color: #6A0DAD; margin: 0 0 2px; }
  .sub { color: #6b6775; font-size: 8.5pt; }
  .accent { height: 3px; background: #E4C746; width: 90px; margin: 6px 0 0; }
  h2 { font-size: 10.5pt; color: #6A0DAD; margin: 14px 0 4px; }
  h2.schedule { font-size: 12.5pt; border-top: 2px solid #00CED1; padding-top: 10px; margin-top: 22px; page-break-before: always; }
  p { margin: 0 0 6px; text-align: justify; }
  ul { margin: 0 0 6px 16px; padding: 0; }
  li { margin-bottom: 4px; text-align: justify; }
  table.order { width: 100%; border-collapse: collapse; margin: 6px 0 4px; }
  table.order td { border: 1px solid #ddd6e8; padding: 5px 7px; vertical-align: top; }
  table.order td.l { background: #f5f0fa; width: 34%; color: #4b3a63; font-weight: bold; }
  .sig { margin-top: 18px; border: 1px solid #ddd6e8; border-radius: 6px; padding: 10px 12px; page-break-inside: avoid; }
  .sig table { width: 100%; }
  .sig img { height: 70px; }
  .muted { color: #6b6775; font-size: 7.5pt; }
  .unsigned { color: #b00020; font-weight: bold; }
  .foot { position: fixed; bottom: -30px; left: 0; right: 0; font-size: 7pt; color: #8a8494; text-align: center; }
</style>
</head>
<body>
<div class="foot">{{ $doc['title'] }} · version {{ $doc['version'] }} @if($row) · signed {{ \Carbon\Carbon::parse($row->signed_at)->setTimezone('Africa/Johannesburg')->format('j M Y H:i') }} SAST · ref {{ substr($row->content_hash, 0, 16) }} @else · UNSIGNED PREVIEW @endif</div>

<div class="head"><table><tr>
  <td>
    <h1>{{ $doc['title'] }}</h1>
    <div class="sub">Version {{ $doc['version'] }} · effective {{ $doc['effective'] }}</div>
    <div class="accent"></div>
  </td>
  <td style="text-align:right; vertical-align:top">@if($logo)<img class="logo" src="{{ $logo }}" alt="Mkhaya">@endif</td>
</tr></table></div>

<p><strong>Provider:</strong> {{ $doc['provider']['name'] ?? 'Mkhaya' }}@if(!empty($doc['provider']['registration_number'])) (registration {{ $doc['provider']['registration_number'] }})@endif @if(!empty($doc['provider']['vat_number'])) · VAT {{ $doc['provider']['vat_number'] }}@endif
  @if(!empty($doc['provider']['address'])) · {{ $doc['provider']['address'] }}@endif
  @if(!empty($doc['provider']['email'])) · {{ $doc['provider']['email'] }}@endif
  @if(!empty($doc['provider']['phone'])) · {{ $doc['provider']['phone'] }}@endif</p>

<h2>Schedule 1 — Order details</h2>
<table class="order">
  @foreach ($doc['order'] as $o)
    <tr><td class="l">{{ $o['label'] }}</td><td>{{ $o['value'] }}</td></tr>
  @endforeach
</table>

@foreach ($doc['sections'] as $s)
  <h2 class="{{ !empty($s['schedule']) ? 'schedule' : '' }}">{{ $s['heading'] }}</h2>
  @foreach (($s['body'] ?? []) as $para)<p>{{ $para }}</p>@endforeach
  @if (!empty($s['list']))<ul>@foreach ($s['list'] as $li)<li>{{ $li }}</li>@endforeach</ul>@endif
@endforeach

<div class="sig">
  @if ($row)
    <table><tr>
      <td style="width:55%; vertical-align:top">
        <strong>Signed for the Client</strong><br>
        {{ $row->signer_name }}, {{ $row->signer_title }}<br>
        {{ $row->signer_email }}<br>
        {{ \Carbon\Carbon::parse($row->signed_at)->setTimezone('Africa/Johannesburg')->format('j F Y \a\t H:i') }} (SAST)<br>
        <span class="muted">Confirmed authority to bind the Client and acceptance of this agreement. Signed electronically (ECTA).
          IP {{ $row->ip }} · document SHA-256 {{ $row->content_hash }}</span>
      </td>
      <td style="text-align:right; vertical-align:bottom"><img src="{{ $row->signature }}" alt="Signature"></td>
    </tr></table>
    <div class="muted" style="margin-top:8px; border-top:1px solid #eee; padding-top:6px">For {{ $doc['provider']['name'] ?? 'Mkhaya' }}: this agreement was offered to the Client in the Platform and is accepted by Mkhaya on the Client's signature.</div>
  @else
    <span class="unsigned">Unsigned preview — not yet signed by the Client.</span>
  @endif
</div>
</body>
</html>
