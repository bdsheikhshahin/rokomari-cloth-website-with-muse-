<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>অ্যাডমিন লগইন — রকমারি ক্লথ</title>
<style>
  *{box-sizing:border-box} body{margin:0;font-family:'Hind Siliguri',system-ui,sans-serif;background:#123524;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:16px}
  .box{background:#fff;border-radius:12px;padding:28px;width:100%;max-width:380px}
  h1{margin:0 0 4px;font-size:22px;color:#123524} p{color:#666;margin:0 0 18px;font-size:14px}
  label{display:block;font-size:13px;font-weight:600;margin:12px 0 4px}
  input{width:100%;padding:11px;border:1px solid #ccc;border-radius:6px;font-size:15px}
  .btn{width:100%;background:#0b6e4f;color:#fff;border:0;border-radius:6px;padding:12px;font-size:16px;cursor:pointer;margin-top:18px}
  .error{background:#fdecea;color:#7a1f1a;padding:10px;border-radius:6px;font-size:14px;margin-bottom:10px}
  .check{margin-top:12px;font-size:14px} .check input{width:auto}
</style>
</head>
<body>
<div class="box">
  <h1>রকমারি ক্লথ</h1>
  <p>অ্যাডমিন প্যানেলে লগইন করুন</p>
  @if($errors->any())
    <div class="error">@foreach($errors->all() as $e){{ $e }}<br>@endforeach</div>
  @endif
  <form method="POST" action="{{ route('admin.login.post') }}">
    @csrf
    <label for="email">ইমেইল</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
    <label for="password">পাসওয়ার্ড</label>
    <input id="password" type="password" name="password" required>
    <label class="check"><input type="checkbox" name="remember" value="1"> আমাকে মনে রাখুন</label>
    <button class="btn" type="submit">লগইন</button>
  </form>
</div>
</body>
</html>
