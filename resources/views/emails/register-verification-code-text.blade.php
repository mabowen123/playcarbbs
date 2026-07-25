你好，

你正在注册 {{ $brand ?? config('app.name', 'BBS') }}，邮箱验证码为：{{ $code }}

验证码 {{ (int) ($ttlSeconds / 60) }} 分钟内有效。如非本人操作，请忽略本邮件。

本邮件由 BBS 系统自动发送，请勿直接回复。
