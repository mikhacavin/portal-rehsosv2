<?php

namespace Tests\Feature;

use Dotenv\Dotenv;
use Illuminate\Filesystem\Filesystem;
use PDO;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class StagingSetupTest extends TestCase
{
    private string $sandbox;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sandbox = sys_get_temp_dir().'/pit-staging-test-'.bin2hex(random_bytes(8));
        mkdir($this->sandbox, 0700);
        mkdir($this->sandbox.'/scripts');
        mkdir($this->sandbox.'/database');
        $root = dirname(__DIR__, 2);
        foreach (['.env.staging', 'database/staging-template.sqlite', 'scripts/setup-staging.php'] as $file) {
            copy($root.'/'.$file, $this->sandbox.'/'.$file);
        }
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->sandbox);

        parent::tearDown();
    }

    public function test_setup_copies_a_clean_database_and_preserves_the_runtime_on_rerun(): void
    {
        $this->assertSame(0, $this->setupProcess()->getExitCode());
        $path = $this->sandbox.'/database/staging.sqlite';
        $template = $this->sandbox.'/database/staging-template.sqlite';
        $this->assertFileEquals($template, $path);
        $envFile = $this->sandbox.'/.env';
        $contents = file_get_contents($envFile);
        $env = Dotenv::parse($contents);
        $this->assertSame('staging', $env['APP_ENV']);
        $this->assertSame('false', $env['APP_DEBUG']);
        $this->assertSame(32, strlen(base64_decode(substr($env['APP_KEY'], 7), true)));

        $db = new PDO('sqlite:'.$path);
        foreach (['users', 'sessions', 'password_reset_tokens', 'cache', 'jobs'] as $table) {
            $this->assertSame(0, (int) $db->query('SELECT count(*) FROM '.$table)->fetchColumn());
        }
        foreach (['migrations' => 6, 'work_units' => 32, 'roles' => 4, 'permissions' => 28, 'permission_role' => 66] as $table => $count) {
            $this->assertSame($count, (int) $db->query('SELECT count(*) FROM '.$table)->fetchColumn());
        }
        $this->assertSame('ok', $db->query('PRAGMA integrity_check')->fetchColumn());
        $this->assertSame([], $db->query('PRAGMA foreign_key_check')->fetchAll());
        $db->exec("UPDATE work_units SET short_name = 'Staging edit' WHERE code = '690558'");
        $db = null;
        $hash = hash_file('sha256', $path);

        file_put_contents($envFile, $contents."\nAPP_URL=https://staging.example.invalid\n");
        $envBefore = file_get_contents($envFile);
        $this->assertSame(0, $this->setupProcess()->getExitCode());
        $this->assertSame($envBefore, file_get_contents($envFile));
        $this->assertSame($hash, hash_file('sha256', $path));
    }

    public function test_setup_refuses_to_replace_a_development_environment(): void
    {
        $env = "APP_ENV=local\nAPP_KEY=development-placeholder\n";
        file_put_contents($this->sandbox.'/.env', $env);

        $this->assertSame(1, $this->setupProcess()->getExitCode());
        $this->assertSame($env, file_get_contents($this->sandbox.'/.env'));
        $this->assertFileDoesNotExist($this->sandbox.'/database/staging.sqlite');
    }

    public function test_setup_does_not_create_a_new_key_for_an_existing_database(): void
    {
        $path = $this->sandbox.'/database/staging.sqlite';
        file_put_contents($path, 'existing database');

        $this->assertSame(1, $this->setupProcess()->getExitCode());
        $this->assertFileDoesNotExist($this->sandbox.'/.env');
        $this->assertSame('existing database', file_get_contents($path));
    }

    private function setupProcess(): Process
    {
        $process = new Process([PHP_BINARY, 'scripts/setup-staging.php', '--prepare-only'], $this->sandbox);
        $process->run();

        return $process;
    }
}
