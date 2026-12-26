<?php

namespace Tests\Unit;

use App\Support\MenuPicture;
use PHPUnit\Framework\TestCase;

class MenuPictureTest extends TestCase
{
    public function test_the_drawing_follows_the_name_then_the_category(): void
    {
        $this->assertSame('burger', MenuPicture::for('Burger Keju'));
        $this->assertSame('gelas', MenuPicture::for('Es Teh Manis'));
        $this->assertSame('cangkir', MenuPicture::for('Kopi Hitam'));
        $this->assertSame('mangkuk', MenuPicture::for('Bakso Urat'));
        $this->assertSame('gelas', MenuPicture::for('Signature', 'Minuman'));
        $this->assertSame('piring', MenuPicture::for('Signature'));
    }
}
