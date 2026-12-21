<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Controller;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages d'erreur techniques (sans accès à la base de données).
 */
final class ErrorController extends Controller
{
    /**
     * Page d'erreur 500 : message neutre, le détail est écrit dans le journal PHP.
     */
    public function serverError(): Response
    {
        return $this->render('error', [
            'title' => 'Erreur',
            'message' => "Une erreur est survenue. Veuillez réessayer plus tard.",
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
