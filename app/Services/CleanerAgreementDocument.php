<?php

namespace App\Services;

use App\Models\CleanerCompensationSetting;

class CleanerAgreementDocument
{
    public function version(CleanerCompensationSetting $settings): string
    {
        return $settings->agreement_version;
    }

    public function text(int $cleanerPercentage, int $companyPercentage): string
    {
        return implode("\n", [
            "1. Pembagian honor dari harga layanan: Cleaner menerima {$cleanerPercentage}% dan perusahaan menerima {$companyPercentage}%.",
            '2. Cleaner wajib menjaga kerahasiaan pelanggan, hadir sesuai jadwal, dan mengikuti standar layanan KostCare.',
            '3. Cleaner wajib melaporkan kendala melalui fitur Lapor Kendala dan mengikuti tindak lanjut Admin.',
            '4. Foto sebelum dan sesudah pekerjaan wajib diunggah sebagai dokumentasi dan hanya digunakan untuk verifikasi layanan.',
            '5. Honor dicatat setelah pekerjaan selesai dan diverifikasi Admin. Rekap pembayaran mengikuti jadwal mingguan yang ditetapkan Admin; pencairan saldo dilakukan manual setelah disetujui.',
        ]);
    }
}
