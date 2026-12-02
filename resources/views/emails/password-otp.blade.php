<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mã xác thực OTP</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background:#ffffff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;">
                    <tr>
                        <td style="background:linear-gradient(135deg,#22a7ff 0%,#1d5fe8 100%);padding:24px 28px;color:#ffffff;">
                            <h1 style="margin:0;font-size:20px;font-weight:700;">{{ $appName }}</h1>
                            <p style="margin:6px 0 0;font-size:13px;opacity:0.9;">Yêu cầu đặt lại mật khẩu tài khoản</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px;font-size:14px;line-height:1.6;">
                                Xin chào <strong>{{ $recipientName }}</strong>,
                            </p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">
                                Bạn vừa gửi yêu cầu đặt lại mật khẩu. Vui lòng sử dụng mã OTP bên dưới để xác nhận:
                            </p>
                            <div style="text-align:center;margin:24px 0;">
                                <span style="display:inline-block;padding:14px 28px;font-size:28px;font-weight:700;letter-spacing:8px;color:#1d5fe8;background:#eff6ff;border:1px dashed #93c5fd;border-radius:12px;">
                                    {{ $otp }}
                                </span>
                            </div>
                            <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#64748b;">
                                Mã OTP có hiệu lực trong <strong>{{ $expiresMinutes }} phút</strong> và chỉ sử dụng được một lần.
                            </p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
                                Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#94a3b8;text-align:center;">
                            Email tự động từ hệ thống {{ $appName }}. Vui lòng không trả lời email này.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
