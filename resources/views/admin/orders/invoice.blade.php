<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<title>ইনভয়েস {{ $order->order_key }} — রকমারি ক্লথ</title>
<style>
  body{font-family:'Hind Siliguri',system-ui,sans-serif;color:#222;max-width:700px;margin:20px auto;padding:0 16px}
  h1{margin:0} table{width:100%;border-collapse:collapse;margin-top:16px}
  th,td{padding:8px;border-bottom:1px solid #ddd;text-align:left}
  .totals{text-align:right;margin-top:12px;line-height:1.8}
  @media print{ .no-print{display:none} }
</style>
</head>
<body>
<button class="no-print" onclick="window.print()">প্রিন্ট করুন</button>
<h1>রকমারি ক্লথ</h1>
<p>ইনভয়েস: {{ $order->order_key }} &nbsp;|&nbsp; তারিখ: {{ $order->created_at }}</p>
<p><strong>কাস্টমার:</strong> {{ $order->customer_name }}<br>
<strong>ফোন:</strong> {{ $order->phone }}<br>
<strong>ঠিকানা:</strong> {{ $order->address }} ({{ $order->delivery_area }})</p>
<table>
  <thead><tr><th>কোড</th><th>ক্যাটাগরি</th><th>দাম</th><th>পরিমাণ</th><th>মোট</th></tr></thead>
  <tbody>
    @foreach($items as $it)
    <tr><td>{{ $it->snapshot_code }}</td><td>{{ $it->snapshot_category }}</td>
    <td>৳{{ number_format($it->snapshot_price, 2) }}</td><td>{{ $it->quantity }}</td>
    <td>৳{{ number_format($it->snapshot_price * $it->quantity, 2) }}</td></tr>
    @endforeach
  </tbody>
</table>
<div class="totals">
  সাবটোটাল: ৳{{ number_format($order->subtotal, 2) }}<br>
  ডেলিভারি চার্জ: ৳{{ number_format($order->delivery_charge, 2) }}<br>
  অ্যাডজাস্টমেন্ট: ৳{{ number_format($order->manual_adjustment, 2) }}<br>
  <strong>মোট: ৳{{ number_format($order->total, 2) }}</strong><br>
  স্ট্যাটাস: {{ $order->status }}
</div>
</body>
</html>
