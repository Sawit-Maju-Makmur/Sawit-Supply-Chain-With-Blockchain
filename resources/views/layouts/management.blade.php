@extends('layouts.app')

@section('title', View::getSection('title', 'Data Pemasok'))

@push('styles')
<style>
    :root{--bg:#f3f6f4;--card:#fff;--tx:#12261c;--mut:#5d7066;--br:#dfe7e2;--pr:#1f7a4f;--prs:#e2f2e9;--wa:#a8670a;--was:#fcefd3;--er:#b83232;--ers:#fbe4e4;--side:#12382a}
    .hd{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:16px}
    h1{margin:0 0 4px;font-size:22px} h3{margin:0 0 12px;font-size:15px}
    .mut{color:var(--mut)}
    .pbi{background:var(--prs);color:var(--pr);padding:3px 11px;border-radius:99px;font-size:12px;font-weight:600}
    .card{background:var(--card);border:1px solid var(--br);border-radius:12px;padding:18px;margin-bottom:16px}
    .bar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px}
    input,select,textarea{font:inherit;color:var(--tx);background:var(--card);border:1px solid var(--br);border-radius:8px;padding:8px 10px}
    textarea{width:100%;min-height:80px}
    .bar input[type=text]{min-width:220px}
    input:focus,select:focus,textarea:focus{outline:2px solid var(--pr);outline-offset:1px}
    .btn{display:inline-block;background:var(--pr);color:#fff;border:0;border-radius:8px;padding:8px 16px;font:inherit;font-weight:600;cursor:pointer;text-decoration:none}
    .btn.l{background:var(--prs);color:var(--pr)} .btn.d{background:var(--er)}
    .tw{overflow-x:auto}
    table{width:100%;border-collapse:collapse;min-width:640px}
    th{text-align:left;color:var(--mut);font-size:12.5px;padding:8px 10px;border-bottom:1px solid var(--br)}
    td{padding:10px;border-bottom:1px solid var(--br)}
    tr:last-child td{border-bottom:0}
    .chip{padding:2px 10px;border-radius:99px;font-size:12px;font-weight:600;white-space:nowrap}
    .ok{background:var(--prs);color:var(--pr)} .wa{background:var(--was);color:var(--wa)} .er{background:var(--ers);color:var(--er)}
    .alert{padding:10px 14px;border-radius:8px;margin-bottom:16px}
    .alert.ok{background:var(--prs);color:var(--pr)} .alert.er{background:var(--ers);color:var(--er)}
    .err{color:var(--er);font-size:13px;margin:4px 0 0}
    dl{display:grid;grid-template-columns:160px 1fr;gap:8px 16px;margin:0}
    dt{color:var(--mut)} dd{margin:0}
    .grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .pg{display:flex;justify-content:space-between;align-items:center;margin-top:12px}
    @media(max-width:820px){.grid2{grid-template-columns:1fr}dl{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    @if (session('success'))<div class="alert ok" dusk="flash-success">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="alert er" dusk="flash-error">{{ session('error') }}</div>@endif
    @yield('management-content')
@endsection
