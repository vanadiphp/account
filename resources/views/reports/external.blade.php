@php
    use Vanadi\Account\Enums\InvoiceLayout;

    /** @var \Vanadi\Account\Support\DocumentLayoutSettings $settings */
    $layout = $settings->layout;
    $logo = $settings->logoUrl();
    $onPrimary = $settings->contrast($settings->primaryColor);
    $footerSplit = in_array($layout, [InvoiceLayout::Striped, InvoiceLayout::Wave], true) === false;
    $taglineInHeader = filled($settings->tagline) && ! in_array($layout, [InvoiceLayout::Boxed, InvoiceLayout::Bold], true);
    $taglineInFooter = filled($settings->tagline) && in_array($layout, [InvoiceLayout::Boxed, InvoiceLayout::Bold], true);
    $sheetStyle = "--o-primary: {$settings->primaryColor}; --o-secondary: {$settings->secondaryColor}; --o-on-primary: {$onPrimary}; font-family: {$settings->fontFamily()};";

    if ($settings->background === \Vanadi\Account\Enums\LayoutBackground::Custom && $settings->backgroundUrl()) {
        $sheetStyle .= " background-image: url('{$settings->backgroundUrl()}'); background-size: cover;";
    }
@endphp
@include('vanadi-account::reports.styles')
<article
    class="o-sheet o_company_layout o_report_layout_{{ $layout->value }} {{ $settings->backgroundClass() }}"
    style="{{ $sheetStyle }}"
>
    @if ($layout === InvoiceLayout::Bubble)
        <div class="o_shape_bubble" aria-hidden="true"></div>
    @endif

    @if ($layout === InvoiceLayout::Wave)
        <svg class="o_wave_header" viewBox="0 0 1000 240" preserveAspectRatio="none" aria-hidden="true">
            <path fill="currentColor" d="M1000 230.734C937.384 240.621 803.83 250.266 562.185 220.602C311.343 189.809 104.626 201.375 0 211.598V0.5H1000V230.734Z"></path>
        </svg>
    @endif

    @if ($layout === InvoiceLayout::Folder)
        <div class="o_folder_header">
            <svg class="o_folder_svg" viewBox="0 0 1000 168" preserveAspectRatio="none" aria-hidden="true">
                <path fill="currentColor" d="M0 0H620C690 0 710 28 754 72C798 116 860 168 1000 168H0Z"></path>
            </svg>
            <div class="o_folder_tab">
                <h2 class="o_folder_title">{{ $documentTitle }}</h2>
            </div>
            <div class="o_folder_identity">
                @if ($logo)
                    <img src="{{ $logo }}" alt="Logo" class="o_company_logo" style="{{ $settings->logoStyle() }}">
                @endif
                @if ($taglineInHeader)
                    <div class="o_company_tagline">{{ $settings->tagline }}</div>
                @endif
                <div @class(['o_company_details', 'is-name' => blank($settings->details) && blank($logo)])>{{ $settings->detailsBlock() }}</div>
                @if (filled($settings->vat))
                    <div class="o_vat">{{ $settings->vatLabel }}: {{ $settings->vat }}</div>
                @endif
            </div>
        </div>
    @endif

    @if ($layout !== InvoiceLayout::Folder)
    <header class="o_header o_header--{{ $layout->value }}">
        @if ($layout === InvoiceLayout::Light)
            <div class="o_header_top">
                <div>
                    @if ($logo)
                        <img src="{{ $logo }}" alt="Logo" class="o_company_logo" style="{{ $settings->logoStyle() }}">
                    @endif
                </div>
                @if ($taglineInHeader)
                    <div class="o_company_tagline">{{ $settings->tagline }}</div>
                @endif
            </div>
            <div @class(['o_company_details', 'is-name' => blank($settings->details) && blank($logo)])>{{ $settings->detailsBlock() }}</div>
            @if (filled($settings->vat))
                <div class="o_vat">{{ $settings->vatLabel }}: {{ $settings->vat }}</div>
            @endif
            <div class="o_header_rule"></div>
        @else
            <div class="o_header_split">
                <div class="o_header_brand">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="Logo" class="o_company_logo" style="{{ $settings->logoStyle() }}">
                    @endif
                    @if ($taglineInHeader && $layout !== InvoiceLayout::Light)
                        <div class="o_company_tagline">{{ $settings->tagline }}</div>
                    @endif
                </div>
                <div class="o_header_company">
                    <div @class(['o_company_details', 'is-name' => blank($settings->details) && blank($logo)])>{{ $settings->detailsBlock() }}</div>
                    @if (filled($settings->vat))
                        <div class="o_vat">{{ $settings->vatLabel }}: {{ $settings->vat }}</div>
                    @endif
                </div>
            </div>
        @endif
    </header>
    @endif

    <div class="o_article">
        <div class="o_address_row">
            <address class="o_address">
                <strong>{{ $addressName }}</strong>
                @foreach ($addressLines as $line)
                    <div>{{ $line }}</div>
                @endforeach
            </address>
            @if ($layout === InvoiceLayout::Bubble)
                <h2 class="o_document_title">{{ $documentTitle }}</h2>
            @endif
        </div>

        @if ($layout === InvoiceLayout::Folder)
            <h2 class="o_document_title o_pdf_spacer">{{ $documentTitle }}</h2>
        @elseif ($layout !== InvoiceLayout::Bubble)
            <h2 class="o_document_title">{{ $documentTitle }}</h2>
        @endif

        @include('vanadi-account::reports.invoice-body', [
            'info' => $info,
            'lines' => $lines,
            'untaxed' => $untaxed,
            'tax' => $tax,
            'total' => $total,
            'paymentTerms' => $paymentTerms ?? null,
            'paymentCommunication' => $paymentCommunication ?? null,
        ])

        @if (filled($after ?? null))
            {!! $after !!}
        @endif
    </div>

    <footer class="o_footer {{ $layout === InvoiceLayout::Wave ? 'o_footer--wave' : '' }}">
        @if ($layout === InvoiceLayout::Wave)
            <svg class="o_wave_footer" viewBox="0 0 1000 180" preserveAspectRatio="none" aria-hidden="true">
                <path fill="currentColor" d="M427.731 19.757C686.904 51.3469 898.971 38.039 1000 27.6922V180H0V8.20934C66.363 -0.991089 198.347 -8.20218 427.731 19.757Z"></path>
            </svg>
        @endif
        @if ($layout === InvoiceLayout::Bubble)
            <div class="o_shape_bubble_footer" aria-hidden="true"></div>
        @endif
        <div class="o_footer_content {{ $footerSplit ? 'is-split' : 'is-center' }}">
            <div>{{ $settings->footer }}</div>
            <div class="o_footer_end">
                @if ($taglineInFooter)
                    <strong class="o_company_tagline o_footer_tagline">{{ $settings->tagline }}</strong>
                @endif
                @if (filled($documentName))
                    <div>{{ $documentName }}</div>
                @endif
                <div>Page 1 / 1</div>
            </div>
        </div>
    </footer>
</article>
