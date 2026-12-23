
<!DOCTYPE html>
<html lang="id">
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        @yield('title', 'Admin') - {{ config('app.name', 'Datakode') }}
    </title>

    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600;700&family=Fira+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-page: #f4f6fa;
            --bg-surface: #ffffff;
            --text-primary: #182230;
            --text-muted: #667085;
            --text-secondary: #344054;
            --primary: #2563eb;
            --danger: #dc2626;
            --danger-soft: #fef2f2;
            --neutral-btn: #e9edf4;
            --border-card: #e5e9f0;
            --border-input: #d0d5dd;
            --border-row: #edf0f4;
            --success-bg: #ecfdf3;
            --success-text: #027a48;
            --error-bg: #fff1f1;
            --error-text: #b42318;
            --radius-card: 12px;
            --radius-item: 8px;
            --radius-control: 7px;
            --shadow-card: 0 3px 12px #17203308;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background: var(--bg-page);
            color: var(--text-primary);
            font: 400 14px Arial, sans-serif;
            min-height: 100vh;
        }

        .wrap {
            max-width: 1050px;
            margin: 35px auto;
            padding: 0 18px;
        }

        /* Header */

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }

        .page-header h1 {
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .sub {
            font-size: 14px;
            color: var(--text-muted);
        }

        /* Links */

        a {
            color: var(--primary);
            text-decoration: none;
            transition: color 150ms ease;
        }

        a:hover {
            text-decoration: underline;
        }

        /* Buttons */

        .btn,
        button {
            display: inline-block;
            padding: 10px 13px;
            border: 0;
            border-radius: var(--radius-control);
            background: var(--primary);
            color: #fff;
            font-weight: 600;
            cursor: pointer;
            font-size: 14px;
            font-family: Arial, sans-serif;
            transition: all 150ms ease;
        }

        .btn:hover,
        button:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 6px rgba(23,32,51,0.1);
        }

        .btn:active,
        button:active {
            transform: translateY(0);
        }

        .btn.gray {
            background: var(--neutral-btn);
            color: var(--text-secondary);
        }

        .btn.red {
            background: var(--danger);
            color: #fff;
        }

        /* Card */

        .card {
            background: var(--bg-surface);
            border: 1px solid var(--border-card);
            border-radius: var(--radius-card);
            padding: 19px;
            box-shadow: var(--shadow-card);
            margin-bottom: 20px;
        }

        .card h2 {
            font-size: 17px;
            font-weight: bold;
            margin: 0 0 16px;
        }

        /* Alerts */

        .alert {
            padding: 11px 13px;
            border-radius: var(--radius-item);
            margin-bottom: 15px;
            font-size: 14px;
            border: 1px solid;
        }

        .alert.ok {
            background: var(--success-bg);
            color: var(--success-text);
            border-color: var(--success-bg);
        }

        .alert.err {
            background: var(--error-bg);
            color: var(--error-text);
            border-color: var(--error-bg);
        }

        /* Forms */

        .form-group {
            margin: 15px 0;
        }

        .form-label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input,
        select,
        textarea {
            font-family: Arial, sans-serif;
        }

        input[type="text"],
        input[type="password"],
        input[type="file"],
        input[name="q"],
        input[name="code"],
        select,
        textarea {
            padding: 11px;
            border: 1px solid var(--border-input);
            border-radius: var(--radius-control);
            background: #fff;
            color: var(--text-primary);
            font-size: 14px;
        }

        input:focus,
        select:focus,
        textarea:focus {
            outline: 0;
            border-color: var(--primary);
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: var(--text-muted);
        }

        .hr-sep {
            border: 0;
            border-top: 1px solid var(--border-row);
            margin: 20px 0;
        }

        /* Stats */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-item {
            background: var(--bg-surface);
            border: 1px solid var(--border-card);
            border-radius: var(--radius-card);
            padding: 20px;
            text-align: center;
            box-shadow: var(--shadow-card);
        }

        .stat-num {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 8px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        @media(max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
                gap: 12px;
            }
        }

    </style>

    {{-- CSS khusus halaman --}}
    @stack('styles')
</head>

<body>

    <main class="wrap">

        {{-- Header halaman --}}
        <header class="page-header">
            <div>
                <h1>@yield('page-title', 'Dashboard')</h1>
                <div class="sub">
                    @yield('page-description', 'Admin Dashboard')
                </div>
            </div>

            @yield('header-actions')
        </header>

        {{-- Navigasi --}}
        @include('components.admin-nav')

        {{-- Notifikasi global --}}
        @if (session('notice'))
            <div class="alert ok">
                {{ session('notice') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert err">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert err">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Konten masing-masing halaman --}}
        @yield('content')

    </main>

    {{-- JavaScript khusus halaman --}}
    @stack('scripts')

</body>
</html>
