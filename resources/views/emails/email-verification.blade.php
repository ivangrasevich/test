<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f9;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;">

<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f4f6f9;padding:40px 0;">
    <tr>
        <td align="center">
            <table width="560" cellpadding="0" cellspacing="0" border="0"
                   style="background-color:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">

                {{-- Header --}}
                <tr>
                    <td align="center"
                        style="background-color:#1a2e4a;padding:32px 40px;">
                        <span style="color:#ffffff;font-size:22px;font-weight:700;letter-spacing:1px;">
                            BankService
                        </span>
                    </td>
                </tr>

                {{-- Body --}}
                <tr>
                    <td style="padding:40px 48px 32px;">

                        <p style="margin:0 0 8px;font-size:18px;font-weight:600;color:#1a2e4a;">
                            Hello, {{ $user->name }}
                        </p>

                        <p style="margin:16px 0 0;font-size:15px;line-height:1.7;color:#4a5568;">
                            Thank you for registering with <strong>BankService</strong>.
                            Please confirm your email address to activate your account.
                        </p>

                        {{-- CTA Button --}}
                        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:36px 0;">
                            <tr>
                                <td align="center">
                                    <a href="{{ \App\Services\RegisterService::getVerifyUrl($user) }}"
                                       style="display:inline-block;background-color:#1a2e4a;color:#ffffff;
                                              font-size:15px;font-weight:600;text-decoration:none;
                                              padding:14px 40px;border-radius:6px;letter-spacing:0.5px;">
                                        Verify Email Address
                                    </a>
                                </td>
                            </tr>
                        </table>

                        <p style="margin:0;font-size:13px;color:#718096;line-height:1.6;">
                            If you did not create an account, no action is required —
                            you can safely ignore this email.
                        </p>

                    </td>
                </tr>

                {{-- Divider --}}
                <tr>
                    <td style="padding:0 48px;">
                        <hr style="border:none;border-top:1px solid #e8edf2;margin:0;">
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td align="center" style="padding:24px 48px;">
                        <p style="margin:0;font-size:12px;color:#a0aec0;">
                            &copy; {{ date('Y') }} BankService. All rights reserved.
                        </p>
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>

</body>
</html>
