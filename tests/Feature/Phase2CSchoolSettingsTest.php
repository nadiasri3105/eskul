<?php

namespace Tests\Feature;

use App\Livewire\Admin\SchoolSettings;
use App\Models\SchoolSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 2C — pengaturan rekening bank dan QRIS sekolah.
 */
class Phase2CSchoolSettingsTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // Authorization
    // =========================================================================

    public function test_admin_can_access_school_settings_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin'])
            ->get(route('school-settings.index'))
            ->assertOk();
    }

    public function test_bendahara_cannot_access_school_settings_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara'])
            ->get(route('school-settings.index'))
            ->assertStatus(403);
    }

    public function test_wali_cannot_access_school_settings_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['waliUser'])
            ->get(route('school-settings.index'))
            ->assertStatus(403);
    }

    public function test_bendahara_cannot_call_save_action(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);
        $component = Livewire::test(SchoolSettings::class);

        $this->actingAs($s['bendahara']);
        $component->call('save')->assertStatus(403);
    }

    // =========================================================================
    // Simpan pengaturan
    // =========================================================================

    public function test_admin_can_save_bank_settings(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(SchoolSettings::class)
            ->set('bankName',    'Bank BRI')
            ->set('bankAccount', '0123456789')
            ->set('bankHolder',  'SMA Pasundan 4')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('school_settings', ['key' => 'bank_name',    'value' => 'Bank BRI']);
        $this->assertDatabaseHas('school_settings', ['key' => 'bank_account', 'value' => '0123456789']);
        $this->assertDatabaseHas('school_settings', ['key' => 'bank_holder',  'value' => 'SMA Pasundan 4']);
    }

    public function test_save_records_audit_log(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(SchoolSettings::class)
            ->set('bankName',    'Bank Mandiri')
            ->set('bankAccount', '9876543210')
            ->set('bankHolder',  'Sekolah')
            ->call('save');

        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'update_school_settings',
            'user_id'  => $s['admin']->id,
        ]);
    }

    // =========================================================================
    // Validasi
    // =========================================================================

    public function test_bank_name_is_required(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(SchoolSettings::class)
            ->set('bankName',    '')
            ->set('bankAccount', '0123456789')
            ->set('bankHolder',  'Sekolah')
            ->call('save')
            ->assertHasErrors(['bankName']);
    }

    public function test_bank_account_is_required(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(SchoolSettings::class)
            ->set('bankName',    'Bank BCA')
            ->set('bankAccount', '')
            ->set('bankHolder',  'Sekolah')
            ->call('save')
            ->assertHasErrors(['bankAccount']);
    }

    public function test_bank_holder_is_required(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(SchoolSettings::class)
            ->set('bankName',    'Bank BCA')
            ->set('bankAccount', '0123456789')
            ->set('bankHolder',  '')
            ->call('save')
            ->assertHasErrors(['bankHolder']);
    }

    public function test_qris_image_must_be_image_type(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $pdfFile = UploadedFile::fake()->create('qris.pdf', 100, 'application/pdf');

        Livewire::test(SchoolSettings::class)
            ->set('bankName',    'Bank BRI')
            ->set('bankAccount', '0123456789')
            ->set('bankHolder',  'Sekolah')
            ->set('qrisImage',   $pdfFile)
            ->call('save')
            ->assertHasErrors(['qrisImage']);
    }

    public function test_qris_image_max_size_2mb(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $bigImage = UploadedFile::fake()->create('qris.png', 2049, 'image/png');

        Livewire::test(SchoolSettings::class)
            ->set('bankName',    'Bank BRI')
            ->set('bankAccount', '0123456789')
            ->set('bankHolder',  'Sekolah')
            ->set('qrisImage',   $bigImage)
            ->call('save')
            ->assertHasErrors(['qrisImage']);
    }

    // =========================================================================
    // Helper model
    // =========================================================================

    public function test_school_setting_get_value_returns_null_when_not_set(): void
    {
        $this->setUpSchool();
        $this->assertNull(SchoolSetting::getValue('nonexistent_key'));
    }

    public function test_school_setting_set_value_creates_or_updates(): void
    {
        $this->setUpSchool();

        SchoolSetting::setValue('bank_name', 'Bank A');
        $this->assertSame('Bank A', SchoolSetting::getValue('bank_name'));

        SchoolSetting::setValue('bank_name', 'Bank B');
        $this->assertSame('Bank B', SchoolSetting::getValue('bank_name'));
        $this->assertSame(1, SchoolSetting::where('key', 'bank_name')->count());
    }

    // =========================================================================
    // QRIS upload dengan fake storage
    // =========================================================================

    public function test_admin_can_upload_qris_image(): void
    {
        Storage::fake('local');
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $fakeQris = UploadedFile::fake()->image('qris.png', 200, 200);

        Livewire::test(SchoolSettings::class)
            ->set('bankName',    'Bank BRI')
            ->set('bankAccount', '0123456789')
            ->set('bankHolder',  'Sekolah')
            ->set('qrisImage',   $fakeQris)
            ->call('save')
            ->assertHasNoErrors();

        $savedPath = SchoolSetting::getValue(SchoolSetting::QRIS_IMAGE_PATH);
        $this->assertNotNull($savedPath);
        Storage::disk('local')->assertExists($savedPath);
    }
}
