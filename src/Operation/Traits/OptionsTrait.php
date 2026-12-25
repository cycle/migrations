<?php

declare(strict_types=1);

namespace Cycle\Migrations\Operation\Traits;

/**
 * Consumer must define property "aliases": option name => list of its alias names.
 */
trait OptionsTrait
{
    protected array $options = [];

    protected function hasOption(string $name): bool
    {
        return $this->optionKey($name) !== null;
    }

    protected function getOption(string $name, mixed $default = null): mixed
    {
        $key = $this->optionKey($name);

        return $key === null ? $default : $this->options[$key];
    }

    /**
     * The key the option is given under: the name itself, else the option name or any of its aliases.
     */
    private function optionKey(string $name): ?string
    {
        if (\array_key_exists($name, $this->options)) {
            return $name;
        }

        /** @var array<string, list<string>> $aliases */
        $aliases = $this->aliases;
        foreach ($aliases as $option => $names) {
            $group = [$option, ...$names];
            if (!\in_array($name, $group, true)) {
                continue;
            }

            foreach ($group as $key) {
                if (\array_key_exists($key, $this->options)) {
                    return $key;
                }
            }
        }

        return null;
    }
}
