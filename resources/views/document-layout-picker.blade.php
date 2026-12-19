@php
    /** @var \Vanadi\Account\Enums\InvoiceLayout $active */
    $activeValue = $active->value;
@endphp
<div class="odl-picker-wrap">
    <div class="odl-picker-label">Layout</div>
    <div class="odl-picker" role="listbox" aria-label="Document layout">
        @foreach (\Vanadi\Account\Enums\InvoiceLayout::cases() as $case)
            <button
                type="button"
                role="option"
                aria-selected="{{ $activeValue === $case->value ? 'true' : 'false' }}"
                wire:click="selectLayout('{{ $case->value }}')"
                class="odl-card {{ $activeValue === $case->value ? 'is-active' : '' }}"
            >
                <span class="odl-thumb odl-thumb-{{ $case->value }}" aria-hidden="true">
                    <span class="odl-thumb-bar"></span>
                    <span class="odl-thumb-line"></span>
                    <span class="odl-thumb-line short"></span>
                    <span class="odl-thumb-total"></span>
                </span>
                <span class="odl-card-name">{{ $case->label() }}</span>
            </button>
        @endforeach
    </div>
</div>
<style>
    .odl-picker-label { font-weight: 650; margin-bottom: 0.45rem; }
    .odl-picker { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 0.55rem; }
    .odl-card {
        display: flex; flex-direction: column; gap: 0.35rem; align-items: center;
        border: 2px solid transparent; border-radius: 10px; background: #fff;
        padding: 0.4rem 0.3rem 0.45rem; cursor: pointer; color: #111827;
        box-shadow: 0 1px 2px rgba(0,0,0,.06);
    }
    .odl-card.is-active { border-color: #F1511B; }
    .odl-card-name { font-size: 0.75rem; font-weight: 650; }
    .odl-thumb {
        width: 100%; aspect-ratio: 1 / 1.25; border: 1px solid #e5e7eb; border-radius: 3px;
        background: #fff; position: relative; overflow: hidden; display: block;
    }
    .odl-thumb-bar, .odl-thumb-line, .odl-thumb-total { position: absolute; left: 8%; right: 8%; }
    .odl-thumb-line { height: 3px; background: #eceff3; border-radius: 2px; }
    .odl-thumb-line:nth-child(2) { top: 46%; }
    .odl-thumb-line.short { top: 58%; right: 38%; }
    .odl-thumb-total { height: 8px; bottom: 10%; left: 48%; border-radius: 2px; background: #d8dde3; }
    .odl-thumb-light .odl-thumb-bar { top: 28%; height: 0; border-top: 2px solid #111; }
    .odl-thumb-boxed { box-shadow: inset 0 0 0 1px #cfd4dc; }
    .odl-thumb-boxed .odl-thumb-bar { top: 0; left: 0; right: 0; height: 22%; background: #d7ecec; }
    .odl-thumb-boxed .odl-thumb-total { background: #F1511B; }
    .odl-thumb-bold .odl-thumb-bar { top: 42%; height: 0; border-top: 3px solid #286291; }
    .odl-thumb-bold .odl-thumb-line.short { border-bottom: 3px solid #286291; height: 0; background: transparent; }
    .odl-thumb-striped .odl-thumb-line { background: repeating-linear-gradient(#f4f5f7, #f4f5f7 4px, #fff 4px, #fff 8px); height: 22px; top: 40%; }
    .odl-thumb-bubble .odl-thumb-bar { width: 46%; height: 46%; left: -12%; top: -16%; right: auto; border-radius: 50%; background: rgba(113,75,103,.2); }
    .odl-thumb-bubble .odl-thumb-total { background: #F1511B; }
    .odl-thumb-wave .odl-thumb-bar { top: 0; left: 0; right: 0; height: 28%; background: radial-gradient(120% 80% at 50% 120%, transparent 60%, rgba(113,75,103,.2) 61%); }
    .odl-thumb-folder .odl-thumb-bar { top: 0; left: 0; right: 18%; height: 26%; background: rgba(113,75,103,.16); border-radius: 0 0 40% 0; }
    @media (max-width: 1100px) { .odl-picker { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
</style>
