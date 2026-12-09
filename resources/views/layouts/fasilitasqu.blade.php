@php
    $pageCode = trim($__env->yieldContent('page-code'));

    $laravelPages = [
        'PUB-02',
        'PUB-03',
    ];

    $laravelDashboardPages = [
        'PUB-02',
        'PEL-01',
        'PEL-02',
        'PEL-03',
        'PEL-04',
        'PEL-05',
        'PEL-07',
        'PEL-08',
        'ADM-02',
        'ADM-01',
        'ADM-03a',
        'ADM-05',
        'ADM-07',
        'ADM-VERIFIKASI',
        'PTG-02',
        'PTG-01',
        'PTG-01b',
        'KRD-02',
        'KRD-01',
    ];
@endphp
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#524646">
    <meta name="fq-page" content="{{ $pageCode }}">
    <title>@yield('title', 'FasilitasQu')</title>
    <link rel="icon" href="{{ asset('fasilitasqu/assets/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('fasilitasqu/assets/styles.css') }}">
    <link rel="stylesheet" href="{{ asset('fasilitasqu/assets/prototype.css') }}">

    @if (!in_array($pageCode, $laravelPages, true) && !in_array($pageCode, $laravelDashboardPages, true))
      <script defer src="{{ asset('fasilitasqu/assets/app.js') }}"></script>
    @endif
  </head>
  <body data-page="{{ $pageCode }}">
    @yield('content')
  </body>
</html>
