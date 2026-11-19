<?php

namespace Tests\Unit;

use App\Support\RevenueSplitter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class RevenueSplitterTest extends TestCase
{
    public function test_paket_8x_sesuai_excel(): void
    {
        $r = (new RevenueSplitter())->split('paket_8', 400000);

        $this->assertSame(280000, $r['trainer_share']);
        $this->assertSame(80000, $r['gym_share']);
        $this->assertSame(20000, $r['maintenance_share']);
        $this->assertSame(20000, $r['electricity_share']);
        $this->assertSame(0, $r['management_share']);
    }

    public function test_bulanan_sesuai_excel(): void
    {
        $r = (new RevenueSplitter())->split('bulanan', 150000);

        $this->assertSame(0, $r['trainer_share']);
        $this->assertSame(120000, $r['gym_share']);
        $this->assertSame(15000, $r['maintenance_share']);
        $this->assertSame(15000, $r['electricity_share']);
    }

    public function test_harian_gym_pt(): void
    {
        $r = (new RevenueSplitter())->split('harian', 50000, 'gym_pt');

        $this->assertSame(35000, $r['trainer_share']);
        $this->assertSame(1500, $r['maintenance_share']);
        $this->assertSame(1500, $r['electricity_share']);
        $this->assertSame(12000, $r['gym_share']);
    }

    public function test_harian_gym_saja(): void
    {
        $r = (new RevenueSplitter())->split('harian', 15000, 'gym');

        $this->assertSame(0, $r['trainer_share']);
        $this->assertSame(1500, $r['maintenance_share']);
        $this->assertSame(1500, $r['electricity_share']);
        $this->assertSame(12000, $r['gym_share']);
    }

    public function test_keliling_sesuai_excel(): void
    {
        $r = (new RevenueSplitter())->split('keliling', 150000);

        $this->assertSame(105000, $r['trainer_share']);
        $this->assertSame(45000, $r['management_share']);
        $this->assertSame(0, $r['gym_share']);
    }

    public function test_jumlah_bagian_selalu_sama_dengan_nominal(): void
    {
        $s = new RevenueSplitter();
        foreach (['paket_8', 'paket_16', 'paket_20', 'bulanan', 'keliling'] as $type) {
            foreach ([1, 7, 333, 15000, 99999, 123457] as $amount) {
                $this->assertSame($amount, array_sum($s->split($type, $amount)), "{$type} {$amount}");
            }
        }
        foreach (['gym', 'gym_pt'] as $variant) {
            foreach ([1000, 15001, 50000] as $amount) {
                $this->assertSame($amount, array_sum($s->split('harian', $amount, $variant)));
            }
        }
    }

    public function test_persen_bisa_diubah_lewat_pengaturan(): void
    {
        $r = (new RevenueSplitter(['paket_trainer_pct' => 60]))->split('paket_16', 750000);

        $this->assertSame(450000, $r['trainer_share']);
    }

    public function test_nominal_default(): void
    {
        $s = new RevenueSplitter();

        $this->assertSame(750000, $s->defaultAmount('paket_16'));
        $this->assertSame(50000, $s->defaultAmount('harian', 'gym_pt'));
        $this->assertSame(15000, $s->defaultAmount('harian', 'gym'));
        $this->assertNull($s->defaultAmount('keliling'));
    }

    public function test_jenis_tidak_dikenal(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new RevenueSplitter())->split('lainnya', 1000);
    }
}
