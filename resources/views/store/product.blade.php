@extends('layouts.app')
@section('title', $product->name.' — Tracking Demo Store')
@section('content')
<p><a href="{{ route('home') }}">← All products</a></p>
<div class="card" style="max-width:560px">
  <p style="color:#6b7a89;margin:0">{{ $product->category }} · {{ $product->sku }}</p>
  <h1 style="margin:10px 0">{{ $product->name }}</h1>
  <p class="price">৳{{ number_format($product->price) }}</p>
  <p>Opening this page fired <strong>ViewContent</strong> (browser + server, same event_id) and pushed GA4 <code>view_item</code> to the dataLayer.</p>
  <form method="POST" action="{{ route('cart.add', $product) }}">
    @csrf
    <button class="btn" type="submit">Add to cart</button>
  </form>
</div>
@endsection
