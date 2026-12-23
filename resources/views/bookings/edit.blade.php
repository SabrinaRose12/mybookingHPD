@extends('layouts.app')
@section('title', 'Edit Booking Purpose')

@section('content')
    <div class="max-w-2xl mx-auto animate-fade-in-up">
        <div class="mb-6">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-purple-600 hover:text-purple-700 mb-3">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                Back to My Bookings
            </a>
            <h1 class="text-3xl font-extrabold text-[#0f1419] tracking-tight">Edit Purpose</h1>
            <p class="text-sm text-[#64748b] mt-1">You can only update the purpose for a pending booking.</p>
        </div>

        <div class="modern-card p-6 md:p-8">
            @if ($errors->any())
                <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 space-y-1">
                    @foreach ($errors->all() as $error)
                        <p class="font-medium">• {{ $error }}</p>
                    @endforeach
                </div>
            @endif

            {{-- Maklumat tempahan (Read-only) --}}
            <div class="mb-6 p-4 rounded-2xl bg-[#fafbff] border border-[#eef1f8] space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#94a3b8]">Booking Details</span>
                    <x-badge :status="$booking->status" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div>
                        <p class="text-[11px] font-bold text-[#94a3b8] uppercase tracking-wider">Room</p>
                        <p class="font-bold text-[#0f1419] mt-0.5">{{ $booking->room->name }}</p>
                        @if($booking->room->building)
                            <p class="text-xs text-[#64748b]">{{ $booking->room->building }}</p>
                        @endif
                    </div>

                    <div>
                        <p class="text-[11px] font-bold text-[#94a3b8] uppercase tracking-wider">Date & Time</p>
                        <p class="font-bold text-[#0f1419] mt-0.5">{{ $booking->start_time->format('D, j M Y') }}</p>
                        <p class="text-xs text-[#64748b]">{{ $booking->start_time->format('g:i A') }} – {{ $booking->end_time->format('g:i A') }}</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('bookings.update', $booking) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="purpose" class="block text-sm font-bold text-[#334155] mb-2">Purpose</label>
                    <textarea id="purpose" name="purpose" rows="4" required
                              class="w-full rounded-xl border border-[#e2e7f0] px-4 py-2.5 text-sm focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 outline-none"
                              placeholder="State the purpose of this booking...">{{ old('purpose', $booking->purpose) }}</textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-[#eef1f8]">
                    <a href="{{ route('dashboard') }}" class="btn-modern btn-secondary text-sm px-5 py-2.5">
                        Cancel
                    </a>
                    <button type="submit" class="btn-modern btn-primary text-sm px-6 py-2.5 cursor-pointer">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection