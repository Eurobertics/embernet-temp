<?php

namespace EmberNet\Core\Tests\Integration\Repository;

use Doctrine\ORM\EntityManagerInterface;
use EmberNet\Core\Entity\SensorNote;
use EmberNet\Core\Enum\SensorNoteCreator;
use EmberNet\Core\Repository\SensorNoteRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class SensorNoteRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private SensorNoteRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->repository = static::getContainer()->get(SensorNoteRepository::class);
    }

    public function testSavePersistsSensorNote(): void
    {
        $note = new SensorNote('sensor-a', SensorNoteCreator::System, 'Test note content');
        $this->repository->save($note);

        $this->em->clear();

        $results = $this->repository->findBySensorIdentifier('sensor-a');
        $this->assertCount(1, $results);
        $this->assertSame('Test note content', $results[0]->getNote());
        $this->assertSame('sensor-a', $results[0]->getSensorIdentifier());
        $this->assertSame(SensorNoteCreator::System, $results[0]->getCreatedBy());
        $this->assertNotNull($results[0]->getId());
        $this->assertNotNull($results[0]->getCreatedAt());
    }

    public function testFindBySensorIdentifierReturnsOnlyMatchingNotes(): void
    {
        $this->repository->save(new SensorNote('sensor-match', SensorNoteCreator::Ember, 'Note A'));
        $this->repository->save(new SensorNote('sensor-other', SensorNoteCreator::System, 'Note B'));

        $this->em->clear();

        $results = $this->repository->findBySensorIdentifier('sensor-match');
        $identifiers = array_map(fn(SensorNote $n) => $n->getSensorIdentifier(), $results);

        $this->assertContains('sensor-match', $identifiers);
        $this->assertNotContains('sensor-other', $identifiers);
    }

    public function testFindBySensorIdentifierRespectsLimit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->em->persist(new SensorNote('sensor-limit', SensorNoteCreator::System, "Note $i"));
        }
        $this->em->flush();
        $this->em->clear();

        $results = $this->repository->findBySensorIdentifier('sensor-limit', 3);
        $this->assertCount(3, $results);
    }

    public function testFindBySensorIdentifierReturnsEmptyForUnknownIdentifier(): void
    {
        $results = $this->repository->findBySensorIdentifier('nonexistent-sensor');
        $this->assertSame([], $results);
    }
}
