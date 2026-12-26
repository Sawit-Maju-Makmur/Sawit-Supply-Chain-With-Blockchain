@props(['url' => '', 'message' => null])
@php
    $logoPath = public_path('images/brand/logo-white.png');
    $logoSrc = null;
    if (is_file($logoPath)) {
        if (is_object($message) && method_exists($message, 'embed')) {
            $logoSrc = $message->embed($logoPath);
        } else {
            $logoSrc = 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath));
        }
    }
@endphp
<tr>
<td class="header-cell" bgcolor="#12382A">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
@if ($logoSrc)
<td width="136" valign="middle" style="padding-right: 14px;">
<img src="{{ $logoSrc }}" alt="Sawit Maju Makmur" width="128" height="36" style="display: block; height: 36px; width: auto; max-width: 136px; border: 0;">
</td>
@endif
<td valign="middle" style="border-left: 1px solid rgba(255, 255, 255, 0.25); padding-left: 14px;">
<p class="header-brand-title" style="color: #FFFFFF; font-size: 18px; font-weight: 700; line-height: 1.25; margin: 0;">SIPS Sawit</p>
<p class="header-brand-subtitle" style="color: #D2E8DC; font-size: 12px; font-weight: 500; line-height: 1.3; margin: 2px 0 0 0;">PT Sawit Maju Makmur</p>
</td>
</tr>
</table>
</td>
</tr>
