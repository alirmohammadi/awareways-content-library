<?php

namespace App\Tests;

use App\Kernel;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

/**
 * Custom base class for kernel tests that need a clean database.
 * This class will create, migrate, and load fixtures for an in-memory SQLite database
 * once for each test class.
 */
abstract class AbstractKernelTestCase extends WebTestCase
{
    /**
     * @var bool
     */
    protected static bool $databaseIsSetup = false;

    /**
     * This method is called once before the first test of the class is run.
     * It sets up the database schema and loads fixtures.
     */
    public static function setUpBeforeClass(): void
    {
        // We only need to run the setup process once per test class.
        if (static::$databaseIsSetup) {
            return;
        }

        // We manually create and boot a new kernel instance for the console commands.
        // This is a more robust approach that prevents conflicts with the kernel
        // automatically booted by WebTestCase::createClient() later.
        $kernel = new Kernel('test', true);
        $kernel->boot();

        $application = new Application($kernel);
        $application->setAutoExit(false);

        // Run the commands to set up the database
        self::runCommand($application, 'doctrine:database:create', ['--if-not-exists' => true]);
        self::runCommand($application, 'doctrine:migrations:migrate', ['--no-interaction' => true]);
        self::runCommand($application, 'doctrine:fixtures:load', ['--no-interaction' => true]);

        // Shut down the temporary kernel to clean up.
        $kernel->shutdown();

        static::$databaseIsSetup = true;
    }

    /**
     * This method is called once after all tests of the class have been run.
     */
    public static function tearDownAfterClass(): void
    {
        // Since we are using an in-memory database, it's automatically destroyed.
        // We just need to reset our state.
        static::$databaseIsSetup = false;
    }

    /**
     * Helper method to run a Symfony console command via the Application instance.
     *
     * @param Application $application The Symfony console application.
     * @param string $command The name of the command to run.
     * @param array $args The arguments and options for the command.
     */
    protected static function runCommand(Application $application, string $command, array $args = []): void
    {
        $input = new ArrayInput(array_merge(['command' => $command], $args));
        $output = new NullOutput();

        $application->run($input, $output);
    }
}
