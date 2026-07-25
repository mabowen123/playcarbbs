<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>重置密码验证码 - {{ $brand ?? 'BBS' }}</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; line-height: 1.6; color: #222;">
    <p>你好，</p>
    <p>你正在重置 <strong>{{ $brand ?? config('app.name', 'BBS') }}</strong> 的登录密码，邮箱验证码为：</p>
    <p style="font-size: 28px; font-weight: 700; letter-spacing: 6px;">{{ $code }}</p>
    <p>验证码 {{ (int) ($ttlSeconds / 60) }} 分钟内有效。如非本人操作，请忽略本邮件，账号仍安全。</p>
    <p style="color:#888;font-size:12px;">本邮件由系统自动发送，请勿直接回复。</p>
</body>
</html>
