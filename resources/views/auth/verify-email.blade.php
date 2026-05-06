@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0A0A0A] py-16">
        <div class="max-w-md mx-auto px-6">
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-5">
                <h1 class="text-2xl font-bold text-white">Verify Your Email</h1>
                <p class="text-sm text-zinc-400">
                    Confirm your email address before accessing operational dashboards and billing tools.
                </p>

                @if (session('status'))
                    <div class="rounded-xl border border-emerald-400/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="w-full inline-flex items-center justify-center bg-cyan-400 hover:bg-cyan-300 text-black text-sm font-semibold px-4 py-3 rounded-xl">
                        Resend Verification Email
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
