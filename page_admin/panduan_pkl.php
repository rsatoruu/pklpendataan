<?php
session_start();

// Cek apakah user sudah login sebagai siswa
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'siswa') {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan PKL - Siswa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fb;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #4361ee 0%, #3f37c9 100%);
            color: white;
            padding: 30px;
            border-radius: 10px 10px 0 0;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .content-container {
            background: white;
            padding: 30px;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .btn-back {
            background-color: #e9ecef;
            color: #495057;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            padding: 10px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        
        .btn-back:hover {
            background-color: #dee2e6;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section-title {
            font-size: 22px;
            color: #4361ee;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .step {
            display: flex;
            margin-bottom: 25px;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #4361ee;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            background-color: #4361ee;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: bold;
            margin-right: 20px;
            flex-shrink: 0;
        }
        
        .step-content h4 {
            color: #333;
            margin-bottom: 8px;
            font-size: 18px;
        }
        
        .step-content p {
            color: #666;
            margin-bottom: 5px;
        }
        
        .faq-item {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #7209b7;
        }
        
        .faq-question {
            color: #333;
            margin-bottom: 8px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .faq-answer {
            color: #666;
            padding-left: 26px;
        }
        
        .contact-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .contact-card {
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #e9ecef;
        }
        
        .contact-icon {
            font-size: 24px;
            color: #4361ee;
            margin-bottom: 10px;
        }
        
        .download-section {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            background-color: #e8f5e9;
            border-radius: 8px;
            border: 1px solid #c8e6c9;
        }
        
        .btn-download {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background-color: #4361ee;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 15px;
            font-weight: 500;
        }
        
        .btn-download:hover {
            background-color: #3a56d4;
        }
        
        @media (max-width: 768px) {
            .step {
                flex-direction: column;
            }
            
            .step-number {
                margin-bottom: 10px;
                margin-right: 0;
            }
            
            .contact-info {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="../dashboard_siswa.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        
        <div class="header">
            <h1><i class="fas fa-book-open"></i> Panduan PKL</h1>
            <p>Petunjuk lengkap untuk proses Praktek Kerja Lapangan</p>
        </div>
        
        <div class="content-container">
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-list-ol"></i> Langkah-langkah Pengajuan PKL
                </h2>
                
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h4>Login ke Sistem</h4>
                        <p>Masuk ke sistem menggunakan NIS dan tanggal lahir Anda.</p>
                        <p>Pastikan data yang digunakan sesuai dengan data sekolah.</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h4>Ajukan Tempat PKL</h4>
                        <p>Klik menu "Ajukan PKL" dan isi formulir pengajuan dengan lengkap.</p>
                        <p>Isi data perusahaan, pembimbing industri, dan upload bukti pengajuan.</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h4>Tunggu Persetujuan Admin</h4>
                        <p>Admin akan meninjau pengajuan Anda dalam 1-3 hari kerja.</p>
                        <p>Pantau status pengajuan melalui dashboard.</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">4</div>
                    <div class="step-content">
                        <h4>Mulai PKL</h4>
                        <p>Setelah disetujui, Anda akan mendapatkan akses ke dashboard PKL.</p>
                        <p>Ikuti jadwal dan petunjuk dari pembimbing industri dan guru pembimbing.</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">5</div>
                    <div class="step-content">
                        <h4>Monitoring dan Laporan</h4>
                        <p>Isi jurnal harian dan laporan perkembangan PKL secara rutin.</p>
                        <p>Pantau nilai dan feedback dari pembimbing melalui dashboard.</p>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-question-circle"></i> FAQ (Pertanyaan Umum)
                </h2>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <i class="fas fa-question"></i>
                        Q: Berapa lama proses persetujuan pengajuan PKL?
                    </div>
                    <div class="faq-answer">
                        A: Proses persetujuan biasanya memakan waktu 1-3 hari kerja. Pastikan Anda mengisi data dengan lengkap dan benar untuk mempercepat proses.
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <i class="fas fa-question"></i>
                        Q: Apa yang harus dilakukan jika pengajuan ditolak?
                    </div>
                    <div class="faq-answer">
                        A: Jika pengajuan ditolak, Anda dapat mengajukan ulang dengan memperbaiki data yang kurang lengkap atau mengajukan ke perusahaan lain. Pastikan bukti pengajuan valid dan jelas.
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <i class="fas fa-question"></i>
                        Q: Bagaimana cara mengubah data pengajuan yang sudah dikirim?
                    </div>
                    <div class="faq-answer">
                        A: Jika pengajuan masih dalam status "pending", Anda dapat menghubungi admin melalui kontak yang tersedia untuk meminta perubahan. Jika sudah disetujui, perubahan harus melalui proses khusus.
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <i class="fas fa-question"></i>
                        Q: Apa saja dokumen yang diperlukan untuk pengajuan PKL?
                    </div>
                    <div class="faq-answer">
                        A: Dokumen yang diperlukan antara lain: Surat permohonan PKL, Proposal PKL, Fotokopi KTP, Pas foto, dan surat penerimaan dari perusahaan (jika ada).
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <i class="fas fa-question"></i>
                        Q: Bagaimana jika saya ingin mengganti perusahaan selama PKL berlangsung?
                    </div>
                    <div class="faq-answer">
                        A: Penggantian perusahaan selama PKL berlangsung harus melalui persetujuan dari guru pembimbing dan admin. Hubungi guru pembimbing terlebih dahulu untuk konsultasi.
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-phone-alt"></i> Kontak dan Bantuan
                </h2>
                
                <div class="contact-info">
                    <div class="contact-card">
                        <div class="contact-icon">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <h4>Guru Pembimbing</h4>
                        <p>Hubungi guru pembimbing untuk konsultasi akademik dan teknis PKL.</p>
                        <p><strong>Email:</strong> guru@pkl.sch.id</p>
                    </div>
                    
                    <div class="contact-card">
                        <div class="contact-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h4>Admin Sistem</h4>
                        <p>Hubungi admin untuk masalah teknis sistem dan administrasi.</p>
                        <p><strong>Email:</strong> admin@pkl.sch.id</p>
                        <p><strong>Telp:</strong> (021) 1234-5678</p>
                    </div>
                    
                    <div class="contact-card">
                        <div class="contact-icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <h4>Bagian PKL Sekolah</h4>
                        <p>Kunjungi ruang PKL untuk konsultasi langsung.</p>
                        <p><strong>Lokasi:</strong> Ruang PKL Lt. 2</p>
                        <p><strong>Jam:</strong> 08:00 - 15:00 WIB</p>
                    </div>
                </div>
            </div>
            
            <div class="download-section">
                <h3><i class="fas fa-download"></i> Download Dokumen</h3>
                <p>Unduh template dan dokumen pendukung PKL:</p>
                
                <div style="display: flex; gap: 10px; justify-content: center; margin-top: 15px; flex-wrap: wrap;">
                    <a href="#" class="btn-download">
                        <i class="fas fa-file-pdf"></i> Template Proposal PKL
                    </a>
                    <a href="#" class="btn-download">
                        <i class="fas fa-file-word"></i> Template Laporan PKL
                    </a>
                    <a href="#" class="btn-download">
                        <i class="fas fa-file-excel"></i> Jurnal Harian PKL
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-scroll untuk FAQ
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', function() {
                const answer = this.nextElementSibling;
                answer.style.display = answer.style.display === 'block' ? 'none' : 'block';
            });
        });
        
        // Set semua jawaban FAQ tertutup awalnya
        document.querySelectorAll('.faq-answer').forEach(answer => {
            answer.style.display = 'none';
        });
    </script>
</body>
</html>