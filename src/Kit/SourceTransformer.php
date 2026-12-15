<?php

declare(strict_types=1);

namespace PhpVms\AddonKit\Kit;

final class SourceTransformer
{
    public function php(string $contents, AddonIdentity $current, AddonIdentity $target): string
    {
        $output = '';

        foreach (token_get_all($contents) as $token) {
            if (!is_array($token)) {
                $output .= $token;

                continue;
            }

            [$id, $text] = $token;

            if (in_array($id, [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE], true)) {
                $text = $this->qualifiedName($text, $current->provider, $target->provider);
                $text = $this->qualifiedName($text, $current->namespace, $target->namespace);
                $text = $this->qualifiedClassStem($text, $current, $target);
            } elseif ($id === T_STRING) {
                $text = str_replace($current->classStem(), $target->classStem(), $text);
            } elseif ($id === T_CONSTANT_ENCAPSED_STRING) {
                $text = $this->stringLiteral($text, $current, $target);
            } elseif ($id === T_DOC_COMMENT) {
                $text = str_replace($current->classStem(), $target->classStem(), $text);
            }

            $output .= $text;
        }

        return $output;
    }

    public function blade(string $contents, AddonIdentity $current, AddonIdentity $target): string
    {
        return strtr($contents, $this->identityReplacements($current, $target));
    }

    private function qualifiedName(string $name, string $current, string $target): string
    {
        $leadingSlash = str_starts_with($name, '\\');
        $plain = ltrim($name, '\\');

        if ($plain === $current || str_starts_with($plain, $current.'\\')) {
            $plain = $target.substr($plain, strlen($current));
        }

        return ($leadingSlash ? '\\' : '').$plain;
    }

    private function stringLiteral(string $literal, AddonIdentity $current, AddonIdentity $target): string
    {
        return strtr($literal, $this->identityReplacements($current, $target));
    }

    private function qualifiedClassStem(string $name, AddonIdentity $current, AddonIdentity $target): string
    {
        $leadingSlash = str_starts_with($name, '\\');
        $plain = ltrim($name, '\\');

        if (!str_starts_with($plain, $target->namespace.'\\')) {
            return $name;
        }

        $suffix = substr($plain, strlen($target->namespace));
        $suffix = str_replace($current->classStem(), $target->classStem(), $suffix);

        return ($leadingSlash ? '\\' : '').$target->namespace.$suffix;
    }

    /** @return array<string, string> */
    private function identityReplacements(AddonIdentity $current, AddonIdentity $target): array
    {
        return [
            $current->provider       => $target->provider,
            $current->registryId     => $target->registryId,
            $current->displayName    => $target->displayName,
            $current->namespace.'\\' => $target->namespace.'\\',
            $current->directive()    => $target->directive(),
            $current->classStem()    => $target->classStem(),
            $current->snake()        => $target->snake(),
            $current->alias          => $target->alias,
        ];
    }
}
