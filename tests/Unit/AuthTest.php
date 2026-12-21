<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Model\UtilisateurModel;

/**
 * Tests de l'authentification, des rôles, des messages flash et du jeton CSRF.
 */
final class AuthTest extends DatabaseTestCase
{
    public function testAttemptWithGoodCredentialsStoresUserWithoutPasswordHash(): void
    {
        $ok = Auth::attempt(new UtilisateurModel($this->pdo), 'alexandre.martin@email.fr', 'secret123');

        $this->assertTrue($ok);
        $this->assertTrue(Auth::check());
        $this->assertFalse(Auth::isAdmin());
        $this->assertSame(1, Auth::id());
        $this->assertArrayNotHasKey('mot_de_passe', Auth::user() ?? []);
    }

    public function testAttemptWithBadPasswordOrUnknownEmailFails(): void
    {
        $users = new UtilisateurModel($this->pdo);

        $this->assertFalse(Auth::attempt($users, 'alexandre.martin@email.fr', 'mauvais'));
        $this->assertFalse(Auth::attempt($users, 'inconnu@email.fr', 'secret123'));
        $this->assertFalse(Auth::check());
    }

    public function testAdminRoleIsDetected(): void
    {
        Auth::attempt(new UtilisateurModel($this->pdo), 'admin@email.fr', 'secret123');

        $this->assertTrue(Auth::isAdmin());
    }

    public function testLogoutClearsSession(): void
    {
        $this->loginAs(1);
        Auth::logout();

        $this->assertFalse(Auth::check());
        $this->assertNull(Auth::id());
    }

    public function testFlashMessagesAreReadOnlyOnce(): void
    {
        Session::flash(Session::SUCCESS, 'Bravo');
        Session::flash(Session::ERROR, 'Oups');

        $this->assertSame(
            [['type' => 'success', 'message' => 'Bravo'], ['type' => 'danger', 'message' => 'Oups']],
            Session::pullFlashes()
        );
        $this->assertSame([], Session::pullFlashes());
    }

    public function testCsrfTokenIsStableAndVerified(): void
    {
        $token = Csrf::token();

        $this->assertSame($token, Csrf::token());
        $this->assertTrue(Csrf::isValid($token));
        $this->assertFalse(Csrf::isValid('faux'));
        $this->assertFalse(Csrf::isValid(null));
    }
}
