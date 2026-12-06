<?php

namespace App\Services;

use App\Models\SchoolProfile;
use App\Models\SystemSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

class LetterheadService
{
    public const SETTING_KEY = 'letterhead_config';

    /**
     * @return array{
     *     mode: string,
     *     preset: string,
     *     line1: string,
     *     line2: string,
     *     institution_name: string,
     *     line3: string,
     *     show_identity_line: bool,
     *     identity_line: string,
     *     address_line: string,
     *     logo_layout: string,
     *     left_logo_path: string|null,
     *     right_logo_path: string|null,
     *     banner_image_path: string|null,
     *     left_logo_data_uri: string|null,
     *     right_logo_data_uri: string|null,
     *     banner_image_data_uri: string|null
     * }
     */
    public function getConfig(?SchoolProfile $school = null): array
    {
        $school ??= SchoolProfile::current();
        $defaults = $this->buildDefaultPreset($school);

        $raw = SystemSetting::getValue(self::SETTING_KEY);
        $saved = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;

        $merged = is_array($saved) ? array_merge($defaults, $saved) : $defaults;

        $leftPath = is_string($merged['left_logo_path'] ?? null) && $merged['left_logo_path'] !== ''
            ? $merged['left_logo_path']
            : $school?->logo_path;
        $rightPath = is_string($merged['right_logo_path'] ?? null) && $merged['right_logo_path'] !== ''
            ? $merged['right_logo_path']
            : null;
        $bannerPath = is_string($merged['banner_image_path'] ?? null) && $merged['banner_image_path'] !== ''
            ? $merged['banner_image_path']
            : null;

        return [
            'mode' => in_array($merged['mode'] ?? 'text', ['text', 'image'], true) ? (string) $merged['mode'] : 'text',
            'preset' => in_array($merged['preset'] ?? 'swasta', ['negeri', 'swasta'], true) ? (string) $merged['preset'] : 'swasta',
            'line1' => (string) ($merged['line1'] ?? ''),
            'line2' => (string) ($merged['line2'] ?? ''),
            'institution_name' => (string) ($merged['institution_name'] ?? ''),
            'line3' => (string) ($merged['line3'] ?? ''),
            'show_identity_line' => (bool) ($merged['show_identity_line'] ?? false),
            'identity_line' => (string) ($merged['identity_line'] ?? ''),
            'address_line' => (string) ($merged['address_line'] ?? ''),
            'logo_layout' => in_array($merged['logo_layout'] ?? 'left', ['left', 'both', 'none'], true) ? (string) $merged['logo_layout'] : 'left',
            'left_logo_path' => $leftPath,
            'right_logo_path' => $rightPath,
            'banner_image_path' => $bannerPath,
            'left_logo_data_uri' => $this->toDataUri($leftPath),
            'right_logo_data_uri' => $this->toDataUri($rightPath),
            'banner_image_data_uri' => $this->toDataUri($bannerPath),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildDefaultPreset(?SchoolProfile $school = null, ?string $forcePreset = null): array
    {
        $school ??= SchoolProfile::current();
        $status = $forcePreset ?? ($school?->status_madrasah === 'negeri' ? 'negeri' : 'swasta');

        $institutionName = strtoupper($school->nama_sekolah ?? 'MADRASAH');
        $identityParts = array_filter([
            $school?->nsm ? 'NSM: '.$school->nsm : null,
            $school?->npsn ? 'NPSN: '.$school->npsn : null,
            $school?->akreditasi ? 'Terakreditasi '.$school->akreditasi : null,
        ]);
        $identityLine = implode(' | ', $identityParts);

        $addressParts = array_filter([
            $school?->alamat,
            $school?->desa ? 'Desa/Kel. '.$school->desa : null,
            $school?->kecamatan ? 'Kec. '.$school->kecamatan : null,
            $school?->kabupaten,
            $school?->provinsi,
            $school?->kode_pos,
        ]);
        $contactParts = array_filter([
            $school?->telepon ? 'Telp. '.$school->telepon : null,
            $school?->email ? 'Email: '.$school->email : null,
        ]);
        $addressLine = trim(implode(', ', $addressParts).($contactParts !== [] ? ' — '.implode(' | ', $contactParts) : ''));

        if ($status === 'negeri') {
            $kab = strtoupper(trim((string) ($school->kabupaten ?? 'KABUPATEN / KOTA')));

            return [
                'mode' => 'text',
                'preset' => 'negeri',
                'line1' => 'KEMENTERIAN AGAMA REPUBLIK INDONESIA',
                'line2' => 'KANTOR KEMENTERIAN AGAMA '.$kab,
                'institution_name' => $institutionName,
                'line3' => '',
                'show_identity_line' => false,
                'identity_line' => $identityLine,
                'address_line' => $addressLine,
                'logo_layout' => 'left',
                'left_logo_path' => null,
                'right_logo_path' => null,
                'banner_image_path' => null,
            ];
        }

        return [
            'mode' => 'text',
            'preset' => 'swasta',
            'line1' => 'YAYASAN PENDIDIKAN ISLAM',
            'line2' => '',
            'institution_name' => $institutionName,
            'line3' => '',
            'show_identity_line' => true,
            'identity_line' => $identityLine,
            'address_line' => $addressLine,
            'logo_layout' => 'left',
            'left_logo_path' => null,
            'right_logo_path' => null,
            'banner_image_path' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveConfig(
        array $payload,
        ?UploadedFile $leftLogo = null,
        ?UploadedFile $rightLogo = null,
        ?UploadedFile $bannerImage = null,
    ): array {
        $current = $this->getConfig();
        $storageDir = storage_path('app/private/uploads/letterhead');
        File::ensureDirectoryExists($storageDir);

        $data = [
            'mode' => in_array($payload['mode'] ?? 'text', ['text', 'image'], true) ? (string) $payload['mode'] : 'text',
            'preset' => in_array($payload['preset'] ?? 'swasta', ['negeri', 'swasta'], true) ? (string) $payload['preset'] : 'swasta',
            'line1' => trim((string) ($payload['line1'] ?? '')),
            'line2' => trim((string) ($payload['line2'] ?? '')),
            'institution_name' => trim((string) ($payload['institution_name'] ?? '')),
            'line3' => trim((string) ($payload['line3'] ?? '')),
            'show_identity_line' => (bool) ($payload['show_identity_line'] ?? false),
            'identity_line' => trim((string) ($payload['identity_line'] ?? '')),
            'address_line' => trim((string) ($payload['address_line'] ?? '')),
            'logo_layout' => in_array($payload['logo_layout'] ?? 'left', ['left', 'both', 'none'], true) ? (string) $payload['logo_layout'] : 'left',
            'left_logo_path' => $current['left_logo_path'],
            'right_logo_path' => $current['right_logo_path'],
            'banner_image_path' => $current['banner_image_path'],
        ];

        if ((bool) ($payload['remove_left_logo'] ?? false)) {
            $data['left_logo_path'] = null;
        }
        if ((bool) ($payload['remove_right_logo'] ?? false)) {
            $data['right_logo_path'] = null;
        }
        if ((bool) ($payload['remove_banner_image'] ?? false)) {
            $data['banner_image_path'] = null;
        }

        if ($leftLogo !== null) {
            $filename = 'left_logo_'.now()->format('Ymd_His').'.'.$leftLogo->getClientOriginalExtension();
            $leftLogo->move($storageDir, $filename);
            $data['left_logo_path'] = 'uploads/letterhead/'.$filename;
        }

        if ($rightLogo !== null) {
            $filename = 'right_logo_'.now()->format('Ymd_His').'.'.$rightLogo->getClientOriginalExtension();
            $rightLogo->move($storageDir, $filename);
            $data['right_logo_path'] = 'uploads/letterhead/'.$filename;
        }

        if ($bannerImage !== null) {
            $filename = 'banner_'.now()->format('Ymd_His').'.'.$bannerImage->getClientOriginalExtension();
            $bannerImage->move($storageDir, $filename);
            $data['banner_image_path'] = 'uploads/letterhead/'.$filename;
        }

        SystemSetting::setValue(self::SETTING_KEY, json_encode($data, JSON_UNESCAPED_UNICODE) ?: '{}');

        return $this->getConfig();
    }

    public function toDataUri(?string $relativePath): ?string
    {
        if (! is_string($relativePath) || trim($relativePath) === '') {
            return null;
        }

        $candidates = [
            storage_path('app/private/'.$relativePath),
            storage_path('app/public/'.$relativePath),
            storage_path('app/'.$relativePath),
        ];

        foreach ($candidates as $fullPath) {
            if (is_file($fullPath)) {
                $mime = mime_content_type($fullPath) ?: 'image/png';
                $contents = file_get_contents($fullPath);
                if ($contents !== false) {
                    return 'data:'.$mime.';base64,'.base64_encode($contents);
                }
            }
        }

        return null;
    }
}
