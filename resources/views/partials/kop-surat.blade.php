@php
    $kopLogoPath = public_path('assets/images/logo-pdam.png');
    $kopLogoData = file_exists($kopLogoPath) ? base64_encode(file_get_contents($kopLogoPath)) : null;
@endphp

<table style="width: 100%; border-collapse: collapse; margin: 0 0 4pt 0; border: none;">
    <tr>
        <td style="width: 105px; vertical-align: middle; text-align: left; border: none; padding: 0;">
            @if ($kopLogoData)
                <img src="data:image/png;base64,{{ $kopLogoData }}" alt="Logo PERUMDA" style="height: 82px; width: auto;">
            @endif
        </td>
        <td style="text-align: center; vertical-align: middle; padding: 0 55px 0 0; border: none; font-family: 'Times New Roman', Times, serif;">
            <h1 style="margin: 0; font-size: 14pt; font-weight: bold; text-transform: uppercase; line-height: 1.1;">PERUSAHAAN UMUM DAERAH AIR MINUM</h1>
            <h1 style="margin: 0; font-size: 20pt; font-weight: bold; text-transform: uppercase; line-height: 1.1;">TIRTA PERWIRA</h1>
            <h2 style="margin: 0; font-size: 14pt; font-weight: bold; text-transform: uppercase; line-height: 1.1;">KABUPATEN PURBALINGGA</h2>
            <p style="margin: 5pt 0 0 0; font-size: 9pt; font-style: italic; line-height: 1.2;">Jl. Let. Jend. S.Parman No. 62 Kedung Menjangan. Purbalingga (53316).</p>
        </td>
    </tr>
</table>
<div style="border-bottom: 3pt solid #000; margin-top: 2pt;"></div>
<div style="border-bottom: 1pt solid #000; margin-top: 2pt; margin-bottom: 16pt;"></div>
