<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification — BankService</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background-color: #f4f6f9;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            width: 100%;
            max-width: 460px;
            overflow: hidden;
        }
        .card-header {
            background-color: #1a2e4a;
            padding: 28px 40px;
            text-align: center;
        }
        .card-header span {
            color: #fff;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .card-body {
            padding: 40px;
            text-align: center;
        }
        .icon {
            font-size: 48px;
            margin-bottom: 20px;
        }
        .title {
            font-size: 20px;
            font-weight: 600;
            color: #1a2e4a;
            margin-bottom: 12px;
        }
        .message {
            font-size: 15px;
            color: #4a5568;
            line-height: 1.7;
            margin-bottom: 32px;
        }
        .btn {
            display: inline-block;
            background-color: #1a2e4a;
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            padding: 12px 36px;
            border-radius: 6px;
            letter-spacing: 0.5px;
        }
        .btn-outline {
            background-color: transparent;
            color: #1a2e4a;
            border: 2px solid #1a2e4a;
        }
        .card-footer {
            border-top: 1px solid #e8edf2;
            padding: 18px 40px;
            text-align: center;
        }
        .card-footer p {
            font-size: 12px;
            color: #a0aec0;
        }
    </style>
</head>
<body>

<div class="card">
    <div class="card-header">
        <span>BankService</span>
    </div>

    <div class="card-body">
        @if ($success)
            <div class="icon">✅</div>
            <div class="title">Email verified successfully</div>
            <p class="message">
                Your email address has been confirmed.<br>
                You can now sign in to your account.
            </p>
            <a href="{{ route('admin.login') }}" class="btn">Go to Login</a>
        @else
            <div class="icon">❌</div>
            <div class="title">Invalid or expired link</div>
            <p class="message">
                This verification link is invalid or has already been used.<br>
                Please contact your administrator.
            </p>
            <a href="{{ route('admin.login') }}" class="btn btn-outline">Go to Login</a>
        @endif
    </div>

    <div class="card-footer">
        <p>&copy; {{ date('Y') }} BankService. All rights reserved.</p>
    </div>
</div>

</body>
</html>
