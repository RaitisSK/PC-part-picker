<?php
declare(strict_types=1);

function repo_setup(): array
{
    needDb();
    config_override([
        'db' => ['dsn' => (string) getenv('PCPP_TEST_DSN'), 'user' => getenv('PCPP_TEST_USER') ?: 'root', 'pass' => getenv('PCPP_TEST_PASS') ?: ''],
        'mail_dev' => true, 'mail_from' => 'no-reply@localhost', 'base_url' => 'http://localhost/x',
    ]);
    $a = Auth::register('a-' . bin2hex(random_bytes(4)) . '@example.lv', 'Anna A', 'garaparole1');
    $b = Auth::register('b-' . bin2hex(random_bytes(4)) . '@example.lv', 'Biruta B', 'garaparole1');
    return [$a, $b];
}

function repo_cleanup(int ...$userIds): void
{
    foreach ($userIds as $id) {
        Db::pdo()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }
}

function test_repo_other_users_build_is_invisible(): void
{
    [$a, $b] = repo_setup();
    try {
        $id = BuildRepository::save($a, ['build_id' => null, 'name' => 'Annas', 'tag' => null, 'description' => null, 'budget' => null, 'parts' => ['cpu' => 1]]);
        assertSame(null, BuildRepository::find($id, $b), 'find');
        assertSame(null, BuildRepository::duplicate($id, $b), 'duplicate');
        assertSame(false, BuildRepository::delete($id, $b), 'delete');
        assertSame(null, BuildRepository::share($id, $b), 'share');
        assertSame(null, BuildRepository::loadDraft($id, $b), 'loadDraft');
        assertTrue(BuildRepository::find($id, $a) !== null, 'owner still sees it');
        // saglabāšana ar svešu build_id nedrīkst pārrakstīt Annas komplektāciju
        $other = BuildRepository::save($b, ['build_id' => $id, 'name' => 'Birutas', 'tag' => null, 'description' => null, 'budget' => null, 'parts' => []]);
        assertTrue($other !== $id, 'new build created instead of overwriting');
        assertSame('Annas', BuildRepository::find($id, $a)['name']);
    } finally {
        repo_cleanup($a, $b);
    }
}

function test_repo_save_updates_and_share_token_is_stable(): void
{
    [$a, $b] = repo_setup();
    try {
        $id = BuildRepository::save($a, ['build_id' => null, 'name' => 'V1', 'tag' => 't', 'description' => null, 'budget' => 1000.0, 'parts' => ['cpu' => 1, 'gpu' => 21]]);
        $same = BuildRepository::save($a, ['build_id' => $id, 'name' => 'V2', 'tag' => 't', 'description' => null, 'budget' => null, 'parts' => ['cpu' => 2]]);
        assertSame($id, $same);
        assertSame('V2', BuildRepository::find($id, $a)['name']);
        assertSame(['cpu' => 2], BuildRepository::loadDraft($id, $a)['parts']);
        $t1 = BuildRepository::share($id, $a);
        assertSame(32, strlen((string) $t1));
        assertSame($t1, BuildRepository::share($id, $a), 'token does not change');
        assertSame($id, (int) BuildRepository::findByToken((string) $t1)['id']);
        assertSame(null, BuildRepository::findByToken('nepareizs'));
        $copy = BuildRepository::duplicate($id, $a);
        assertTrue($copy !== null && $copy !== $id, 'duplicate creates new build');
        assertSame(null, BuildRepository::find((int) $copy, $a)['share_token'], 'copy has no share token');
        assertTrue(BuildRepository::delete($id, $a), 'owner can delete');
    } finally {
        repo_cleanup($a, $b);
    }
}
