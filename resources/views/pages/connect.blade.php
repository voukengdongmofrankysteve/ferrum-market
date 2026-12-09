@extends('layouts.app', ['title' => 'Connect the editor'])

@section('content')
<div class="wrap narrow">
    @if ($state === 'ready')
        <h1>Connect Ferrum to your account</h1>
        <p>The Ferrum editor on your computer is asking to use your marketplace account <b>{{ auth()->user()->name }}</b> ({{ auth()->user()->email }}).</p>
        <p class="hint">It will be able to install extensions for you, publish and review as you. You can remove its access any time from your account page.</p>
        <p>Check that the code in the editor is <b class="code">{{ $link->user_code }}</b>.</p>
        <form class="form" method="post" action="{{ route('connect.decide') }}">
            @csrf
            <input type="hidden" name="code" value="{{ $link->user_code }}">
            <button class="btn" type="submit" name="decision" value="approve">Authorize</button>
            <button class="btn ghost" type="submit" name="decision" value="deny">Cancel</button>
        </form>
    @elseif ($state === 'expired')
        <h1>This request expired</h1>
        <p>Go back to the editor and press Connect again.</p>
    @elseif ($state === 'used')
        <h1>Already used</h1>
        <p>This request was already answered. If the editor is not connected, press Connect again.</p>
    @else
        <h1>Code not found</h1>
        <p>Go back to the editor and press Connect again.</p>
    @endif
</div>
@endsection
