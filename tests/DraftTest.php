<?php
declare(strict_types=1);

function test_draft_set_part_replaces_same_slot(): void
{
    $_SESSION = [];
    Draft::setPart('cpu', 1);
    Draft::setPart('cpu', 2);
    assertSame(['cpu' => 2], Draft::get()['parts']);
}

function test_draft_remove_part(): void
{
    $_SESSION = [];
    Draft::setPart('cpu', 1);
    Draft::setPart('gpu', 5);
    Draft::removePart('cpu');
    assertSame(['gpu' => 5], Draft::get()['parts']);
}

function test_draft_invalid_slot_is_rejected(): void
{
    $_SESSION = [];
    try {
        Draft::setPart('toaster', 1);
    } catch (InvalidArgumentException) {
        return;
    }
    throw new RuntimeException('expected InvalidArgumentException');
}

function test_draft_slot_for_storage_uses_second_slot_when_first_taken(): void
{
    assertSame('storage', Draft::slotFor('storage', []));
    assertSame('storage2', Draft::slotFor('storage', ['storage' => 1]));
    assertSame('storage', Draft::slotFor('storage', ['storage' => 1, 'storage2' => 2]));
    assertSame('cpu', Draft::slotFor('cpu', ['cpu' => 9]));
}

function test_draft_slot_accepts_only_matching_category(): void
{
    assertTrue(Draft::slotAccepts('storage2', 'storage'), 'storage2 takes storage');
    assertTrue(!Draft::slotAccepts('gpu', 'cpu'), 'gpu slot rejects cpu');
}

function test_draft_reset_clears_everything(): void
{
    $_SESSION = [];
    Draft::setPart('cpu', 1);
    Draft::setMeta(['name' => 'Mans']);
    Draft::reset();
    assertSame([], Draft::get()['parts']);
    assertSame('Jauna komplektācija', Draft::get()['name']);
}

function test_draft_meta_is_sanitised(): void
{
    $_SESSION = [];
    Draft::setMeta(['name' => '  Ziemeļblāzma  ', 'tag' => '1440p spēlēm', 'budget' => '1800']);
    $d = Draft::get();
    assertSame('Ziemeļblāzma', $d['name']);
    assertSame('1440p spēlēm', $d['tag']);
    assertSame(1800.0, $d['budget']);
    Draft::setMeta(['name' => '   ', 'budget' => 'abc']);
    assertSame('Ziemeļblāzma', Draft::get()['name']);
    assertSame(null, Draft::get()['budget']);
    Draft::setMeta(['budget' => '-5']);
    assertSame(null, Draft::get()['budget']);
    Draft::setMeta(['name' => str_repeat('ā', 200)]);
    assertSame(80, mb_strlen(Draft::get()['name']));
}
