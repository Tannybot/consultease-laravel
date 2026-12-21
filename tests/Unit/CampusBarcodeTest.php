<?php

namespace Tests\Unit;

use App\Services\CampusBarcode;
use PHPUnit\Framework\TestCase;

class CampusBarcodeTest extends TestCase
{
    public function test_all_four_digit_serials_are_unique_and_later_ids_do_not_wrap(): void
    {
        $seen = [];
        for ($id = 1; $id <= 65536; ++$id) {
            $serial = CampusBarcode::studentSerial($id);
            if (!preg_match('/^[0-9A-F]{4}$/D', $serial) || isset($seen[$serial])) {
                $this->fail("Invalid or repeated serial for student $id");
            }
            $seen[$serial] = true;
        }
        $this->assertCount(65536, $seen);
        $this->assertSame('0000', CampusBarcode::studentSerial(0xCE01));
        $this->assertSame('1CE00', CampusBarcode::studentSerial(65537));
        $this->assertSame('1CE01', CampusBarcode::studentSerial(65538));
    }

    public function test_barcode_includes_quiet_zones_and_code_39_start_and_stop(): void
    {
        $barcode = CampusBarcode::forStudent(1);
        $this->assertSame('CE00', $barcode['serial']);
        $this->assertSame(115, $barcode['width']);
        $this->assertSame(30, substr_count($barcode['path'], 'M'));
        $this->assertStringStartsWith('M10 0h1v22h-1ZM14 0h1v22h-1Z', $barcode['path']);
        $this->assertStringEndsWith('M104 0h1v22h-1Z', $barcode['path']);
        $this->assertNotSame($barcode['path'], CampusBarcode::forStudent(2)['path']);
    }

    public function test_faculty_barcodes_have_a_distinct_prefix_and_do_not_wrap(): void
    {
        $first = CampusBarcode::forFaculty(1);
        $this->assertSame('F-FA00', $first['serial']);
        $this->assertSame(147, $first['width']);
        $this->assertSame(40, substr_count($first['path'], 'M'));
        $this->assertSame('F-0000', CampusBarcode::forFaculty(0xFA01)['serial']);
        $this->assertSame('F-1FA00', CampusBarcode::forFaculty(65537)['serial']);
        $this->assertNotSame($first['path'], CampusBarcode::forFaculty(2)['path']);
    }

    public function test_invalid_faculty_ids_do_not_receive_a_barcode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CampusBarcode::forFaculty(0);
    }

    public function test_invalid_student_ids_do_not_receive_a_barcode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CampusBarcode::forStudent(0);
    }
}
