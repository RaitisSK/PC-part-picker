<?php
declare(strict_types=1);

function test_storage_append_writes_and_appends(): void
{
    $path = tempnam(sys_get_temp_dir(), 'pcpp');
    assertTrue(Storage::append($path, "a\n"), 'first write');
    assertTrue(Storage::append($path, "b\n"), 'second write appends');
    assertSame("a\nb\n", (string) file_get_contents($path));
    unlink($path);
}

function test_storage_append_returns_false_instead_of_a_warning_when_it_cannot_write(): void
{
    $quiet = tempnam(sys_get_temp_dir(), 'pcpp');
    $old = ini_set('error_log', $quiet);     // netraksta kļūdu terminālī testa laikā
    $bad = sys_get_temp_dir() . '/pcpp-nav-sadas-mapes-' . bin2hex(random_bytes(4)) . '/x.log';
    $result = Storage::append($bad, 'x');
    ini_set('error_log', $old === false ? '' : $old);
    unlink($quiet);
    assertSame(false, $result);
}

function test_mailer_dev_mode_reports_whether_the_log_was_written(): void
{
    config_override(['mail_dev' => true, 'mail_from' => 'no-reply@localhost']);
    assertSame(true, Mailer::send('anna@example.lv', 'Tēma', 'Teksts ' . bin2hex(random_bytes(4))));
}
