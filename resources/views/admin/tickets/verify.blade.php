@extends('layouts.app')
@section('title', 'Verify tickets · CineWorld')
@section('content')
<div class="mb-4"><h1 class="h2 mb-1">Ticket verification</h1><p class="text-secondary mb-0">Scan a ticket QR code or enter its booking reference.</p></div>
<div class="row g-4">
    <div class="col-lg-5"><div class="card"><div class="card-body">
        <h2 class="h5">Scan QR code</h2>
        <div id="qr-reader" class="mb-3"></div>
        <p class="small text-secondary">Allow camera access when prompted. Camera scanning requires HTTPS or localhost.</p>
        <form method="GET" action="{{ route('admin.tickets.verify') }}">
            <label class="form-label" for="reference">Booking reference</label>
            <input id="reference" class="form-control mb-3" name="reference" value="{{ request('reference') }}" placeholder="Enter ticket reference" required>
            <button class="btn btn-warning w-100">Verify ticket</button>
        </form>
    </div></div></div>
    <div class="col-lg-7">
        @if (request()->filled('reference') && ! $booking)
            <div class="alert alert-danger">No booking was found for that reference.</div>
        @endif
        @if ($booking)
            <div class="card"><div class="card-body">
                <div class="d-flex justify-content-between gap-2"><h2 class="h5">Ticket details</h2>
                    @if ($booking->checked_in_at)<span class="badge text-bg-info">Already checked in</span>
                    @elseif ($booking->status === 'confirmed')<span class="badge text-bg-success">Paid / Confirmed</span>
                    @else<span class="badge text-bg-danger">{{ ucfirst(str_replace('_',' ',$booking->status)) }}</span>@endif
                </div>
                <dl class="row mt-3 mb-0">
                    <dt class="col-sm-4">Reference</dt><dd class="col-sm-8 fw-bold">{{ $booking->reference }}</dd>
                    <dt class="col-sm-4">Customer</dt><dd class="col-sm-8">{{ $booking->user->name }}</dd>
                    <dt class="col-sm-4">Movie</dt><dd class="col-sm-8">{{ $booking->showtime->movie->title }}</dd>
                    <dt class="col-sm-4">Showtime</dt><dd class="col-sm-8">{{ $booking->showtime->starts_at->format('D, M j · g:i A') }}</dd>
                    <dt class="col-sm-4">Hall / seats</dt><dd class="col-sm-8">{{ $booking->showtime->hall->name }} · {{ $booking->seats->pluck('seat')->sort()->implode(', ') }}</dd>
                    <dt class="col-sm-4">Total</dt><dd class="col-sm-8">${{ number_format($booking->total_price,2) }}</dd>
                    <dt class="col-sm-4">Payment</dt><dd class="col-sm-8">{{ $booking->payment?->status ?? 'No payment record' }}</dd>
                    @if ($booking->checked_in_at)<dt class="col-sm-4">Checked in</dt><dd class="col-sm-8">{{ $booking->checked_in_at->format('M j, Y g:i A') }}</dd>@endif
                </dl>
                @if ($booking->status === 'confirmed' && ! $booking->checked_in_at && $booking->showtime->starts_at->isFuture())
                    <form method="POST" action="{{ route('admin.tickets.checkin', $booking) }}" class="mt-3" onsubmit="return confirm('Confirm customer check-in?')">@csrf
                        <button class="btn btn-success w-100">Confirm check-in</button>
                    </form>
                @elseif ($booking->checked_in_at)
                    <div class="alert alert-info mt-3 mb-0">This ticket has already been used. Do not admit again.</div>
                @else
                    <div class="alert alert-warning mt-3 mb-0">This ticket is not valid for admission.</div>
                @endif
            </div></div>
        @else
            <div class="card card-body h-100 justify-content-center text-center text-secondary"><p class="mb-0">Ticket information will appear here after scanning or searching.</p></div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', async function () {
    const input = document.getElementById('reference');
    const reader = document.getElementById('qr-reader');
    if (!window.Html5Qrcode) {
        reader.innerHTML = '<div class="alert alert-danger">QR scanner library failed to load. Check your internet connection.</div>';
        return;
    }

    function extractBookingReference(raw) {
        const value = String(raw || '').trim();
        try {
            const data = JSON.parse(value);
            if (data && typeof data === 'object') {
                if (data.type === 'CINEWORLD_DEMO_PAYMENT') return '';
                return String(data.booking_reference || data.reference || '').trim().toUpperCase();
            }
        } catch (_) {}
        try {
            const url = new URL(value);
            const queryReference = url.searchParams.get('reference') || url.searchParams.get('booking_reference');
            if (queryReference) return queryReference.trim().toUpperCase();
            const pathMatch = url.pathname.match(/\/([A-Z0-9]{8,12})\/?$/i);
            if (pathMatch) return pathMatch[1].toUpperCase();
        } catch (_) {}
        const prefixed = value.match(/^(?:CINEWORLD-TICKET:|CINEWORLD[-:]?)?([A-Z0-9]{8,12})$/i);
        return prefixed ? prefixed[1].toUpperCase() : '';
    }

    const scanner = new Html5Qrcode('qr-reader');
    try {
        const cameras = await Html5Qrcode.getCameras();
        if (!cameras.length) {
            reader.innerHTML = '<p class="text-secondary">No camera detected. You can enter the ticket reference manually.</p>';
            return;
        }
        const preferred = cameras.find(camera => /back|rear|environment/i.test(camera.label)) || cameras[cameras.length - 1];
        await scanner.start(preferred.id, { fps: 10, qrbox: { width: 230, height: 230 }, aspectRatio: 1.0 }, async decodedText => {
            const reference = extractBookingReference(decodedText);
            if (!reference) {
                reader.insertAdjacentHTML('beforeend', '<div class="alert alert-warning mt-2">This is not a CineWorld ticket QR. Scan the QR printed on the customer ticket, not the demo payment QR.</div>');
                return;
            }
            input.value = reference;
            await scanner.stop();
            input.form.submit();
        }, () => {});
    } catch (error) {
        reader.innerHTML = '<div class="alert alert-danger">Camera error: ' + String(error).replace(/[<>&"']/g, '') + '. Check camera permission and use HTTPS or localhost.</div>';
    }
});
</script>
@endpush
