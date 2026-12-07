<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitLedger — Studio Gym & Accounting</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Inter"', 'sans-serif'],
                    },
                    colors: {
                        royal: {
                            DEFAULT: '#0B68F4',
                            dark: '#0852C4',
                            light: '#EBF3FE',
                        },
                        emeraldbrand: {
                            DEFAULT: '#0B68F4',
                            dark: '#0852C4',
                            light: '#EBF3FE',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            background-color: #F7F8FA;
            color: #1E293B;
            font-family: 'Inter', sans-serif;
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .clean-card, .bento-card {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #EEF0F4;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.02);
        }
        /* Konversi komponen lama ke tema Clean White & Royal Blue */
        main .bg-slate-900 {
            background-color: #FFFFFF !important;
            border: 1px solid #EEF0F4 !important;
            border-radius: 16px !important;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.02) !important;
        }
        main .bg-slate-950 {
            background-color: #F7F8FA !important;
            border-color: #E2E8F0 !important;
            color: #1E293B !important;
            border-radius: 10px !important;
        }
        main .bg-slate-800\/60, main .bg-slate-800\/80 {
            background-color: #F8FAFC !important;
            color: #64748B !important;
        }
        main .bg-slate-800 {
            background-color: #EBF3FE !important;
            color: #0B68F4 !important;
        }
        main .text-white { color: #0F172A !important; }
        main .banner-blue,
        main .banner-blue .text-white,
        main .bg-royal,
        main .bg-royal .text-white,
        main .bg-emeraldbrand,
        main .bg-emeraldbrand .text-white,
        main .bg-rose-600,
        main .bg-rose-600 .text-white,
        main .bg-rose-500,
        main button.bg-emeraldbrand,
        main button.bg-royal,
        main button.bg-sky-500,
        main button.bg-emerald-500,
        main button.bg-amber-500 {
            color: #FFFFFF !important;
        }
        main .text-slate-100, main .text-slate-200, main .text-slate-300 { color: #334155 !important; }
        main .text-slate-400, main .text-slate-500 { color: #64748B !important; }
        main .text-sky-400, main .text-sky-300, main .text-emerald-400, main .text-emerald-300 {
            color: #0B68F4 !important;
        }
        main .bg-sky-500, main .bg-emerald-500 {
            background-color: #0B68F4 !important;
            color: #FFFFFF !important;
            border-radius: 8px !important;
        }
        main .bg-amber-500 {
            background-color: #0F172A !important;
            color: #FFFFFF !important;
            border-radius: 8px !important;
        }
        main .divide-slate-800 > :not([hidden]) ~ :not([hidden]) { border-color: #F1F5F9 !important; }
        main .border-slate-800, main .border-slate-700 { border-color: #E2E8F0 !important; }
    </style>
</head>
<body class="min-h-screen antialiased">

<div class="flex min-h-screen">
    <!-- Left White Sidebar -->
    <aside class="w-64 bg-white border-r border-slate-100 flex flex-col justify-between sticky top-0 h-screen px-5 py-7">
        <div>
            <!-- Logo -->
            <a href="index.php" class="flex items-center gap-3 px-3 mb-9">
                <div class="w-8 h-8 rounded-full bg-royal flex items-center justify-center text-white font-bold text-sm">
                    FL
                </div>
                <span class="text-lg font-bold tracking-tight text-slate-900">FitLedger</span>
            </a>

            <!-- Menu List -->
            <nav class="space-y-1.5 text-[13px] font-medium">
                <a href="index.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $currentPage === 'index.php' ? 'bg-royal text-white font-semibold shadow-sm shadow-royal/25' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' ?>">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    <span>Dashboard</span>
                </a>

                <a href="anggota.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $currentPage === 'anggota.php' ? 'bg-royal text-white font-semibold shadow-sm shadow-royal/25' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' ?>">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>Data Anggota</span>
                </a>

                <a href="produk_paket.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $currentPage === 'produk_paket.php' ? 'bg-royal text-white font-semibold shadow-sm shadow-royal/25' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' ?>">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>Paket & Produk</span>
                </a>

                <a href="kasir.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $currentPage === 'kasir.php' ? 'bg-royal text-white font-semibold shadow-sm shadow-royal/25' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' ?>">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    <span>Kasir POS</span>
                </a>

                <a href="akuntansi.php" class="flex items-center justify-between px-4 py-3 rounded-xl transition <?= $currentPage === 'akuntansi.php' ? 'bg-royal text-white font-semibold shadow-sm shadow-royal/25' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' ?>">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Reports</span>
                    </div>
                    <span class="w-4 h-4 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">5</span>
                </a>
            </nav>
        </div>

        <!-- Bottom User Profile -->
        <div class="flex items-center gap-3 px-3 pt-4 border-t border-slate-100">
            <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-600 font-bold text-xs flex items-center justify-center">
                RA
            </div>
            <div>
                <p class="text-xs font-bold text-slate-900">Rafli A.</p>
                <p class="text-[11px] text-slate-400">gym_akuntansi</p>
            </div>
        </div>
    </aside>

    <!-- Main Workspace -->
    <main class="flex-1 p-7 md:p-9 max-w-6xl mx-auto w-full">
