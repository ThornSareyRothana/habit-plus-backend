<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="same-origin">
<title>@yield('title') · Habit+ Admin</title>
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48">
<link rel="icon" href="{{ asset('admin-assets/habit.svg') }}" type="image/svg+xml" sizes="any">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}" sizes="180x180">
<link rel="stylesheet" href="{{ asset('admin-assets/style.css') }}">
<script src="{{ asset('admin-assets/app.js') }}" defer></script>
</head>
<body>
<svg aria-hidden="true" style="position:absolute;width:0;height:0">
<defs>
<path id="dashboard" d="M3 3h7v9H3zM14 3h7v5h-7zM3 16h7v5H3zM14 12h7v9h-7z"/>
<path id="analytics" d="M3 21v-4m5 4V13m5 8V16m5 5V10m4 11V6M2 14l7-7 4 4 9-9"/>
<path id="users" d="M16 21v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M17 3.5a4 4 0 0 1 0 7.2m1 3.6q4 1 4 5V21"/>
<path id="member" d="M16 21v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M19 8v6m-3-3h6"/>
<path id="habits" d="m2 6 2 2 4-4M12 5h9M12 12h9M12 19h9M2 17l2 2 4-4"/>
<path id="reports" d="M9 2h7l5 5v10H9zM15 2v6h6M5 7H3v15h13v-1"/>
<path id="settings" d="M9 7a3 3 0 1 1-6 0 3 3 0 1 1 6 0M9 7h12M3 17h12M21 17a3 3 0 1 1-6 0 3 3 0 1 1 6 0"/>
<path id="logs" d="m3 5 6 6-6 6m8 2h10"/>
<path id="search" d="M19 11a8 8 0 1 1-16 0 8 8 0 1 1 16 0m-2.5 5.5 5 5"/>
<path id="bell" d="M5 10a7 7 0 1 1 14 0c0 4 3 5 3 7H2c0-2 3-3 3-7M10 21q2 2 4 0"/>
<path id="fire" d="M12 2c-3 3 3 7-1 10-2 2-4-1-4-3-6 9 4 16 10 11 6-5 1-11-5-18Z"/>
<path id="pie" d="M10 3a9 9 0 1 0 11 11H10zM14 2v8h8a9 9 0 0 0-8-8Z"/>
<path id="check" d="m4 12 5 5L20 6"/>
<path id="habit" d="M3 17 17 3q4-2 4 4L7 21l-5 1zM15 5l4 4"/>
<path id="security" d="M12 2 3 6v6q0 7 9 10 9-3 9-10V6zM12 8v5m0 3v.2"/>
<path id="arrow" d="M3 12h18m-6-6 6 6-6 6"/>
<path id="menu" d="M3 5h18M3 12h18M3 19h18"/>
<path id="next" d="m9 6 6 6-6 6"/>
</defs></svg>
@yield('body')
</body></html>
