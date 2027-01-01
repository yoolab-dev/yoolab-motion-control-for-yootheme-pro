<?php

declare(strict_types=1);

use MotionControl\Guard;

beforeEach(function () {
    $this->log = (string) tempnam(sys_get_temp_dir(), 'motioncontrol');
    ini_set('error_log', $this->log);
});
afterEach(fn() => unlink($this->log));

it('returns the result and logs nothing', function () {
    expect(Guard::run('page', fn(): string => 'new', 'old'))->toBe('new');
    expect(file_get_contents($this->log))->toBe('');
});

it('returns the fallback and logs one line', function (Closure $fault, string $class) {
    expect(Guard::run('page', $fault, 'old'))->toBe('old');
    $line = (string) file_get_contents($this->log);
    expect(substr_count($line, "\n"))->toBe(1);
    $fields = json_decode(substr($line, (int) strpos($line, '{')), true);
    expect($fields)->toMatchArray(['event' => 'failed', 'level' => 'error', 'where' => 'page', 'error' => $class]);
    expect($fields['at'])->toStartWith('GuardTest.php:');
})->with([
    'an exception' => [fn() => throw new RuntimeException('database is gone'), RuntimeException::class],
    'a type error' => [fn() => (fn(int $n): int => $n)('x'), TypeError::class],
    'a message that is not UTF-8, longer than the limit' => [fn() => throw new LogicException(str_repeat("\xff\n", 400)), LogicException::class],
]);

it('writes one line with everything the owner needs, and 300 characters of the message at most', function (string $message, string $written) {
    Guard::log('a/b', new RuntimeException($message));
    $line = __LINE__ - 1;

    expect((string) preg_replace('/^\[[^\]]*\] /', '', (string) file_get_contents($this->log)))
        ->toBe('motioncontrol {"event":"failed","level":"error","where":"a/b","error":"RuntimeException","message":"' . $written . '","at":"GuardTest.php:' . $line . "\"}\n");
})->with([
    'a path' => ['no file /x/y.php', 'no file /x/y.php'],
    'as long as it may be' => [str_repeat('x', 300), str_repeat('x', 300)],
    'one more' => [str_repeat('x', 301), str_repeat('x', 300)],
    'the start, not the end' => ['A' . str_repeat('x', 300), 'A' . str_repeat('x', 299)],
    'bytes that are no text' => ["a\xffb", 'a\ufffdb'],
]);
