@extends('layouts.app')
@section('title', 'Checkout — Tracking Demo Store')
@section('content')
<h1>Checkout</h1>
@if($items === [])
  <p>Your cart is empty. <a href="{{ route('home') }}">Browse products</a> first.</p>
@else
  <div class="card" style="max-width:620px">
    <table>
      <tr><th>Item</th><th>Qty</th><th>Price</th></tr>
      @foreach($items as $item)
        <tr><td>{{ $item['name'] }}<br><code>{{ $item['sku'] }}</code></td><td>{{ $item['quantity'] }}</td><td>৳{{ number_format($item['price'] * $item['quantity']) }}</td></tr>
      @endforeach
      <tr><td><strong>Total (COD)</strong></td><td></td><td><strong>৳{{ number_format($total) }}</strong></td></tr>
    </table>
    <p style="color:#44586b">This page fired <strong>InitiateCheckout</strong> + GA4 <code>begin_checkout</code>. Email/phone below are hashed (SHA-256) before the server Purchase event — raw data is never sent to Meta.</p>
    <form method="POST" action="{{ route('purchase') }}">
      @csrf
      <label>Email<input type="email" name="email" value="demo.customer@example.com" required></label>
      <label>Phone<input type="text" name="phone" value="01700000000" required></label>
      <button class="btn" type="submit">Place order (COD)</button>
    </form>
  </div>
@endif
@endsection
