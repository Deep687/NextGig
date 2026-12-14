<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>@yield('title') · NextGig</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f8fafc;color:#172033;font:1rem/1.6 system-ui}
main{text-align:center;max-width:28rem;padding:2rem}a,strong{color:#4338ca}h1{line-height:1.25}
</style>
</head>
<body><main><strong>NextGig · @yield('code')</strong><h1>@yield('title')</h1><p>@yield('message')</p><a href="/">Back to home</a></main></body>
</html>
