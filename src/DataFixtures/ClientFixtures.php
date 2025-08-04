<?php

namespace App\DataFixtures;

use App\Entity\Client;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

/**
 * Class ClientFixtures
 *
 * This data seeder populates the database with sample Client entities.
 */
class ClientFixtures extends Fixture
{
    /**
     * Loads the fixture data into the database.
     *
     * @param ObjectManager $manager
     * @return void
     */
    public function load(ObjectManager $manager): void
    {
        // Use Faker to generate realistic-looking fake data.
        $faker = Factory::create();

        // Create 10 sample clients.
        for ($i = 0; $i < 10; $i++) {
            $client = new Client();
            $client->setName($faker->name());
            $client->setEmail($faker->unique()->safeEmail());
            $client->setCompany($faker->company());
            $client->setPhone($faker->phoneNumber());
            $client->setNotes($faker->optional()->text(200));

            // Persist the object to be saved to the database.
            $manager->persist($client);
        }

        // Flush all persisted objects to the database.
        $manager->flush();
    }
}
