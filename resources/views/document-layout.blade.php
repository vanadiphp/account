<x-filament-panels::page>
    <link rel="stylesheet" href="{{ \Vanadi\Account\Enums\ReportFont::stylesheetHref() }}">
    @if (! $this->company())
        <p>Create a company before configuring its document layout.</p>
    @else
        @php
            $zoom = $this->previewFitWidth ? 1 : ($this->previewZoom / 100);
        @endphp
        <form
            wire:submit="save"
            class="odl"
            x-data
            x-on:keydown.window.ctrl.s.prevent="$wire.save()"
            x-on:keydown.window.meta.s.prevent="$wire.save()"
        >
            @include('vanadi-account::document-layout-picker', [
                'active' => \Vanadi\Account\Enums\InvoiceLayout::resolve($this->data['invoice_layout'] ?? null),
            ])
            <div class="odl-grid">
                <div>
                    {{ $this->form }}
                    <button type="submit" class="odl-save">Save</button>
                </div>
                <aside class="odl-aside">
                    <div class="odl-preview-bar">
                        <div class="odl-preview-label">
                            <strong>Preview</strong>
                            <span>Sample invoice</span>
                        </div>
                        <div class="odl-zoom" role="group" aria-label="Preview zoom">
                            <button type="button" wire:click="zoomOut" @disabled($this->previewFitWidth) aria-label="Zoom out">−</button>
                            <button type="button" wire:click="zoomReset">{{ $this->previewFitWidth ? 'Fit' : $this->previewZoom.'%' }}</button>
                            <button type="button" wire:click="zoomIn" @disabled($this->previewFitWidth) aria-label="Zoom in">+</button>
                            <button type="button" wire:click="toggleFitWidth" @class(['is-on' => $this->previewFitWidth])>
                                {{ $this->previewFitWidth ? 'Page width' : 'Full width' }}
                            </button>
                        </div>
                        <div class="odl-status">
                            <span wire:loading>Saving…</span>
                            <span wire:loading.remove>{{ $this->savedAt ? 'Saved '.$this->savedAt : 'Autosave on' }}</span>
                        </div>
                    </div>
                    <div @class(['odl-stage', 'is-fit' => $this->previewFitWidth])>
                        <div class="odl-stage-inner">
                            <div class="odl-paper" style="zoom: {{ $zoom }}">
                                {!! \Vanadi\Account\Reports\ReportDocument::renderSample($this->previewSettings()) !!}
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </form>
    @endif
</x-filament-panels::page>

<style>
    .odl-save {
        margin-top: 0.85rem;
        border: 1px solid #F1511B;
        background: #F1511B;
        color: #fff;
        border-radius: 6px;
        padding: 0.45rem 0.9rem;
        cursor: pointer;
        font: inherit;
    }
    .odl-grid { display: grid; grid-template-columns: minmax(280px, 380px) minmax(0, 1fr); gap: 1.25rem; align-items: start; margin-top: 1rem; }
    .odl-aside { position: sticky; top: 0.75rem; }
    .odl-preview-bar { display: flex; flex-wrap: wrap; gap: 0.65rem 1rem; align-items: center; justify-content: space-between; margin-bottom: 0.55rem; }
    .odl-preview-label { display: flex; gap: 0.55rem; align-items: baseline; }
    .odl-preview-label span, .odl-status { color: #6c757d; font-size: 0.85rem; }
    .odl-zoom { display: flex; gap: 0.35rem; }
    .odl-zoom button {
        border: 1px solid #d0d5dd; background: #fff; color: inherit;
        border-radius: 6px; min-width: 2.1rem; height: 2rem; padding: 0 0.65rem;
        cursor: pointer; font: inherit; font-size: 0.85rem;
    }
    .odl-zoom button:disabled { opacity: 0.45; cursor: default; }
    .odl-zoom button.is-on { background: #F1511B; border-color: #F1511B; color: #fff; }
    .odl-stage {
        background: #525659;
        border-radius: 12px;
        overflow: auto;
        max-height: calc(100vh - 8.5rem);
        min-height: 70vh;
    }
    .odl-stage-inner { display: flex; justify-content: center; min-width: min-content; padding: 28px 20px 40px; }
    .odl-paper { width: 210mm; flex: 0 0 auto; }
    .odl-stage.is-fit .odl-stage-inner { display: block; min-width: 0; padding: 16px; }
    .odl-stage.is-fit .odl-paper { width: 100%; }
    .odl-stage.is-fit .o-sheet { width: 100%; }
    @media (max-width: 1100px) {
        .odl-grid { grid-template-columns: 1fr; }
        .odl-aside { position: static; }
        .odl-stage { max-height: none; }
    }
</style>
