@php
    $u = auth()->user();
    $theme = ($u && $u->theme === 'light') ? 'light' : 'dark';
    $nameParts = preg_split('/\s+/', trim($u->name ?? 'User'));
    $initials = strtoupper(mb_substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? mb_substr($nameParts[1], 0, 1) : mb_substr($nameParts[0], 1, 1)));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Dashboard')) — HPay</title>
    <style>
        :root {
            --bg:#09090c; --panel:#141419; --panel2:#1c1c24; --line:#282831;
            --text:#eceef2; --muted:#8a8a99; --accent:#f5415f; --accent-ink:#ffffff;
            --accent-soft:rgba(245,65,95,.14); --green:#34d399; --amber:#fbbf24; --red:#f87171;
            --topbar:#0d0d12; --sidebar:#0d0d12; --shadow:0 12px 34px rgba(0,0,0,.5);
            --grad-active:linear-gradient(135deg,#ff3b57,#d20a2d);
            --grad-hero:linear-gradient(120deg,#2b0c14 0%,#18090f 55%,#141419 100%);
            --hero-border:#3d1621; --hero-text:#f6e9ec;
            --sidebar-w:252px; --rail-w:76px; --topbar-h:62px;
        }
        :root[data-theme="light"] {
            --bg:#f4f5f8; --panel:#ffffff; --panel2:#f3f4f7; --line:#e8eaee;
            --text:#14151c; --muted:#6b7280; --accent:#e4002b; --accent-ink:#ffffff;
            --accent-soft:rgba(228,0,43,.08); --green:#16a34a; --amber:#d97706; --red:#dc2626;
            --topbar:#ffffff; --sidebar:#ffffff; --shadow:0 10px 30px rgba(20,21,28,.08);
            --grad-active:linear-gradient(135deg,#ff2d4b,#d6002a);
            --grad-hero:linear-gradient(120deg,#fff0f2 0%,#ffe2e7 58%,#fff1f3 100%);
            --hero-border:#ffd4dc; --hero-text:#3a0a14;
        }
        * { box-sizing:border-box; }
        html,body { height:100%; }
        body { margin:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;
            background:var(--bg); color:var(--text); font-size:14px; padding-top:var(--topbar-h);
            transition:background .2s,color .2s; }
        a { color:var(--accent); text-decoration:none; }

        /* ---- Topbar ---- */
        .topbar { position:fixed; top:0; left:0; right:0; height:var(--topbar-h); z-index:40;
            display:flex; align-items:center; gap:14px; padding:0 20px;
            background:var(--topbar); border-bottom:1px solid var(--line); }
        .crumb { display:flex; align-items:center; gap:9px; color:var(--muted); font-size:13.5px; white-space:nowrap; overflow:hidden; }
        .crumb .sep { opacity:.5; }
        .crumb .here { color:var(--text); font-weight:700; }
        .topbar .spacer { flex:1; }
        .demo-pill { display:inline-flex; align-items:center; gap:7px; font-size:12px; color:var(--muted);
            border:1px solid var(--line); border-radius:999px; padding:5px 12px; background:var(--panel2); white-space:nowrap; }
        .demo-pill::before { content:""; width:7px; height:7px; border-radius:50%; background:var(--accent); }
        .icon-btn { width:38px; height:38px; display:inline-flex; align-items:center; justify-content:center;
            border:1px solid var(--line); background:var(--panel); color:var(--text); border-radius:10px;
            cursor:pointer; flex:none; position:relative; transition:background .15s,border-color .15s; }
        .icon-btn:hover { background:var(--panel2); border-color:var(--accent); }
        .icon-btn svg { width:19px; height:19px; }
        .bell-dot { position:absolute; top:9px; right:10px; width:7px; height:7px; border-radius:50%;
            background:var(--accent); border:2px solid var(--topbar); }
        .avatar { width:38px; height:38px; border-radius:50%; flex:none; display:flex; align-items:center;
            justify-content:center; font-weight:800; font-size:13px; color:#fff; letter-spacing:.3px; border:none;
            cursor:pointer; padding:0; background:var(--grad-active); box-shadow:0 4px 12px rgba(225,0,43,.35); }
        .avatar:hover { filter:brightness(1.05); }
        .profile { position:relative; }
        .profile-menu { position:absolute; top:calc(100% + 10px); right:0; width:236px; background:var(--panel);
            border:1px solid var(--line); border-radius:15px; box-shadow:var(--shadow); padding:7px; z-index:60;
            opacity:0; visibility:hidden; transform:translateY(-6px); transition:opacity .15s,transform .15s,visibility .15s; }
        .profile.open .profile-menu { opacity:1; visibility:visible; transform:none; }
        .pm-head { display:flex; align-items:center; gap:11px; padding:9px 10px 12px; border-bottom:1px solid var(--line); margin-bottom:6px; }
        .pm-av { width:40px; height:40px; border-radius:50%; flex:none; display:flex; align-items:center; justify-content:center;
            font-weight:800; font-size:13px; color:#fff; background:var(--grad-active); }
        .pm-name { font-weight:700; font-size:13.5px; }
        .pm-role { color:var(--muted); font-size:11.5px; margin-top:2px; }
        .profile-menu form { margin:0; }
        .pm-item { display:flex; align-items:center; gap:11px; width:100%; text-align:left; background:none; border:none;
            cursor:pointer; padding:10px 11px; border-radius:10px; color:var(--text); font-size:13.5px; font-weight:600; font-family:inherit; }
        .pm-item:hover { background:var(--panel2); }
        .pm-item svg { width:17px; height:17px; }
        .pm-item.danger { color:var(--accent); }
        .pm-item.danger:hover { background:var(--accent-soft); }
        .lang-switch { position:relative; display:inline-flex; align-items:center; margin:0; flex:none; }
        .lang-switch .ic { position:absolute; left:11px; width:16px; height:16px; color:var(--muted); pointer-events:none; }
        .lang-switch select { height:38px; padding:0 30px 0 33px; border:1px solid var(--line); border-radius:10px;
            background:var(--panel); color:var(--text); font:inherit; font-size:13px; font-weight:600; cursor:pointer;
            appearance:none; -webkit-appearance:none;
            background-image:linear-gradient(45deg,transparent 50%,currentColor 50%),linear-gradient(135deg,currentColor 50%,transparent 50%);
            background-position:calc(100% - 15px) 17px,calc(100% - 10px) 17px; background-size:5px 5px; background-repeat:no-repeat; }
        .lang-switch select:hover { border-color:var(--accent); }
        @media (max-width:640px) { .lang-switch select { width:42px; padding:0; color:transparent; } .lang-switch select option { color:var(--text); } }
        #themeToggle .sun { display:none; }
        :root[data-theme="light"] #themeToggle .sun { display:block; }
        :root[data-theme="light"] #themeToggle .moon { display:none; }

        /* ---- Sidebar ---- */
        .sidebar { position:fixed; top:var(--topbar-h); left:0; bottom:0; width:var(--sidebar-w);
            background:var(--sidebar); border-right:1px solid var(--line); overflow-y:auto; z-index:30;
            transition:width .2s ease, transform .2s ease; display:flex; flex-direction:column;
            scrollbar-width:thin; scrollbar-color:transparent transparent; }
        .sidebar:hover { scrollbar-color:var(--line) transparent; }
        .sidebar::-webkit-scrollbar { width:8px; }
        .sidebar::-webkit-scrollbar-track { background:transparent; }
        .sidebar::-webkit-scrollbar-thumb { background:transparent; border-radius:999px;
            border:2px solid transparent; background-clip:content-box; transition:background .2s; }
        .sidebar:hover::-webkit-scrollbar-thumb { background:var(--line); background-clip:content-box; }
        .sidebar::-webkit-scrollbar-thumb:hover { background:var(--muted); background-clip:content-box; }
        .brand { padding:20px 20px 10px; }
        .brand .logo { display:block; line-height:0; }
        .brand .logo img { height:52px; width:auto; max-width:100%; }
        .brand .logo .mark, :root[data-theme="light"] .brand .logo .on-dark { display:none; }
        .brand .logo .on-light { display:none; }
        :root[data-theme="light"] .brand .logo .on-light { display:inline-block; }
        .brand .tag { font-size:10px; letter-spacing:.22em; color:var(--muted); margin-top:4px; font-weight:700; padding-left:6px; }
        .ws-card { margin:6px 14px 10px; padding:12px; display:flex; align-items:center; gap:11px;
            background:var(--panel2); border:1px solid var(--line); border-radius:14px; }
        .ws-card .sq { width:40px; height:40px; border-radius:11px; flex:none; display:flex; align-items:center;
            justify-content:center; font-weight:800; color:#fff; background:var(--grad-active);
            box-shadow:0 4px 12px rgba(225,0,43,.3); }
        .ws-card .nm { font-weight:700; font-size:13.5px; line-height:1.2; }
        .ws-card .rl { color:var(--muted); font-size:11.5px; margin-top:2px; }
        .nav { padding:6px 0 18px; flex:1; }
        .nav-group { padding:16px 22px 7px; font-size:10.5px; text-transform:uppercase;
            letter-spacing:.12em; color:var(--muted); font-weight:700; white-space:nowrap; }
        .nav-link { position:relative; display:flex; align-items:center; gap:12px; margin:2px 12px;
            padding:10px 13px; border-radius:11px; color:var(--muted); font-weight:600; white-space:nowrap;
            transition:background .15s,color .15s; }
        .nav-link .ic { width:20px; height:20px; flex:none; }
        .nav-link .label { flex:1; }
        .nav-link:hover { background:var(--panel2); color:var(--text); }
        .nav-link.active { background:var(--grad-active); color:#fff; box-shadow:0 8px 20px rgba(225,0,43,.32); }
        .nav-link.active::after { content:"/"; position:absolute; right:14px; font-style:italic; font-weight:800; opacity:.45; }
        .nav-link.active.has-badge::after { content:""; }
        .badge { background:var(--accent-soft); color:var(--accent); font-size:11px; font-weight:800;
            border-radius:999px; padding:1px 8px; min-width:22px; text-align:center; }
        .badge.zero { background:var(--panel2); color:var(--muted); }
        .nav-link.active .badge { background:rgba(255,255,255,.25); color:#fff; }

        /* ---- Collapsed rail (desktop) ---- */
        body.collapsed .sidebar { width:var(--rail-w); }
        body.collapsed .main { margin-left:var(--rail-w); }
        body.collapsed .brand { text-align:center; padding:18px 0 8px; }
        body.collapsed .brand .logo .full, body.collapsed .brand .tag { display:none !important; }
        body.collapsed .brand .logo .mark { display:inline-block; height:auto; width:52px; }
        body.collapsed .ws-card { margin:6px auto 10px; padding:0; border:none; background:transparent; justify-content:center; }
        body.collapsed .ws-card .meta { display:none; }
        body.collapsed .nav-link { justify-content:center; padding:11px 0; gap:0; margin:2px 10px; }
        body.collapsed .nav-link .label { display:none; }
        body.collapsed .nav-link.active::after { content:""; }
        body.collapsed .nav-group { text-align:center; font-size:0; padding:10px 0 4px; }
        body.collapsed .nav-group::after { content:"•"; font-size:12px; color:var(--line); }
        body.collapsed .nav-link .badge { position:absolute; top:4px; right:14px; min-width:8px;
            height:8px; padding:0; border-radius:50%; font-size:0; }
        body.collapsed .nav-link .badge.zero { display:none; }

        /* ---- Main ---- */
        .main { margin-left:var(--sidebar-w); min-height:calc(100vh - var(--topbar-h));
            transition:margin-left .2s ease; }
        .content { padding:20px 24px 28px; max-width:1720px; width:100%; margin:0 auto; }
        .overlay { display:none; position:fixed; inset:var(--topbar-h) 0 0 0; background:rgba(4,4,8,.6); z-index:20; }

        /* ---- Mobile: off-canvas drawer ---- */
        @media (max-width:1023px) {
            .sidebar { transform:translateX(-100%); box-shadow:var(--shadow); width:var(--sidebar-w); }
            .main { margin-left:0; }
            body.nav-open .sidebar { transform:none; }
            body.nav-open .overlay { display:block; }
            body.collapsed .sidebar { width:var(--sidebar-w); }
            body.collapsed .brand { text-align:left; padding:20px 20px 10px; }
            body.collapsed .brand .logo .mark { display:none; }
            body.collapsed .brand .logo .on-dark { display:inline-block !important; }
            :root[data-theme="light"] body.collapsed .brand .logo .on-dark { display:none !important; }
            :root[data-theme="light"] body.collapsed .brand .logo .on-light { display:inline-block !important; }
            body.collapsed .brand .tag { display:block !important; }
            body.collapsed .ws-card { margin:6px 14px 10px; padding:12px; border:1px solid var(--line); background:var(--panel2); justify-content:flex-start; }
            body.collapsed .ws-card .meta { display:block; }
            body.collapsed .nav-link { justify-content:flex-start; padding:10px 13px; gap:12px; margin:2px 12px; }
            body.collapsed .nav-link .label { display:block; }
            body.collapsed .nav-group { text-align:left; font-size:10.5px; padding:16px 22px 7px; }
            body.collapsed .nav-group::after { content:""; }
            body.collapsed .nav-link .badge { position:static; min-width:22px; height:auto; padding:1px 8px; border-radius:999px; font-size:11px; }
            .crumb .work { display:none; }
            .demo-pill { display:none; }
            .content { padding:14px; }
        }
        @media (max-width:560px) { .crumb .sep.first { display:none; } }

        /* ---- Phone: let page headers / toolbars wrap ---- */
        @media (max-width:640px) {
            .page-head { flex-wrap:wrap; }
            .page-head h1 { flex:1 1 100%; }
            .page-head .inline-form, .page-head .inline-form input, .page-head select, .page-head .btn { max-width:100%; }
        }

        /* ---- Hero + stat cards ---- */
        .hero { background:var(--grad-hero); border:1px solid var(--hero-border); border-radius:20px;
            padding:24px 26px; margin-bottom:18px; color:var(--hero-text); box-shadow:var(--shadow); position:relative; overflow:hidden; }
        .hero-eye { font-size:11px; font-weight:800; letter-spacing:.14em; color:var(--accent); margin-bottom:12px; }
        .hero-flex { display:flex; align-items:flex-end; justify-content:space-between; gap:18px; flex-wrap:wrap; }
        .hero-label { font-size:13px; opacity:.85; }
        .hero-value { font-size:40px; font-weight:900; line-height:1.05; margin-top:6px; letter-spacing:-.5px; }
        .hero-value .cur { font-size:18px; font-weight:700; opacity:.7; margin-right:8px; vertical-align:2px; }
        .hero-sub { font-size:12.5px; opacity:.8; margin-top:10px; }
        .hero-chip { background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.16); border-radius:14px;
            padding:12px 16px; text-align:right; }
        :root[data-theme="light"] .hero-chip { background:rgba(228,0,43,.07); border-color:var(--hero-border); }
        .hero-chip .k { font-size:11px; opacity:.8; }
        .hero-chip .v { font-size:22px; font-weight:800; margin-top:3px; }

        .cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:14px; margin-bottom:14px; }
        .card { position:relative; background:var(--panel); border:1px solid var(--line); border-radius:14px; padding:15px 18px; box-shadow:var(--shadow);
            transition:border-color .15s ease, transform .15s ease; }
        .card:hover { border-color:var(--accent-soft); transform:translateY(-1px); }
        .card .ico { position:absolute; top:14px; right:14px; width:32px; height:32px; border-radius:9px;
            display:flex; align-items:center; justify-content:center; background:var(--accent-soft); color:var(--accent); }
        .card .ico svg { width:17px; height:17px; }
        .card .label { color:var(--muted); font-size:11.5px; text-transform:uppercase; letter-spacing:.05em; font-weight:600; }
        .card .value { font-size:24px; font-weight:800; margin-top:6px; letter-spacing:-.3px; font-variant-numeric:tabular-nums; }
        .card .sub { color:var(--muted); font-size:12px; margin-top:4px; }

        /* ---- Shared UI ---- */
        .panel { background:var(--panel); border:1px solid var(--line); border-radius:14px; padding:18px; margin-bottom:16px; box-shadow:var(--shadow); }
        .panel h2 { margin:0 0 12px; font-size:14.5px; }
        .panel.flush { padding:0; overflow:hidden; }
        .panel-head { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:12px 16px; border-bottom:1px solid var(--line); }
        .panel-head h2 { margin:0; font-size:14px; }
        .table-wrap.bare { border:none; border-radius:0; box-shadow:none; }
        .dash-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
        @media (max-width:1200px) { .dash-grid { grid-template-columns:1fr; } }
        .empty { background:var(--panel); border:1px dashed var(--line); border-radius:14px; padding:34px 18px;
            text-align:center; color:var(--muted); }

        /* Tables: compact, tidy, scroll sideways when wider than the screen. */
        .table-wrap { background:var(--panel); border:1px solid var(--line); border-radius:12px; box-shadow:var(--shadow);
            overflow-x:auto; -webkit-overflow-scrolling:touch; scrollbar-width:thin; scrollbar-color:var(--line) transparent; }
        .table-wrap::-webkit-scrollbar { height:8px; }
        .table-wrap::-webkit-scrollbar-thumb { background:var(--line); border-radius:999px; }
        table { width:100%; border-collapse:collapse; font-size:13px; }
        th,td { text-align:left; padding:8px 12px; border-bottom:1px solid var(--line); vertical-align:middle; white-space:nowrap; }
        th { background:var(--panel2); color:var(--muted); font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.05em;
            position:sticky; top:0; }
        td .muted { font-size:11.5px; }
        tr:last-child td { border-bottom:none; }
        tbody tr:nth-child(even) td { background:color-mix(in srgb, var(--panel2) 35%, transparent); }
        tbody tr:hover td { background:var(--panel2); }
        td input, td select { height:30px; }
        td.num, .num { font-variant-numeric:tabular-nums; }
        td a { color:var(--accent); text-decoration:none; font-weight:600; }
        td a.btn { color:inherit; }
        .muted { color:var(--muted); }
        .right { text-align:right; }
        .tag { display:inline-block; padding:2px 8px; border-radius:999px; font-size:10.5px; font-weight:700; letter-spacing:.02em; }
        .tag.pending { background:rgba(251,191,36,.16); color:var(--amber); }
        .txn-table td { font-size:12.5px; vertical-align:top; }
        .txn-table td .muted { font-size:11.5px; }
        .txn-table .nowrap, .txn-table td.num { white-space:nowrap; }
        .tag.processing { background:rgba(96,165,250,.16); color:#60a5fa; }
        .tag.success,.tag.approved,.tag.on,.tag.payin,.tag.capital { background:rgba(52,211,153,.16); color:var(--green); }
        .tag.failed,.tag.rejected,.tag.off,.tag.payout { background:rgba(248,113,113,.16); color:var(--red); }
        .tag.adjustment { background:var(--accent-soft); color:var(--accent); }
        .pos { color:var(--green); } .neg { color:var(--red); }

        /* Forms */
        input,select,textarea { background:var(--panel2); border:1px solid var(--line); color:var(--text);
            padding:0 11px; height:36px; border-radius:9px; font-size:13px; width:100%; font-family:inherit;
            transition:border-color .15s ease, box-shadow .15s ease; }
        textarea { height:auto; padding:9px 11px; }
        input:focus,select:focus,textarea:focus { outline:none; border-color:var(--accent); box-shadow:0 0 0 3px var(--accent-soft); }
        input:disabled { opacity:.6; cursor:not-allowed; }
        label { display:block; color:var(--muted); font-size:12px; font-weight:600; margin:0 0 5px; }
        .hint { color:var(--muted); font-size:11.5px; margin-top:4px; }
        .field { margin-bottom:14px; }
        .row { display:flex; gap:14px; flex-wrap:wrap; }
        .row > .field { flex:1; min-width:150px; }
        .form-card { background:var(--panel); border:1px solid var(--line); border-radius:14px; box-shadow:var(--shadow);
            max-width:760px; margin-bottom:16px; }
        .form-card .fc-head { padding:15px 20px; border-bottom:1px solid var(--line); }
        .form-card .fc-head h2 { margin:0; font-size:15px; }
        .form-card .fc-head p { margin:3px 0 0; color:var(--muted); font-size:12.5px; }
        .form-card .fc-body { padding:18px 20px 4px; }
        .form-card .fc-foot { padding:13px 20px; border-top:1px solid var(--line); display:flex; gap:10px; justify-content:flex-end;
            background:color-mix(in srgb, var(--panel2) 50%, transparent); border-radius:0 0 14px 14px; }
        .form-section { font-size:11px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--accent);
            margin:4px 0 12px; }
        .form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 16px; }
        @media (max-width:640px) { .form-grid { grid-template-columns:1fr; } }
        .switches { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px; }
        .switch { display:flex; align-items:center; gap:10px; cursor:pointer; color:var(--text); font-size:13px; font-weight:600;
            margin:0; padding:9px 13px; background:var(--panel2); border:1px solid var(--line); border-radius:10px; }
        .switch input { appearance:none; -webkit-appearance:none; width:36px; height:20px; padding:0; border:none; border-radius:999px;
            background:var(--line); position:relative; cursor:pointer; flex:none; box-shadow:none; }
        .switch input::before { content:""; position:absolute; top:3px; left:3px; width:14px; height:14px; border-radius:50%;
            background:#fff; transition:transform .15s ease; }
        .switch input:checked { background:var(--green); }
        .switch input:checked::before { transform:translateX(16px); }
        .switch small { display:block; color:var(--muted); font-weight:500; font-size:11px; }
        .toolbar { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .toolbar input, .toolbar select { width:auto; min-width:150px; }
        .toolbar input[type=search] { min-width:220px; }
        .btn { background:var(--accent); color:var(--accent-ink); border:none; padding:0 15px; height:36px; border-radius:9px;
            font-weight:700; cursor:pointer; font-size:13px; display:inline-flex; align-items:center; justify-content:center; gap:6px;
            text-decoration:none; white-space:nowrap; }
        .btn:hover { filter:brightness(1.07); }
        .btn.ghost { background:transparent; border:1px solid var(--line); color:var(--muted); }
        .btn.ghost:hover { color:var(--text); border-color:var(--accent); filter:none; }
        .btn.sm { padding:0 10px; height:28px; font-size:12px; border-radius:7px; }
        .btn.danger { background:var(--red); color:#fff; }
        .btn.green { background:var(--green); color:#04260f; }
        .flash { padding:10px 14px; border-radius:10px; margin-bottom:14px; font-weight:500; font-size:13px; }
        .flash.ok { background:rgba(52,211,153,.12); color:var(--green); border:1px solid rgba(52,211,153,.3); }
        .flash.err { background:rgba(248,113,113,.12); color:var(--red); border:1px solid rgba(248,113,113,.3); }
        .pagination { margin:12px 0 0; display:flex; gap:5px; flex-wrap:wrap; list-style:none; padding:0; font-size:12.5px; }
        .pagination a,.pagination span { display:block; min-width:32px; text-align:center; padding:5px 10px; border:1px solid var(--line);
            border-radius:8px; color:var(--text); background:var(--panel); text-decoration:none; }
        .pagination a:hover { border-color:var(--accent); }
        .pagination .active span { background:var(--accent); color:var(--accent-ink); border-color:var(--accent); }
        .pagination .disabled span { color:var(--muted); }
        .page-head { display:flex; align-items:center; gap:12px; margin-bottom:14px; flex-wrap:wrap; }
        .page-head h1 { font-size:20px; margin:0; flex:1; letter-spacing:-.2px; }
        .page-head .sub { flex-basis:100%; color:var(--muted); font-size:12.5px; margin-top:-8px; }
        .stat-strip { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:10px; margin-bottom:14px; }
        .stat-strip > div { background:var(--panel); border:1px solid var(--line); border-radius:12px; padding:11px 14px; }
        .stat-strip .k { color:var(--muted); font-size:11px; text-transform:uppercase; letter-spacing:.05em; font-weight:600; }
        .stat-strip .v { font-size:18px; font-weight:800; margin-top:3px; font-variant-numeric:tabular-nums; }
        .inline-form { display:inline; }
        code.k { background:var(--panel2); padding:2px 7px; border-radius:6px; font-size:12px; color:var(--accent); word-break:break-all; }

        /* ---- Modal ---- */
        .modal-overlay { position:fixed; inset:0; z-index:80; display:none; background:rgba(2,4,10,.62);
            align-items:flex-start; justify-content:center; padding:48px 16px; overflow-y:auto; }
        .modal-overlay.open { display:flex; }
        .modal { background:var(--panel); border:1px solid var(--line); border-radius:14px; box-shadow:var(--shadow);
            width:100%; max-width:600px; animation:modalIn .16s ease; }
        @keyframes modalIn { from { opacity:0; transform:translateY(-12px); } to { opacity:1; transform:none; } }
        .modal-head { display:flex; align-items:center; justify-content:space-between; gap:14px;
            padding:16px 20px; border-bottom:1px solid var(--line); }
        .modal-head h2 { margin:0; font-size:16px; }
        .modal-close { width:32px; height:32px; border-radius:9px; border:1px solid var(--line); background:var(--panel2);
            color:var(--muted); cursor:pointer; font-size:19px; line-height:1; display:flex; align-items:center; justify-content:center; }
        .modal-close:hover { color:var(--text); border-color:var(--accent); }
        .modal-body { padding:18px 20px; }
        .modal-body .field:last-of-type { margin-bottom:18px; }
        .modal-body form > .btn[type=submit] { width:100%; }
    </style>
</head>
<body>
<header class="topbar">
    <button class="icon-btn" id="menuToggle" aria-label="Toggle menu" title="{{ __('Toggle sidebar') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <div class="crumb">
        <span class="work">{{ __('Workspace') }}</span><span class="sep first">/</span><span class="here">@yield('title', __('Dashboard'))</span>
    </div>
    <div class="spacer"></div>
    <span class="demo-pill">{{ __($u->roleLabel()) }} {{ __('workspace') }}</span>
    <form method="POST" action="{{ route('locale') }}" class="lang-switch" title="{{ __('Language') }}">@csrf
        {!! hpayIcon('globe') !!}
        <select name="locale" aria-label="{{ __('Language') }}" onchange="this.form.submit()">
            @foreach(\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
    <button class="icon-btn" id="themeToggle" aria-label="Toggle theme" title="{{ __('Toggle light / dark') }}">
        <svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1111.2 3 7 7 0 0021 12.8z"/></svg>
        <svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/></svg>
    </button>
    <button class="icon-btn" id="bellBtn" aria-label="Notifications" title="{{ __('Notifications') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9a6 6 0 1112 0c0 5 2 6 2 6H4s2-1 2-6z"/><path d="M10 20a2 2 0 004 0"/></svg>
        @if($u->isStaffSide() && ($sidebarPending ?? 0) + ($pendingPayins ?? 0) + ($pendingPayouts ?? 0) > 0)<span class="bell-dot"></span>@endif
    </button>
    <div class="profile" id="profile">
        <button type="button" class="avatar" id="profileBtn" aria-haspopup="true" aria-expanded="false" title="{{ $u->name }}">{{ $initials }}</button>
        <div class="profile-menu" id="profileMenu" role="menu">
            <div class="pm-head">
                <div class="pm-av">{{ $initials }}</div>
                <div>
                    <div class="pm-name">{{ $u->name }}</div>
                    <div class="pm-role">{{ __($u->roleLabel()) }} {{ __('workspace') }}</div>
                </div>
            </div>
            <button type="button" class="pm-item" role="menuitem" data-modal-open="passwordModal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="8" r="3.5"/><path d="M14 7l6 0M14 7l0 4l-2 0M17 7l0 2"/><path d="M3 20c0-3 2.5-5 5-5s5 2 5 5"/></svg>
                {{ __('Change password') }}
            </button>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button type="submit" class="pm-item danger" role="menuitem">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 12H4m0 0l4-4m-4 4l4 4"/><path d="M11 4h7a1 1 0 011 1v14a1 1 0 01-1 1h-7"/></svg>
                    {{ __('Log out') }}
                </button>
            </form>
        </div>
    </div>
</header>

<aside class="sidebar" id="sidebar">
    <div class="brand">
        <a href="{{ route('dashboard') }}" class="logo" aria-label="HPay">
            <img class="full on-dark" src="{{ asset('images/hpay-logo-dark.webp') }}" alt="HPay" width="156" height="52">
            <img class="full on-light" src="{{ asset('images/hpay-logo-light.webp') }}" alt="HPay" width="156" height="52">
            <img class="mark" src="{{ asset('images/hpay-mark.webp') }}" alt="HPay" width="52" height="25">
        </a>
        <div class="tag">{{ __('PAYMENT GATEWAY') }}</div>
    </div>
    <div class="ws-card">
        <div class="sq">{{ $initials }}</div>
        <div class="meta">
            <div class="nm">{{ $u->name }}</div>
            <div class="rl">{{ __($u->roleLabel()) }} {{ __('workspace') }}</div>
        </div>
    </div>

    <nav class="nav">
        <div class="nav-group">{{ __('Workspace') }}</div>
        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" title="{{ __('Dashboard') }}">
            {!! hpayIcon('dashboard') !!}<span class="label">{{ __('Dashboard') }}</span>
        </a>
        @php
            // Pending shortcuts are a staff work queue; customers and merchants don't get them.
            $showPending = $u->isStaffSide();
            $onPendingPayins = $showPending && request()->routeIs('payins.index') && request('status') === 'pending';
            $onPendingPayouts = $showPending && request()->routeIs('payouts.index') && request('status') === 'pending';
            $onPendingSettlements = $showPending && request()->routeIs('settlements.index') && request('status') === 'pending';
        @endphp
        @if($showPending)
        <a href="{{ route('payins.index', ['status' => 'pending']) }}" class="nav-link has-badge {{ $onPendingPayins ? 'active' : '' }}" title="{{ __('Pending Payin') }}">
            {!! hpayIcon('payin') !!}<span class="label">{{ __('Pending Payin') }}</span>
            <span class="badge {{ $pendingPayins === 0 ? 'zero' : '' }}">{{ $pendingPayins }}</span>
        </a>
        <a href="{{ route('payouts.index', ['status' => 'pending']) }}" class="nav-link has-badge {{ $onPendingPayouts ? 'active' : '' }}" title="{{ __('Pending Payout') }}">
            {!! hpayIcon('payout') !!}<span class="label">{{ __('Pending Payout') }}</span>
            <span class="badge {{ $pendingPayouts === 0 ? 'zero' : '' }}">{{ $pendingPayouts }}</span>
        </a>
        <a href="{{ route('settlements.index', ['status' => 'pending']) }}" class="nav-link has-badge {{ $onPendingSettlements ? 'active' : '' }}" title="{{ __('Pending Settlement') }}">
            {!! hpayIcon('settle') !!}<span class="label">{{ __('Pending Settlement') }}</span>
            <span class="badge {{ ($sidebarPending ?? 0) === 0 ? 'zero' : '' }}">{{ $sidebarPending ?? 0 }}</span>
        </a>
        @endif
        @if($u->isStaffSide())
            <a href="{{ route('bank_settings.index') }}" class="nav-link {{ request()->routeIs('bank_settings.*') ? 'active' : '' }}" title="{{ __('Bank Accounts') }}">
                {!! hpayIcon('card') !!}<span class="label">{{ __('Bank Accounts') }}</span>
            </a>
            <a href="{{ route('bank_requests.index') }}" class="nav-link {{ request()->routeIs('bank_requests.*') ? 'active' : '' }}" title="{{ __('Bank Requests') }}">
                {!! hpayIcon('message') !!}<span class="label">{{ __('Bank Requests') }}</span>
            </a>
        @endif

        <div class="nav-group">{{ __('Transactions') }}</div>
        <a href="{{ route('payins.index') }}" class="nav-link {{ request()->routeIs('payins.*') && ! $onPendingPayins ? 'active' : '' }}" title="{{ __('Payin') }}">
            {!! hpayIcon('payin') !!}<span class="label">{{ __('Payin') }}</span>
        </a>
        <a href="{{ route('payouts.index') }}" class="nav-link {{ request()->routeIs('payouts.*') && ! $onPendingPayouts ? 'active' : '' }}" title="{{ __('Payout') }}">
            {!! hpayIcon('payout') !!}<span class="label">{{ __('Payout') }}</span>
        </a>
        @if($u->isSuperadmin() || $u->isAdmin() || $u->hasRate())
            <a href="{{ route('quota.index') }}" class="nav-link {{ request()->routeIs('quota.*') ? 'active' : '' }}" title="{{ __('Quota') }}">
                {!! hpayIcon('sliders') !!}<span class="label">{{ __('Quota') }}</span>
            </a>
        @endif
        <a href="{{ route('settlements.index') }}" class="nav-link {{ request()->routeIs('settlements.*') && ! $onPendingSettlements ? 'active' : '' }}" title="{{ __('Settlements') }}">
            {!! hpayIcon('settle') !!}<span class="label">{{ __('Settlements') }}</span>
        </a>
        @if($u->isStaffSide() || $u->isCustomer())
            <a href="{{ route('settlement_banks.index') }}" class="nav-link {{ request()->routeIs('settlement_banks.*') ? 'active' : '' }}" title="{{ __('Customer Banks') }}">
                {!! hpayIcon('bank') !!}<span class="label">{{ __('Customer Banks') }}</span>
            </a>
        @endif

        @if($u->isStaffSide() || $u->isCustomer())
            <div class="nav-group">{{ __('Users') }}</div>
            <a href="{{ route('users.index','customer') }}" class="nav-link {{ request()->is('users/customer*') ? 'active' : '' }}" title="{{ __('Customers') }}">
                {!! hpayIcon('users') !!}<span class="label">{{ __('Customers') }}</span>
            </a>
            <a href="{{ route('users.index','merchant') }}" class="nav-link {{ request()->is('users/merchant*') ? 'active' : '' }}" title="{{ __('Merchants') }}">
                {!! hpayIcon('store') !!}<span class="label">{{ __('Merchants') }}</span>
            </a>
        @endif

        @if($u->isStaffSide())
            <div class="nav-group">{{ __('Management') }}</div>
            @if($u->isSuperadmin())
                <a href="{{ route('users.index','admin') }}" class="nav-link {{ request()->is('users/admin*') ? 'active' : '' }}" title="{{ __('Admins') }}">
                    {!! hpayIcon('shield') !!}<span class="label">{{ __('Admins') }}</span>
                </a>
            @endif
            @if($u->isSuperadmin() || $u->isAdmin())
                <a href="{{ route('users.index','staff') }}" class="nav-link {{ request()->is('users/staff*') ? 'active' : '' }}" title="{{ __('Staff') }}">
                    {!! hpayIcon('user') !!}<span class="label">{{ __('Staff') }}</span>
                </a>
            @endif
            <a href="{{ route('banks.index') }}" class="nav-link {{ request()->routeIs('banks.*') ? 'active' : '' }}" title="{{ __('Banks') }}">
                {!! hpayIcon('bank') !!}<span class="label">{{ __('Banks') }}</span>
            </a>
            @if($u->isSuperadmin())
                <a href="{{ route('master_settings.edit') }}" class="nav-link {{ request()->routeIs('master_settings.*') ? 'active' : '' }}" title="{{ __('Master Settings') }}">
                    {!! hpayIcon('sliders') !!}<span class="label">{{ __('Master Settings') }}</span>
                </a>
            @endif
            @if($u->isSuperadmin() || $u->isAdmin())
                <a href="{{ route('activity.index') }}" class="nav-link {{ request()->routeIs('activity.*') ? 'active' : '' }}" title="{{ __('Activities Log') }}">
                    {!! hpayIcon('activity') !!}<span class="label">{{ __('Activities Log') }}</span>
                </a>
            @endif
            <a href="{{ route('holidays.index') }}" class="nav-link {{ request()->routeIs('holidays.*') ? 'active' : '' }}" title="{{ __('HK Public Holidays') }}">
                {!! hpayIcon('calendar') !!}<span class="label">{{ __('HK Public Holidays') }}</span>
            </a>

            <div class="nav-group">{{ __('Device Setup') }}</div>
            <a href="{{ route('devices') }}" class="nav-link {{ request()->routeIs('devices') ? 'active' : '' }}" title="{{ __('Devices') }}">
                {!! hpayIcon('phone') !!}<span class="label">{{ __('Devices') }}</span>
            </a>
            <a href="{{ route('messages') }}" class="nav-link {{ request()->routeIs('messages') ? 'active' : '' }}" title="{{ __('Messages') }}">
                {!! hpayIcon('message') !!}<span class="label">{{ __('Messages') }}</span>
            </a>
        @endif
    </nav>
</aside>

<div class="overlay" id="overlay"></div>

<main class="main">
    <div class="content">
        @if(session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
        @if($errors->any())
            <div class="flash err">
                @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </div>
        @endif
        @yield('content')
    </div>
</main>

@include('partials.payin-modal')
@include('partials.payout-modal')

@php($pwErrors = $errors->hasAny(['current_password', 'password']))
<div class="modal-overlay {{ $pwErrors ? 'open' : '' }}" id="passwordModal">
    <div class="modal" style="max-width:420px;">
        <div class="modal-head"><h2>{{ __('Change password') }}</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            <p class="muted" style="margin-top:0;">{{ __('Enter your current password, then your new password twice.') }}</p>
            @if($pwErrors)
                <div class="flash err" style="margin-bottom:14px;">{{ $errors->first('current_password') ?: $errors->first('password') }}</div>
            @endif
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf @method('PUT')
                <div class="field"><label>{{ __('Current password') }}</label>
                    <input type="password" name="current_password" required autocomplete="current-password"></div>
                <div class="field"><label>{{ __('New password') }}</label>
                    <input type="password" name="password" required minlength="6" autocomplete="new-password"></div>
                <div class="field"><label>{{ __('Confirm new password') }}</label>
                    <input type="password" name="password_confirmation" required minlength="6" autocomplete="new-password"></div>
                <button class="btn" type="submit">{{ __('Update password') }}</button>
            </form>
        </div>
    </div>
</div>

<script>(function () {
    var body = document.body;
    var html = document.documentElement;
    var mqMobile = window.matchMedia('(max-width:1023px)');

    try { if (localStorage.getItem('hpay_sidebar') === '1' && !mqMobile.matches) body.classList.add('collapsed'); } catch (e) {}

    document.getElementById('menuToggle').addEventListener('click', function () {
        if (mqMobile.matches) {
            body.classList.toggle('nav-open');
        } else {
            body.classList.toggle('collapsed');
            try { localStorage.setItem('hpay_sidebar', body.classList.contains('collapsed') ? '1' : '0'); } catch (e) {}
        }
    });

    var overlay = document.getElementById('overlay');
    if (overlay) overlay.addEventListener('click', function () { body.classList.remove('nav-open'); });

    // Profile dropdown (avatar) — Change password / Log out.
    var profile = document.getElementById('profile');
    var profileBtn = document.getElementById('profileBtn');
    if (profile && profileBtn) {
        profileBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = profile.classList.toggle('open');
            profileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
            if (!profile.contains(e.target)) { profile.classList.remove('open'); profileBtn.setAttribute('aria-expanded', 'false'); }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { profile.classList.remove('open'); profileBtn.setAttribute('aria-expanded', 'false'); }
        });
    }

    // Modals (data-modal-open="id" opens; overlay/[data-modal-close] closes).
    document.querySelectorAll('[data-modal-open]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var m = document.getElementById(btn.getAttribute('data-modal-open'));
            if (m) m.classList.add('open');
            var pr = document.getElementById('profile'); if (pr) pr.classList.remove('open');
        });
    });
    document.querySelectorAll('.modal-overlay').forEach(function (ov) {
        ov.addEventListener('click', function (e) {
            if (e.target === ov || (e.target.closest && e.target.closest('[data-modal-close]'))) ov.classList.remove('open');
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(function (m) { m.classList.remove('open'); });
    });

    var themeUrl = "{{ route('preferences.theme') }}";
    var csrf = document.querySelector('meta[name=csrf-token]').getAttribute('content');
    document.getElementById('themeToggle').addEventListener('click', function () {
        var next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        html.setAttribute('data-theme', next);
        try { localStorage.setItem('hpay_theme', next); } catch (e) {}
        fetch(themeUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ theme: next })
        }).catch(function () {});
    });

    try { localStorage.setItem('hpay_theme', html.getAttribute('data-theme')); } catch (e) {}
})();
</script>
</body>
</html>
