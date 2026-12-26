@props(['code', 'expiresMinutes'])
<table class="otp-wrapper" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="otp-box" align="center">
<p class="otp-code" style="color: #12382A; font-family: Consolas, 'Courier New', Courier, monospace; font-size: 32px; font-weight: 700; letter-spacing: 8px; line-height: 1.2; margin: 0; padding-left: 8px; text-align: center;">{{ $code }}</p>
<p class="otp-expiry" style="color: #5D7066; font-size: 13px; font-weight: 600; line-height: 1.4; margin: 10px 0 0 0; text-align: center;">Berlaku {{ $expiresMinutes }} menit.</p>
</td>
</tr>
</table>
