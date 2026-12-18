<p>Hello {{ $recipientName }},</p>
<p>Use this code to complete your {{ config('app.name') }} admin sign-in:</p>
<p style="font-size:28px;font-weight:bold;letter-spacing:5px">{{ $code }}</p>
<p>It expires in 2 minutes and can be used once. If you did not request it, you can ignore this email.</p>
