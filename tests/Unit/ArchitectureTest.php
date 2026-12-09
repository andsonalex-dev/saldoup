<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class ArchitectureTest extends TestCase
{
    public function test_controllers_and_services_do_not_execute_direct_database_queries(): void
    {
        foreach (['Http/Controllers', 'Services'] as $directory) {
            foreach ($this->sources($directory) as $path => $source) {
                $this->assertDoesNotMatchRegularExpression('/\bDB::(?:table|select|insert|update|delete|statement)\s*\(/', $source, $path);
                $this->assertDoesNotMatchRegularExpression('/\b(?:Account|CreditCard|FinancialTransaction|AuditLog|WorkspaceInvitation|Workspace|User|Debt|DebtBalance)::(?:where\w*|create|query|find\w*|orderBy|with)\s*\(/', $source, $path);
            }
        }
    }

    public function test_repositories_do_not_depend_on_http_requests_or_application_services(): void
    {
        foreach ($this->sources('Repositories') as $path => $source) {
            $this->assertStringNotContainsString('App\\Services\\', $source, $path);
            $this->assertStringNotContainsString('Illuminate\\Http\\Request', $source, $path);
            $this->assertStringNotContainsString('request()', $source, $path);
        }
    }

    private function sources(string $directory): iterable
    {
        $root = dirname(__DIR__, 2).'/app/'.$directory;
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                yield $file->getPathname() => file_get_contents($file->getPathname());
            }
        }
    }
}
