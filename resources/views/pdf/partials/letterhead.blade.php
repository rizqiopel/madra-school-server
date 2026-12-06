@php
    $mode = $letterhead['mode'] ?? 'text';
    $preset = $letterhead['preset'] ?? 'swasta';
    $logoLayout = $letterhead['logo_layout'] ?? 'left';
    $leftLogo = $letterhead['left_logo_data_uri'] ?? null;
    $rightLogo = $letterhead['right_logo_data_uri'] ?? null;
    $banner = $letterhead['banner_image_data_uri'] ?? null;
@endphp

@if($mode === 'image' && $banner)
    <div class="letterhead-banner" style="text-align: center; margin-bottom: 12px;">
        <img src="{{ $banner }}" alt="Kop Surat" style="width: 100%; max-height: 140px; object-fit: contain;">
    </div>
@else
    <table class="letterhead-table" style="width: 100%; border-collapse: collapse; margin-bottom: 6px;">
        <tr>
            @if($logoLayout !== 'none' && $leftLogo)
                <td style="width: 78px; vertical-align: middle; text-align: center; padding-right: 8px;">
                    <img src="{{ $leftLogo }}" alt="Logo Kiri" style="width: 68px; height: 68px; object-fit: contain;">
                </td>
            @elseif($logoLayout === 'both')
                <td style="width: 78px;"></td>
            @endif

            <td style="text-align: center; vertical-align: middle; line-height: 1.25;">
                @if(!empty($letterhead['line1']))
                    <div style="font-size: 12pt; font-weight: 700; letter-spacing: 0.3px;">
                        {{ $letterhead['line1'] }}
                    </div>
                @endif

                @if($preset === 'negeri')
                    @if(!empty($letterhead['line2']))
                        <div style="font-size: 11.5pt; font-weight: 700;">
                            {{ $letterhead['line2'] }}
                        </div>
                    @endif
                    @if(!empty($letterhead['institution_name']))
                        <div style="font-size: 14pt; font-weight: 700; margin-top: 2px;">
                            {{ $letterhead['institution_name'] }}
                        </div>
                    @endif
                @else
                    @if(!empty($letterhead['institution_name']))
                        <div style="font-size: 14pt; font-weight: 700; margin-top: 2px;">
                            {{ $letterhead['institution_name'] }}
                        </div>
                    @endif
                    @if(!empty($letterhead['line3']))
                        <div style="font-size: 9.5pt; font-weight: 600; margin-top: 1px;">
                            {{ $letterhead['line3'] }}
                        </div>
                    @endif
                @endif

                @if(!empty($letterhead['show_identity_line']) && !empty($letterhead['identity_line']))
                    <div style="font-size: 9pt; font-weight: 600; margin-top: 2px;">
                        {{ $letterhead['identity_line'] }}
                    </div>
                @endif

                @if(!empty($letterhead['address_line']))
                    <div style="font-size: 8.5pt; margin-top: 2px;">
                        {{ $letterhead['address_line'] }}
                    </div>
                @endif
            </td>

            @if($logoLayout === 'both' && $rightLogo)
                <td style="width: 78px; vertical-align: middle; text-align: center; padding-left: 8px;">
                    <img src="{{ $rightLogo }}" alt="Logo Kanan" style="width: 68px; height: 68px; object-fit: contain;">
                </td>
            @elseif($logoLayout === 'left' && $leftLogo)
                <td style="width: 40px;"></td>
            @endif
        </tr>
    </table>
    <div style="border-top: 2.5px solid #000; border-bottom: 1px solid #000; height: 2px; margin-bottom: 14px;"></div>
@endif
