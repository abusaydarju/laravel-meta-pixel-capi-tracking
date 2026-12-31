@extends('layouts.app')
@section('title', 'Event Log — Browser + Server Deduplication')
@section('content')
<h1>Event Log — browser + server pairs</h1>
<p>Each row is one conversion reported twice: once by the browser Pixel, once by the server Conversions API. Both share the same <code>event_id</code>, so Meta <strong>deduplicates</strong> the pair and counts it once — with server reliability if the browser event is blocked.</p>
@if($pairs->isEmpty())
  <p>No events yet. <a href="{{ route('home') }}">Visit the store</a> to generate some.</p>
@else
<table>
  <tr><th>Event</th><th>event_id (dedup key)</th><th>Browser</th><th>Server (CAPI)</th><th>Status</th></tr>
  @foreach($pairs as $pair)
    <tr>
      <td><strong>{{ $pair['event_name'] }}</strong><br><span style="color:#6b7a89">{{ $pair['created_at']?->format('H:i:s') }}</span></td>
      <td><code>{{ $pair['event_id'] }}</code></td>
      <td>
        @if($pair['browser'])<span class="badge browser">Pixel fired</span>
          <details><summary>payload</summary><pre>{{ json_encode($pair['browser']->payload, JSON_PRETTY_PRINT) }}</pre></details>
        @else — @endif
      </td>
      <td>
        @if($pair['server'])<span class="badge server">CAPI {{ $pair['server']->status }}</span>
          <details><summary>payload</summary><pre>{{ json_encode($pair['server']->payload, JSON_PRETTY_PRINT) }}</pre></details>
        @else — @endif
      </td>
      <td>@if($pair['browser'] && $pair['server'])<span class="badge dedup">✓ deduplicated pair</span>@else<span class="badge">single source</span>@endif</td>
    </tr>
  @endforeach
</table>
@endif
@endsection
