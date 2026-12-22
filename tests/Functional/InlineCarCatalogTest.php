<?php

namespace App\Tests\Functional;

use App\Entity\Car\Brand;
use App\Entity\Car\Model;
use App\Service\CarCatalog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class InlineCarCatalogTest extends KernelTestCase
{
    public function testExistingAndNewEntriesAreReused(): void
    {
        self::bootKernel();
        $catalog = self::getContainer()->get(CarCatalog::class);
        $em = self::getContainer()->get(EntityManagerInterface::class);

        $existing = $catalog->findOrCreate(' Toyota ', 'COROLLA');
        self::assertSame('Toyota Corolla', $existing->getDisplayName());

        $created = $catalog->findOrCreate(' Próba  Márka ', 'Típus  1');
        $id = $created->getId();
        self::assertNotNull($id);
        $em->clear();

        $again = $catalog->findOrCreate('PRÓBA MÁRKA', 'típus 1');
        self::assertSame($id, $again->getId());
        self::assertSame('Próba Márka Típus 1', $again->getDisplayName());
        self::assertSame(1, $em->getRepository(Brand::class)->count(['name' => 'Próba Márka']));
        self::assertSame(1, $em->getRepository(Model::class)->count(['brand' => $again->getBrand()]));

        $second = $catalog->findOrCreate('próba márka', 'Típus 2');
        self::assertSame($again->getBrand()?->getId(), $second->getBrand()?->getId());
        $other = $catalog->findOrCreate('Másik Próba', 'Típus 1');
        self::assertNotSame($id, $other->getId());
    }

    public function testInvalidNameDoesNotCreateBrand(): void
    {
        self::bootKernel();
        $catalog = self::getContainer()->get(CarCatalog::class);
        $em = self::getContainer()->get(EntityManagerInterface::class);
        try {
            $catalog->findOrCreate('Nem mentendő márka', '   ');
            self::fail('Blank model was accepted.');
        } catch (\InvalidArgumentException) {
            self::assertSame(0, $em->getRepository(Brand::class)->count(['name' => 'Nem mentendő márka']));
        }
    }

    public function testUnicodeNormalizationAndLength(): void
    {
        self::assertSame('Škoda', CarCatalog::cleanName(" S\u{030C}koda "));
        $this->expectException(\InvalidArgumentException::class);
        CarCatalog::cleanName(str_repeat('ő', 256));
    }
}
