<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\AgenceModel;
use App\Validation\AgenceValidator;

/**
 * Tests du contrôle du nom d'agence.
 */
final class AgenceValidatorTest extends DatabaseTestCase
{
    public function testRules(): void
    {
        $validator = new AgenceValidator(new AgenceModel($this->pdo));

        $this->assertNull($validator->validate('Dijon'));
        $this->assertNotNull($validator->validate('   '), 'Nom vide');
        $this->assertNotNull($validator->validate(str_repeat('a', 101)), 'Nom trop long');
        $this->assertNotNull($validator->validate('PARIS'), 'Doublon (insensible à la casse)');
        $this->assertNull($validator->validate('Paris', 1), "Une agence peut garder son propre nom");
        $this->assertNotNull($validator->validate('Paris', 2), "Mais pas prendre le nom d'une autre");
    }
}
