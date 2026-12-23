<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login Datakode</title>
    <style>
    *{box-sizing:border-box}body{margin:0;background:#f3f5f9;font:15px Arial;color:#182230;min-height:100vh;display:grid;place-items:center;padding:20px}
    .panel{width:100%;max-width:390px;background:#fff;padding:28px;border:1px solid #e5e9f0;border-radius:14px;box-shadow:0 12px 35px #17203312}
    h1{font-size:23px;margin:0 0 8px}.muted{color:#687386;margin:0 0 22px}label{display:block;font-weight:600;margin:14px 0 7px}
    input{width:100%;padding:12px;border:1px solid #d6dce5;border-radius:8px;font-size:15px}button{width:100%;padding:12px;margin-top:20px;border:0;border-radius:8px;background:#2563eb;color:white;font-weight:700;cursor:pointer}
    .error{background:#fff1f1;color:#b42318;padding:10px;border-radius:8px;margin:12px 0}
    </style>
</head>
<body>
    <form class="panel" method="post">
        <h1>Manajemen Datakode</h1>
        <p class="muted">Silakan login untuk mengelola daftar kode.</p>
        @csrf
        @if ($error ?? null)
            <div class="error">{{ $error }}</div>
        @endif
        <label>Username</label><input name="username" required autocomplete="username">
        <label>Password</label><input type="password" name="password" required autocomplete="current-password">
        <button type="submit">Masuk</button>
    </form>
</body>
</html>