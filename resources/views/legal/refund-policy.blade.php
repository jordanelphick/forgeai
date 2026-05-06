@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0B0D12] text-white">
        <section class="max-w-4xl mx-auto px-6 py-16 space-y-8">
            <h1 class="text-4xl font-heading font-bold">Refund Policy</h1>
            <p class="text-zinc-300">
                Subscription charges are billed in advance based on the selected package terms and are non-refundable once work for the billing period has commenced.
            </p>
            <p class="text-zinc-300">
                Billing disputes must be submitted in writing within 14 days of invoice issue so we can investigate and resolve promptly.
            </p>
            <p class="text-zinc-300">
                For billing support, contact <a class="text-flux-teal hover:underline" href="mailto:billing@fluxora.au">billing@fluxora.au</a>.
            </p>
        </section>
    </div>
@endsection
