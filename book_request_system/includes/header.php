<?php
/**
 * Common HTML header
 * Usage: include with $pageTitle and optional $activePage set beforehand
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = $pageTitle ?? 'Book Request System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — BookVault</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        /* ─── CSS Variables ─────────────────────────────── */
        :root {
            --bg:       #0f0e0c;
            --surface:  #1a1916;
            --card:     #221f1b;
            --border:   #2e2b26;
            --gold:     #c9a84c;
            --gold-lt:  #e8c97e;
            --cream:    #f0e8d8;
            --muted:    #7a7368;
            --danger:   #c0392b;
            --success:  #27ae60;
            --info:     #2980b9;
            --pending:  #e67e22;
            --radius:   10px;
            --shadow:   0 4px 24px rgba(0,0,0,.5);
            --font-head: 'Playfair Display', Georgia, serif;
            --font-body: 'DM Sans', sans-serif;
        }

        /* ─── Reset & Base ──────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            background: var(--bg);
            color: var(--cream);
            font-family: var(--font-body);
            font-size: 15px;
            line-height: 1.6;
            min-height: 100vh;
        }
        a { color: var(--gold); text-decoration: none; }
        a:hover { color: var(--gold-lt); }

        /* ─── Navbar ────────────────────────────────────── */
        .navbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 64px;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .navbar-brand {
            font-family: var(--font-head);
            font-size: 1.5rem;
            color: var(--gold);
            letter-spacing: .5px;
        }
        .navbar-brand span { color: var(--cream); }
        .nav-links { display: flex; gap: 1.5rem; align-items: center; }
        .nav-links a {
            color: var(--muted);
            font-weight: 500;
            font-size: .9rem;
            transition: color .2s;
        }
        .nav-links a:hover, .nav-links a.active { color: var(--gold); }
        .nav-btn {
            background: var(--gold);
            color: #0f0e0c !important;
            padding: .4rem 1.1rem;
            border-radius: 6px;
            font-weight: 600 !important;
            font-size: .85rem !important;
            transition: background .2s;
        }
        .nav-btn:hover { background: var(--gold-lt) !important; color: #0f0e0c !important; }

        /* ─── Layout ────────────────────────────────────── */
        .main-wrap { max-width: 1100px; margin: 0 auto; padding: 2.5rem 1.5rem; }
        .page-title {
            font-family: var(--font-head);
            font-size: 2rem;
            color: var(--gold);
            margin-bottom: 1.8rem;
        }

        /* ─── Cards ─────────────────────────────────────── */
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.8rem;
            box-shadow: var(--shadow);
        }
        .card-title {
            font-family: var(--font-head);
            font-size: 1.2rem;
            color: var(--gold-lt);
            margin-bottom: 1.2rem;
        }

        /* ─── Stat Cards ─────────────────────────────────── */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap: 1.2rem; margin-bottom: 2rem; }
        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.5rem;
            text-align: center;
        }
        .stat-card .stat-num {
            font-family: var(--font-head);
            font-size: 2.5rem;
            color: var(--gold);
            line-height: 1;
        }
        .stat-card .stat-label { color: var(--muted); font-size: .85rem; margin-top: .4rem; }

        /* ─── Forms ─────────────────────────────────────── */
        .form-group { margin-bottom: 1.2rem; }
        label { display: block; font-size: .85rem; color: var(--muted); margin-bottom: .4rem; font-weight: 500; }
        input[type=text], input[type=email], input[type=password],
        select, textarea {
            width: 100%;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 7px;
            color: var(--cream);
            padding: .65rem 1rem;
            font-family: var(--font-body);
            font-size: .95rem;
            transition: border-color .2s;
            outline: none;
        }
        input:focus, select:focus, textarea:focus { border-color: var(--gold); }
        input[readonly] { opacity: .65; cursor: not-allowed; }
        select option { background: var(--surface); }

        /* ─── Buttons ────────────────────────────────────── */
        .btn {
            display: inline-block;
            padding: .6rem 1.4rem;
            border-radius: 7px;
            font-family: var(--font-body);
            font-size: .9rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all .2s;
        }
        .btn-primary { background: var(--gold); color: #0f0e0c; }
        .btn-primary:hover { background: var(--gold-lt); }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn-danger:hover { background: #e74c3c; }
        .btn-success { background: var(--success); color: #fff; }
        .btn-success:hover { background: #2ecc71; }
        .btn-info { background: var(--info); color: #fff; }
        .btn-info:hover { background: #3498db; }
        .btn-outline {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--cream);
        }
        .btn-outline:hover { border-color: var(--gold); color: var(--gold); }
        .btn-sm { padding: .35rem .9rem; font-size: .82rem; }

        /* ─── Tables ─────────────────────────────────────── */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th {
            background: var(--surface);
            color: var(--muted);
            font-size: .8rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            padding: .75rem 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        td {
            padding: .8rem 1rem;
            border-bottom: 1px solid var(--border);
            color: var(--cream);
            font-size: .9rem;
        }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: rgba(201,168,76,.05); }

        /* ─── Badges ─────────────────────────────────────── */
        .badge {
            display: inline-block;
            padding: .2rem .7rem;
            border-radius: 20px;
            font-size: .75rem;
            font-weight: 600;
        }
        .badge-pending  { background: rgba(230,126,34,.2);  color: #f39c12; }
        .badge-progress { background: rgba(41,128,185,.2);  color: #3498db; }
        .badge-done     { background: rgba(39,174,96,.2);   color: #2ecc71; }

        /* ─── Alerts ─────────────────────────────────────── */
        .alert {
            padding: .9rem 1.2rem;
            border-radius: 8px;
            margin-bottom: 1.4rem;
            font-size: .9rem;
        }
        .alert-success { background: rgba(39,174,96,.15);  border: 1px solid rgba(39,174,96,.3);  color: #2ecc71; }
        .alert-error   { background: rgba(192,57,43,.15);  border: 1px solid rgba(192,57,43,.3);  color: #e74c3c; }
        .alert-info    { background: rgba(41,128,185,.15); border: 1px solid rgba(41,128,185,.3); color: #3498db; }

        /* ─── Auth Pages ─────────────────────────────────── */
        .auth-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(ellipse at 30% 50%, rgba(201,168,76,.07) 0%, transparent 60%),
                        var(--bg);
        }
        .auth-card {
            width: 100%;
            max-width: 420px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 2.5rem;
            box-shadow: 0 20px 60px rgba(0,0,0,.6);
        }
        .auth-logo {
            font-family: var(--font-head);
            font-size: 2rem;
            color: var(--gold);
            text-align: center;
            margin-bottom: .3rem;
        }
        .auth-sub {
            text-align: center;
            color: var(--muted);
            font-size: .85rem;
            margin-bottom: 2rem;
        }

        /* ─── Loading spinner ────────────────────────────── */
        .spinner {
            display: inline-block;
            width: 18px; height: 18px;
            border: 2px solid var(--border);
            border-top-color: var(--gold);
            border-radius: 50%;
            animation: spin .7s linear infinite;
            vertical-align: middle;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ─── Empty state ────────────────────────────────── */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--muted);
        }
        .empty-state .icon { font-size: 3rem; margin-bottom: 1rem; }
    </style>
</head>
<body>
