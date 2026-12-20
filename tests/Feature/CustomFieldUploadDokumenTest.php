<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\DynamicRekognisiFile;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\User;
use App\Services\DynamicCustomFieldFileService;
use App\Services\DynamicRekognisiFileService;
use App\Services\DynamicRekognisiSubmissionService;
use Database\Seeders\PublikasiFormSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class CustomFieldUploadDokumenTest extends TestCase
{
    use RefreshDatabase;

    private array $tempPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->tempPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->tempPaths = [];
        parent::tearDown();
    }

    private function createSuperAdmin(): User
    {
        $user = new User();
        $user->id = 2;
        $user->email = 'superadmin.m2@yarsi.ac.id';
        $user->password = Hash::make('TestPass123!');
        $user->role = 'admin';
        $user->auth_provider = 'local';
        $user->can_access_super_admin = true;
        $user->save();

        Admin::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Admin FTI Utama',
            'email' => $user->email,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'telepon' => '081234567890',
        ]);

        return $user;
    }

    private function createDosen(string $email, string $nama): array
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => 'dosen',
            'auth_provider' => 'local',
            'can_access_super_admin' => false,
        ]);

        $dosen = Dosen::forceCreate([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'nip' => (string) random_int(1000000000, 9999999999),
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
        ]);

        return [$user, $dosen];
    }

    private function createAdminFti(string $email = 'adminfti.m2@yarsi.ac.id'): User
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => 'admin',
            'auth_provider' => 'local',
            'can_access_super_admin' => false,
        ]);

        Admin::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Admin FTI Verifikator',
            'email' => $email,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'telepon' => '081234567891',
        ]);

        return $user;
    }

    private function createDynamicCategory(string $slug, string $name): FormDefinition
    {
        $def = new FormDefinition();
        $def->forceFill([
            'slug' => $slug,
            'name' => $name,
            'category' => 'dynamic',
            'description' => 'Kategori dinamis ' . $name,
            'icon' => 'award',
            'accent_color' => '#006A71',
            'sort_order' => 25,
            'show_in_dropdown' => true,
            'is_system' => false,
            'is_active' => true,
            'archived_at' => null,
            'schema_version' => 1,
        ]);
        $def->save();

        return $def;
    }

    /**
     * Bangun arsip ZIP valid (stored / method 0) murni PHP agar test berjalan baik dengan maupun tanpa ext-zip.
     *
     * @param  array<string, string>  $entries
     */
    private function buildPurePhpZip(string $destPath, array $entries): void
    {
        $localData = '';
        $centralDir = '';
        $count = 0;

        foreach ($entries as $name => $content) {
            $crc = crc32($content);
            $len = strlen($content);
            $nameLen = strlen($name);
            $offset = strlen($localData);

            $localData .= "PK\x03\x04"
                . pack('vvvvvVVVvv', 20, 0, 0, 0, 0, $crc, $len, $len, $nameLen, 0)
                . $name
                . $content;

            $centralDir .= "PK\x01\x02"
                . pack('vvvvvvVVVvvvvvVV', 20, 20, 0, 0, 0, 0, $crc, $len, $len, $nameLen, 0, 0, 0, 0, 0, $offset)
                . $name;

            $count++;
        }

        $cdOffset = strlen($localData);
        $cdSize = strlen($centralDir);
        $eocd = "PK\x05\x06" . pack('vvvvVVv', 0, 0, $count, $count, $cdSize, $cdOffset, 0);

        file_put_contents($destPath, $localData . $centralDir . $eocd);
    }

    /**
     * Buat file nyata dengan magic bytes / struktur OOXML valid untuk uji finfo & ZipArchive/ZIP parser.
     */
    private function makeValidUploadedFile(string $ext, string $namePrefix = 'dokumen', int $extraPaddingBytes = 0): UploadedFile
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'm2test_');
        $this->tempPaths[] = $tmpPath;
        $ext = strtolower($ext);

        if (in_array($ext, ['docx', 'xlsx', 'pptx'], true)) {
            $zipPath = $tmpPath . '.' . $ext;
            $this->tempPaths[] = $zipPath;
            $coreEntry = match ($ext) {
                'docx' => 'word/document.xml',
                'xlsx' => 'xl/workbook.xml',
                'pptx' => 'ppt/presentation.xml',
            };
            $entries = [
                '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>',
                $coreEntry => '<root>Universitas YARSI</root>',
            ];
            if ($extraPaddingBytes > 0) {
                $entries['padding.bin'] = str_repeat('B', $extraPaddingBytes);
            }
            $this->buildPurePhpZip($zipPath, $entries);
            $tmpPath = $zipPath;
        } else {
            $bytes = match ($ext) {
                'pdf' => "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n",
                'jpg', 'jpeg' => "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9",
                'png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true),
                'webp' => "RIFF\x1A\x00\x00\x00WEBPVP8 \x0E\x00\x00\x00\x30\x01\x00\x9D\x01\x2A\x01\x00\x01\x00\x00\x00\x00\x00",
                'doc' => "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" . str_repeat("\x00", 64) . "W\x00o\x00r\x00d\x00D\x00o\x00c\x00u\x00m\x00e\x00n\x00t\x00" . str_repeat("\x00", 256),
                'xls' => "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" . str_repeat("\x00", 64) . "W\x00o\x00r\x00k\x00b\x00o\x00o\x00k\x00" . str_repeat("\x00", 256),
                'ppt' => "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" . str_repeat("\x00", 64) . "P\x00o\x00w\x00e\x00r\x00P\x00o\x00i\x00n\x00t\x00 \x00D\x00o\x00c\x00u\x00m\x00e\x00n\x00t\x00" . str_repeat("\x00", 256),
                default => "plain text content",
            };
            if ($extraPaddingBytes > 0) {
                $bytes .= str_repeat('A', $extraPaddingBytes);
            }
            file_put_contents($tmpPath, $bytes);
        }

        $mime = DynamicCustomFieldFileService::EXTENSION_TO_CANONICAL_MIME[$ext] ?? 'application/octet-stream';

        return new UploadedFile($tmpPath, $namePrefix . '.' . $ext, $mime, null, true);
    }

    private function makePlainZipDisguisedAs(string $fakeExt): UploadedFile
    {
        $zipPath = tempnam(sys_get_temp_dir(), 'm2zip_') . '.' . $fakeExt;
        $this->tempPaths[] = $zipPath;

        $this->buildPurePhpZip($zipPath, [
            'readme.txt' => 'Ini file ZIP biasa, bukan OOXML.',
        ]);

        return new UploadedFile($zipPath, 'palsu.' . $fakeExt, 'application/zip', null, true);
    }

    private function makeFakeSignatureFile(string $fakeExt, string $content = '<?php echo "hack"; ?>'): UploadedFile
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'm2fake_');
        $this->tempPaths[] = $tmpPath;
        file_put_contents($tmpPath, $content);

        return new UploadedFile($tmpPath, 'palsu.' . $fakeExt, 'application/pdf', null, true);
    }

    public function test_super_admin_can_configure_upload_dokumen_only_for_dynamic_and_blocked_for_legacy(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $this->seed(PublikasiFormSeeder::class);

        $publikasiDef = FormDefinition::where('slug', 'publikasi')->firstOrFail();
        $legacySection = FormSection::where('form_definition_id', $publikasiDef->id)->firstOrFail();

        // 1. Kategori Legacy TIDAK boleh menampilkan opsi field_type = 'file' pada Form Builder maupun menerimanya di backend
        $legacyBuilderRes = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.publikasi'))
            ->assertStatus(200);

        $legacyHtml = $legacyBuilderRes->getContent();
        $this->assertMatchesRegularExpression('/<select[^>]*id="fType"[^>]*>.*?<\/select>/s', $legacyHtml);
        preg_match('/<select[^>]*id="fType"[^>]*>(.*?)<\/select>/s', $legacyHtml, $selectMatch);
        $this->assertStringNotContainsString('value="file"', $selectMatch[1] ?? '');
        $this->assertStringNotContainsString('Upload Dokumen', $selectMatch[1] ?? '');

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.publikasi.fields.store'), [
                'category' => 'publikasi',
                'form_section_id' => $legacySection->id,
                'label' => 'Lampiran Terlarang',
                'field_type' => 'file',
                'file_allowed_extensions' => ['pdf'],
                'file_max_size_mb' => 5,
                'file_max_files' => 1,
            ])
            ->assertSessionHasErrors(['field_type']);

        // 2. Kategori Dynamic menampilkan opsi Upload Dokumen dan menerima konfigurasi lengkap 11 format
        $dynCat = $this->createDynamicCategory('hibah-riset', 'Hibah Riset');
        $dynSec = FormSection::create([
            'form_definition_id' => $dynCat->id,
            'slug' => 'berkas-hibah',
            'title' => 'Berkas Hibah',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.category', ['category' => $dynCat->slug]))
            ->assertStatus(200)
            ->assertSee('Upload Dokumen');

        // Validasi menolak format terlarang (zip), ukuran > 10 MB, jumlah > 10 file
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.fields.store', ['category' => $dynCat->slug]), [
                'form_section_id' => $dynSec->id,
                'label' => 'Dokumen Invalid',
                'field_type' => 'file',
                'file_allowed_extensions' => ['pdf', 'zip'],
                'file_max_size_mb' => 5,
                'file_max_files' => 1,
            ])
            ->assertSessionHasErrors(['file_allowed_extensions']);

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.fields.store', ['category' => $dynCat->slug]), [
                'form_section_id' => $dynSec->id,
                'label' => 'Dokumen Terlalu Besar',
                'field_type' => 'file',
                'file_allowed_extensions' => ['pdf'],
                'file_max_size_mb' => 11,
                'file_max_files' => 1,
            ])
            ->assertSessionHasErrors(['file_max_size_mb']);

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.fields.store', ['category' => $dynCat->slug]), [
                'form_section_id' => $dynSec->id,
                'label' => 'Dokumen Terlalu Banyak',
                'field_type' => 'file',
                'file_allowed_extensions' => ['pdf'],
                'file_max_size_mb' => 5,
                'file_max_files' => 11,
            ])
            ->assertSessionHasErrors(['file_max_files']);

        // Simpan konfigurasi valid
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.fields.store', ['category' => $dynCat->slug]), [
                'form_section_id' => $dynSec->id,
                'label' => 'Proposal dan Lampiran',
                'field_type' => 'file',
                'file_allowed_extensions' => DynamicCustomFieldFileService::SUPPORTED_EXTENSIONS,
                'file_max_size_mb' => 5,
                'file_max_files' => 3,
                'is_required' => 1,
                'is_visible' => 1,
                'is_active' => 1,
                'sort_order' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $field = FormField::where('form_definition_id', $dynCat->id)
            ->where('label', 'Proposal dan Lampiran')
            ->firstOrFail();

        $this->assertSame('file', $field->field_type);
        $this->assertSame(DynamicCustomFieldFileService::SUPPORTED_EXTENSIONS, $field->options['allowed_extensions']);
        $this->assertSame(5, $field->options['max_size_mb']);
        $this->assertSame(3, $field->options['max_files']);
    }

    public function test_all_11_supported_formats_pass_and_invalid_formats_fake_mime_invalid_ooxml_size_and_count_fail(): void
    {
        Storage::fake('local');
        [$dosenUser, $dosen] = $this->createDosen('dosen.formats@yarsi.ac.id', 'Dr. Format Uji');

        $cat = $this->createDynamicCategory('uji-format-11', 'Uji Format 11');
        $sec = FormSection::create([
            'form_definition_id' => $cat->id,
            'slug' => 'bagian-file',
            'title' => 'Bagian File',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'dok_wajib',
            'label' => 'Dokumen Wajib',
            'field_type' => 'file',
            'options' => [
                'allowed_extensions' => DynamicCustomFieldFileService::SUPPORTED_EXTENSIONS,
                'max_size_mb' => 1,
                'max_files' => 2,
            ],
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'dok_opsional',
            'label' => 'Dokumen Opsional',
            'field_type' => 'file',
            'options' => [
                'allowed_extensions' => ['pdf'],
                'max_size_mb' => 5,
                'max_files' => 1,
            ],
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        // 1. Required kosong -> ditolak
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
            ])
            ->assertSessionHasErrors(['custom_field_files.dok_wajib']);

        // 2. Format ditolak (ZIP / RAR / PHP) dan format yang tidak diizinkan pada field opsional (PNG di field khusus PDF)
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_field_files' => [
                    'dok_wajib' => [$this->makePlainZipDisguisedAs('zip')],
                ],
            ])
            ->assertSessionHasErrors(['custom_field_files.dok_wajib']);

        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_field_files' => [
                    'dok_wajib' => [$this->makeValidUploadedFile('pdf')],
                    'dok_opsional' => [$this->makeValidUploadedFile('png')],
                ],
            ])
            ->assertSessionHasErrors(['custom_field_files.dok_opsional']);

        // 3. MIME & signature palsu (script PHP dinamai .pdf, teks biasa dinamai .webp / .doc)
        foreach (['pdf', 'png', 'jpg', 'webp', 'doc'] as $ext) {
            $this->actingAs($dosenUser)
                ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                    'custom_fields_present' => '1',
                    'custom_field_files' => [
                        'dok_wajib' => [$this->makeFakeSignatureFile($ext)],
                    ],
                ])
                ->assertSessionHasErrors(['custom_field_files.dok_wajib']);
        }

        // 4. Struktur OOXML tidak valid (file ZIP biasa dinamai .docx, .xlsx, .pptx) -> WAJIB ditolak
        foreach (['docx', 'xlsx', 'pptx'] as $ooxmlExt) {
            $this->actingAs($dosenUser)
                ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                    'custom_fields_present' => '1',
                    'custom_field_files' => [
                        'dok_wajib' => [$this->makePlainZipDisguisedAs($ooxmlExt)],
                    ],
                ])
                ->assertSessionHasErrors(['custom_field_files.dok_wajib']);
        }

        // 5. Ukuran melebihi batas (max_size_mb = 1 MB -> kirim 1.1 MB)
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_field_files' => [
                    'dok_wajib' => [$this->makeValidUploadedFile('pdf', 'besar', 1_150_000)],
                ],
            ])
            ->assertSessionHasErrors(['custom_field_files.dok_wajib']);

        // 6. Jumlah file melebihi batas (max_files = 2 -> kirim 3 file)
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_field_files' => [
                    'dok_wajib' => [
                        $this->makeValidUploadedFile('pdf', 'f1'),
                        $this->makeValidUploadedFile('png', 'f2'),
                        $this->makeValidUploadedFile('jpg', 'f3'),
                    ],
                ],
            ])
            ->assertSessionHasErrors(['custom_field_files.dok_wajib']);

        // 7. Seluruh 11 format valid diterima & disimpan pada private storage dengan nama internal aman (UUID)
        foreach (DynamicCustomFieldFileService::SUPPORTED_EXTENSIONS as $validExt) {
            $this->actingAs($dosenUser)
                ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                    'custom_fields_present' => '1',
                    'custom_field_files' => [
                        'dok_wajib' => [$this->makeValidUploadedFile($validExt, 'valid_' . $validExt)],
                    ],
                ])
                ->assertSessionHasNoErrors()
                ->assertRedirect();
        }

        $this->assertSame(11, DynamicRekognisiSubmission::where('form_definition_id', $cat->id)->count());
        $this->assertSame(11, DynamicRekognisiFile::whereNotNull('form_field_id')->count());
    }

    public function test_lifecycle_upload_edit_replace_failed_replace_preserves_old_file_and_resubmit(): void
    {
        Storage::fake('local');
        [$dosenUser] = $this->createDosen('dosen.lifecycle@yarsi.ac.id', 'Dr. Lifecycle M2');
        $adminFti = $this->createAdminFti('adminfti.lifecycle@yarsi.ac.id');

        $cat = $this->createDynamicCategory('sertifikat-kompetensi', 'Sertifikat Kompetensi');
        $sec = FormSection::create([
            'form_definition_id' => $cat->id,
            'slug' => 'dokumen-utama',
            'title' => 'Dokumen Utama',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $fileField = FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'berkas_sertifikat',
            'label' => 'Berkas Sertifikat',
            'field_type' => 'file',
            'options' => [
                'allowed_extensions' => ['pdf', 'docx'],
                'max_size_mb' => 5,
                'max_files' => 1,
            ],
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // 1. Upload pertama
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_field_files' => [
                    'berkas_sertifikat' => [$this->makeValidUploadedFile('pdf', 'sertifikat_awal')],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $submission = DynamicRekognisiSubmission::where('form_definition_id', $cat->id)->firstOrFail();
        $firstFile = DynamicRekognisiFile::where('submission_id', $submission->id)
            ->where('form_field_id', $fileField->id)
            ->firstOrFail();

        Storage::disk('local')->assertExists($firstFile->file_path);
        $this->assertStringNotContainsString('sertifikat_awal', $firstFile->file_path);
        $this->assertTrue($fileField->hasHistoricalValues());

        // 2. Detail & Edit menampilkan dokumen terunggah
        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $submission->id]))
            ->assertStatus(200)
            ->assertSee('sertifikat_awal.pdf')
            ->assertSee('Pratinjau')
            ->assertSee('Unduh');

        // 3. Kegagalan validasi saat upload pengganti -> file lama HARUS tetap utuh
        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $submission->id]), [
                'custom_fields_present' => '1',
                'custom_field_files' => [
                    'berkas_sertifikat' => [$this->makeFakeSignatureFile('pdf')],
                ],
            ])
            ->assertSessionHasErrors(['custom_field_files.berkas_sertifikat']);

        $this->assertNull($firstFile->fresh()->deleted_at);
        Storage::disk('local')->assertExists($firstFile->file_path);

        // 4. Kegagalan DB saat upload pengganti -> file lama tetap utuh & 0 file yatim di storage
        $filesBeforeFailure = Storage::disk('local')->allFiles();
        $failingService = new class(app(DynamicRekognisiSubmissionService::class)) extends DynamicCustomFieldFileService {
            protected function storeFieldFileRecord(
                DynamicRekognisiSubmission $submission,
                FormField $field,
                User $actor,
                array $payload
            ): DynamicRekognisiFile {
                throw new RuntimeException('Simulasi kegagalan DB saat simpan pengganti.');
            }
        };

        $req = \Illuminate\Http\Request::create('/test-replace', 'PUT', [], [], [
            'custom_field_files' => [
                'berkas_sertifikat' => [$this->makeValidUploadedFile('docx', 'pengganti_gagal')],
            ],
        ]);
        $activeFields = app(DynamicRekognisiSubmissionService::class)->getActiveVisibleFields($cat);
        $prepared = $failingService->validateAllFileFields($req, $activeFields, $submission, []);

        $threw = false;
        try {
            $failingService->persistPreparedFileFields($cat, $submission, $dosenUser, $prepared);
        } catch (RuntimeException $e) {
            $threw = true;
        }

        $this->assertTrue($threw);
        $this->assertNull($firstFile->fresh()->deleted_at);
        $this->assertSame($filesBeforeFailure, Storage::disk('local')->allFiles());

        // 5. Penggantian file valid (PDF -> DOCX) berhasil & file lama di-soft-delete
        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $submission->id]), [
                'custom_fields_present' => '1',
                'custom_field_files' => [
                    'berkas_sertifikat' => [$this->makeValidUploadedFile('docx', 'sertifikat_revisi')],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertNotNull($firstFile->fresh()->deleted_at);
        $secondFile = DynamicRekognisiFile::where('submission_id', $submission->id)
            ->where('form_field_id', $fileField->id)
            ->firstOrFail();
        $this->assertSame('sertifikat_revisi.docx', $secondFile->nama_file);

        // 6. Workflow: Ajukan -> Ditolak Admin FTI -> Edit -> Ajukan Ulang tetap menjaga dokumen
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $submission->id]))
            ->assertRedirect();

        $this->actingAs($adminFti)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $submission->id]), [
                'alasan_penolakan' => 'Mohon unggah versi PDF final.',
            ])
            ->assertRedirect();

        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $submission->id]), [
                'custom_fields_present' => '1',
                'custom_field_files' => [
                    'berkas_sertifikat' => [$this->makeValidUploadedFile('pdf', 'sertifikat_final')],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $submission->id]))
            ->assertRedirect();

        $submission->refresh();
        $this->assertSame('Diajukan', $submission->status);
        $finalFile = DynamicRekognisiFile::where('submission_id', $submission->id)
            ->where('form_field_id', $fileField->id)
            ->firstOrFail();
        $this->assertSame('sertifikat_final.pdf', $finalFile->nama_file);
    }

    public function test_preview_download_authorization_idor_and_strict_isolation_with_4b6_evidence(): void
    {
        Storage::fake('local');
        [$dosenA] = $this->createDosen('dosen.a.m2@yarsi.ac.id', 'Dr. Pemilik A');
        [$dosenB] = $this->createDosen('dosen.b.m2@yarsi.ac.id', 'Dr. Orang Lain B');

        $cat = $this->createDynamicCategory('isolasi-dokumen', 'Isolasi Dokumen');
        $sec = FormSection::create([
            'form_definition_id' => $cat->id,
            'slug' => 'bagian-iso',
            'title' => 'Bagian Isolasi',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $field1 = FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'dok_pdf',
            'label' => 'Dokumen PDF',
            'field_type' => 'file',
            'options' => [
                'allowed_extensions' => ['pdf', 'webp'],
                'max_size_mb' => 5,
                'max_files' => 2,
            ],
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $field2 = FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'dok_office',
            'label' => 'Dokumen Office',
            'field_type' => 'file',
            'options' => [
                'allowed_extensions' => ['docx', 'xlsx', 'pptx'],
                'max_size_mb' => 5,
                'max_files' => 2,
            ],
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        // Buat Submission A (punya 1 PDF di field1 & 1 DOCX di field2) dan Submission B
        $this->actingAs($dosenA)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_field_files' => [
                    'dok_pdf' => [$this->makeValidUploadedFile('pdf', 'laporan_a')],
                    'dok_office' => [$this->makeValidUploadedFile('docx', 'naskah_a')],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($dosenB)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_field_files' => [
                    'dok_pdf' => [$this->makeValidUploadedFile('webp', 'gambar_b')],
                ],
            ])
            ->assertSessionHasNoErrors();

        $subA = DynamicRekognisiSubmission::where('created_by', $dosenA->id)->firstOrFail();
        $subB = DynamicRekognisiSubmission::where('created_by', $dosenB->id)->firstOrFail();

        $pdfFileA = DynamicRekognisiFile::where('submission_id', $subA->id)->where('form_field_id', $field1->id)->firstOrFail();
        $docxFileA = DynamicRekognisiFile::where('submission_id', $subA->id)->where('form_field_id', $field2->id)->firstOrFail();
        $webpFileB = DynamicRekognisiFile::where('submission_id', $subB->id)->where('form_field_id', $field1->id)->firstOrFail();

        // 1. Preview PDF & WEBP -> 200 inline + X-Content-Type-Options: nosniff
        $this->actingAs($dosenA)
            ->get(route('dynamic-rekognisi.field-files.preview', [
                'slug' => $cat->slug,
                'submission' => $subA->id,
                'field' => $field1->id,
                'file' => $pdfFileA->id,
            ]))
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($dosenB)
            ->get(route('dynamic-rekognisi.field-files.preview', [
                'slug' => $cat->slug,
                'submission' => $subB->id,
                'field' => $field1->id,
                'file' => $webpFileB->id,
            ]))
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Type', 'image/webp');

        // 2. Preview Office (DOCX) -> 415; Download Office (DOCX) -> 200 attachment + nosniff
        $this->actingAs($dosenA)
            ->get(route('dynamic-rekognisi.field-files.preview', [
                'slug' => $cat->slug,
                'submission' => $subA->id,
                'field' => $field2->id,
                'file' => $docxFileA->id,
            ]))
            ->assertStatus(415);

        $this->actingAs($dosenA)
            ->get(route('dynamic-rekognisi.field-files.download', [
                'slug' => $cat->slug,
                'submission' => $subA->id,
                'field' => $field2->id,
                'file' => $docxFileA->id,
            ]))
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // 3. Unauthorized access (Dosen B akses file milik Submission A) -> 403
        $this->actingAs($dosenB)
            ->get(route('dynamic-rekognisi.field-files.preview', [
                'slug' => $cat->slug,
                'submission' => $subA->id,
                'field' => $field1->id,
                'file' => $pdfFileA->id,
            ]))
            ->assertStatus(403);

        $this->actingAs($dosenB)
            ->delete(route('dynamic-rekognisi.field-files.destroy', [
                'slug' => $cat->slug,
                'submission' => $subA->id,
                'field' => $field1->id,
                'file' => $pdfFileA->id,
            ]))
            ->assertStatus(403);

        // 4. Anti-IDOR lintas submission (Dosen A pakai subA + file milik subB) -> 404
        $this->actingAs($dosenA)
            ->get(route('dynamic-rekognisi.field-files.download', [
                'slug' => $cat->slug,
                'submission' => $subA->id,
                'field' => $field1->id,
                'file' => $webpFileB->id,
            ]))
            ->assertStatus(404);

        // 5. Anti-IDOR lintas field (Dosen A pakai field2 + file milik field1) -> 404
        $this->actingAs($dosenA)
            ->get(route('dynamic-rekognisi.field-files.download', [
                'slug' => $cat->slug,
                'submission' => $subA->id,
                'field' => $field2->id,
                'file' => $pdfFileA->id,
            ]))
            ->assertStatus(404);

        // 6. Isolasi ketat dengan Lampiran Bukti Umum 4B.6 (form_field_id IS NULL):
        //    - File custom field TIDAK muncul di getActiveFiles() 4B.6
        //    - File custom field TIDAK bisa diakses atau dihapus melalui route 4B.6
        $evidenceService = app(DynamicRekognisiFileService::class);
        $this->assertCount(0, $evidenceService->getActiveFiles($subA));

        $this->actingAs($dosenA)
            ->get(route('dynamic-rekognisi.files.download', [
                'slug' => $cat->slug,
                'submission' => $subA->id,
                'file' => $pdfFileA->id,
            ]))
            ->assertStatus(404);

        $this->actingAs($dosenA)
            ->delete(route('dynamic-rekognisi.files.destroy', [
                'slug' => $cat->slug,
                'submission' => $subA->id,
                'file' => $pdfFileA->id,
            ]))
            ->assertStatus(404);

        // Upload 1 file bukti umum 4B.6 -> tidak bisa diakses via route custom field & tidak masuk custom field
        $this->actingAs($dosenA)
            ->post(route('dynamic-rekognisi.files.store', ['slug' => $cat->slug, 'submission' => $subA->id]), [
                'files' => [$this->makeValidUploadedFile('pdf', 'bukti_umum_4b6')],
            ])
            ->assertRedirect();

        $generalFile = DynamicRekognisiFile::where('submission_id', $subA->id)
            ->whereNull('form_field_id')
            ->firstOrFail();

        $this->assertCount(1, $evidenceService->getActiveFiles($subA));
        $this->actingAs($dosenA)
            ->get(route('dynamic-rekognisi.field-files.download', [
                'slug' => $cat->slug,
                'submission' => $subA->id,
                'field' => $field1->id,
                'file' => $generalFile->id,
            ]))
            ->assertStatus(404);
    }

    public function test_l1_required_file_cannot_be_deleted_when_last_or_submitted_empty_and_l2_mismatched_ole2_is_rejected(): void
    {
        Storage::fake('local');
        [$dosenUser, $dosen] = $this->createDosen('dosen.l1l2@yarsi.ac.id', 'Dr. Uji L1 L2');
        $this->createAdminFti('adminfti.l1l2@yarsi.ac.id');

        $cat = $this->createDynamicCategory('uji-l1-l2-m2', 'Uji L1 L2 M2');
        $sec = FormSection::create([
            'form_definition_id' => $cat->id,
            'slug' => 'bagian-l1l2',
            'title' => 'Bagian L1 L2',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $reqField = FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'dok_wajib_l1',
            'label' => 'Dokumen Wajib L1',
            'field_type' => 'file',
            'options' => [
                'allowed_extensions' => ['doc', 'xls', 'ppt', 'pdf'],
                'max_size_mb' => 5,
                'max_files' => 2,
            ],
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $optField = FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'dok_opsional_l1',
            'label' => 'Dokumen Opsional L1',
            'field_type' => 'file',
            'options' => [
                'allowed_extensions' => ['pdf'],
                'max_size_mb' => 5,
                'max_files' => 1,
            ],
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        // === L2: File OLE2 dengan ekstensi tidak cocok wajib ditolak ===
        $mismatchedPairs = [
            // Isi XLS (Workbook) dinamai .doc -> ditolak
            ['ext' => 'doc', 'bytes' => "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" . str_repeat("\x00", 64) . "W\x00o\x00r\x00k\x00b\x00o\x00o\x00k\x00" . str_repeat("\x00", 128)],
            // Isi DOC (WordDocument) dinamai .xls -> ditolak
            ['ext' => 'xls', 'bytes' => "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" . str_repeat("\x00", 64) . "W\x00o\x00r\x00d\x00D\x00o\x00c\x00u\x00m\x00e\x00n\x00t\x00" . str_repeat("\x00", 128)],
            // Isi DOC (WordDocument) dinamai .ppt -> ditolak
            ['ext' => 'ppt', 'bytes' => "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" . str_repeat("\x00", 64) . "W\x00o\x00r\x00d\x00D\x00o\x00c\x00u\x00m\x00e\x00n\x00t\x00" . str_repeat("\x00", 128)],
            // Header OLE2 generik tanpa stream Office -> ditolak
            ['ext' => 'doc', 'bytes' => "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" . str_repeat("\x00", 512)],
        ];

        foreach ($mismatchedPairs as $idx => $pair) {
            $tmp = tempnam(sys_get_temp_dir(), 'm2ole_');
            $this->tempPaths[] = $tmp;
            file_put_contents($tmp, $pair['bytes']);
            $fakeOle = new UploadedFile($tmp, 'mismatch_' . $idx . '.' . $pair['ext'], 'application/octet-stream', null, true);

            $this->actingAs($dosenUser)
                ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                    'custom_fields_present' => '1',
                    'custom_field_files' => [
                        'dok_wajib_l1' => [$fakeOle],
                    ],
                ])
                ->assertSessionHasErrors(['custom_field_files.dok_wajib_l1']);
        }

        // === L1: Upload 2 file valid di field wajib + 1 file di field opsional ===
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_field_files' => [
                    'dok_wajib_l1' => [
                        $this->makeValidUploadedFile('doc', 'naskah_word'),
                        $this->makeValidUploadedFile('xls', 'data_excel'),
                    ],
                    'dok_opsional_l1' => [
                        $this->makeValidUploadedFile('pdf', 'lampiran_opsional'),
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $sub = DynamicRekognisiSubmission::where('form_definition_id', $cat->id)->firstOrFail();
        $reqFiles = DynamicRekognisiFile::where('submission_id', $sub->id)
            ->where('form_field_id', $reqField->id)
            ->orderBy('id')
            ->get();
        $optFile = DynamicRekognisiFile::where('submission_id', $sub->id)
            ->where('form_field_id', $optField->id)
            ->firstOrFail();

        $this->assertCount(2, $reqFiles);

        // 1. Menghapus file pada field opsional diizinkan saat Draft
        $this->actingAs($dosenUser)
            ->delete(route('dynamic-rekognisi.field-files.destroy', [
                'slug' => $cat->slug,
                'submission' => $sub->id,
                'field' => $optField->id,
                'file' => $optFile->id,
            ]))
            ->assertRedirect();
        $this->assertNotNull($optFile->fresh()->deleted_at);

        // 2. Menghapus 1 dari 2 file pada field wajib diizinkan (masih tersisa 1 file)
        $this->actingAs($dosenUser)
            ->delete(route('dynamic-rekognisi.field-files.destroy', [
                'slug' => $cat->slug,
                'submission' => $sub->id,
                'field' => $reqField->id,
                'file' => $reqFiles[0]->id,
            ]))
            ->assertRedirect();
        $this->assertNotNull($reqFiles[0]->fresh()->deleted_at);

        // 3. Menghapus file TERAKHIR pada field wajib HARUS DITOLAK di server
        $this->actingAs($dosenUser)
            ->delete(route('dynamic-rekognisi.field-files.destroy', [
                'slug' => $cat->slug,
                'submission' => $sub->id,
                'field' => $reqField->id,
                'file' => $reqFiles[1]->id,
            ]))
            ->assertSessionHasErrors(['custom_field_files.dok_wajib_l1']);
        $this->assertNull($reqFiles[1]->fresh()->deleted_at);

        // 4. Defense-in-depth pada submit(): jika submission Draft tidak punya file di field wajib, submit HARUS DITOLAK
        $emptySub = DynamicRekognisiSubmission::forceCreate([
            'form_definition_id' => $cat->id,
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'created_by' => $dosenUser->id,
            'status' => 'Draft',
            'schema_version' => 1,
            'schema_snapshot' => $cat->buildSchemaSnapshot(),
        ]);

        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $emptySub->id]))
            ->assertSessionHasErrors(['custom_field_files.dok_wajib_l1']);
        $this->assertSame('Draft', $emptySub->fresh()->status);

        // 5. Submission yang memiliki file wajib lengkap dapat diajukan, dan setelah Diajukan file tidak bisa dihapus (403)
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertSame('Diajukan', $sub->fresh()->status);

        $this->actingAs($dosenUser)
            ->delete(route('dynamic-rekognisi.field-files.destroy', [
                'slug' => $cat->slug,
                'submission' => $sub->id,
                'field' => $reqField->id,
                'file' => $reqFiles[1]->id,
            ]))
            ->assertStatus(403);
    }

    public function test_form_builder_page_renders_upload_dokumen_nested_options_null_options_and_select_radio_checkbox_without_error(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $dynCat = $this->createDynamicCategory('uji-render-builder-file', 'Uji Render Builder File');
        $sec = FormSection::create([
            'form_definition_id' => $dynCat->id,
            'slug' => 'bagian-render',
            'title' => 'Bagian Render',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $fileNested = FormField::create([
            'form_definition_id' => $dynCat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'dok_nested',
            'label' => 'Dokumen Nested Config',
            'field_type' => 'file',
            'options' => [
                'allowed_extensions' => ['pdf', 'docx'],
                'max_size_mb' => 8,
                'max_files' => 3,
            ],
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        FormField::create([
            'form_definition_id' => $dynCat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'dok_null_cfg',
            'label' => 'Dokumen Config Kosong',
            'field_type' => 'file',
            'options' => null,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        FormField::create([
            'form_definition_id' => $dynCat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'pilihan_select',
            'label' => 'Indeks Jurnal',
            'field_type' => 'select',
            'options' => ['Scopus Q1', 'SINTA 1'],
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 3,
        ]);

        FormField::create([
            'form_definition_id' => $dynCat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'pilihan_radio',
            'label' => 'Peran Tim',
            'field_type' => 'radio',
            'options' => ['Ketua', 'Anggota'],
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 4,
        ]);

        FormField::create([
            'form_definition_id' => $dynCat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'pilihan_checkbox',
            'label' => 'Bidang Minat',
            'field_type' => 'checkbox',
            'options' => ['AI', 'Security'],
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 5,
        ]);

        $response = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.category', ['category' => $dynCat->slug]));

        $response->assertStatus(200)
            ->assertSee('Dokumen Nested Config')
            ->assertSee('Format: PDF, DOCX')
            ->assertSee('Maks 8 MB')
            ->assertSee('Maks 3 file')
            ->assertSee('Dokumen Config Kosong')
            ->assertSee('Format: PDF, JPG, JPEG, PNG')
            ->assertSee('Opsi: Scopus Q1, SINTA 1')
            ->assertSee('Opsi: Ketua, Anggota')
            ->assertSee('Opsi: AI, Security');

        // Konfigurasi tersimpan pada database tetap utuh
        $fileNested->refresh();
        $this->assertSame(['pdf', 'docx'], $fileNested->options['allowed_extensions']);
        $this->assertSame(8, $fileNested->options['max_size_mb']);
        $this->assertSame(3, $fileNested->options['max_files']);
    }
}
