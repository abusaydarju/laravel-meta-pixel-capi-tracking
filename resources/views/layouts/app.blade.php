<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Tracking Demo Store')</title>
<style>
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;margin:0;background:#f6f7f9;color:#16202a}
  header{background:#0b3d66;color:#fff;padding:16px 32px;display:flex;justify-content:space-between;align-items:center}
  header a{color:#fff;text-decoration:none;font-weight:700}
  header nav a{font-weight:500;margin-left:20px;opacity:.92}
  main{max-width:1080px;margin:0 auto;padding:32px 20px 56px}
  .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:18px}
  .card{background:#fff;border:1px solid #e2e7ee;border-radius:12px;padding:20px}
  .price{font-size:22px;font-weight:800;color:#0b3d66}
  .btn{display:inline-block;background:#1877f2;color:#fff;border:0;border-radius:8px;padding:10px 18px;font-weight:600;cursor:pointer;text-decoration:none}
  .btn.secondary{background:#0b3d66}
  input{width:100%;padding:10px 12px;border:1px solid #ccd5df;border-radius:8px;margin:6px 0 14px;box-sizing:border-box}
  table{width:100%;border-collapse:collapse;background:#fff}
  th,td{border-bottom:1px solid #e2e7ee;padding:10px 12px;text-align:left;font-size:14px;vertical-align:top}
  .badge{display:inline-block;padding:2px 9px;border-radius:999px;font-size:12px;font-weight:700}
  .browser{background:#e7f0fe;color:#0b4fa8}.server{background:#e6f6ec;color:#14713c}
  .dedup{background:#fff3d6;color:#8a5a00}
  code{font-size:12px;word-break:break-all}
  details{margin-top:6px} summary{cursor:pointer;color:#0b4fa8;font-size:13px}
  pre{background:#0f1c28;color:#d7e7f5;padding:12px;border-radius:8px;overflow:auto;font-size:12px}
  .note{background:#fff8e6;border:1px solid #f0d48a;border-radius:10px;padding:14px 18px;margin:18px 0}
</style>
<script>
  // GTM dataLayer (container snippet loads only with a real container ID).
  window.dataLayer = window.dataLayer || [];
</script>
@if(config('tracking.gtm.container_id') !== 'YOUR_GTM_CONTAINER_ID')
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ config('tracking.gtm.container_id') }}');</script>
@endif
@if(config('tracking.meta.pixel_id') !== 'YOUR_PIXEL_ID')
<script>
  !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
  fbq('init', '{{ config('tracking.meta.pixel_id') }}');
</script>
@else
<script>
  // Simulated Pixel: placeholder ID, so log what fbq would send.
  window.fbq = function (action, eventName, params, options) {
    console.info('[Pixel simulated]', action, eventName, params, options);
  };
</script>
@endif
</head>
<body>
<header>
  <a href="{{ route('home') }}">Tracking Demo Store</a>
  <nav>
    <a href="{{ route('home') }}">Products</a>
    <a href="{{ route('checkout') }}">Checkout</a>
    <a href="{{ route('tracking.log') }}">Event Log</a>
  </nav>
</header>
<main>
  @yield('content')
</main>
<script>
  // Fire every event the server prepared. Browser and server share the
  // same event_id, so Meta deduplicates each pair into one conversion.
  @foreach($events ?? [] as $event)
    fbq('track', @json($event['browser']['event_name']), @json($event['browser']['custom_data']), {eventID: @json($event['event_id'])});
    @if(!empty($event['datalayer']))
      window.dataLayer.push(@json($event['datalayer']));
    @endif
  @endforeach
</script>
</body>
</html>
