@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0A0A0A] py-12">
        <div class="max-w-6xl mx-auto px-6 space-y-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold">Tools Dashboard</h1>
                    <p class="text-zinc-400 mt-2">
                        Browse and launch all internal tools. New tools are listed automatically when added to <code>resources/views/tools</code>.
                    </p>
                </div>
                <a href="/" class="text-cyan-400 hover:text-cyan-300 text-sm">Back to home</a>
            </div>

            @if ($tools->isEmpty())
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 text-zinc-300">
                    No tools were found yet.
                </div>
            @else
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach ($tools as $tool)
                        <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 flex flex-col gap-4">
                            <div class="space-y-2">
                                <h2 class="text-lg font-semibold text-zinc-100">{{ $tool['title'] }}</h2>
                                <p class="text-sm text-zinc-400">{{ $tool['description'] }}</p>
                            </div>
                            <div>
                                <a
                                    href="{{ $tool['url'] }}"
                                    class="inline-flex items-center bg-cyan-400 hover:bg-cyan-300 text-black text-sm font-semibold px-4 py-2 rounded-xl"
                                >
                                    Open Tool
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
