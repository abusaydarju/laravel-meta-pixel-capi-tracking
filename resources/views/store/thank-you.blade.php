@extends('layouts.app')
@section('title', 'Order placed — Tracking Demo Store')
@section('content')
<div class="card" style="max-width:620px">
  <h1>✅ Order #{{ $order->id }} placed</h1>
  <p>Total: <strong>৳{{ number_format($order->total) }}</strong> (cash on delivery)</p>
  <p><strong>Purchase</strong> fired from browser and server with the same <code>event_id</code>, value, currency BDT, content_ids and hashed email/phone — Meta counts it once.</p>
  <a class="btn secondary" href="{{ route('tracking.log') }}">See the event log</a>
  <a class="btn" href="{{ route('home') }}">Continue shopping</a>
</div>
@endsection
