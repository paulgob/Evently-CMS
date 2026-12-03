<?php

namespace App\Exception;

/**
 * Changement de rôle refusé par une règle métier (ex. un admin qui modifie son propre rôle).
 */
final class RoleChangeNotAllowedException extends \RuntimeException
{
}
