<?php

namespace App\Service;

use App\Entity\Car\Brand;
use App\Entity\Car\Model;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\EntityManagerInterface;

final class CarCatalog
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public static function cleanName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        $name = \Normalizer::normalize($name, \Normalizer::FORM_C);

        if ($name === false || $name === '' || mb_strlen($name) > 255 || preg_match('/\p{C}/u', $name)) {
            throw new \InvalidArgumentException('Invalid catalog name.');
        }

        return $name;
    }

    private static function key(string $name): string
    {
        // Existing catalogue names are not changed. Compare canonical Unicode,
        // whitespace and case, but keep meaningful punctuation and accents.
        return mb_convert_case(self::cleanName($name), MB_CASE_FOLD, 'UTF-8');
    }

    public function findOrCreate(string $brandName, string $modelName): Model
    {
        $brandName = self::cleanName($brandName);
        $modelName = self::cleanName($modelName);
        $brandKey = self::key($brandName);
        $modelKey = self::key($modelName);

        // Serialize catalogue writes across PHP workers, including simultaneous
        // requests for a not-yet-existing brand. No new table or dependency.
        $connection = $this->em->getConnection();
        $platform = $connection->getDatabasePlatform();

        if ($platform instanceof AbstractMySQLPlatform) {
            $lockName = 'carstio-catalog-' . substr(hash('sha256', (string) $connection->getDatabase()), 0, 40);
            if ((int) $connection->fetchOne('SELECT GET_LOCK(?, 5)', [$lockName]) !== 1) {
                throw new \RuntimeException('Catalogue lock unavailable.');
            }
            $release = static fn () => $connection->fetchOne('SELECT RELEASE_LOCK(?)', [$lockName]);
        } elseif ($platform instanceof PostgreSQLPlatform) {
            $locked = $connection->fetchOne('SELECT pg_try_advisory_lock(18274653, 90210)');
            if (!in_array($locked, [true, 1, '1', 't', 'true'], true)) {
                throw new \RuntimeException('Catalogue lock unavailable.');
            }
            $release = static fn () => $connection->fetchOne('SELECT pg_advisory_unlock(18274653, 90210)');
        } else {
            throw new \RuntimeException('Unsupported catalogue database platform.');
        }

        try {
            $brand = null;
            foreach ($this->em->getRepository(Brand::class)->findBy([], ['id' => 'ASC']) as $candidate) {
                if (self::key((string) $candidate->getName()) !== $brandKey) {
                    continue;
                }

                $brand ??= $candidate;
                // Also consider historical duplicate brands without deleting or
                // rewriting any existing vehicle relationships.
                foreach ($this->em->getRepository(Model::class)->findBy(['brand' => $candidate], ['id' => 'ASC']) as $model) {
                    if (self::key((string) $model->getName()) === $modelKey) {
                        return $model;
                    }
                }
            }

            if ($brand === null) {
                $brand = (new Brand())->setName($brandName);
                $this->em->persist($brand);
            }

            $model = (new Model())->setName($modelName)->setBrand($brand);
            $this->em->persist($model);
            $this->em->flush();

            return $model;
        } finally {
            $release();
        }
    }
}
