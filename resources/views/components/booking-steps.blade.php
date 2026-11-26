@props(['current'])
{{-- Penanda posisi pelanggan di alur pesan: pilih jam -> data & bayar -> kirim bukti. --}}
<ol class="c-stepper" aria-label="Langkah pemesanan">
    @foreach (['Pilih jam', 'Data & bayar', 'Kirim bukti'] as $index => $label)
        @php $step = $index + 1; @endphp
        @if ($index > 0)
            <li class="c-step-sep {{ $step <= $current ? 'done' : '' }}" aria-hidden="true"></li>
        @endif
        <li @class(['done' => $step < $current, 'current' => $step === $current])
            @if ($step === $current) aria-current="step" @endif>
            <span class="c-step-num">
                @if ($step < $current)
                    <x-icon name="check" class="c-ico-xs" />
                @else
                    {{ $step }}
                @endif
            </span>
            <span class="c-step-label">{{ $label }}</span>
        </li>
    @endforeach
</ol>
