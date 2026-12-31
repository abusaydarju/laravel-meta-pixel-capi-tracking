@extends('layouts.app')
@section('title', 'Tracking Demo Store — Products')
@section('content')
<h1>Demo Store</h1>
<p>Every page fires the browser Pixel event <strong>and</strong> the server Conversions API event with the same <code>event_id</code>. Browse a product, add it to the cart and check out — then open the <a href="{{ route('tracking.log') }}">Event Log</a> to see the deduplicated pairs.</p>
<div class="grid">
  @foreach($products as $product)
    <div class="card">
      <p style="color:#6b7a89;margin:0">{{ $product->category }} · {{ $product->sku }}</p>
      <h3 style="margin:8px 0">{{ $product->name }}</h3>
      <p class="price">৳{{ number_format($product->price) }}</p>
      <a class="btn" href="{{ route('product', $product) }}">View product</a>
    </div>
  @endforeach
</div>
<div class="note">Demo mode: placeholder Pixel/token, so server events are <strong>simulated and logged</strong> instead of sent to Meta. Add your own credentials in <code>.env</code> to send for real.</div>
@endsection
