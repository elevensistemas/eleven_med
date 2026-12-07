<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#5e6ad2">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Cortalezzi Visión">
    <link rel="icon" type="image/png" href="{{ asset('images/cortalezzi-pwa-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/cortalezzi-pwa-192.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">

    <title>{{ config('app.name', 'Cortalezzi Visión') }} - @yield('title', 'Panel Clínico')</title>

    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Build Styles -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    
    <!-- Chart.js para IA -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* Enterprise Card-Style Layout Overrides with Vibrant Colors */
        body { 
            background: #f7f8fa;
            background-image: 
                radial-gradient(at 0% 0%, rgba(94, 106, 210, 0.1) 0px, transparent 50%),
                radial-gradient(at 100% 0%, rgba(126, 68, 139, 0.1) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(13, 202, 240, 0.15) 0px, transparent 50%),
                radial-gradient(at 0% 100%, rgba(94, 106, 210, 0.1) 0px, transparent 50%);
            background-attachment: fixed;
            font-family: 'Outfit', sans-serif;
            overflow-x: hidden;
        }
        .sidebar {
            width: 240px;
            background: linear-gradient(160deg, #5e6ad2 0%, #7e448b 100%);
            border: none;
            border-radius: 20px;
            position: fixed;
            height: calc(100vh - 2rem);
            top: 1rem;
            left: 1rem;
            z-index: 1000;
            transition: all 0.3s ease;
            box-shadow: 0 15px 35px rgba(94, 106, 210, 0.3);
            overflow-y: auto;
            overflow-x: hidden;
        }
        /* Custom Scrollbar for Sidebar */
        .sidebar::-webkit-scrollbar {
            width: 4px;
        }
        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
        }
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.4);
        }
        /* Override sidebar text colors to fit the vibrant background */
        .sidebar .brand-logo-main {
            background: none;
            -webkit-text-fill-color: #ffffff;
            color: #ffffff;
            text-shadow: 0 2px 10px rgba(0,0,0,0.15);
        }
        .sidebar .brand-subtitle-vision { color: #a1ecff; }
        .sidebar .nav-sidebar .nav-link { 
            color: rgba(255,255,255,0.7); 
            padding: 0.4rem 1rem;
            font-size: 0.9rem;
            margin: 0.1rem 1rem;
        }
        .sidebar .nav-sidebar .nav-link i { color: rgba(255,255,255,0.7); font-size: 1.1rem; }
        .sidebar .nav-sidebar .nav-link:hover, .sidebar .nav-sidebar .nav-link.active {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .sidebar .nav-sidebar .nav-link.active::before { background: #ffffff; }
        .sidebar .nav-sidebar .nav-link.active i { color: #ffffff; }
        .sidebar .text-muted { color: rgba(255,255,255,0.6) !important; }
        .sidebar .text-success { color: #a1ecff !important; }
        .sidebar .card { background: rgba(0,0,0,0.15) !important; color: #fff; }
        .sidebar .text-primary { color: #ffffff !important; }
        .sidebar .bg-danger { background-color: #ff4757 !important; }
        
        .main-content {
            margin-left: calc(240px + 1rem);
            padding: 1rem 2rem 2rem 2rem;
            min-height: 100vh;
            background-color: transparent;
        }
        .sidebar-brand {
            padding: 2rem 1.5rem;
            font-weight: 800;
            font-size: 1.25rem;
            border-bottom: 1px solid rgba(0,0,0,0.03);
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .nav-sidebar .nav-link {
            color: #4b5563;
            padding: 1rem 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            border-radius: 0 16px 16px 0;
            margin: 4px 1rem 4px 0;
            position: relative;
        }
        .nav-sidebar .nav-link i { font-size: 1.2rem; opacity: 0.7; transition: all 0.3s ease; }
        .nav-sidebar .nav-link:hover, .nav-sidebar .nav-link.active {
            color: #5e6ad2;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(94, 106, 210, 0.08);
        }
        .nav-sidebar .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 10%;
            height: 80%;
            width: 4px;
            background: #5e6ad2;
            border-radius: 0 4px 4px 0;
        }
        .nav-sidebar .nav-link.active i { color: #5e6ad2; opacity: 1; transform: scale(1.1); }
        .topbar {
            background: linear-gradient(135deg, #5e6ad2 0%, #7e448b 100%);
            padding: 1rem 1.5rem;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(94, 106, 210, 0.25);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: none;
            position: sticky;
            top: 1rem;
            z-index: 100;
        }
        .topbar .user-dropdown > .dropdown-toggle .text-dark { color: #ffffff !important; }
        .topbar .user-dropdown > .dropdown-toggle .text-muted { color: rgba(255, 255, 255, 0.78) !important; }

        /* Garantizar contraste nítido y lectura perfecta dentro de todos los menús desplegables de la barra superior */
        body:not(.theme-dark) .topbar .dropdown-menu {
            background-color: #ffffff !important;
            color: #1e293b !important;
        }
        body:not(.theme-dark) .topbar .dropdown-menu .text-dark {
            color: #0f172a !important;
        }
        body:not(.theme-dark) .topbar .dropdown-menu .text-muted {
            color: #64748b !important;
        }
        body:not(.theme-dark) .topbar .dropdown-menu .dropdown-item {
            color: #1e293b !important;
        }
        body:not(.theme-dark) .topbar .dropdown-menu .dropdown-item:hover {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
        }
        
        .omnibar-search {
            display: flex;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            overflow: hidden;
            flex: 1 1 180px;
            min-width: 150px;
            max-width: 420px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            backdrop-filter: blur(5px);
        }
        .omnibar-search:focus-within {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.4);
            box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.1);
        }
        .omnibar-search input {
            border: none;
            background: transparent;
            padding: 0.7rem 1.2rem;
            width: 100%;
            outline: none;
            color: #fff;
            font-weight: 500;
        }
        .omnibar-search input::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }
        .omnibar-search button {
            background: transparent;
            color: #fff;
            border: none;
            padding: 0 1.2rem;
            transition: all 0.2s;
            font-size: 1.1rem;
        }
        .omnibar-search button:hover {
            transform: scale(1.1);
        }
        .omnibar-icon {
            color: #fff;
            background: rgba(255, 255, 255, 0.15);
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 1.2rem;
            cursor: pointer;
            position: relative;
            transition: all 0.2s;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .omnibar-icon:hover {
            background: rgba(255, 255, 255, 0.25);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        .omnibar-badge {
            position: absolute;
            top: -6px;
            right: -6px;
            background: #dc3545;
            color: white;
            font-size: 0.65rem;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-weight: bold;
            border: 2px solid #fff;
        }
        .user-dropdown .dropdown-toggle { font-weight: 600; color: #333; }
        .modern-card {
            background: #fff;
            border: 1px solid rgba(0, 0, 0, 0.04);
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.03);
            overflow: hidden;
        }

        @keyframes pulse-animation {
            0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7); }
            70% { box-shadow: 0 0 0 5px rgba(220, 53, 69, 0); }
            100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
        }
        .pulse-badge {
            animation: pulse-animation 2s infinite;
        }

        /* Escenario Luminoso Institucional (Cortalezzi Visión) en Sidebar */
        .brand-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.25rem 0.75rem 1.05rem 0.75rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
            text-align: center;
            position: relative;
        }
        .sidebar-logo-stage {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 4px 6px;
        }
        .sidebar-logo-halo {
            position: absolute;
            inset: -6px -10px;
            background: radial-gradient(ellipse at 36% 50%, rgba(103, 232, 249, 0.32) 0%, rgba(196, 181, 253, 0.18) 52%, transparent 76%);
            filter: blur(11px);
            pointer-events: none;
            z-index: 0;
            animation: sidebarHaloBreathe 6s ease-in-out infinite;
        }
        @keyframes sidebarHaloBreathe {
            0%, 100% { opacity: 0.7; transform: scale(0.97); }
            50% { opacity: 1; transform: scale(1.04); }
        }
        .sidebar-logo-wrap {
            position: relative;
            z-index: 1;
            display: inline-block;
            line-height: 0;
        }
        .brand-full-logo {
            max-height: 54px;
            max-width: 176px;
            width: auto;
            object-fit: contain;
            filter:
                drop-shadow(0 2px 7px rgba(15, 23, 42, 0.28))
                drop-shadow(0 0 14px rgba(125, 211, 252, 0.26));
            transition: transform 0.25s ease, filter 0.25s ease;
        }
        .sidebar-logo-sheen {
            position: absolute;
            inset: 0;
            pointer-events: none;
            -webkit-mask-image: url('{{ asset('images/cortalezzi-logo-luminous.png') }}');
            -webkit-mask-size: contain;
            -webkit-mask-repeat: no-repeat;
            -webkit-mask-position: center;
            mask-image: url('{{ asset('images/cortalezzi-logo-luminous.png') }}');
            mask-size: contain;
            mask-repeat: no-repeat;
            mask-position: center;
            background: linear-gradient(
                112deg,
                transparent 0%,
                transparent 38%,
                rgba(255, 255, 255, 0.85) 49%,
                rgba(165, 243, 252, 0.65) 53%,
                transparent 64%,
                transparent 100%
            );
            background-size: 240% 100%;
            background-position: 160% 0;
            mix-blend-mode: screen;
            animation: sidebarLogoSweep 7.2s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        }
        @keyframes sidebarLogoSweep {
            0%, 24% { background-position: 155% 0; }
            70%, 100% { background-position: -65% 0; }
        }
        .sidebar-logo-stage:hover .brand-full-logo {
            transform: scale(1.02);
            filter:
                drop-shadow(0 3px 9px rgba(15, 23, 42, 0.32))
                drop-shadow(0 0 18px rgba(125, 211, 252, 0.42));
        }
        body.sidebar-collapsed .sidebar .sidebar-logo-sheen {
            display: none !important;
        }

        /* Vercel/Linear Style Premium Dark Mode */
        body.theme-dark {
            background: none !important;
            background-color: #0b1121 !important;
            color: #ededed !important;
        }
        body.theme-dark .main-content {
            background-color: transparent !important;
        }
        body.theme-dark .sidebar, 
        body.theme-dark .topbar, 
        body.theme-dark .bg-white, 
        body.theme-dark .modern-card, 
        body.theme-dark .toast,
        body.theme-dark .modal-content,
        body.theme-dark #floatingChatWidget,
        body.theme-dark .offcanvas {
            background: #111827 !important;
            background-color: #111827 !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5) !important;
            color: #ededed !important;
        }
        body.theme-dark .sidebar .nav-sidebar .nav-link { color: rgba(255,255,255,0.6); }
        body.theme-dark .sidebar .nav-sidebar .nav-link:hover, body.theme-dark .sidebar .nav-sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.08) !important;
            color: #ffffff !important;
        }
        body.theme-dark .text-dark {
            color: #ffffff !important;
        }
        body.theme-dark .text-muted {
            color: #adb5bd !important;
        }
        body.theme-dark .table {
            color: #e0e0e0 !important;
        }
        body.theme-dark .table th, body.theme-dark .table td {
            background-color: transparent !important;
            border-color: #333 !important;
        }
        body.theme-dark input, 
        body.theme-dark select,
        body.theme-dark .form-control,
        body.theme-dark .bg-light {
            background-color: #1e293b !important;
            color: #f8f9fa !important;
            border-color: #334155 !important;
        }
        body.theme-dark .dropdown-menu {
            background-color: #1e293b !important;
            border-color: #334155 !important;
        }
        body.theme-dark .dropdown-item {
            color: #e0e0e0 !important;
            background-color: transparent !important;
        }
        body.theme-dark .dropdown-item:hover {
            background-color: #334155 !important;
            color: #fff !important;
        }
        body.theme-dark .list-group-item {
            background-color: transparent !important;
            border-color: #334155 !important;
            color: #e0e0e0 !important;
        }
        body.theme-dark .nav-sidebar .nav-link {
            color: #adb5bd;
        }
        body.theme-dark .omnibar-search {
            background: rgba(255,255,255,0.05);
            border-color: rgba(255,255,255,0.1);
        }
        body.theme-dark .omnibar-search input { color: #fff; }

        /* Dark Theme for AI Widget */
        body.theme-dark #floatingAIWidget {
            background: #0f172a !important;
            border-color: #1e293b !important;
        }
        body.theme-dark #aiChatMessages {
            background-color: #020617 !important;
        }
        body.theme-dark #floatingAIWidget .bg-white,
        body.theme-dark #floatingAIWidget .bg-light {
            background-color: #1e293b !important;
            color: #f8f9fa !important;
            border-color: #334155 !important;
        }

        /* ==============================================================
           MENÚ PRINCIPAL COLAPSABLE (MODO ICONO + TEXTO MÍNIMO) & MÓVIL
           ============================================================== */
        .nav-mini-text {
            display: none;
            font-size: 0.6rem;
            font-weight: 700;
            line-height: 1.05;
            text-align: center;
            margin-top: 2px;
            letter-spacing: -0.2px;
        }
        .sidebar-toggle-btn {
            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 10px;
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            flex-shrink: 0;
        }
        .sidebar-toggle-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Estado Reducido del Menú Principal (Ideal en Celular Horizontal y Escritorio Compacto) */
        body.sidebar-collapsed .sidebar {
            width: 66px !important;
            left: 0.35rem !important;
            top: 0.45rem !important;
            height: calc(100vh - 0.9rem) !important;
            border-radius: 16px !important;
        }
        body.sidebar-collapsed .main-content {
            margin-left: 74px !important;
            padding: 0.6rem 0.9rem 1.5rem 0.7rem !important;
        }
        .brand-collapsed-icon {
            display: none;
        }
        /* Evitar que el Clic Fuerte (Force Touch) de Mac Safari active el detector de fechas / Calendario sobre botones y menús */
        .btn, .dropdown-item, .dropdown-toggle, .nav-link {
            -webkit-user-select: none;
            user-select: none;
        }
        body.sidebar-collapsed .sidebar .brand-container {
            padding: 0.65rem 0.25rem 0.5rem 0.25rem !important;
        }
        body.sidebar-collapsed .sidebar .brand-full-logo,
        body.sidebar-collapsed .sidebar .brand-wordmark,
        body.sidebar-collapsed .sidebar .brand-subtitle-vision,
        body.sidebar-collapsed .sidebar .nav-full-text {
            display: none !important;
        }
        body.sidebar-collapsed .sidebar .brand-collapsed-icon {
            display: inline-block !important;
        }
        body.sidebar-collapsed .sidebar .nav-mini-text {
            display: block !important;
        }
        body.sidebar-collapsed .sidebar .nav-sidebar {
            margin-top: 0.35rem !important;
        }
        body.sidebar-collapsed .sidebar .nav-sidebar .nav-link {
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 1px !important;
            padding: 0.42rem 0.2rem !important;
            margin: 2px 5px !important;
            border-radius: 12px !important;
        }
        body.sidebar-collapsed .sidebar .nav-sidebar .nav-link i {
            font-size: 1.15rem !important;
            margin: 0 !important;
        }
        body.sidebar-collapsed .sidebar .nav-sidebar .nav-link .badge {
            position: absolute;
            top: 2px;
            right: 4px;
            font-size: 0.58rem !important;
            padding: 2px 4px !important;
            margin: 0 !important;
        }

        /* Ajustes Responsivos para Celulares (Horizontal y Vertical) y Tablets */
        @media (max-width: 1180px) {
            .sidebar {
                left: 0.35rem;
                top: 0.45rem;
                height: calc(100vh - 0.9rem);
            }
            .main-content {
                padding: 0.55rem 0.8rem 1.2rem 0.8rem;
            }
            .topbar {
                padding: 0.45rem 0.75rem !important;
                margin-bottom: 0.7rem !important;
                border-radius: 14px !important;
                top: 0.35rem !important;
                gap: 0.45rem;
            }
            /* Ocultar el reloj/fecha largo en pantallas chicas para que NUNCA oculte el buscador de DNI/Apellido */
            #omnibar-clock {
                display: none !important;
            }
            .omnibar-search {
                min-width: 145px !important;
                border-radius: 10px;
            }
            .omnibar-search input {
                padding: 0.38rem 0.65rem !important;
                font-size: 0.85rem !important;
            }
            .omnibar-search button {
                padding: 0 0.65rem !important;
                font-size: 0.95rem !important;
            }
            .omnibar-icon {
                width: 33px !important;
                height: 33px !important;
                font-size: 0.95rem !important;
                border-radius: 9px !important;
            }
            .user-dropdown img {
                width: 33px !important;
                height: 33px !important;
                margin-right: 0.25rem !important;
            }
            /* Botones flotantes Chat e IA compactos y siempre dentro de pantalla */
            #floatingAIBtn {
                width: 42px !important;
                height: 42px !important;
                right: 10px !important;
                bottom: 58px !important;
            }
            #floatingAIBtn i { font-size: 1.2rem !important; }
            #floatingChatBtn {
                width: 42px !important;
                height: 42px !important;
                right: 10px !important;
                bottom: 10px !important;
            }
            #floatingChatBtn i { font-size: 1.1rem !important; margin-top: 0 !important; }
            #floatingChatWidget, #floatingAIWidget {
                width: min(340px, calc(100vw - 20px)) !important;
                height: min(420px, 82vh) !important;
                right: 10px !important;
                bottom: 10px !important;
            }
        }

        /* En Celular Vertical (< 600px): ocultar sidebar al borde 0px cuando está colapsada para dar 100% de ancho */
        @media (max-width: 599.98px) {
            body.sidebar-collapsed .sidebar {
                transform: translateX(-120%);
            }
            body.sidebar-collapsed .main-content {
                margin-left: 0 !important;
                padding: 0.45rem 0.5rem 1.2rem 0.5rem !important;
            }
            body:not(.sidebar-collapsed) .sidebar {
                width: 225px !important;
                z-index: 2000;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.45);
            }
            body:not(.sidebar-collapsed) .main-content {
                margin-left: 0 !important;
            }
        }

        #mobileLandscapeBanner {
            display: none;
        }
        @media (max-width: 600px) and (orientation: portrait) {
            #mobileLandscapeBanner:not(.dismissed) {
                display: flex !important;
            }
        }
        
        .sortable-ghost {
            opacity: 0.4;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
        }
    </style>
    
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    
    <script>
        // Init theme immediately to prevent flashing
        if(localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('theme-dark');
            if(document.body) document.body.classList.add('theme-dark');
        }
    </script>
</head>
<body class="{{ rtrim(' ' . '<script>document.write(localStorage.getItem("theme") === "dark" ? "theme-dark" : "")</script>') }}">

    <!-- Aviso compacto cuando el celular está en vertical (sugiere horizontal + pantalla completa sin barra) -->
    <div id="mobileLandscapeBanner" class="align-items-center justify-content-between gap-2 px-3 py-1.5 text-white small" style="background: linear-gradient(90deg, #1e3c72 0%, #5e6ad2 100%); font-size: 0.74rem; z-index: 2100;">
        <span><i class="bi bi-phone-landscape me-1"></i> <strong>Vista Celular:</strong> Gire el teléfono en <strong>horizontal</strong> (y en Safari toque <em>Compartir → Agregar a inicio</em> para pantalla completa sin barra).</span>
        <button type="button" class="btn btn-sm text-white p-0 ms-2 border-0" onclick="this.parentElement.classList.add('dismissed'); sessionStorage.setItem('hide_landscape_tip','1');"><i class="bi bi-x-lg"></i></button>
    </div>

    <!-- Sidebar Principal Colapsable -->
    <aside class="sidebar d-flex flex-column" id="mainAppSidebar">
        <div class="brand-container position-relative">
            <div class="d-flex align-items-center justify-content-between w-100 px-1">
                <div class="sidebar-logo-stage mx-auto" onclick="toggleMainSidebar()" style="cursor: pointer;" title="Clic para reducir o expandir el menú principal">
                    <div class="sidebar-logo-halo"></div>
                    <div class="sidebar-logo-wrap">
                        <img src="{{ asset('images/cortalezzi-logo-luminous.png') }}" alt="Cortalezzi Visión" class="brand-full-logo">
                        <div class="sidebar-logo-sheen"></div>
                        <img src="{{ asset('images/cortalezzi-icon-luminous.png') }}" alt="Cortalezzi Visión" class="brand-collapsed-icon" style="width: 37px; height: 37px; object-fit: contain; filter: drop-shadow(0 2px 6px rgba(15, 23, 42, 0.28)) drop-shadow(0 0 10px rgba(125, 211, 252, 0.35));">
                    </div>
                </div>
                <button type="button" class="sidebar-toggle-btn brand-wordmark ms-1" onclick="toggleMainSidebar()" title="Reducir menú a iconos" style="width: 26px; height: 26px; font-size: 0.8rem; position: relative; z-index: 2;">
                    <i class="bi bi-chevron-bar-left"></i>
                </button>
            </div>
        </div>
        <div class="nav flex-column nav-sidebar mt-3 flex-grow-1" id="sortable-sidebar">
            <a href="{{ url('/home') }}" class="nav-link {{ request()->is('home') ? 'active' : '' }}" data-id="dashboard" title="Dashboard">
                <i class="bi bi-grid"></i>
                <span class="nav-full-text">Dashboard</span>
                <span class="nav-mini-text">Inicio</span>
            </a>
            <a href="{{ route('users.index') }}" class="nav-link {{ request()->is('users*') ? 'active' : '' }}" data-id="users" title="Usuarios & Roles">
                <i class="bi bi-people"></i>
                <span class="nav-full-text">Usuarios & Roles</span>
                <span class="nav-mini-text">Usuarios</span>
            </a>
            <a href="{{ route('patients.index') }}" class="nav-link {{ request()->routeIs('patients.*') && !request()->routeIs('patients.duplicates*') ? 'active' : '' }}" data-id="patients" title="Pacientes">
                <i class="bi bi-person-vcard"></i>
                <span class="nav-full-text">Pacientes</span>
                <span class="nav-mini-text">Pacientes</span>
            </a>
            <a href="{{ route('patients.duplicates') }}" class="nav-link {{ request()->routeIs('patients.duplicates*') ? 'active' : '' }}" style="padding-left: 2.2rem; font-size: 0.88em;" data-id="patients_duplicates" title="Fichas Duplicadas">
                <i class="bi bi-intersect text-primary"></i>
                <span class="nav-full-text">Fichas Duplicadas</span>
                <span class="nav-mini-text">Duplic.</span>
            </a>
            @php
                $queueCount = \App\Models\Patient::whereHas('assignments', function ($q) {
                    $q->whereDate('started_at', \Carbon\Carbon::today())->where('status', 'in_progress');
                })->count();
            @endphp
            <a href="{{ route('console.index') }}" class="nav-link {{ request()->is('console*') ? 'active' : '' }} fw-bold text-primary" data-id="console" title="Consola Pacientes">
                <i class="bi bi-display"></i>
                <span class="nav-full-text">Consola Pacientes</span>
                <span class="nav-mini-text">Consola</span>
                @if($queueCount > 0)
                    <span class="badge bg-danger rounded-pill ms-2 pulse-badge" style="font-size: 0.75rem; padding: 0.35em 0.65em;">{{ $queueCount }}</span>
                @endif
            </a>
            <a href="{{ route('agenda.index') }}" class="nav-link {{ request()->is('agenda') ? 'active' : '' }}" data-id="agenda" title="Agenda Médica y Técnica">
                <i class="bi bi-calendar-check"></i>
                <span class="nav-full-text">Agenda Médica</span>
                <span class="nav-mini-text">Agenda</span>
            </a>
            <a href="{{ route('agenda.settings') }}" class="nav-link {{ request()->is('agenda/settings') ? 'active' : '' }}" style="padding-left: 2.2rem; font-size: 0.88em;" data-id="agenda_settings" title="Crear / Configurar Agenda">
                <i class="bi bi-gear-fill"></i>
                <span class="nav-full-text">Crear Agenda</span>
                <span class="nav-mini-text">Horarios</span>
            </a>
            <a href="{{ route('news.index') }}" class="nav-link {{ request()->is('noticias*') ? 'active' : '' }}" data-id="news" title="Noticias Médicas">
                <i class="bi bi-newspaper"></i>
                <span class="nav-full-text">Noticias Médicas</span>
                <span class="nav-mini-text">Noticias</span>
            </a>
            <a href="{{ route('config.index') }}" class="nav-link {{ request()->is('configuracion') ? 'active' : '' }}" data-id="config" title="Módulo Configuración">
                <i class="bi bi-sliders"></i>
                <span class="nav-full-text">Módulo Configuración</span>
                <span class="nav-mini-text">Config.</span>
            </a>
            <a href="{{ route('whatsapp.index') }}" class="nav-link {{ request()->routeIs('whatsapp.*') ? 'active' : '' }}" style="padding-left: 2.2rem; font-size: 0.88em;" data-id="whatsapp_config" title="Recordatorios WhatsApp">
                <i class="bi bi-whatsapp text-success"></i>
                <span class="nav-full-text">Recordatorios WhatsApp</span>
                <span class="nav-mini-text">WhatsApp</span>
            </a>
            <a href="{{ route('chatit.index') }}" class="nav-link {{ request()->routeIs('chatit.index') ? 'active' : '' }} mt-1" style="background: linear-gradient(90deg, rgba(94, 106, 210, 0.05) 0%, transparent 100%);" data-id="chatit" title="Chat IA">
                <i class="bi bi-asterisk text-primary"></i>
                <span class="fw-bold text-primary nav-full-text">Chat IA</span>
                <span class="nav-mini-text">Chat IA</span>
            </a>
        </div>

    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Phase 20 Omnibar -->
        <header class="topbar">
            <!-- Left: Botón Menú Colapsable + Buscador Siempre Visible -->
            <div class="d-flex align-items-center gap-2 flex-grow-1 me-2" style="min-width: 0;">
                <button type="button" class="sidebar-toggle-btn" onclick="toggleMainSidebar()" title="Mostrar / Reducir menú principal">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <form action="{{ route('global.search') }}" method="GET" class="omnibar-search">
                    <input type="text" name="q" placeholder="Buscar DNI o Apellido..." required>
                    <button type="submit" title="Buscar paciente"><i class="bi bi-search"></i></button>
                </form>
            </div>

            <!-- Right: Utilities -->
            <div class="d-flex align-items-center gap-1 gap-md-2 flex-shrink-0" id="sortable-topbar">
                
                <!-- Date/Time Badge (Elegante) -->
                <div id="omnibar-clock" data-id="clock" class="d-flex text-nowrap" style="background: rgba(255, 255, 255, 0.15); color: #ffffff; padding: 0.4rem 0.8rem; border-radius: 12px; font-weight: 600; font-size: 0.85rem; align-items: center; gap: 0.5rem; border: 1px solid rgba(255, 255, 255, 0.2); backdrop-filter: blur(5px);">
                    <i class="bi bi-calendar3"></i> <span id="omnibar-date">--</span>
                    <span class="text-white opacity-50 mx-1">|</span>
                    <i class="bi bi-clock"></i> <span id="omnibar-time">--</span>
                </div>

                <!-- Reloj 1: Fichas Vistas / Revisadas (Últimos 14 días) -->
                <div class="dropdown" data-id="recent">
                    <div class="omnibar-icon" data-bs-toggle="dropdown" aria-expanded="false" title="Fichas vistas / revisadas (Últimos 14 días)">
                        <i class="bi bi-clock-history"></i>
                        @if(isset($recentPatients) && count($recentPatients) > 0)
                            <span class="omnibar-badge" style="background:#0dcaf0; color:#0b1121;">{{ count($recentPatients) }}</span>
                        @endif
                    </div>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-3 p-2" style="width: 340px; max-height: 400px; overflow-y: auto;">
                        <li class="dropdown-header fw-bold text-primary border-bottom mb-2 pb-2 d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-folder2-open me-1"></i> Fichas Vistas (14 días)</span>
                            <span class="badge bg-primary rounded-pill">{{ isset($recentPatients) ? count($recentPatients) : 0 }}</span>
                        </li>
                        @if(isset($recentPatients) && count($recentPatients) > 0)
                            @foreach($recentPatients as $rp)
                                <li>
                                    <a class="dropdown-item py-2 d-flex justify-content-between align-items-center gap-2 rounded border-bottom border-light" href="{{ route('patients.show', $rp['id']) }}">
                                        <div class="d-flex flex-column text-truncate">
                                            <span class="fw-bold text-dark text-truncate" style="font-size: 0.88rem;">{{ $rp['name'] }}</span>
                                            <small class="text-muted" style="font-size: 0.73rem;">DNI: {{ $rp['dni'] }}</small>
                                        </div>
                                        @if(!empty($rp['viewed_at']))
                                            <small class="badge rounded-pill font-monospace flex-shrink-0 px-2.5 py-1" style="font-size: 0.72rem; background-color: #eef2ff; color: #1e3a8a; border: 1px solid #c7d2fe;">
                                                {{ \Carbon\Carbon::parse($rp['viewed_at'])->format('d/m/Y H:i') }}
                                            </small>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        @else
                            <li><span class="dropdown-item text-muted small py-3 text-center">Sin fichas vistas en los últimos 14 días</span></li>
                        @endif
                    </ul>
                </div>

                <!-- Reloj 2: Consultas Realizadas (Últimos 14 días) -->
                <div class="dropdown" data-id="consulted">
                    <div class="omnibar-icon" data-bs-toggle="dropdown" aria-expanded="false" title="Consultas realizadas (Últimos 14 días)">
                        <i class="bi bi-clock"></i>
                        @if(isset($consultedPatients) && count($consultedPatients) > 0)
                            <span class="omnibar-badge" style="background:#198754;">{{ count($consultedPatients) }}</span>
                        @endif
                    </div>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-3 p-2" style="width: 350px; max-height: 400px; overflow-y: auto;">
                        <li class="dropdown-header fw-bold text-success border-bottom mb-2 pb-2 d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-journal-medical me-1"></i> Consultas (Últimos 14 días)</span>
                            <span class="badge bg-success rounded-pill">{{ isset($consultedPatients) ? count($consultedPatients) : 0 }}</span>
                        </li>
                        @if(isset($consultedPatients) && count($consultedPatients) > 0)
                            @foreach($consultedPatients as $cp)
                                <li>
                                    <a class="dropdown-item py-2 d-flex justify-content-between align-items-center gap-2 rounded border-bottom border-light" href="{{ route('patients.show', $cp['id']) }}">
                                        <div class="d-flex flex-column text-truncate">
                                            <span class="fw-bold text-dark text-truncate" style="font-size: 0.88rem;">{{ $cp['name'] }}</span>
                                            <small class="text-muted" style="font-size: 0.73rem;">DNI: {{ $cp['dni'] }}</small>
                                        </div>
                                        <small class="badge rounded-pill font-monospace flex-shrink-0 px-2.5 py-1" style="font-size: 0.72rem; background-color: #dcfce7; color: #14532d; border: 1px solid #86efac;">
                                            {{ $cp['last_visited_at']->format('d/m/Y H:i') }}
                                        </small>
                                    </a>
                                </li>
                            @endforeach
                        @else
                            <li><span class="dropdown-item text-muted small py-3 text-center">Sin consultas en los últimos 14 días</span></li>
                        @endif
                    </ul>
                </div>

                <!-- Reloj 3: Pacientes en Sala y Atendidos (Últimos 14 días) -->
                <div class="dropdown" data-id="waiting">
                    @php
                        $totalReloj3 = (isset($waitingAssignments) ? $waitingAssignments->count() : 0) + (isset($attendedPatients14d) ? count($attendedPatients14d) : 0);
                    @endphp
                    <div class="omnibar-icon" data-bs-toggle="dropdown" aria-expanded="false" title="Pacientes en Sala y Atendidos (Últimos 14 días)">
                        <i class="bi bi-clock-fill"></i>
                        @if(isset($waitingAssignments) && $waitingAssignments->count() > 0)
                            <span class="omnibar-badge">{{ $waitingAssignments->count() }}</span>
                        @elseif(isset($attendedPatients14d) && count($attendedPatients14d) > 0)
                            <span class="omnibar-badge" style="background:#fd7e14;">{{ count($attendedPatients14d) }}</span>
                        @endif
                    </div>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-3 p-2" style="width: 360px; max-height: 420px; overflow-y: auto;">
                        <li class="dropdown-header fw-bold text-danger border-bottom mb-2 pb-2 d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-people-fill me-1"></i> En Sala Hoy ({{ isset($waitingAssignments) ? $waitingAssignments->count() : 0 }})</span>
                            <a href="{{ route('console.index') }}" class="badge bg-primary text-white text-decoration-none">Ir a Sala</a>
                        </li>
                        @if(isset($waitingAssignments) && $waitingAssignments->count() > 0)
                            @foreach($waitingAssignments as $waiting)
                                @if($waiting->patient)
                                <li>
                                    <a href="{{ route('patients.show', $waiting->patient->id) }}" class="dropdown-item py-2 d-flex justify-content-between align-items-center rounded bg-warning bg-opacity-10 mb-1">
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.88rem;">{{ $waiting->patient->last_name }}, {{ $waiting->patient->first_name }}</span>
                                            <small class="text-muted" style="font-size: 0.73rem;">{{ $waiting->event_type }}</small>
                                        </div>
                                        <span class="badge bg-danger rounded-pill font-monospace" style="font-size: 0.7rem;">
                                            {{ $waiting->started_at ? $waiting->started_at->format('H:i') . ' hs' : 'En sala' }}
                                        </span>
                                    </a>
                                </li>
                                @endif
                            @endforeach
                        @else
                            <li><span class="dropdown-item text-muted small py-2 text-center">Sala de espera vacía en este momento</span></li>
                        @endif

                        <li class="dropdown-header fw-bold text-dark border-top border-bottom my-2 py-2 d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-person-check-fill text-warning me-1"></i> Atendidos (Últimos 14 días)</span>
                            <span class="badge bg-warning text-dark rounded-pill">{{ isset($attendedPatients14d) ? count($attendedPatients14d) : 0 }}</span>
                        </li>
                        @if(isset($attendedPatients14d) && count($attendedPatients14d) > 0)
                            @foreach($attendedPatients14d as $att)
                                <li>
                                    <a class="dropdown-item py-2 d-flex justify-content-between align-items-center gap-2 rounded border-bottom border-light" href="{{ route('patients.show', $att['id']) }}">
                                        <div class="d-flex flex-column text-truncate">
                                            <span class="fw-bold text-dark text-truncate" style="font-size: 0.88rem;">{{ $att['name'] }}</span>
                                            <small class="text-muted" style="font-size: 0.73rem;">DNI: {{ $att['dni'] }}</small>
                                        </div>
                                        <small class="badge rounded-pill font-monospace flex-shrink-0 px-2.5 py-1" style="font-size: 0.72rem; background-color: #fef3c7; color: #78350f; border: 1px solid #fcd34d;">
                                            {{ $att['date']->format('d/m/Y H:i') }}
                                        </small>
                                    </a>
                                </li>
                            @endforeach
                        @else
                            <li><span class="dropdown-item text-muted small py-2 text-center">Sin ingresos registrados en 14 días</span></li>
                        @endif
                    </ul>
                </div>

                <!-- Dropdown: Notificaciones -->
                <div class="dropdown" data-id="notifications">
                    <i class="bi bi-bell-fill omnibar-icon" data-bs-toggle="dropdown" aria-expanded="false" title="Notificaciones">
                        <span id="globalBellBadge" class="omnibar-badge bg-secondary d-none">0</span>
                    </i>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-3 p-2" id="globalBellMenu" style="width: 320px; max-height: 400px; overflow-y: auto;">
                        <li class="dropdown-header fw-bold text-primary d-flex justify-content-between align-items-center">
                            <span>Notificaciones del Sistema</span>
                            <button class="btn btn-sm text-muted p-0" onclick="clearSystemNotifications()" title="Limpiar"><i class="bi bi-trash"></i></button>
                        </li>
                        <li id="noNotifsItem"><span class="dropdown-item text-muted small py-4 text-center"><i class="bi bi-check2-all fs-4 d-block mb-2"></i>Todo al día</span></li>
                    </ul>
                </div>

                <!-- Theme Toggle -->
                <div class="ms-md-2" data-id="theme">
                    <button class="btn btn-light rounded-circle shadow-sm omnibar-icon p-0 border-0" id="themeToggleBtn" title="Cambiar Tema" onclick="toggleThemeGlobal()">
                        <i class="bi bi-moon-stars-fill"></i>
                    </button>
                </div>

                <div class="dropdown user-dropdown ms-md-3 pl-md-3" data-id="profile" style="border-left: 2px solid rgba(94, 106, 210, 0.15);">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle px-2" data-bs-toggle="dropdown" aria-expanded="false">
                        <img src="{{ Auth::user()->avatar_url }}" width="42" height="42" class="rounded-circle shadow-sm me-2 object-fit-cover">
                        <div class="d-none d-md-block">
                            <span class="d-block fw-bold text-dark" style="font-size: 0.95rem; line-height: 1;">{{ Auth::user()->name }}</span>
                            <small class="text-muted text-capitalize" style="font-size: 0.74rem;">{{ Auth::user()->getRoleNames()->implode(' / ') ?: 'Staff' }}</small>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-3" style="min-width: 240px;">
                        <li class="px-3 py-2 text-center border-bottom mb-2">
                            <img src="{{ Auth::user()->avatar_url }}" width="48" height="48" class="rounded-circle shadow-sm mb-2 object-fit-cover">
                            <div class="fw-bold">{{ Auth::user()->name }}</div>
                            <small class="text-muted d-block text-capitalize">{{ Auth::user()->getRoleNames()->implode(' / ') ?: 'Staff' }}</small>
                        </li>
                        @if(Auth::user()->hasRole('administrador'))
                        <li>
                            <a class="dropdown-item py-2 text-primary fw-bold" href="#" data-bs-toggle="modal" data-bs-target="#adminChangeOwnPasswordModal">
                                <i class="bi bi-key-fill me-2"></i> Cambiar mi Contraseña
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        @endif
                        <li>
                            <a class="dropdown-item py-2 text-danger fw-bold" href="{{ route('logout') }}"
                               onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                <i class="bi bi-box-arrow-right me-2"></i> Cerrar Sesión
                            </a>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                @csrf
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Script for Omnibar Live Clock -->
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const dateEl = document.getElementById('omnibar-date');
                const timeEl = document.getElementById('omnibar-time');

                function updateClock() {
                    const now = new Date();
                    
                    const day = String(now.getDate()).padStart(2, '0');
                    const month = String(now.getMonth() + 1).padStart(2, '0');
                    const year = now.getFullYear();
                    
                    const hours = String(now.getHours()).padStart(2, '0');
                    const minutes = String(now.getMinutes()).padStart(2, '0');

                    dateEl.textContent = `${day}-${month}-${year}`;
                    timeEl.textContent = `${hours}:${minutes}`;
                }

                updateClock();
                setInterval(updateClock, 10000); // 10 secs

                // Init SortableJS for Sidebar
                const sidebar = document.getElementById('sortable-sidebar');
                if (sidebar) {
                    Sortable.create(sidebar, {
                        animation: 150,
                        ghostClass: 'sortable-ghost',
                        store: {
                            get: function (sortable) {
                                var order = localStorage.getItem('sidebar_order');
                                return order ? order.split('|') : [];
                            },
                            set: function (sortable) {
                                var order = sortable.toArray();
                                localStorage.setItem('sidebar_order', order.join('|'));
                            }
                        }
                    });
                }

                // Init SortableJS for Topbar
                const topbar = document.getElementById('sortable-topbar');
                if (topbar) {
                    Sortable.create(topbar, {
                        animation: 150,
                        ghostClass: 'sortable-ghost',
                        store: {
                            get: function (sortable) {
                                var order = localStorage.getItem('topbar_order');
                                return order ? order.split('|') : [];
                            },
                            set: function (sortable) {
                                var order = sortable.toArray();
                                localStorage.setItem('topbar_order', order.join('|'));
                            }
                        }
                    });
                }
            });
        </script>

        <!-- Page Content -->
        @if(session('success'))
            <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center">
                <i class="bi bi-check-circle-fill fs-4 me-3"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        
        @if($errors->any())
            <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
                <ul class="mb-0 px-2 text-start">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @yield('content')

    </main>

    <!-- Global Notifications Toasts -->
    <div class="toast-container position-fixed top-0 end-0 p-3" id="globalToasts" style="z-index: 9999;"></div>

    <!-- Floating Messenger Widget -->
    <div id="floatingChatWidget" class="position-fixed shadow-lg rounded-4 overflow-hidden d-none flex-column" style="bottom: 20px; right: 20px; width: 350px; height: 500px; max-height: 80vh; background: #fff; z-index: 1050; border: 1px solid rgba(0,0,0,0.1);">
        
        <!-- Header -->
        <div class="p-3 bg-white border-bottom d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold d-flex align-items-center"><i class="bi bi-chat-dots-fill text-primary me-2"></i> Mensajes</h6>
            <button class="btn btn-sm btn-light border-0 rounded-circle" onclick="toggleFloatingChat()"><i class="bi bi-x-lg"></i></button>
        </div>

        <!-- Contact List View -->
        <div id="fc-contact-list" class="flex-grow-1 overflow-auto bg-light">
            <div class="list-group list-group-flush">
                @php
                    $staffQuery = \App\Models\User::where('id', '!=', Auth::id());
                    if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'is_active')) {
                        $staffQuery->where(function ($q) {
                            $q->whereNull('is_active')->orWhere('is_active', true);
                        });
                    }
                    $staff = $staffQuery->orderBy('name')->get();
                @endphp
                @foreach($staff as $u)
                <button type="button" class="list-group-item list-group-item-action border-0 mb-1 p-3 d-flex align-items-center bg-transparent" onclick="openChatArea({{ $u->id }}, {{ json_encode($u->name) }})">
                    <div class="position-relative">
                        <img src="{{ $u->avatar_url }}" class="rounded-circle shadow-sm object-fit-cover" width="45" height="45">
                        <span class="position-absolute bottom-0 end-0 p-1 border border-light rounded-circle bg-secondary" id="online-dot-{{ $u->id }}"></span>
                    </div>
                    <div class="ms-3 text-start flex-grow-1">
                        <span class="d-block fw-bold text-dark">{{ $u->name }}</span>
                        <small class="text-muted">{{ $u->getRoleNames()->implode(' / ') ?: 'Staff' }}</small>
                    </div>
                </button>
                @endforeach
            </div>
        </div>

        <!-- Direct Message View (Hidden by default) -->
        <div id="activeChatArea" class="d-none flex-column h-100 bg-white" style="position: absolute; top:0; left:0; width: 100%; z-index: 10;">
            <div class="p-3 border-bottom d-flex align-items-center bg-white shadow-sm z-1">
                <button class="btn btn-sm btn-light rounded-circle me-2" onclick="closeChatArea()"><i class="bi bi-arrow-left"></i></button>
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold text-dark" id="activeChatTitle" style="font-size: 0.95rem;">Prof. Name</span>
                </div>
            </div>
            
            <div class="flex-grow-1 p-3 overflow-auto d-flex flex-column gap-2" id="chatMessages" style="background-color: #f8f9fa;">
                <div class="text-center w-100 text-muted small py-3"><i class="bi bi-shield-lock me-1"></i> Comunicación Encriptada</div>
            </div>

            <!-- Barra de vista previa de imagen / PDF / documento adjunto antes de enviar -->
            <div id="chatAttachmentPreviewBar" class="d-none px-3 py-1.5 bg-light border-top align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 text-truncate">
                    <img id="chatAttachmentThumb" src="" alt="" class="d-none rounded border object-fit-cover" style="width: 34px; height: 34px;">
                    <i id="chatAttachmentIcon" class="bi bi-file-earmark-check-fill text-primary fs-5"></i>
                    <span id="chatAttachmentName" class="small fw-semibold text-dark text-truncate" style="max-width: 215px;"></span>
                </div>
                <button type="button" class="btn btn-sm btn-light text-danger rounded-circle p-0 d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;" onclick="clearSelectedChatAttachment()" title="Quitar adjunto">
                    <i class="bi bi-x-lg" style="font-size: 0.7rem;"></i>
                </button>
            </div>

            <div class="p-2 bg-white border-top">
                <form id="chatForm" class="d-flex align-items-center gap-2 m-0">
                    <input type="hidden" id="chatTargetUser" value="">
                    <label for="chatAttachment" class="btn btn-light rounded-circle shadow-sm m-0 d-flex align-items-center justify-content-center text-secondary flex-shrink-0" style="width: 38px; height: 38px; cursor: pointer;" title="Adjuntar imagen, foto, PDF, Word o Excel">
                        <i class="bi bi-paperclip fs-5"></i>
                    </label>
                    <input type="file" id="chatAttachment" class="d-none" accept="image/*,.jpg,.jpeg,.png,.gif,.webp,.bmp,.heic,.heif,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt">
                    <input type="text" class="form-control rounded-pill border-0 bg-light px-3 shadow-none" id="chatInputMessage" placeholder="Mensaje o pegá una imagen..." autocomplete="off" style="font-size: 0.92rem;">
                    <button type="submit" id="chatSendSubmitBtn" class="btn btn-primary rounded-circle shadow-sm d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; min-width: 38px;" title="Enviar"><i class="bi bi-send-fill"></i></button>
                </form>
            </div>
        </div>
    </div>

    <!-- Floating AI Widget -->
    <div id="floatingAIWidget" class="position-fixed shadow-lg rounded-4 overflow-hidden d-none flex-column" style="bottom: 20px; right: 20px; width: 355px; height: 505px; max-height: 82vh; background: #fff; z-index: 1050; border: 1px solid rgba(0,0,0,0.1);">
        <!-- Header -->
        <div class="p-3 border-bottom d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #5e6ad2 0%, #7e448b 100%);">
            <h6 class="mb-0 fw-bold d-flex align-items-center text-white"><i class="bi bi-robot me-2"></i> Asistente IA</h6>
            <div class="d-flex align-items-center gap-1">
                <button type="button" class="btn btn-sm btn-light border-0 rounded-circle text-secondary shadow-sm" onclick="clearFloatingAIHistory()" title="Limpiar conversación"><i class="bi bi-eraser"></i></button>
                <button type="button" class="btn btn-sm btn-light border-0 rounded-circle text-primary shadow-sm" onclick="toggleFloatingAI()"><i class="bi bi-x-lg"></i></button>
            </div>
        </div>
        <div class="flex-grow-1 p-3 overflow-auto d-flex flex-column gap-2" id="aiChatMessages" style="background-color: #f8f9fa;">
            <div class="text-center w-100 text-muted small py-1"><i class="bi bi-shield-lock me-1"></i> Base Clínica Sincronizada</div>
            <div class="p-3 mb-2 rounded-3 bg-white border align-self-start shadow-sm text-dark" style="max-width: 88%; font-size: 0.9rem;">
                Hola <b>{{ Auth::user()->name }}</b>. Podés escribirme o tocar el micrófono 🎙️ para consultar cantidad y listado de pacientes, cirugías por mes (ej. noviembre), coberturas o historias clínicas.
            </div>
        </div>
        <div class="p-2 bg-white border-top">
            <form id="aiChatForm" class="d-flex align-items-center gap-1.5 m-0">
                <input type="text" class="form-control rounded-pill border-0 bg-light px-3 shadow-none" id="aiChatInput" placeholder="Escribí o dictá por voz..." autocomplete="off" style="font-size: 0.92rem;">
                <button type="button" id="aiWidgetMicBtn" class="btn btn-light rounded-circle shadow-sm d-flex align-items-center justify-content-center text-secondary flex-shrink-0" style="width: 36px; height: 36px; min-width: 36px; border: 1px solid #e2e8f0;" title="Dictar consulta por voz">
                    <i class="bi bi-mic-fill"></i>
                </button>
                <button type="submit" class="btn btn-primary rounded-circle shadow-sm d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; min-width: 36px; background: linear-gradient(135deg, #5e6ad2 0%, #7e448b 100%); border:none;"><i class="bi bi-send-fill text-white"></i></button>
            </form>
        </div>
    </div>

    <!-- Bubble Toggle Button for AI -->
    <button id="floatingAIBtn" class="position-fixed shadow-lg rounded-circle btn btn-dark border-0 p-0 d-flex align-items-center justify-content-center" style="bottom: 90px; right: 20px; width: 60px; height: 60px; z-index: 1050; background: linear-gradient(135deg, #2b1055 0%, #7597de 100%);" onclick="toggleFloatingAI()">
        <i class="bi bi-robot text-white fs-3"></i>
    </button>

    <!-- Bubble Toggle Button for Internal Chat -->
    @php
        $globalUnreadChats = \App\Models\Message::where('receiver_id', Auth::id())->where('is_read', false)->count();
    @endphp
    <button id="floatingChatBtn" class="position-fixed shadow-lg rounded-circle btn btn-primary border-0 p-0 d-flex align-items-center justify-content-center" style="bottom: 20px; right: 20px; width: 60px; height: 60px; z-index: 1050; background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);" onclick="toggleFloatingChat()">
        <i class="bi bi-chat-fill text-white fs-4 mt-1"></i>
        <span id="globalChatBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-white {{ $globalUnreadChats > 0 ? '' : 'd-none' }}" style="font-size: 0.75rem;">{{ $globalUnreadChats }}</span>
    </button>
    
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script>
        const authId = {{ Auth::id() }};

        // Bloquear Force-Click (Clic fuerte del Trackpad/Mouse en Mac Safari) sobre botones, menús y turnos
        // para que macOS no intercepte fechas cercanas ni abra la app Calendario / Google Calendar personal.
        ['webkitmouseforcewillbegin', 'webkitmouseforcedown'].forEach(evtName => {
            document.addEventListener(evtName, function(e) {
                const interactive = e.target && e.target.closest
                    ? e.target.closest('button, a, .btn, .dropdown-menu, .dropdown-item, .modal, .slot-card, .appointment-card, [onclick]')
                    : null;
                if (interactive) {
                    e.preventDefault();
                }
            }, { passive: false, capture: true });
        });
        
        function toggleFloatingChat() {
            if (document.getElementById('floatingChatBtn').getAttribute('data-dragged') === 'true') return;
            const widget = document.getElementById('floatingChatWidget');
            if (widget.classList.contains('d-none')) {
                widget.classList.remove('d-none');
                widget.classList.add('d-flex');
                
                document.getElementById('floatingAIWidget').classList.add('d-none');
                document.getElementById('floatingAIWidget').classList.remove('d-flex');

                let globalBadge = document.getElementById('globalChatBadge');
                if (globalBadge) {
                    globalBadge.classList.add('d-none');
                    globalBadge.innerText = '0';
                }
            } else {
                widget.classList.add('d-none');
                widget.classList.remove('d-flex');
            }
        }

        function toggleFloatingAI() {
            if (document.getElementById('floatingAIBtn').getAttribute('data-dragged') === 'true') return;
            const aiWidget = document.getElementById('floatingAIWidget');
            if (aiWidget.classList.contains('d-none')) {
                aiWidget.classList.remove('d-none');
                aiWidget.classList.add('d-flex');
                
                document.getElementById('floatingChatWidget').classList.add('d-none');
                document.getElementById('floatingChatWidget').classList.remove('d-flex');
                
                setTimeout(() => document.getElementById('aiChatInput').focus(), 100);
            } else {
                aiWidget.classList.add('d-none');
                aiWidget.classList.remove('d-flex');
            }
        }

        const AI_WIDGET_STORAGE_KEY = 'aiChatHistory_' + {{ Auth::id() }};
        let rawWidgetHist = JSON.parse(localStorage.getItem(AI_WIDGET_STORAGE_KEY) || '[]');
        let aiChatHistory = Array.isArray(rawWidgetHist)
            ? rawWidgetHist.filter(m => m && m.content && !String(m.content).includes('tool_use_failed') && !String(m.content).startsWith('⚠️'))
            : [];

        function clearFloatingAIHistory() {
            aiChatHistory = [];
            localStorage.removeItem(AI_WIDGET_STORAGE_KEY);
            const msgContainer = document.getElementById('aiChatMessages');
            if (msgContainer) {
                msgContainer.innerHTML = '<div class="text-center w-100 text-muted small py-1"><i class="bi bi-shield-lock me-1"></i> Base Clínica Sincronizada</div>'
                    + '<div class="p-3 mb-2 rounded-3 bg-white border align-self-start shadow-sm text-dark" style="max-width: 88%; font-size: 0.9rem;">Conversación reiniciada. ¿Qué dato de la clínica o paciente querés consultar?</div>';
            }
        }

        // Dictado por voz para el Asistente IA flotante (Groq Whisper compatible con Mac Safari, iPhone y Windows)
        (function setupFloatingAIVoice() {
            let wRecorder = null, wStream = null, wChunks = [], wRecActive = false, wTimer = null;
            function stopWidgetMicStream() {
                if (wTimer) { clearTimeout(wTimer); wTimer = null; }
                if (wStream) { wStream.getTracks().forEach(t => t.stop()); wStream = null; }
                wRecActive = false;
                const btn = document.getElementById('aiWidgetMicBtn');
                const inp = document.getElementById('aiChatInput');
                if (btn) {
                    btn.classList.remove('btn-danger', 'text-white');
                    btn.classList.add('btn-light', 'text-secondary');
                    btn.innerHTML = '<i class="bi bi-mic-fill"></i>';
                }
                if (inp) inp.placeholder = 'Escribí o dictá por voz...';
            }

            document.addEventListener('DOMContentLoaded', () => {
                const micBtn = document.getElementById('aiWidgetMicBtn');
                if (!micBtn) return;
                micBtn.addEventListener('click', async () => {
                    if (wRecActive && wRecorder && wRecorder.state === 'recording') {
                        wRecorder.stop();
                        return;
                    }
                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
                        spawnToast('Micrófono', 'Ingresá con HTTPS y habilitá el permiso de micrófono en tu navegador.', 'mic-mute-fill', 'warning');
                        return;
                    }
                    try {
                        wStream = await navigator.mediaDevices.getUserMedia({ audio: true });
                        wChunks = [];
                        let opts = {};
                        if (MediaRecorder.isTypeSupported('audio/webm;codecs=opus')) opts = { mimeType: 'audio/webm;codecs=opus' };
                        else if (MediaRecorder.isTypeSupported('audio/mp4')) opts = { mimeType: 'audio/mp4' };

                        wRecorder = new MediaRecorder(wStream, opts);
                        wRecActive = true;
                        micBtn.classList.remove('btn-light', 'text-secondary');
                        micBtn.classList.add('btn-danger', 'text-white');
                        micBtn.innerHTML = '<i class="bi bi-stop-fill"></i>';
                        document.getElementById('aiChatInput').placeholder = '🔴 Hablá y tocá para enviar...';

                        wTimer = setTimeout(() => {
                            if (wRecActive && wRecorder && wRecorder.state === 'recording') wRecorder.stop();
                        }, 20000);

                        wRecorder.ondataavailable = e => { if (e.data && e.data.size > 0) wChunks.push(e.data); };
                        wRecorder.onstop = async () => {
                            const mime = wRecorder.mimeType || 'audio/webm';
                            const ext = mime.includes('mp4') ? 'm4a' : 'webm';
                            const blob = new Blob(wChunks, { type: mime });
                            stopWidgetMicStream();
                            if (blob.size < 400) return;

                            const inp = document.getElementById('aiChatInput');
                            inp.placeholder = '⏳ Transcribiendo...';
                            micBtn.disabled = true;
                            const fd = new FormData();
                            fd.append('audio', blob, 'voz.' + ext);
                            try {
                                const res = await axios.post('{{ route("chatit.transcribe") }}', fd, {
                                    headers: {
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                        'Content-Type': 'multipart/form-data'
                                    }
                                });
                                const txt = (res.data && res.data.text) ? res.data.text.trim() : '';
                                if (txt !== '') {
                                    inp.value = txt;
                                    document.getElementById('aiChatForm').dispatchEvent(new Event('submit'));
                                }
                            } catch (err) {
                                spawnToast('Voz IA', 'No se pudo transcribir el audio. Intentá nuevamente.', 'exclamation-circle-fill', 'danger');
                            } finally {
                                micBtn.disabled = false;
                                inp.placeholder = 'Escribí o dictá por voz...';
                            }
                        };
                        wRecorder.start();
                    } catch (err) {
                        stopWidgetMicStream();
                        spawnToast('Permiso de Micrófono', 'Habilitá el acceso al micrófono en Safari / Chrome para dictar por voz.', 'mic-mute-fill', 'warning');
                    }
                });
            });
        })();
        
        // Render saved history on load
        document.addEventListener('DOMContentLoaded', function() {
            // Setup Draggable Floating Buttons
            function makeDraggable(el, storageKey) {
                if (!el) return;
                let isDragging = false;
                let currentX, currentY, initialX, initialY;
                let xOffset = 0, yOffset = 0;
                let dragThresholdExceeded = false;

                const savedPos = localStorage.getItem(storageKey);
                if (savedPos) {
                    const pos = JSON.parse(savedPos);
                    xOffset = pos.x;
                    yOffset = pos.y;
                    setTranslate(xOffset, yOffset, el);
                }

                el.addEventListener("mousedown", dragStart, false);
                document.addEventListener("mouseup", dragEnd, false);
                document.addEventListener("mousemove", drag, false);

                el.addEventListener("touchstart", dragStart, {passive: false});
                document.addEventListener("touchend", dragEnd, false);
                document.addEventListener("touchmove", drag, {passive: false});

                function dragStart(e) {
                    dragThresholdExceeded = false;
                    if (e.type === "touchstart") {
                        initialX = e.touches[0].clientX - xOffset;
                        initialY = e.touches[0].clientY - yOffset;
                    } else {
                        initialX = e.clientX - xOffset;
                        initialY = e.clientY - yOffset;
                    }

                    if (e.target === el || el.contains(e.target)) {
                        isDragging = true;
                        el.style.transition = 'none';
                    }
                }

                function dragEnd(e) {
                    if (!isDragging) return;
                    if (dragThresholdExceeded) {
                        el.setAttribute('data-dragged', 'true');
                        setTimeout(() => el.removeAttribute('data-dragged'), 100);
                    }
                    initialX = currentX;
                    initialY = currentY;
                    isDragging = false;
                    el.style.transition = '';
                    if (dragThresholdExceeded) {
                        localStorage.setItem(storageKey, JSON.stringify({ x: currentX, y: currentY }));
                    }
                }

                function drag(e) {
                    if (isDragging) {
                        e.preventDefault();
                        if (e.type === "touchmove") {
                            currentX = e.touches[0].clientX - initialX;
                            currentY = e.touches[0].clientY - initialY;
                        } else {
                            currentX = e.clientX - initialX;
                            currentY = e.clientY - initialY;
                        }
                        if (Math.abs(currentX - xOffset) > 5 || Math.abs(currentY - yOffset) > 5) {
                            dragThresholdExceeded = true;
                        }
                        xOffset = currentX;
                        yOffset = currentY;
                        setTranslate(currentX, currentY, el);
                    }
                }

                function setTranslate(xPos, yPos, el) {
                    const rectW = el.offsetWidth || 44;
                    const rectH = el.offsetHeight || 44;
                    const maxLeftMove = -(window.innerWidth - rectW - 16);
                    const maxUpMove = -(window.innerHeight - rectH - 16);
                    const clampedX = Math.min(8, Math.max(maxLeftMove, xPos || 0));
                    const clampedY = Math.min(8, Math.max(maxUpMove, yPos || 0));
                    el.style.transform = "translate3d(" + clampedX + "px, " + clampedY + "px, 0)";
                }
            }

            makeDraggable(document.getElementById('floatingAIBtn'), 'aiBtnPos');
            makeDraggable(document.getElementById('floatingChatBtn'), 'chatBtnPos');

            window.addEventListener('resize', () => {
                ['floatingAIBtn', 'floatingChatBtn'].forEach((btnId, idx) => {
                    const el = document.getElementById(btnId);
                    const key = idx === 0 ? 'aiBtnPos' : 'chatBtnPos';
                    if (!el) return;
                    if (window.innerWidth <= 1180) {
                        el.style.transform = 'none';
                        localStorage.removeItem(key);
                    }
                });
            });

            const msgContainer = document.getElementById('aiChatMessages');
            if (aiChatHistory.length > 0 && msgContainer) {
                let html = '<div class="text-center w-100 text-muted small py-1"><i class="bi bi-shield-lock me-1"></i> Base Clínica Sincronizada</div>';
                aiChatHistory.forEach(msg => {
                    if (msg.role === 'user') {
                        html += `<div class="p-2 px-3 mb-2 rounded-3 text-white align-self-end shadow-sm" style="background: linear-gradient(135deg, #5e6ad2 0%, #7e448b 100%); max-width: 85%; border-bottom-right-radius: 4px !important;">${msg.content}</div>`;
                    } else if (msg.role === 'assistant') {
                        html += `<div class="p-3 mb-2 rounded-3 bg-white border align-self-start shadow-sm text-dark" style="max-width: 88%; line-height: 1.4; border-bottom-left-radius: 4px !important;">${msg.content.replace(/\n/g, '<br>')}</div>`;
                    }
                });
                msgContainer.innerHTML = html;
                setTimeout(() => msgContainer.scrollTop = msgContainer.scrollHeight, 100);
            }
        });

        document.getElementById('aiChatForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const input = document.getElementById('aiChatInput');
            const prompt = input.value.trim();
            if (!prompt) return;

            const msgContainer = document.getElementById('aiChatMessages');
            const historyToSend = aiChatHistory.slice(-10);

            msgContainer.insertAdjacentHTML('beforeend', `<div class="p-2 px-3 mb-2 rounded-3 text-white align-self-end shadow-sm" style="background: linear-gradient(135deg, #5e6ad2 0%, #7e448b 100%); max-width: 85%; border-bottom-right-radius: 4px !important;">${prompt}</div>`);
            input.value = '';
            msgContainer.scrollTop = msgContainer.scrollHeight;

            const typingId = 'typing_' + Date.now();
            msgContainer.insertAdjacentHTML('beforeend', `<div id="${typingId}" class="p-2 px-3 mb-2 rounded-3 bg-white border align-self-start shadow-sm text-muted" style="max-width: 85%;"><i class="bi bi-three-dots"></i> Consultando base clínica...</div>`);
            msgContainer.scrollTop = msgContainer.scrollHeight;

            axios.post('{{ route("chatit.ask") }}', { 
                prompt: prompt, 
                history: historyToSend
            }, {
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content') }
            }).then(res => {
                const el = document.getElementById(typingId);
                if (el) el.remove();
                let reply = res.data.reply || 'Sin respuesta.';
                
                let chartMatch = reply.match(/\[CHART:(pie|bar|doughnut)\|([^\|]+)\|([^\]]+)\]/);
                let chartHtml = '';
                if (chartMatch) {
                    let cType = chartMatch[1];
                    let cTitle = chartMatch[2];
                    let cDataRaw = chartMatch[3];
                    let labels = [];
                    let dataValues = [];
                    cDataRaw.split(',').forEach(pair => {
                        let parts = pair.split(':');
                        if (parts.length === 2) {
                            labels.push(parts[0].trim());
                            dataValues.push(parseInt(parts[1].trim()));
                        }
                    });
                    
                    let canvasId = 'aiChart_' + Date.now();
                    chartHtml = `<div class="mt-3 bg-white p-2 rounded border shadow-sm"><canvas id="${canvasId}" style="max-height: 200px;"></canvas></div>`;
                    reply = reply.replace(chartMatch[0], '').trim();
                    
                    setTimeout(() => {
                        let cEl = document.getElementById(canvasId);
                        if (!cEl) return;
                        new Chart(cEl.getContext('2d'), {
                            type: cType,
                            data: {
                                labels: labels,
                                datasets: [{
                                    label: cTitle,
                                    data: dataValues,
                                    backgroundColor: ['#5e6ad2', '#20c997', '#fd7e14', '#e83e8c', '#6f42c1', '#17a2b8', '#ffc107', '#28a745'],
                                    borderWidth: 1
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { position: 'right', labels: { boxWidth: 10, font: { size: 10 } } },
                                    title: { display: true, text: cTitle, font: { size: 12 } }
                                }
                            }
                        });
                    }, 300);
                }
                
                let textHtml = reply ? `<div style="line-height: 1.42; font-size: 0.9rem;">${reply.replace(/\n/g, '<br>')}</div>` : '';
                msgContainer.insertAdjacentHTML('beforeend', `<div class="p-3 mb-2 rounded-3 bg-white border align-self-start shadow-sm text-dark" style="max-width: 88%; border-bottom-left-radius: 4px !important;">${textHtml}${chartHtml}</div>`);
                aiChatHistory.push({ role: "user", content: prompt });
                aiChatHistory.push({ role: "assistant", content: reply });
                
                if (aiChatHistory.length > 16) aiChatHistory = aiChatHistory.slice(-16);
                localStorage.setItem(AI_WIDGET_STORAGE_KEY, JSON.stringify(aiChatHistory));
                
                msgContainer.scrollTop = msgContainer.scrollHeight;
            }).catch(err => {
                const el = document.getElementById(typingId);
                if (el) el.remove();
                let errorMsg = 'Error momentáneo al conectar con la IA.';
                if (err.response && err.response.data && err.response.data.error) {
                    errorMsg = err.response.data.error;
                }
                msgContainer.insertAdjacentHTML('beforeend', `<div class="p-2 px-3 mb-2 rounded-3 bg-danger text-white align-self-start shadow-sm" style="max-width: 85%; font-size: 0.85rem; word-break: break-word;">${errorMsg}</div>`);
                msgContainer.scrollTop = msgContainer.scrollHeight;
            });
        });

        // --- INTERCOMUNICADOR CON SOPORTE DE IMÁGENES (JPG, PNG, WEBP, HEIC), PDF Y DOCUMENTOS ---
        let pendingChatPastedFile = null;

        function openChatArea(userId, userName) {
            document.getElementById('activeChatTitle').innerText = userName;
            document.getElementById('chatTargetUser').value = userId;
            document.getElementById('activeChatArea').classList.remove('d-none');
            document.getElementById('activeChatArea').classList.add('d-flex');
            document.getElementById('fc-contact-list').classList.add('d-none');
            fetchMessages(userId);
        }

        function closeChatArea() {
            document.getElementById('activeChatArea').classList.add('d-none');
            document.getElementById('activeChatArea').classList.remove('d-flex');
            document.getElementById('fc-contact-list').classList.remove('d-none');
            clearSelectedChatAttachment();
        }

        function clearSelectedChatAttachment() {
            pendingChatPastedFile = null;
            const fileInput = document.getElementById('chatAttachment');
            if (fileInput) fileInput.value = '';
            const bar = document.getElementById('chatAttachmentPreviewBar');
            const thumb = document.getElementById('chatAttachmentThumb');
            const icon = document.getElementById('chatAttachmentIcon');
            if (bar) { bar.classList.add('d-none'); bar.classList.remove('d-flex'); }
            if (thumb) { thumb.src = ''; thumb.classList.add('d-none'); }
            if (icon) icon.classList.remove('d-none');
            const attachLabel = document.querySelector('label[for="chatAttachment"]');
            if (attachLabel) {
                attachLabel.classList.remove('btn-success', 'text-white');
                attachLabel.classList.add('btn-light', 'text-secondary');
            }
            const inp = document.getElementById('chatInputMessage');
            if (inp) inp.placeholder = 'Mensaje o pegá una imagen...';
        }

        function showChatAttachmentPreview(file) {
            if (!file) { clearSelectedChatAttachment(); return; }
            const bar = document.getElementById('chatAttachmentPreviewBar');
            const thumb = document.getElementById('chatAttachmentThumb');
            const icon = document.getElementById('chatAttachmentIcon');
            const nameEl = document.getElementById('chatAttachmentName');
            const attachLabel = document.querySelector('label[for="chatAttachment"]');

            if (nameEl) {
                const kb = Math.max(1, Math.round(file.size / 1024));
                const sizeTxt = kb > 1024 ? (kb / 1024).toFixed(1) + ' MB' : kb + ' KB';
                nameEl.textContent = `${file.name} (${sizeTxt})`;
            }
            if (file.type && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = ev => {
                    if (thumb) {
                        thumb.src = ev.target.result;
                        thumb.classList.remove('d-none');
                    }
                    if (icon) icon.classList.add('d-none');
                };
                reader.readAsDataURL(file);
            } else {
                if (thumb) thumb.classList.add('d-none');
                if (icon) {
                    icon.className = file.name.toLowerCase().endsWith('.pdf')
                        ? 'bi bi-file-earmark-pdf-fill text-danger fs-5'
                        : 'bi bi-file-earmark-text-fill text-primary fs-5';
                    icon.classList.remove('d-none');
                }
            }

            if (bar) { bar.classList.remove('d-none'); bar.classList.add('d-flex'); }
            if (attachLabel) {
                attachLabel.classList.remove('btn-light', 'text-secondary');
                attachLabel.classList.add('btn-success', 'text-white');
            }
            const inp = document.getElementById('chatInputMessage');
            if (inp) {
                inp.placeholder = 'Opcional: agregá un comentario y enviá...';
                inp.focus();
            }
        }

        function fetchMessages(userId) {
            let container = document.getElementById('chatMessages');
            container.innerHTML = '<div class="text-center w-100 text-muted small py-3"><div class="spinner-border spinner-border-sm text-primary"></div></div>';
            
            axios.get(`{{ url('api/messages') }}/${userId}`)
                .then(res => {
                    container.innerHTML = '';
                    res.data.forEach(msg => {
                        appendMessageUI(msg, msg.sender_id == authId);
                    });
                    container.scrollTop = container.scrollHeight;
                    
                    let badge = document.getElementById('globalChatBadge');
                    if (badge) badge.classList.add('d-none');
                    
                    axios.post(`{{ url('api/messages/read') }}`, { sender_id: userId }, { headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content') } })
                        .then(markRes => {
                            let badge = document.getElementById('globalChatBadge');
                            if (markRes.data.unread_count > 0) {
                                badge.innerText = markRes.data.unread_count;
                                badge.classList.remove('d-none');
                            } else {
                                badge.innerText = '0';
                                badge.classList.add('d-none');
                            }
                        });
                });
        }

        function buildMessageBubbleHtml(msg, isMe) {
            let alignmentUrl = isMe ? 'justify-content-end' : 'justify-content-start';
            let bgColor = isMe ? 'linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%)' : '#fff';
            let textColor = isMe ? '#fff' : '#222';
            let borderRadius = isMe ? '18px 18px 4px 18px' : '18px 18px 18px 4px';
            let extraClass = isMe ? '' : 'border';

            let d = msg.created_at ? new Date(msg.created_at) : new Date();
            let timeStr = d.getHours().toString().padStart(2, '0') + ':' + d.getMinutes().toString().padStart(2, '0');

            let tickHtml = '';
            if (isMe) {
                if (msg.is_read) {
                    tickHtml = `<i class="bi bi-check2-all text-info ms-1 ds-msg-tick-${msg.id || 'temp'}" style="font-size: 1rem;"></i>`;
                } else {
                    tickHtml = `<i class="bi bi-check2 text-white opacity-75 ms-1 ds-msg-tick-${msg.id || 'temp'}" style="font-size: 1rem;"></i>`;
                }
            }

            let fileHtml = '';
            if (msg.attachment_path) {
                if (msg.attachment_path === 'uploading') {
                    fileHtml = `<div class="mb-1 px-2 py-1 rounded bg-white bg-opacity-25 small"><span class="spinner-border spinner-border-sm me-1"></span> Subiendo archivo...</div>`;
                } else {
                    const isRealId = msg.id && !String(msg.id).startsWith('temp-');
                    const inlineUrl = isRealId
                        ? `{{ url('api/messages') }}/${msg.id}/attachment`
                        : `{{ url('storage') }}/${msg.attachment_path}`;
                    const downloadUrl = isRealId ? `${inlineUrl}?download=1` : inlineUrl;
                    const baseRaw = String(msg.attachment_path).split('/').pop() || 'archivo';
                    const cleanName = baseRaw.includes('__') ? baseRaw.substring(baseRaw.indexOf('__') + 2) : baseRaw;

                    if (/\.(jpeg|jpg|gif|png|webp|bmp|svg|heic|heif)$/i.test(baseRaw)) {
                        fileHtml = `<div class="mb-1">
                            <a href="${inlineUrl}" target="_blank" title="Clic para abrir imagen completa">
                                <img src="${inlineUrl}" alt="${cleanName}" class="img-fluid rounded-3 shadow-sm" style="max-height: 175px; max-width: 100%; object-fit: cover; background: rgba(255,255,255,0.9);">
                            </a>
                        </div>`;
                    } else {
                        const isPdf = /\.pdf$/i.test(baseRaw);
                        const iconCls = isPdf ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-arrow-down-fill text-primary';
                        fileHtml = `<div class="mb-1">
                            <a href="${isPdf ? inlineUrl : downloadUrl}" target="_blank" class="btn btn-sm btn-light w-100 text-start text-dark shadow-sm d-flex align-items-center gap-2 py-1.5 px-2.5" style="border-radius: 10px;">
                                <i class="bi ${iconCls} fs-5 flex-shrink-0"></i>
                                <span class="text-truncate small fw-semibold" style="max-width: 185px;">${cleanName}</span>
                            </a>
                        </div>`;
                    }
                }
            }

            let safeText = '';
            if (msg.content) {
                const esc = String(msg.content).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                safeText = `<span style="font-size: 0.92rem; word-break: break-word; white-space: pre-wrap;">${esc}</span>`;
            }
            
            return `
            <div class="d-flex w-100 ${alignmentUrl} mb-1" id="msg-wrapper-${msg.id || 'temp'}">
                <div class="px-2.5 py-2 shadow-sm ${extraClass} position-relative d-flex flex-column" style="border-radius: ${borderRadius}; background: ${bgColor}; color: ${textColor}; max-width: 85%; min-width: 90px; padding: 8px 11px;">
                    ${fileHtml}
                    ${safeText}
                    <div class="d-flex justify-content-end align-items-end mt-1" style="line-height: 0.9;">
                        <span style="font-size: 0.65rem; opacity: 0.8;">${timeStr}</span>
                        ${tickHtml}
                    </div>
                </div>
            </div>`;
        }

        function appendMessageUI(msg, isMe) {
            document.getElementById('chatMessages').insertAdjacentHTML('beforeend', buildMessageBubbleHtml(msg, isMe));
        }

        document.getElementById('chatForm').addEventListener('submit', function(e) {
            e.preventDefault();
            let input = document.getElementById('chatInputMessage');
            let fileInput = document.getElementById('chatAttachment');
            let content = input.value;
            let targetId = document.getElementById('chatTargetUser').value;
            let file = (fileInput.files && fileInput.files[0]) ? fileInput.files[0] : pendingChatPastedFile;
            
            if ((!content.trim() && !file) || !targetId) return;

            input.value = '';
            clearSelectedChatAttachment();
            
            let tempMsgId = 'temp-' + Date.now();
            let tempMsg = { id: tempMsgId, content: content, sender_id: authId, is_read: false, attachment_path: file ? 'uploading' : null };
            appendMessageUI(tempMsg, true);
            let container = document.getElementById('chatMessages');
            container.scrollTop = container.scrollHeight;

            let formData = new FormData();
            formData.append('receiver_id', targetId);
            if (content.trim()) formData.append('content', content);
            if (file) formData.append('attachment', file, file.name || 'adjunto.png');

            axios.post(`{{ url('api/messages') }}`, formData, { 
                headers: { 
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'multipart/form-data'
                } 
            }).then(res => {
                let wrapper = document.getElementById('msg-wrapper-' + tempMsgId);
                if (wrapper && res.data && res.data.message) {
                    wrapper.outerHTML = buildMessageBubbleHtml(res.data.message, true);
                    container.scrollTop = container.scrollHeight;
                }
            }).catch(err => {
                const tempEl = document.getElementById('msg-wrapper-' + tempMsgId);
                if (tempEl) tempEl.remove();
                const serverErr = (err.response && err.response.data && (err.response.data.message || err.response.data.error))
                    ? (err.response.data.message || err.response.data.error)
                    : 'No se pudo enviar el archivo (máximo 20 MB: JPG, PNG, WEBP, HEIC, PDF, Word, Excel).';
                spawnToast('Error de Envío', serverErr, 'exclamation-circle-fill', 'danger');
            });
        });

        document.getElementById('chatAttachment').addEventListener('change', function() {
            pendingChatPastedFile = null;
            if (this.files && this.files.length > 0) {
                showChatAttachmentPreview(this.files[0]);
            } else {
                clearSelectedChatAttachment();
            }
        });

        // Permitir pegar capturas de pantalla o imágenes directamente con Cmd+V / Ctrl+V en el Intercomunicador
        document.getElementById('chatInputMessage').addEventListener('paste', function(e) {
            const items = (e.clipboardData || window.clipboardData)?.items;
            if (!items) return;
            for (let i = 0; i < items.length; i++) {
                if (items[i].kind === 'file') {
                    const pasted = items[i].getAsFile();
                    if (pasted) {
                        pendingChatPastedFile = new File([pasted], 'captura_' + Date.now() + '.png', { type: pasted.type || 'image/png' });
                        showChatAttachmentPreview(pendingChatPastedFile);
                        break;
                    }
                }
            }
        });

        // Global Toast Dispatcher
        function spawnToast(title, message, icon = 'info-circle-fill', color = 'primary', autohide = true) {
            let id = 'toast_' + Date.now();
            let hideAttr = autohide ? `data-bs-delay="6000"` : `data-bs-autohide="false"`;
            let html = `
            <div id="${id}" class="toast border-0 shadow-lg rounded-4 overflow-hidden mb-2" role="alert" aria-live="assertive" aria-atomic="true" ${hideAttr}>
                <div class="toast-header border-0 bg-${color} text-white">
                    <i class="bi bi-${icon} me-2"></i>
                    <strong class="me-auto">${title}</strong>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body bg-white text-dark" style="font-size: 0.95rem;">
                    ${message}
                </div>
            </div>`;
            document.getElementById('globalToasts').insertAdjacentHTML('beforeend', html);
            let toastEl = document.getElementById(id);
            let t = new bootstrap.Toast(toastEl);
            t.show();
            toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
        }

        // Notification System
        const NOTIF_STORAGE_KEY = 'sysNotifs_' + {{ Auth::id() }};
        let sysNotifs = JSON.parse(localStorage.getItem(NOTIF_STORAGE_KEY) || '[]');
        
        function saveNotification(title, message, icon, color) {
            let timeStr = new Date().getHours().toString().padStart(2,'0') + ':' + new Date().getMinutes().toString().padStart(2,'0');
            sysNotifs.unshift({ time: timeStr, title, message, icon, color, read: false });
            if(sysNotifs.length > 20) sysNotifs.pop(); // Keep only last 20
            localStorage.setItem(NOTIF_STORAGE_KEY, JSON.stringify(sysNotifs));
            renderNotifications();
        }

        function clearSystemNotifications() {
            sysNotifs = [];
            localStorage.setItem(NOTIF_STORAGE_KEY, '[]');
            renderNotifications();
        }

        function renderNotifications() {
            let dmenu = document.getElementById('globalBellMenu');
            let badge = document.getElementById('globalBellBadge');
            
            // Clear existing except header
            Array.from(dmenu.children).forEach(el => {
                if(!el.classList.contains('dropdown-header')) el.remove();
            });

            if (sysNotifs.length === 0) {
                badge.classList.add('d-none');
                badge.innerText = '0';
                dmenu.insertAdjacentHTML('beforeend', `<li id="noNotifsItem"><span class="dropdown-item text-muted small py-4 text-center"><i class="bi bi-check2-all fs-4 d-block mb-2"></i>Todo al día</span></li>`);
                return;
            }

            let unread = sysNotifs.filter(n => !n.read).length;
            if (unread > 0) {
                badge.classList.remove('d-none', 'bg-secondary');
                badge.classList.add('bg-danger');
                badge.innerText = unread;
            } else {
                badge.classList.add('d-none');
            }

            sysNotifs.forEach(n => {
                let html = `<li>
                    <div class="dropdown-item py-2 d-flex gap-3 align-items-center" style="white-space: normal;">
                        <div class="bg-${n.color} bg-opacity-10 text-${n.color} p-2 rounded-circle"><i class="bi bi-${n.icon}"></i></div>
                        <div class="d-flex flex-column w-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted fw-bold" style="font-size: 0.75rem;">${n.title}</small>
                                <small class="text-muted" style="font-size: 0.65rem;">${n.time}</small>
                            </div>
                            <span style="font-size: 0.85rem;">${n.message}</span>
                        </div>
                    </div>
                </li>
                <li><hr class="dropdown-divider m-0"></li>`;
                dmenu.insertAdjacentHTML('beforeend', html);
            });
        }
        
        // Mark as read when opening dropdown
        document.querySelector('.bi-bell-fill.omnibar-icon').addEventListener('click', function() {
            if(sysNotifs.length > 0) {
                sysNotifs.forEach(n => n.read = true);
                localStorage.setItem(NOTIF_STORAGE_KEY, JSON.stringify(sysNotifs));
                document.getElementById('globalBellBadge').classList.add('d-none');
            }
        });

        // Función central del Intercomunicador: al recibir un mensaje nuevo en esta máquina,
        // abre automáticamente la ventana de chat con el remitente mostrando todo el historial y listo para responder.
        function handleIncomingIntercomMessage(msg) {
            if (!msg || !msg.id) return;
            if (document.getElementById('msg-wrapper-' + msg.id)) return; // Evitar duplicados si Echo y Poll coinciden

            let audio = new Audio('{{ asset("sounds/icq.mp3") }}');
            audio.play().catch(() => {});

            let senderId = msg.sender_id;
            let senderName = (msg.sender && msg.sender.name) ? msg.sender.name : 'Colega';

            let widget = document.getElementById('floatingChatWidget');
            let isChatOpen = !widget.classList.contains('d-none');
            let isChatWithUser = !document.getElementById('activeChatArea').classList.contains('d-none')
                                 && String(document.getElementById('chatTargetUser').value) === String(senderId);

            if (isChatOpen && isChatWithUser) {
                appendMessageUI(msg, false);
                let container = document.getElementById('chatMessages');
                container.scrollTop = container.scrollHeight;

                axios.post(`{{ url('api/messages/read') }}`, { sender_id: senderId }, {
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content') }
                }).then(markRes => {
                    let badge = document.getElementById('globalChatBadge');
                    if (markRes.data.unread_count > 0) {
                        badge.innerText = markRes.data.unread_count;
                        badge.classList.remove('d-none');
                    } else {
                        badge.innerText = '0';
                        badge.classList.add('d-none');
                    }
                });
            } else {
                // Abrir automáticamente la pantalla de mensajes del Intercomunicador al destinatario con el historial completo
                widget.classList.remove('d-none');
                widget.classList.add('d-flex');
                document.getElementById('floatingAIWidget').classList.add('d-none');
                document.getElementById('floatingAIWidget').classList.remove('d-flex');

                openChatArea(senderId, senderName);
                setTimeout(() => {
                    const inputEl = document.getElementById('chatInputMessage');
                    if (inputEl) inputEl.focus();
                }, 250);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            renderNotifications();
            if(window.Echo) {
                // 1. Direct Messages Listener (WebSockets cuando esté disponible)
                window.Echo.private(`chat.${authId}`)
                    .listen('MessageSent', (e) => {
                        if (e && e.message) {
                            sessionStorage.setItem('intercom_last_msg_id_' + authId, String(e.message.id));
                            handleIncomingIntercomMessage(e.message);
                        }
                    })
                    .listen('MessageRead', (e) => {
                        // Change single ticks to double blue ticks for this reader
                        // Note: MessageRead broadcasts reader_id and sender_id. Here authId is sender_id.
                        if (!document.getElementById('activeChatArea').classList.contains('d-none') && document.getElementById('chatTargetUser').value == e.reader_id) {
                            document.querySelectorAll('.bi-check2.text-white').forEach(tick => {
                                tick.classList.replace('bi-check2', 'bi-check2-all');
                                tick.classList.replace('text-white', 'text-info');
                                tick.classList.remove('opacity-75');
                            });
                        }
                    });

                // 2. Presence Tracking (Online Green Dots)
                window.Echo.join(`messenger`)
                    .here((users) => {
                        users.forEach(user => {
                            let dot = document.getElementById(`online-dot-${user.id}`);
                            if(dot) dot.classList.replace('bg-secondary', 'bg-success');
                        });
                    })
                    .joining((user) => {
                        let dot = document.getElementById(`online-dot-${user.id}`);
                        if(dot) dot.classList.replace('bg-secondary', 'bg-success');
                        spawnToast('Actualización de Red', `<b>${user.name}</b> se ha conectado al sistema.`, 'person-check-fill', 'success');
                    })
                    .leaving((user) => {
                        let dot = document.getElementById(`online-dot-${user.id}`);
                        if(dot) dot.classList.replace('bg-success', 'bg-secondary');
                    });
                    
                // 3. System Receptions Listener
                window.Echo.private(`system`)
                    .listen('PatientArrived', (e) => {
                        if (e.sender_id == authId) return; // Prevent sender from seeing their own notification
                        let msg = `El paciente <b>${e.patient_name}</b> acaba de ingresar a Recepción.`;
                        spawnToast('Nuevo Ingreso', msg, 'door-open-fill', 'warning text-dark', false);
                        saveNotification('Nuevo Ingreso', msg, 'door-open-fill', 'warning');
                        
                        let audio = new Audio('{{ asset("sounds/icq.mp3") }}');
                        audio.play().catch(err => console.log('Audio autoplay prevented'));
                    })
                    .listen('PatientEnteredConsultorio', (e) => {
                        if (e.sender_id == authId) return; // Prevent sender from seeing their own notification
                        let msg = `El paciente <b>${e.patient_name}</b> ha ingresado al Consultorio${e.doctor_name ? ' de ' + e.doctor_name : ''}.`;
                        spawnToast('Atención Médica', msg, 'person-badge-fill', 'info', false);
                        saveNotification('Atención Médica', msg, 'person-badge-fill', 'info');
                        
                        let audio = new Audio('{{ asset("sounds/icq.mp3") }}');
                        audio.play().catch(err => console.log('Audio autoplay prevented'));
                    });
                    
                // 3.5. Doctor Assignments Alert Listener
                window.Echo.private(`doctor.alerts.${authId}`)
                    .listen('DoctorAssignedAlert', (e) => {
                        // Reproducir sonido especial 
                        let audio = new Audio('{{ asset("sounds/icq.mp3") }}');
                        audio.play().catch(err => console.log('Audio autoplay prevented'));

                        let msg = `El paciente <b>${e.patientName}</b> está aguardando en <b>${e.eventType}</b>.`;
                        spawnToast('¡Paciente Asignado!', msg, 'heart-pulse-fill', 'danger', false);
                        saveNotification('Asignación', msg, 'heart-pulse-fill', 'danger');
                    });
            }

            // 4. Intercomunicador Real-Time Polling (Garantiza apertura inmediata entre dos máquinas incluso en Hosting compartido)
            function pollIntercomMessages() {
                const storageKey = 'intercom_last_msg_id_' + authId;
                const savedLastId = sessionStorage.getItem(storageKey);
                const afterParam = savedLastId !== null ? parseInt(savedLastId, 10) : 0;

                axios.get(`{{ url('api/messages/poll/incoming') }}?after_id=${afterParam}`)
                    .then(res => {
                        const data = res.data || {};
                        const msgs = data.messages || [];

                        if (savedLastId === null) {
                            // Primera carga de sesión: registrar max_id actual y si había mensaje sin leer, abrir el chat
                            sessionStorage.setItem(storageKey, String(data.max_id || 0));
                            if (msgs.length > 0) {
                                handleIncomingIntercomMessage(msgs[msgs.length - 1]);
                            }
                            return;
                        }

                        if (msgs.length > 0) {
                            msgs.forEach(m => {
                                if (m.id > afterParam) {
                                    sessionStorage.setItem(storageKey, String(m.id));
                                    handleIncomingIntercomMessage(m);
                                }
                            });
                        }
                    }).catch(() => {});
            }

            pollIntercomMessages();
            setInterval(pollIntercomMessages, 5000);

            // 5. Time-Based Alerts Polling
            let notifiedDilationIds = [];
            setInterval(() => {
                axios.get(`{{ url('api/notifications/poll') }}?exclude=${notifiedDilationIds.join(',')}`)
                    .then(res => {
                        if(res.data && res.data.length > 0) {
                            res.data.forEach(alert => {
                                spawnToast('Demora en Dilatación', `El paciente <b>${alert.patient_name}</b> lleva ${alert.minutes} minutos en sala de dilatación.`, 'exclamation-circle-fill', 'danger');
                                notifiedDilationIds.push(alert.id);
                            });
                        }
                    }).catch(err => { /* quiet fail */ });
            }, 60000); // 1 minute
        });
        
        // Theme Engine
        function toggleThemeGlobal() {
            let isDark = document.body.classList.contains('theme-dark');
            if (isDark) {
                document.body.classList.remove('theme-dark');
                localStorage.setItem('theme', 'light');
                document.querySelector('#themeToggleBtn i').className = 'bi bi-moon-stars-fill';
            } else {
                document.body.classList.add('theme-dark');
                localStorage.setItem('theme', 'dark');
                document.querySelector('#themeToggleBtn i').className = 'bi bi-sun-fill text-warning';
            }
        }
        
        // Setup initial icon state
        if (localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('theme-dark');
            let tBtn = document.querySelector('#themeToggleBtn i');
            if(tBtn) tBtn.className = 'bi bi-sun-fill text-warning';
        }

        // Control del Menú Principal Colapsable (Modo Iconos + Texto Mínimo) + Orientación Móvil
        function toggleMainSidebar(forceCollapsed = null) {
            const willCollapse = (forceCollapsed !== null)
                ? forceCollapsed
                : !document.body.classList.contains('sidebar-collapsed');
            document.body.classList.toggle('sidebar-collapsed', willCollapse);
            localStorage.setItem('main_sidebar_collapsed', willCollapse ? '1' : '0');
        }

        (function initResponsiveSidebarAndLandscape() {
            const savedSidebar = localStorage.getItem('main_sidebar_collapsed');
            // En celulares/tablets (<= 1180px) iniciar SIEMPRE reducido a iconos para aprovechar toda la pantalla sin achicar letra
            if (window.innerWidth <= 1180) {
                document.body.classList.add('sidebar-collapsed');
            } else if (savedSidebar === '1') {
                document.body.classList.add('sidebar-collapsed');
            }

            if (sessionStorage.getItem('hide_landscape_tip') === '1') {
                const b = document.getElementById('mobileLandscapeBanner');
                if (b) b.classList.add('dismissed');
            }

            // Si corre como Web App instalada (standalone), solicitar horizontal por defecto cuando el navegador lo soporte
            if (screen.orientation && typeof screen.orientation.lock === 'function') {
                if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
                    screen.orientation.lock('landscape').catch(() => {});
                }
            }
        })();
    </script>
    @if(Auth::check() && Auth::user()->hasRole('administrador'))
    <!-- Modal Exclusivo Administradores: Cambiar mi Contraseña de Entrada -->
    <div class="modal fade" id="adminChangeOwnPasswordModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom-0 pb-0 px-4 pt-4">
                    <div>
                        <h5 class="modal-title fw-bold text-dark"><i class="bi bi-shield-lock-fill text-primary me-2"></i>Cambiar mi Contraseña de Entrada</h5>
                        <small class="text-muted">Opción habilitada exclusivamente para perfiles Administradores ({{ Auth::user()->email }})</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form action="{{ route('profile.changePassword') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Contraseña Actual *</label>
                            <input type="password" name="current_password" class="form-control bg-light border rounded-3 py-2" required autocomplete="current-password">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Nueva Contraseña (mínimo 6 caracteres) *</label>
                            <input type="password" name="password" class="form-control bg-light border rounded-3 py-2" minlength="6" required autocomplete="new-password">
                        </div>
                        <div class="mb-1">
                            <label class="form-label small fw-bold text-muted">Confirmar Nueva Contraseña *</label>
                            <input type="password" name="password_confirmation" class="form-control bg-light border rounded-3 py-2" minlength="6" required autocomplete="new-password">
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0 px-4 pb-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm" style="background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%); border:none;">
                            <i class="bi bi-check2-circle me-1"></i> Guardar Nueva Contraseña
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
</body>
</html>
