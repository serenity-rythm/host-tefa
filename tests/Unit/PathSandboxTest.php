<?php

namespace Tests\Unit;

use App\Services\Hosting\FileManager\FileManagerException;
use App\Services\Hosting\FileManager\PathSandbox;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PathSandboxTest extends TestCase
{
    private function box(): PathSandbox
    {
        return new PathSandbox('/www/wwwroot/app.tefa.my.id');
    }

    public function test_normalizes_relative_paths_inside_root(): void
    {
        $box = $this->box();

        $this->assertSame([], $box->segments(''));
        $this->assertSame([], $box->segments(null));
        $this->assertSame([], $box->segments('/'));
        $this->assertSame(['css', 'app.css'], $box->segments('/css//app.css'));
        $this->assertSame('/www/wwwroot/app.tefa.my.id/css/app.css', $box->absolute(['css', 'app.css']));
        $this->assertSame('/www/wwwroot/app.tefa.my.id', $box->absolute([]));
    }

    /** @return array<string, array{mixed}> */
    public static function hostilePaths(): array
    {
        return [
            'parent' => ['..'],
            'parent nested' => ['css/../../other-site'],
            'leading parent' => ['../other.tefa.my.id/index.php'],
            'dot segment' => ['css/./app.css'],
            'backslash' => ['css\\..\\..\\x'],
            'nul byte' => ["a\0b"],
            'newline' => ["a\nb"],
            'array' => [['a']],
            'too long' => [str_repeat('a/', 600)],
            'semicolon' => ['a;b'],
            'dollar' => ['$(id)'],
            'backtick' => ['`id`'],
            'quote' => ["a'b"],
            'user ini' => ['.user.ini'],
            'user ini nested' => ['sub/.USER.INI'],
            'user ini suffix' => ['x.user.ini.txt'],
            'trailing dot' => ['file.'],
            'only dots' => ['...'],
        ];
    }

    #[DataProvider('hostilePaths')]
    public function test_rejects_hostile_paths(mixed $path): void
    {
        $this->expectException(FileManagerException::class);
        $this->box()->segments($path);
    }

    public function test_traversal_is_rejected_with_403(): void
    {
        try {
            $this->box()->segments('a/../../b');
            $this->fail('Seharusnya ditolak.');
        } catch (FileManagerException $e) {
            $this->assertSame(403, $e->status());
        }
    }

    public function test_percent_encoded_dots_are_just_a_literal_name(): void
    {
        $this->assertSame(['%2e%2e'], $this->box()->segments('%2e%2e'));
    }

    public function test_root_must_be_absolute_and_clean(): void
    {
        foreach (['', 'relative/path', '/a/../b', "/a\0b"] as $bad) {
            try {
                new PathSandbox($bad);
                $this->fail('Root "'.$bad.'" seharusnya ditolak.');
            } catch (FileManagerException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_new_name_rules(): void
    {
        $box = $this->box();

        foreach (['index.php', 'My Notes.txt', 'foto (1).png', '.htaccess', '.env'] as $ok) {
            $box->assertNewName($ok, false);
        }
        foreach (['assets', 'my-app_v2', '.well-known'] as $ok) {
            $box->assertNewName($ok, true);
        }
        $this->addToAssertionCount(1);

        foreach ([['a b', true], ['(x)', true], [' lead.txt', false], ['trail ', false], ['a|b', false], ['', false], [str_repeat('a', 201), false]] as [$name, $dir]) {
            try {
                $box->assertNewName($name, $dir);
                $this->fail('Nama "'.$name.'" seharusnya ditolak.');
            } catch (FileManagerException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_shell_safety_and_config_path_detection(): void
    {
        $box = $this->box();

        $this->assertTrue($box->isShellSafePath('/www/wwwroot/app.tefa.my.id/assets/img'));
        $this->assertFalse($box->isShellSafePath('/www/wwwroot/app.tefa.my.id/my folder'));
        $this->assertFalse($box->isShellSafePath('/www/wwwroot/app.tefa.my.id/(group)'));

        $this->assertTrue($box->isConfigLikePath('/www/wwwroot/app.tefa.my.id/rewrite/x.conf'));
        $this->assertTrue($box->isConfigLikePath('/www/wwwroot/nginx-app.tefa.my.id/index.php'));
        $this->assertFalse($box->isConfigLikePath('/www/wwwroot/app.tefa.my.id/index.php'));
    }
}
