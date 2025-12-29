<?php

declare(strict_types=1);

namespace Y2KaoZ\PhpSulid;

final class Sulid
{
  public const int SYSTEM_BITS = 64;
  public const int SIGN_BITS = 1;
  public const int RAND_BITS = 19;
  public const int TIME_BITS = self::SYSTEM_BITS - self::SIGN_BITS - self::RAND_BITS;

  public const int MIN_RAND = 0;
  public const int MAX_RAND = 2 ** self::RAND_BITS - 1;

  public const int MIN_TIME = 0;
  public const int MAX_TIME = 2 ** self::TIME_BITS - 1;

  // maximum monotonic increments
  public const int MONOTONIC_PAD = 24287;

  private const int MAX_SAFE_RAND = self::MAX_RAND - self::MONOTONIC_PAD;
  private const int MILLISECONDS = 1000;

  private static int $lastTime = 0;
  private static int $lastRand = 0;

  private static function rand(): int
  {
    return random_int(self::MIN_RAND, self::MAX_SAFE_RAND);
  }
  private static function time(): int
  {
    $time = intval(microtime(true) * self::MILLISECONDS);
    if (self::$lastTime > $time) {
      throw new \Exception("Last generated time was in the future?");
    }
    return $time;
  }
  private function __construct(
    private int $time,
    private int $rand
  ) {
    if ($this->time < self::MIN_TIME || $this->time > self::MAX_TIME) {
      throw new \Exception("The time '$time' is out of bounds " . self::MIN_TIME . "-" . self::MAX_TIME);
    }
    if ($this->rand < self::MIN_RAND || $this->rand > self::MAX_RAND) {
      throw new \Exception("The rand '$rand' is out of bounds " . self::MIN_RAND . "-" . self::MAX_RAND);
    }
  }
  public function getTime(): float
  {
    return floatval($this->time / self::MILLISECONDS);
  }
  public function getDateTimeString(bool $timeZone = false): string
  {
    return date("Y-m-d H:i:s" . ($timeZone ? 'P' : ''), intval(floor($this->getTime())));
  }
  public function getRand(): int
  {
    return $this->rand;
  }
  public static function generate(): self
  {
    $time = self::time();
    if ($time === self::$lastTime) {
      if (++self::$lastRand > self::MAX_RAND) {
        usleep(self::MILLISECONDS);
        return self::generate();
      }
    } else {
      self::$lastRand = self::rand();
    }
    self::$lastTime = $time;
    return new self($time, self::$lastRand);
  }
  public static function fromInt64(int $int64): self
  {
    $minValue = (self::MIN_TIME << self::RAND_BITS) | self::MIN_RAND;
    $maxValue = (self::MAX_TIME << self::RAND_BITS) | self::MAX_RAND;
    if ($int64 < $minValue || $int64 > $maxValue) {
      throw new \Exception("The value '$int64' is out of bounds ($minValue - $maxValue)");
    }
    return new self($int64 >> self::RAND_BITS, $int64 & self::MAX_RAND);
  }
  public function toInt64(): int
  {
    return $this->time << self::RAND_BITS | $this->rand;
  }
  public static function fromHexString(string $hexString): self
  {
    if (strlen($hexString) > 16) {
      throw new \Exception("The string has more than 16 digits.");
    }
    if (!ctype_xdigit($hexString)) {
      throw new \Exception("The string does not consist of all hexadecimal digits.");
    }
    $int64 = hexdec($hexString);
    if (!is_int($int64)) {
      throw new \Exception("The number is too large to fit into the platforms int type.");
    }
    return self::fromInt64($int64);
  }
  public function toHexString(): string
  {
    return strtoupper(strval(dechex($this->toInt64())));
  }
  public function __toString(): string
  {
    return $this->toHexString();
  }
  public function __invoke(): int
  {
    return self::generate()->toInt64();
  }
}
