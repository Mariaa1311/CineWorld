@extends('layouts.app')
@section('title', 'Choose seats · '.$showtime->movie->title)

@push('styles')
<style>
    .screen { background: linear-gradient(#ffc10755, transparent); border-top: 4px solid #ffc107; text-align: center; padding: .4rem; margin: 0 auto 1.5rem; max-width: 520px; letter-spacing: 6px; font-size: .75rem; color: #adb5bd; }
    .seat-row { display: flex; justify-content: center; align-items: center; gap: .35rem; margin-bottom: .35rem; }
    .row-label { width: 1.5rem; text-align: center; color: #adb5bd; font-weight: 600; }
    .seat input { position: absolute; opacity: 0; pointer-events: none; }
    .seat label { display: block; width: 2rem; height: 2rem; line-height: 2rem; text-align: center; font-size: .75rem; border-radius: .4rem .4rem .2rem .2rem; background: #343a40; border: 1px solid #495057; cursor: pointer; user-select: none; }
    .seat label:hover { border-color: #ffc107; }
    .seat input:checked + label { background: #ffc107; border-color: #ffc107; color: #000; font-weight: 700; }
    .seat input:disabled + label { background: #212529; border-color: #212529; color: #495057; cursor: not-allowed; text-decoration: line-through; }
    .seat input:focus-visible + label { outline: 2px solid #fff; }
    .legend span { display: inline-block; width: 1rem; height: 1rem; border-radius: .25rem; vertical-align: middle; margin-right: .25rem; }
</style>
@endpush

@section('content')
<h1 class="h3 mb-1">{{ $showtime->movie->title }}</h1>
<p class="text-secondary">
    {{ $showtime->hall->name }} · {{ $showtime->starts_at->format('D, M j · g:i A') }} · ${{ number_format($showtime->price, 2) }} per seat
</p>

@error('seats') <div class="alert alert-danger">{{ $message }}</div> @enderror

<form method="POST" action="{{ route('bookings.store', $showtime) }}" id="seat-form"
      data-price="{{ $showtime->price }}" data-max="{{ $maxSeats }}">
    @csrf
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="screen">SCREEN</div>

            <div class="overflow-auto pb-2">
                @foreach ($showtime->hall->rowLetters() as $row)
                    <div class="seat-row">
                        <span class="row-label">{{ $row }}</span>
                        @for ($n = 1; $n <= $showtime->hall->seats_per_row; $n++)
                            @php($label = $row.$n)
                            <div class="seat">
                                <input type="checkbox" name="seats[]" value="{{ $label }}" id="seat-{{ $label }}"
                                       @if (in_array($label, $taken)) disabled data-taken="1" @endif
                                       @checked(in_array($label, old('seats', [])))>
                                <label for="seat-{{ $label }}" title="Seat {{ $label }}">{{ $n }}</label>
                            </div>
                        @endfor
                        <span class="row-label">{{ $row }}</span>
                    </div>
                @endforeach
            </div>

            <div class="legend small text-secondary text-center mt-3">
                <span style="background:#343a40;border:1px solid #495057"></span>Available
                &nbsp;<span style="background:#ffc107"></span>Selected
                &nbsp;<span style="background:#212529"></span>Taken
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-body position-sticky" style="top: 1rem">
                <h2 class="h5">Your selection</h2>
                <p class="mb-1">Seats: <strong id="selected-seats">None yet</strong></p>
                <p class="mb-3">Total: <strong id="total">$0.00</strong></p>
                <button class="btn btn-warning w-100" id="submit-btn" disabled>Confirm booking</button>
                <p class="small text-secondary mt-2 mb-0">Max {{ $maxSeats }} seats per booking.</p>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('seat-form');
    const price = parseFloat(form.dataset.price);
    const max = parseInt(form.dataset.max, 10);
    const boxes = [...form.querySelectorAll('input[name="seats[]"]')];
    const list = document.getElementById('selected-seats');
    const total = document.getElementById('total');
    const submit = document.getElementById('submit-btn');

    function update() {
        const picked = boxes.filter(b => b.checked).map(b => b.value);
        list.textContent = picked.length ? picked.join(', ') : 'None yet';
        total.textContent = '$' + (picked.length * price).toFixed(2);
        submit.disabled = picked.length === 0;
        boxes.forEach(b => {
            if (!b.dataset.taken) b.disabled = !b.checked && picked.length >= max;
        });
    }

    boxes.forEach(b => b.addEventListener('change', update));
    update();
})();
</script>
@endpush
