@extends('layouts.app')
@section('title','Payment · CineWorld')
@section('content')
<div class="row justify-content-center"><div class="col-lg-8">
 <div class="mb-4"><h1 class="h2 mb-1">Complete your payment</h1><p class="text-secondary mb-0">Choose a payment method to confirm your cinema booking.</p></div>
 @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
 @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
 <div class="card shadow-sm mb-4"><div class="card-body"><div class="small text-secondary">MOVIE</div><h2 class="h4">{{ $booking->showtime->movie->title }}</h2><div class="text-secondary">{{ $booking->showtime->starts_at->format('D, M j, Y · g:i A') }} · {{ $booking->showtime->hall->name }}</div><div class="mt-2">Seats: <strong>{{ $booking->seats->pluck('seat')->sort(SORT_NATURAL)->implode(', ') }}</strong></div><hr><div class="d-flex justify-content-between align-items-center"><span class="text-secondary">Booking total</span><strong class="h3 mb-0">${{ number_format($booking->total_price,2) }}</strong></div><div class="small text-secondary mt-1">Booking reference: {{ $booking->reference }}</div></div></div>
 <form method="POST" action="{{ route('payments.process',$booking) }}">@csrf<div class="card shadow-sm"><div class="card-body"><h2 class="h5 mb-3">Select payment method</h2>
 @foreach($methods as $value=>$label)<label class="border rounded p-3 d-flex align-items-center gap-3 mb-2"><input class="form-check-input mt-0" type="radio" name="payment_method" value="{{ $value }}" @checked(old('payment_method','aba_pay')===$value) required><span class="fw-semibold">{{ $label }}</span></label>@endforeach
 <div class="alert alert-warning small mt-3 mb-3">
                        Seat reservation expires at {{ $booking->expires_at?->format('g:i:s A') }}. Time remaining: <strong id="payment-countdown">10:00</strong>.
                    </div>
                    <div class="alert alert-info small mt-3 mb-3"><strong>Demo mode:</strong> No real money will be charged. Selecting “Pay now” simulates a successful payment and creates a payment record.</div><div class="border rounded p-3 text-center mb-3">
 <h3 class="h6 mb-2">Scan demo payment QR</h3>
 <div id="payment-qr" class="d-inline-block bg-white p-2 rounded" aria-label="Demo payment QR code"></div>
 <p class="small text-secondary mt-2 mb-0">Scan to view this demo payment reference. This QR does not transfer money or contact a bank.</p>
 </div>
 <button class="btn btn-warning btn-lg w-100" type="submit">Simulate payment of ${{ number_format($booking->total_price,2) }}</button></div></div></form>
 <form method="POST" action="{{ route('payments.cancel',$booking) }}" class="text-center mt-3" onsubmit="return confirm('Cancel this pending booking and release the seats?')">@csrf<button class="btn btn-link text-secondary">Cancel and choose seats later</button></form>
</div></div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const target = document.getElementById('payment-qr');
    const radios = document.querySelectorAll('input[name="payment_method"]');
    const bookingReference = @json($booking->reference);
    const amount = @json(number_format((float) $booking->total_price, 2));
    const expiresAt = @json($booking->expires_at?->toIso8601String());

    function renderPaymentQr() {
        if (!target || !window.QRCode) {
            if (target) target.textContent = 'QR library unavailable. Booking: ' + bookingReference;
            return;
        }
        const selected = document.querySelector('input[name="payment_method"]:checked');
        const method = selected ? selected.value : 'aba_pay';
        const payload = JSON.stringify({
            type: 'CINEWORLD_DEMO_PAYMENT',
            booking_reference: bookingReference,
            amount_usd: amount,
            payment_method: method,
            note: 'Demo only - no real payment'
        });
        target.innerHTML = '';
        new QRCode(target, { text: payload, width: 190, height: 190, correctLevel: QRCode.CorrectLevel.M });
    }
    radios.forEach(radio => radio.addEventListener('change', renderPaymentQr));
    renderPaymentQr();

    const countdown = document.getElementById('payment-countdown');
    if (countdown && expiresAt) {
        const deadline = new Date(expiresAt).getTime();
        const payButton = document.querySelector('button[type="submit"]');
        const updateCountdown = () => {
            const seconds = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
            countdown.textContent = String(Math.floor(seconds / 60)).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0');
            if (seconds <= 0) {
                countdown.textContent = 'Expired';
                if (payButton) payButton.disabled = true;
            }
        };
        updateCountdown();
        window.setInterval(updateCountdown, 1000);
    }
});
</script>
@endpush
