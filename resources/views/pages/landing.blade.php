@extends('layouts.app')

@php($files = $release['files'] ?? [])

@section('content')
<section class="hero land" id="download">
    <div class="wrap">
        <h1>The code editor with a Rust core.</h1>
        <p class="lead">Ferrum opens fast, stays light, and comes with an AI agent, Git, a terminal, a debugger and an extension marketplace built in.</p>
        <div class="getit">
            <a class="btn big" href="{{ route('download', 'windows') }}">Download for Windows</a>
            <a class="btn ghost big" href="{{ route('marketplace') }}">Browse the marketplace</a>
        </div>
        <p class="stats">
            @if ($release) Version <b>{{ $release['version'] }}</b> · @endif
            Free · Windows 10 and 11
            @isset($files['windows']['mb']) · {{ $files['windows']['mb'] }} MB @endisset
        </p>
        <p class="others">
            @foreach (['msi' => 'MSI installer', 'portable' => 'Portable zip', 'appimage' => 'Linux AppImage', 'deb' => 'Linux .deb', 'mac' => 'macOS'] as $kind => $label)
                @isset($files[$kind]) <a href="{{ route('download', $kind) }}">{{ $label }}</a> @endisset
            @endforeach
            <a href="{{ \App\Support\Releases::PAGE }}" rel="noopener">All downloads</a>
        </p>
        <p class="hint">If Windows shows a blue warning, choose <b>More info</b>, then <b>Run anyway</b>.</p>
        <img class="shot" src="{{ asset('img/ferrum-editor.png') }}" alt="Ferrum with the file list on the left, a Dart file open and the AI agent on the right" width="1919" height="1031">
    </div>
</section>

<div class="wrap">
    <section class="block">
        <h2>Everything you need to build</h2>
        <div class="features">
            <div><h3>Fast by design</h3><p>The core is written in Rust, so large files and big projects stay quick.</p></div>
            <div><h3>An AI agent that works with you</h3><p>It reads your code, makes edits and runs commands. Every change can be undone.</p></div>
            <div><h3>Language intelligence</h3><p>Completion, errors and go to definition for Rust, TypeScript, Python, Go, PHP, Laravel, Dart and more.</p></div>
            <div><h3>Git, terminal and debugger</h3><p>Review changes, resolve conflicts, run tests and step through your code in one window.</p></div>
            <div><h3>Deploy from the editor</h3><p>Connect Zynthost once, then publish your website, follow the log and roll back with a click.</p></div>
            <div><h3>Yours to extend</h3><p>{{ number_format($stats['extensions']) }} themes, languages, snippet packs and tools in the marketplace.</p></div>
        </div>
    </section>

    <section class="block cta">
        <div>
            <h2>Make Ferrum yours</h2>
            <p>Find a theme you like, add support for your framework, or publish your own extension.</p>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('marketplace') }}">Open the marketplace</a>
            <a class="btn ghost" href="{{ route('docs') }}">Documentation</a>
        </div>
    </section>
</div>
@endsection
