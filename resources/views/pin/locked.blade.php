@extends('layouts.app')

@section('title', 'Akses Terkunci - ' . $featureLabel)
@section('suppress_top_errors', '1')

@section('content')
@php
    $pinErrorMessage = session('pin_error') ?? ($errors->first('pin') ?: ($errors->first('feature') ?: null));
@endphp

<div class="pin-lock-stage">
    <!-- Blurred Backdrop Mockup (No sensitive data rendered) -->
    <div class="pin-blur-backdrop" aria-hidden="true">
        <div class="pin-skeleton-header">
            <div style="display:flex;flex-direction:column;gap:0.5rem;width:45%;">
                <div class="pin-skeleton-bar" style="width:70%;height:24px;"></div>
                <div class="pin-skeleton-bar" style="width:95%;height:12px;opacity:0.65;"></div>
            </div>
            <div class="pin-skeleton-bar" style="width:150px;height:38px;"></div>
        </div>

        <div class="pin-skeleton-grid">
            <div class="pin-skeleton-card">
                <div class="pin-skeleton-bar" style="width:45%;height:12px;opacity:0.6;"></div>
                <div class="pin-skeleton-bar" style="width:75%;height:24px;"></div>
            </div>
            <div class="pin-skeleton-card">
                <div class="pin-skeleton-bar" style="width:55%;height:12px;opacity:0.6;"></div>
                <div class="pin-skeleton-bar" style="width:65%;height:24px;"></div>
            </div>
            <div class="pin-skeleton-card">
                <div class="pin-skeleton-bar" style="width:50%;height:12px;opacity:0.6;"></div>
                <div class="pin-skeleton-bar" style="width:80%;height:24px;"></div>
            </div>
        </div>

        <div class="pin-skeleton-table">
            <div class="pin-skeleton-bar" style="width:100%;height:34px;opacity:0.75;"></div>
            <div class="pin-skeleton-bar" style="width:96%;height:18px;opacity:0.45;"></div>
            <div class="pin-skeleton-bar" style="width:92%;height:18px;opacity:0.45;"></div>
            <div class="pin-skeleton-bar" style="width:98%;height:18px;opacity:0.45;"></div>
            <div class="pin-skeleton-bar" style="width:89%;height:18px;opacity:0.45;"></div>
            <div class="pin-skeleton-bar" style="width:94%;height:18px;opacity:0.45;"></div>
            <div class="pin-skeleton-bar" style="width:90%;height:18px;opacity:0.45;"></div>
        </div>
    </div>

    <!-- Frosted Blur Overlay -->
    <div class="pin-frosted-overlay" aria-hidden="true"></div>

    <!-- Centered 4-Digit PIN Form Card -->
    <div class="pin-modal-card" role="dialog" aria-modal="true" aria-labelledby="pin-lock-title">
        <div class="pin-lock-icon">
            <svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
        </div>

        <h1 class="pin-lock-title" id="pin-lock-title">{{ $featureLabel }} Terkunci</h1>
        <p class="pin-lock-subtitle">
            Masukkan PIN 4 digit untuk mengakses penuh menu <strong>{{ $featureLabel }}</strong>.
        </p>

        @if ($pinErrorMessage)
            <div class="pin-error-box" id="pin-error-box">
                {{ $pinErrorMessage }}
            </div>
        @else
            <div class="pin-error-box" id="pin-error-box" style="display:none;"></div>
        @endif

        <form method="POST" action="{{ route('pin.verify') }}" id="pin-unlock-form" autocomplete="off">
            @csrf
            <input type="hidden" name="feature" value="{{ $feature }}">
            <input type="hidden" name="intended_url" value="{{ $intendedUrl }}">
            <input type="hidden" name="pin" id="pin-combined-input" value="">

            <div class="pin-digit-group" id="pin-digit-group">
                @for ($i = 0; $i < 4; $i++)
                    <input
                        type="password"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="1"
                        class="pin-digit-box {{ $pinErrorMessage ? 'has-error' : '' }}"
                        data-pin-index="{{ $i }}"
                        autocomplete="one-time-code"
                        aria-label="Digit PIN {{ $i + 1 }}"
                        {{ $i === 0 ? 'autofocus' : '' }}
                    >
                @endfor
            </div>

            <button type="button" class="pin-toggle-visibility" id="pin-toggle-visibility" onclick="togglePinMask()">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
                <span id="pin-toggle-label">Tampilkan PIN</span>
            </button>

            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">
                Buka Akses
            </button>
        </form>

        <div class="pin-lock-hint">
            Lupa PIN? Klik menu <strong>Reset PIN</strong> pada sidebar untuk mengembalikan ke PIN default.
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('pin-unlock-form');
        const combinedInput = document.getElementById('pin-combined-input');
        const boxes = Array.from(document.querySelectorAll('.pin-digit-box'));
        const errorBox = document.getElementById('pin-error-box');
        let isSubmitting = false;

        function syncCombined() {
            const value = boxes.map((box) => box.value.replace(/\D/g, '').slice(0, 1)).join('');
            combinedInput.value = value;
            return value;
        }

        function submitIfComplete() {
            const value = syncCombined();
            if (value.length === 4 && !isSubmitting) {
                isSubmitting = true;
                form.submit();
            }
        }

        boxes.forEach((box, idx) => {
            box.addEventListener('input', (e) => {
                const digits = e.target.value.replace(/\D/g, '');
                if (!digits) {
                    e.target.value = '';
                    syncCombined();
                    return;
                }

                if (digits.length > 1) {
                    const chars = digits.slice(0, 4).split('');
                    chars.forEach((ch, offset) => {
                        if (boxes[idx + offset]) {
                            boxes[idx + offset].value = ch;
                        }
                    });
                    const nextIndex = Math.min(idx + chars.length, boxes.length - 1);
                    boxes[nextIndex].focus();
                    submitIfComplete();
                    return;
                }

                e.target.value = digits;
                e.target.classList.remove('has-error');
                if (idx < boxes.length - 1) {
                    boxes[idx + 1].focus();
                }
                submitIfComplete();
            });

            box.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !box.value && idx > 0) {
                    boxes[idx - 1].value = '';
                    boxes[idx - 1].focus();
                    syncCombined();
                } else if (e.key === 'ArrowLeft' && idx > 0) {
                    e.preventDefault();
                    boxes[idx - 1].focus();
                } else if (e.key === 'ArrowRight' && idx < boxes.length - 1) {
                    e.preventDefault();
                    boxes[idx + 1].focus();
                }
            });

            box.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 4);
                if (!pasted) return;
                pasted.split('').forEach((ch, pos) => {
                    if (boxes[pos]) {
                        boxes[pos].value = ch;
                        boxes[pos].classList.remove('has-error');
                    }
                });
                boxes[Math.min(pasted.length, boxes.length) - 1].focus();
                submitIfComplete();
            });
        });

        form.addEventListener('submit', (e) => {
            const value = syncCombined();
            if (value.length !== 4) {
                e.preventDefault();
                isSubmitting = false;
                if (errorBox) {
                    errorBox.textContent = 'Masukkan tepat 4 digit angka PIN.';
                    errorBox.style.display = 'block';
                }
                const firstEmpty = boxes.find((b) => !b.value) || boxes[0];
                firstEmpty.focus();
            }
        });

        if (boxes[0]) {
            setTimeout(() => boxes[0].focus(), 30);
        }
    })();

    function togglePinMask() {
        const boxes = document.querySelectorAll('.pin-digit-box');
        const label = document.getElementById('pin-toggle-label');
        const currentlyMasked = boxes[0]?.type === 'password';
        boxes.forEach((box) => {
            box.type = currentlyMasked ? 'text' : 'password';
        });
        if (label) {
            label.textContent = currentlyMasked ? 'Sembunyikan PIN' : 'Tampilkan PIN';
        }
    }
</script>
@endpush
