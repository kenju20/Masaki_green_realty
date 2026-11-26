@props(['url'])
{{-- Masaki Green Realty logo (B11). PNG because many email programs can't show WebP. --}}
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ asset('images/brand/masaki-logo-email-320w.png') }}" class="logo" width="160" height="101" alt="{{ config('company.name') }}" style="width: 160px; height: auto; max-height: none;">
</a>
</td>
</tr>
