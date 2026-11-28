<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'অ্যাডমিন') — রকমারি ক্লথ</title>
<style>
  *{box-sizing:border-box} body{margin:0;font-family:'Hind Siliguri',system-ui,sans-serif;background:#f4f6f8;color:#222}
  a{color:#0b6e4f;text-decoration:none} a:hover{text-decoration:underline}
  .wrap{display:flex;min-height:100vh}
  .sidebar{width:230px;background:#123524;color:#fff;flex-shrink:0;padding:16px 0;position:sticky;top:0;height:100vh;overflow:auto}
  .sidebar h1{font-size:18px;margin:0 16px 16px;color:#ffe08a}
  .sidebar a{display:block;padding:10px 18px;color:#d8efe3;font-size:15px}
  .sidebar a:hover{background:#1d4d33;text-decoration:none}
  .sidebar a.active{background:#0b6e4f;color:#fff;font-weight:700}
  .main{flex:1;min-width:0;display:flex;flex-direction:column}
  .topbar{background:#fff;border-bottom:1px solid #ddd;padding:10px 20px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
  .topbar .user{font-size:14px}
  .content{padding:20px;max-width:1200px;width:100%;margin:0 auto}
  h2{margin:0 0 16px;font-size:22px}
  .card{background:#fff;border:1px solid #e2e2e2;border-radius:10px;padding:16px;margin-bottom:16px}
  .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
  .stat{background:#fff;border:1px solid #e2e2e2;border-radius:10px;padding:14px}
  .stat .label{font-size:13px;color:#666}
  .stat .value{font-size:24px;font-weight:800;margin-top:4px}
  table{width:100%;border-collapse:collapse;background:#fff;font-size:14px}
  th,td{padding:9px 10px;border-bottom:1px solid #eee;text-align:left;vertical-align:top}
  th{background:#f0f4f1} tbody tr:nth-child(even){background:#fafafa}
  .table-wrap{overflow-x:auto}
  input,select,textarea{padding:9px 10px;border:1px solid #ccc;border-radius:6px;font-size:14px;width:100%;font-family:inherit}
  label{display:block;font-size:13px;font-weight:600;margin:10px 0 4px}
  .btn{display:inline-block;background:#0b6e4f;color:#fff;border:0;border-radius:6px;padding:9px 16px;font-size:14px;cursor:pointer}
  .btn:hover{background:#095c42;text-decoration:none}
  .btn.secondary{background:#5a6b62} .btn.danger{background:#b3261e} .btn.small{padding:5px 10px;font-size:13px}
  .alert{padding:12px 14px;border-radius:8px;margin-bottom:14px}
  .alert.success{background:#e3f4ea;color:#14532d} .alert.error{background:#fdecea;color:#7a1f1a} .alert.warn{background:#fff4d6;color:#6b4e00}
  .row{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end}
  .row>div{flex:1;min-width:160px}
  .badge{display:inline-block;padding:2px 8px;border-radius:20px;font-size:12px;background:#e8e8e8}
  .badge.pending{background:#fff4d6} .badge.confirmed{background:#d8f3dc} .badge.cancelled{background:#fbdcdc} .badge.merged{background:#e3e3f3} .badge.archived{background:#eee}
  .muted{color:#666;font-size:13px}
  @media (max-width:768px){
    .wrap{flex-direction:column}
    .sidebar{width:100%;height:auto;position:static;padding:8px 0}
    .sidebar nav{display:flex;flex-wrap:wrap}
    .sidebar a{padding:8px 12px;font-size:14px}
    .sidebar h1{margin-bottom:8px}
    .content{padding:12px}
  }
</style>
</head>
<body>
<div class="wrap">
  <aside class="sidebar">
    <h1>রকমারি ক্লথ — অ্যাডমিন</h1>
    <nav>
      <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">ড্যাশবোর্ড</a>
      <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">অর্ডার</a>
      <a href="{{ route('admin.messenger-orders.index') }}" class="{{ request()->routeIs('admin.messenger-orders.*') ? 'active' : '' }}">মেসেঞ্জার অর্ডার</a>
      <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">ক্যাটাগরি</a>
      <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.index') ? 'active' : '' }}">প্রোডাক্ট</a>
      <a href="{{ route('admin.lots.index') }}" class="{{ request()->routeIs('admin.lots.*') ? 'active' : '' }}">লট</a>
      <a href="{{ route('admin.reservations.index') }}" class="{{ request()->routeIs('admin.reservations.*') ? 'active' : '' }}">রিজার্ভেশন</a>
      <a href="{{ route('admin.products.bulk') }}" class="{{ request()->routeIs('admin.products.bulk') ? 'active' : '' }}">বাল্ক আপলোড</a>
      <a href="{{ route('admin.courier-accounts.index') }}" class="{{ request()->routeIs('admin.courier-accounts.*') ? 'active' : '' }}">কুরিয়ার অ্যাকাউন্ট</a>
      <a href="{{ route('admin.steadfast-audit') }}">Steadfast অডিট</a>
      <a href="{{ route('admin.meta-tracking.index') }}" class="{{ request()->routeIs('admin.meta-tracking.*') ? 'active' : '' }}">Meta ট্র্যাকিং</a>
      <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">সেটিংস</a>
      <a href="{{ route('admin.customer-order') }}">কাস্টমার অর্ডার (স্টাফ মোড)</a>
    </nav>
  </aside>
  <div class="main">
    <div class="topbar">
      <strong>@yield('title', 'অ্যাডমিন')</strong>
      <span class="user">
        {{ auth()->user()->name ?? '' }} ({{ auth()->user()->role ?? 'admin' }})
        <form method="POST" action="{{ route('admin.logout') }}" style="display:inline">@csrf
          <button class="btn small secondary" type="submit">লগআউট</button>
        </form>
      </span>
    </div>
    <div class="content">
      @if(session('status'))<div class="alert success">{{ session('status') }}</div>@endif
      @if(session('error'))<div class="alert error">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="alert error"><ul style="margin:0;padding-left:18px">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
      @yield('content')
    </div>
  </div>
</div>
@yield('scripts')
</body>
</html>
