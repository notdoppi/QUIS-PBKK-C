<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    protected $helpers = ['form', 'url', 'tiketin'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    protected function currentUserId(): ?int
    {
        $id = session()->get('user_id');
        return $id ? (int) $id : null;
    }

    protected function currentRole(): ?string
    {
        return session()->get('role_name');
    }

    protected function isSuperAdmin(): bool
    {
        return $this->currentRole() === 'super_admin';
    }

    protected function isOrganizer(): bool
    {
        return $this->currentRole() === 'event_organizer';
    }

    protected function organizerScopeId(): ?int
    {
        return $this->isOrganizer() ? $this->currentUserId() : null;
    }
}
