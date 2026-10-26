<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Surat Tugas Rekognisi</title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            line-height: 1.5;
            font-size: 12pt;
        }

        .center {
            text-align: center;
        }

        .header-logo {
            width: 80px;
            float: left;
            margin-right: 20px;
        }
    </style>
</head>

<body>
    <div style="display: flex; align-items: center; margin-bottom: 10px;">
        <img src="{{ public_path('assets/images/logo-yarsi.jpg') }}"
            style="width: 200px; height: auto; margin-right: 20px;">
    </div>


    <div style="text-align: center; margin-top: 10px; margin-bottom: 10px;">
        <div style="font-size: 16pt; font-weight: bold; text-transform: uppercase; text-decoration: underline;">
            SURAT TUGAS
        </div>
        <div style="font-size: 12pt; margin-top: 5px;">
            <strong>No :</strong> <strong>0030/FTI/ST KP.40.02/V/2025</strong>
        </div>
    </div>


    <br>

    <div>

        <p>Rektorat Universitas YARSI, dengan ini menugaskan:</p>

        <table>
            <tr>
                <td>Nama</td>
                <td>: {{ $data['nama'] }}</td>
            </tr>
            <tr>
                <td>NIP</td>
                <td>: {{ $data['nip'] }}</td>
            </tr>
            <tr>
                <td>Jabatan</td>
                <td>: {{ $data['jabatan'] }}</td>
            </tr>
            <tr>
                <td>Unit Kerja</td>
                <td>: {{ $data['unit_kerja'] }}</td>
            </tr>
        </table>

        <p>Untuk melaksanakan kegiatan sebagai berikut:</p>
        <p>{{ $data['acara'] }}</p>

        <p>Bertempat di: <strong>{{ $data['tempat'] }}</strong></p>

        <p>Waktu Pelaksanaan: {{ \Carbon\Carbon::parse($data['tanggalMulai'])->translatedFormat('d F Y') }}
            s.d {{ \Carbon\Carbon::parse($data['tanggalAkhir'])->translatedFormat('d F Y') }}</p>

        <p>Demikian surat ini diberikan untuk dipergunakan dan dilaksanakan sebaik-baiknya.</p>

        <br><br>
        <div style="text-align: right;">
            Jakarta, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
            <strong>DEKAN,<br>FAKULTAS TEKNOLOGI INFORMASI</strong><br><br><br><br><br>
            <strong>Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.</strong>
        </div>


        <br><br><br>
        <div style="text-align: center; font-size: 10pt; color: green;">
            <em><strong>Smart Campus That You Can Rely On</strong></em><br>
            <span style="color: black;">
                Jl. Letjend. Suprapto, Cempaka Putih, Jakarta 10510<br>
                Telp./Fax. 62.21-4269301 atau 62.21-4206674 (Hunting) Ext. 5005<br>
                <a href="https://www.yarsi.ac.id" style="color: black;">www.yarsi.ac.id</a>
            </span>
        </div>
</body>

</html>
