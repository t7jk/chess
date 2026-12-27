<?php

declare(strict_types=1);

namespace Chess;

/** Ruch niezgodny z zasadami; treść wyjątku to powód wysyłany graczowi. */
final class IllegalMove extends \RuntimeException
{
}
