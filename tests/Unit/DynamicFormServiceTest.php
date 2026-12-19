<?php

namespace Tests\Unit;

use App\Services\DynamicFormService;
use PHPUnit\Framework\TestCase;

class DynamicFormServiceTest extends TestCase
{
    public function test_valid_custom_field_keys_are_accepted(): void
    {
        $this->assertTrue(DynamicFormService::isValidCustomFieldKey('indeks_jurnal'));
        $this->assertTrue(DynamicFormService::isValidCustomFieldKey('doi_publikasi'));
        $this->assertTrue(DynamicFormService::isValidCustomFieldKey('issn_2026'));
    }

    public function test_reserved_and_malformed_field_keys_are_rejected(): void
    {
        $this->assertFalse(DynamicFormService::isValidCustomFieldKey('dosen_id'));
        $this->assertFalse(DynamicFormService::isValidCustomFieldKey('status'));
        $this->assertFalse(DynamicFormService::isValidCustomFieldKey('tahun'));
        $this->assertFalse(DynamicFormService::isValidCustomFieldKey('judul'));
        $this->assertFalse(DynamicFormService::isValidCustomFieldKey('123_invalid'));
        $this->assertFalse(DynamicFormService::isValidCustomFieldKey('invalid-key'));
        $this->assertFalse(DynamicFormService::isValidCustomFieldKey('DROP TABLE'));
    }

    public function test_unsafe_html_js_and_php_payloads_are_detected(): void
    {
        $this->assertTrue(DynamicFormService::containsUnsafeConfigText('<script>alert(1)</script>'));
        $this->assertTrue(DynamicFormService::containsUnsafeConfigText('<img src=x onerror=alert(1)>'));
        $this->assertTrue(DynamicFormService::containsUnsafeConfigText('javascript:alert(1)'));
        $this->assertTrue(DynamicFormService::containsUnsafeConfigText('<?php system("ls"); ?>'));

        $this->assertFalse(DynamicFormService::containsUnsafeConfigText('Indeks Jurnal (SINTA / Scopus)'));
        $this->assertFalse(DynamicFormService::containsUnsafeConfigText('https://doi.org/10.1000/xyz'));
        $this->assertFalse(DynamicFormService::containsUnsafeConfigText(''));
    }

    public function test_supported_field_types_whitelist_contains_expected_types(): void
    {
        $types = array_keys(DynamicFormService::supportedFieldTypes());

        foreach (['text', 'textarea', 'number', 'date', 'select', 'radio', 'checkbox', 'url'] as $expected) {
            $this->assertContains($expected, $types);
        }
        $this->assertNotContains('script', $types);
        $this->assertNotContains('raw_html', $types);
    }
}
