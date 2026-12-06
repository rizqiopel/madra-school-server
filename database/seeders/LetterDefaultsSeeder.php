<?php

namespace Database\Seeders;

use App\Models\LetterClassification;
use App\Models\LetterTemplate;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class LetterDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        $classifications = [
            [
                'code' => 'PP.00',
                'name' => 'Pendidikan & Pengajaran',
                'description' => 'Surat keterangan siswa, kurikulum, akademik, ujian, dan kegiatan belajar mengajar.',
            ],
            [
                'code' => 'KP.00',
                'name' => 'Kepegawaian & GTK',
                'description' => 'Surat tugas guru/pegawai, pembagian tugas, cuti, mutasi, dan administrasi GTK.',
            ],
            [
                'code' => 'KU.00',
                'name' => 'Keuangan & BOS',
                'description' => 'Administrasi keuangan madrasah, BOS, komite, dan pertanggungjawaban anggaran.',
            ],
            [
                'code' => 'HM.00',
                'name' => 'Hubungan Masyarakat',
                'description' => 'Undangan wali murid, kerja sama instansi, pemberitahuan, dan surat edaran.',
            ],
            [
                'code' => 'OT.00',
                'name' => 'Organisasi & Tata Laksana',
                'description' => 'SK kepanitiaan, struktur organisasi, dan pedoman tata laksana madrasah.',
            ],
            [
                'code' => 'UM.00',
                'name' => 'Umum & Sarana Prasarana',
                'description' => 'Surat permohonan umum, peminjaman fasilitas, inventaris, dan kebutuhan operasional.',
            ],
        ];

        $classificationMap = [];
        foreach ($classifications as $item) {
            $record = LetterClassification::query()->firstOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'is_active' => true,
                ],
            );
            $classificationMap[$item['code']] = $record->id;
        }

        $templates = [
            [
                'code' => 'SK-AKTIF-SISWA',
                'name' => 'Surat Keterangan Aktif Belajar',
                'category' => 'keterangan_siswa',
                'classification_code' => 'PP.00',
                'subject_template' => 'Surat Keterangan Aktif Belajar — {{nama_siswa}}',
                'body_template' => '<p style="text-align:center;"><strong><u>SURAT KETERANGAN AKTIF BELAJAR</u></strong><br>Nomor: {{nomor_surat}}</p>'
                    .'<p>Yang bertanda tangan di bawah ini, Kepala {{nama_madrasah}} menerangkan dengan sesungguhnya bahwa:</p>'
                    .'<table style="width:100%; border-collapse:collapse; margin:8px 0;">'
                    .'<tr><td style="width:180px; padding:2px 0;">Nama Lengkap</td><td style="width:12px;">:</td><td><strong>{{nama_siswa}}</strong></td></tr>'
                    .'<tr><td style="padding:2px 0;">NISM / NISN</td><td>:</td><td>{{nism}} / {{nisn}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Tempat, Tanggal Lahir</td><td>:</td><td>{{ttl_siswa}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Jenis Kelamin</td><td>:</td><td>{{jenis_kelamin}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Kelas / Rombel</td><td>:</td><td>{{kelas_siswa}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Alamat</td><td>:</td><td>{{alamat_siswa}}</td></tr>'
                    .'</table>'
                    .'<p>Adalah benar-benar peserta didik aktif pada {{nama_madrasah}} Tahun Pelajaran {{tahun_ajaran}} Semester {{semester}}.</p>'
                    .'<p>Surat keterangan ini dibuat untuk keperluan: <strong>{{keperluan}}</strong>. Demikian surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya.</p>',
                'variables_json' => ['keperluan'],
                'is_service_available' => true,
                'target_role' => 'siswa',
            ],
            [
                'code' => 'SK-BAIK-SISWA',
                'name' => 'Surat Keterangan Berkelakuan Baik',
                'category' => 'keterangan_siswa',
                'classification_code' => 'PP.00',
                'subject_template' => 'Surat Keterangan Berkelakuan Baik — {{nama_siswa}}',
                'body_template' => '<p style="text-align:center;"><strong><u>SURAT KETERANGAN BERKELAKUAN BAIK</u></strong><br>Nomor: {{nomor_surat}}</p>'
                    .'<p>Yang bertanda tangan di bawah ini, Kepala {{nama_madrasah}} menerangkan bahwa:</p>'
                    .'<table style="width:100%; border-collapse:collapse; margin:8px 0;">'
                    .'<tr><td style="width:180px; padding:2px 0;">Nama Lengkap</td><td style="width:12px;">:</td><td><strong>{{nama_siswa}}</strong></td></tr>'
                    .'<tr><td style="padding:2px 0;">NISM / NISN</td><td>:</td><td>{{nism}} / {{nisn}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Tempat, Tanggal Lahir</td><td>:</td><td>{{ttl_siswa}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Kelas / Rombel</td><td>:</td><td>{{kelas_siswa}}</td></tr>'
                    .'</table>'
                    .'<p>Selama menjadi peserta didik di {{nama_madrasah}}, yang bersangkutan menunjukkan sikap, akhlak, dan perilaku yang <strong>baik</strong> serta tidak pernah terlibat pelanggaran tata tertib berat.</p>'
                    .'<p>Surat keterangan ini diberikan untuk keperluan: <strong>{{keperluan}}</strong>. Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>',
                'variables_json' => ['keperluan'],
                'is_service_available' => true,
                'target_role' => 'siswa',
            ],
            [
                'code' => 'SK-MUTASI-SISWA',
                'name' => 'Surat Keterangan Pindah / Mutasi Siswa',
                'category' => 'keterangan_siswa',
                'classification_code' => 'PP.00',
                'subject_template' => 'Surat Keterangan Pindah Madrasah — {{nama_siswa}}',
                'body_template' => '<p style="text-align:center;"><strong><u>SURAT KETERANGAN PINDAH / MUTASI</u></strong><br>Nomor: {{nomor_surat}}</p>'
                    .'<p>Yang bertanda tangan di bawah ini, Kepala {{nama_madrasah}} (NSM: {{nsm}} / NPSN: {{npsn}}) menerangkan bahwa:</p>'
                    .'<table style="width:100%; border-collapse:collapse; margin:8px 0;">'
                    .'<tr><td style="width:180px; padding:2px 0;">Nama Lengkap</td><td style="width:12px;">:</td><td><strong>{{nama_siswa}}</strong></td></tr>'
                    .'<tr><td style="padding:2px 0;">NISM / NISN</td><td>:</td><td>{{nism}} / {{nisn}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Tempat, Tanggal Lahir</td><td>:</td><td>{{ttl_siswa}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Kelas Terakhir</td><td>:</td><td>{{kelas_siswa}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Nama Orang Tua / Wali</td><td>:</td><td>{{nama_wali}}</td></tr>'
                    .'</table>'
                    .'<p>Telah mengajukan permohonan pindah/mutasi dengan alasan/keperluan: <strong>{{keperluan}}</strong>.</p>'
                    .'<p>Demikian surat keterangan pindah ini kami buat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.</p>',
                'variables_json' => ['keperluan'],
                'is_service_available' => true,
                'target_role' => 'siswa',
            ],
            [
                'code' => 'ST-GTK',
                'name' => 'Surat Tugas Guru / Pegawai',
                'category' => 'surat_tugas',
                'classification_code' => 'KP.00',
                'subject_template' => 'Surat Tugas — {{nama_guru}}',
                'body_template' => '<p style="text-align:center;"><strong><u>SURAT TUGAS</u></strong><br>Nomor: {{nomor_surat}}</p>'
                    .'<p>Kepala {{nama_madrasah}} dengan ini memberikan tugas kepada:</p>'
                    .'<table style="width:100%; border-collapse:collapse; margin:8px 0;">'
                    .'<tr><td style="width:180px; padding:2px 0;">Nama</td><td style="width:12px;">:</td><td><strong>{{nama_guru}}</strong></td></tr>'
                    .'<tr><td style="padding:2px 0;">NIP / NUPTK</td><td>:</td><td>{{nip_guru}} / {{nuptk_guru}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Jabatan</td><td>:</td><td>{{jabatan_guru}}</td></tr>'
                    .'</table>'
                    .'<p>Untuk melaksanakan tugas: <strong>{{keperluan}}</strong>.</p>'
                    .'<table style="width:100%; border-collapse:collapse; margin:8px 0;">'
                    .'<tr><td style="width:180px; padding:2px 0;">Hari / Tanggal</td><td style="width:12px;">:</td><td>{{hari_tanggal}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Tempat</td><td>:</td><td>{{tempat}}</td></tr>'
                    .'</table>'
                    .'<p>Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab dan melaporkan hasilnya setelah selesai bertugas.</p>',
                'variables_json' => ['keperluan', 'hari_tanggal', 'tempat'],
                'is_service_available' => true,
                'target_role' => 'staff',
            ],
            [
                'code' => 'UND-RAPAT',
                'name' => 'Surat Undangan Rapat / Kegiatan',
                'category' => 'undangan',
                'classification_code' => 'HM.00',
                'subject_template' => 'Undangan {{acara}}',
                'body_template' => '<p><em>Assalamu\'alaikum warahmatullahi wabarakatuh.</em></p>'
                    .'<p>Dengan hormat, mengharap kehadiran Bapak/Ibu/Saudara pada kegiatan <strong>{{acara}}</strong> yang insya Allah akan dilaksanakan pada:</p>'
                    .'<table style="width:100%; border-collapse:collapse; margin:8px 0;">'
                    .'<tr><td style="width:160px; padding:2px 0;">Hari, Tanggal</td><td style="width:12px;">:</td><td>{{hari_tanggal}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Waktu</td><td>:</td><td>{{waktu}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Tempat</td><td>:</td><td>{{tempat}}</td></tr>'
                    .'<tr><td style="padding:2px 0;">Keperluan / Agenda</td><td>:</td><td>{{keperluan}}</td></tr>'
                    .'</table>'
                    .'<p>Mengingat pentingnya acara tersebut, kami sangat mengharapkan kehadiran Bapak/Ibu/Saudara tepat pada waktunya. Atas perhatian dan kehadirannya kami ucapkan terima kasih.</p>'
                    .'<p><em>Wassalamu\'alaikum warahmatullahi wabarakatuh.</em></p>',
                'variables_json' => ['acara', 'hari_tanggal', 'waktu', 'tempat', 'keperluan'],
                'is_service_available' => false,
                'target_role' => 'staff',
            ],
            [
                'code' => 'EDR-UMUM',
                'name' => 'Surat Edaran / Pemberitahuan',
                'category' => 'edaran',
                'classification_code' => 'HM.00',
                'subject_template' => 'Pemberitahuan {{acara}}',
                'body_template' => '<p><em>Assalamu\'alaikum warahmatullahi wabarakatuh.</em></p>'
                    .'<p>Berdasarkan program kerja {{nama_madrasah}} Tahun Pelajaran {{tahun_ajaran}}, bersama ini kami sampaikan pemberitahuan terkait <strong>{{acara}}</strong> sebagai berikut:</p>'
                    .'<p>{{keperluan}}</p>'
                    .'<p>Demikian pemberitahuan ini kami sampaikan untuk menjadi perhatian dan dilaksanakan sebagaimana mestinya. Atas kerja samanya kami ucapkan terima kasih.</p>'
                    .'<p><em>Wassalamu\'alaikum warahmatullahi wabarakatuh.</em></p>',
                'variables_json' => ['acara', 'keperluan'],
                'is_service_available' => false,
                'target_role' => 'staff',
            ],
        ];

        foreach ($templates as $template) {
            LetterTemplate::query()->firstOrCreate(
                ['code' => $template['code']],
                [
                    'name' => $template['name'],
                    'category' => $template['category'],
                    'classification_id' => $classificationMap[$template['classification_code']] ?? null,
                    'subject_template' => $template['subject_template'],
                    'body_template' => $template['body_template'],
                    'variables_json' => $template['variables_json'],
                    'is_service_available' => $template['is_service_available'],
                    'target_role' => $template['target_role'],
                    'is_active' => true,
                ],
            );
        }

        if (SystemSetting::getValue('letter_number_format') === null) {
            SystemSetting::setValue('letter_number_format', '{seq}/{instansi}/{klasifikasi}/{bulan_romawi}/{tahun}');
        }

        if (SystemSetting::getValue('letter_sequence_padding') === null) {
            SystemSetting::setValue('letter_sequence_padding', '3');
        }
    }
}
