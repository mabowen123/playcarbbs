<?php

namespace App\Enums\Concerns;

/**
 * 业务 Enum 公共能力：取值列表、校验、Filament 选项等。
 *
 * @phpstan-require-implements \BackedEnum
 */
trait HasEnumExtras
{
    /**
     * 全部 case（与 PHP 内置 cases() 同义，便于统一调用风格）。
     *
     * @return list<static>
     */
    public static function all(): array
    {
        return self::cases();
    }

    /**
     * 全部存储值（string|int）。
     *
     * @return list<string|int>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case) => $case->value, self::cases());
    }

    /**
     * case 名列表。
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return array_map(static fn (self $case) => $case->name, self::cases());
    }

    /**
     * value => 中文标签（后台 Select / 文案）。
     *
     * @return array<string|int, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /**
     * 是否为合法存储值。
     */
    public static function isValid(mixed $value): bool
    {
        if ($value instanceof self) {
            return true;
        }

        if (! is_string($value) && ! is_int($value)) {
            return false;
        }

        return self::tryFrom($value) !== null;
    }

    /**
     * 宽松解析：已是枚举 / 标量值 / null。
     */
    public static function tryFromMixed(mixed $value): ?static
    {
        if ($value instanceof static) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value) || is_int($value)) {
            return self::tryFrom($value);
        }

        return null;
    }

    /**
     * 严格解析，非法则抛 InvalidArgumentException。
     */
    public static function fromMixed(mixed $value): static
    {
        $enum = self::tryFromMixed($value);
        if ($enum === null) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid %s value: %s',
                static::class,
                is_scalar($value) ? (string) $value : get_debug_type($value),
            ));
        }

        return $enum;
    }

    /**
     * Laravel Rule::in(...) 用的值列表字符串（逗号分隔）。
     */
    public static function ruleIn(): string
    {
        return implode(',', self::values());
    }

    /**
     * 中文标签；各枚举可覆盖。
     */
    public function label(): string
    {
        return $this->name;
    }
}
