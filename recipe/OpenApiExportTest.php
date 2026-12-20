<?php

declare(strict_types=1);

namespace App\Tests;

use App\Console\OpenApiExportCommand;
use KaririCode\Console\Contract\Command;
use KaririCode\Console\Core\Input\ArgvInput;
use KaririCode\Console\Core\Output\BufferedOutput;
use KaririCode\Console\Provider\ConsoleServiceProvider;
use KaririCode\DependencyInjection\Core\Container;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OpenApiExportTest extends TestCase
{
    #[Test]
    public function printsAnOpenApiDocumentWithoutProgressMessages(): void
    {
        $json = self::export('-');
        $document = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($document);
        /** @var mixed $version */
        $version = $document['openapi'] ?? null;
        self::assertIsString($version);
        self::assertStringStartsWith('3.1.', $version);
        self::assertIsArray($document['info'] ?? null);
        self::assertIsString($document['info']['title'] ?? null);
        self::assertIsString($document['info']['version'] ?? null);
    }

    #[Test]
    #[DataProvider('outputPaths')]
    public function writesTheSameDocumentAndCreatesTheOutputDirectory(bool $absolute): void
    {
        $relative = 'tests/.openapi-export-' . bin2hex(random_bytes(8)) . '/openapi.json';
        $path = \dirname(__DIR__) . '/' . $relative;

        try {
            $json = self::export('-');
            $target = $absolute ? $path : $relative;
            self::assertStringContainsString($target, self::export($target));
            self::assertFileExists($path);
            self::assertSame($json, file_get_contents($path));
        } finally {
            if (is_file($path)) {
                unlink($path);
            }

            if (is_dir(\dirname($path))) {
                rmdir(\dirname($path));
            }
        }
    }

    #[Test]
    public function reportsFailureWhenTheDestinationIsADirectory(): void
    {
        $target = 'tests/.openapi-blocked-' . bin2hex(random_bytes(8));
        $path = \dirname(__DIR__) . '/' . $target;
        self::assertTrue(mkdir($path));

        try {
            $message = self::export($target, expectedStatus: 1);
            self::assertStringContainsString('Could not write the OpenAPI document', $message);
            self::assertStringContainsString($target, $message);
            self::assertStringNotContainsString('wrote', $message);
            self::assertDirectoryExists($path);
        } finally {
            rmdir($path);
        }
    }

    #[Test]
    public function reportsFailureWhenAnOutputDirectoryCannotBeCreated(): void
    {
        $relative = 'tests/.openapi-blocked-' . bin2hex(random_bytes(8));
        $path = \dirname(__DIR__) . '/' . $relative;
        self::assertSame(4, file_put_contents($path, 'keep'));

        try {
            $target = $relative . '/nested/openapi.json';
            $message = self::export($target, expectedStatus: 1);
            self::assertStringContainsString('Could not create the OpenAPI output directory', $message);
            self::assertStringContainsString($target, $message);
            self::assertStringNotContainsString('wrote', $message);
            self::assertSame('keep', file_get_contents($path));
        } finally {
            unlink($path);
        }
    }

    /** @return iterable<string, array{bool}> */
    public static function outputPaths(): iterable
    {
        yield 'relative to the project root' => [false];

        if (DIRECTORY_SEPARATOR === '/') {
            yield 'absolute path' => [true];
        }
    }

    private static function export(string $target, int $expectedStatus = 0): string
    {
        /** @var array{container: Container, commands: list<string>} $services */
        $services = require \dirname(__DIR__) . '/config/container.php';
        self::assertContains(OpenApiExportCommand::class, $services['commands']);
        $command = $services['container']->get(OpenApiExportCommand::class);
        self::assertInstanceOf(Command::class, $command);

        $application = ConsoleServiceProvider::buildApplication(name: 'app', version: '0.1.0');
        $application->add($command);
        $output = new BufferedOutput();

        $status = $application->dispatch(new ArgvInput(['openapi:export', '--output=' . $target]), $output);
        self::assertSame($expectedStatus, $status, $output->buffer);

        return $output->buffer;
    }
}
