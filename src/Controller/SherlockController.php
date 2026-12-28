<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Controller;

use Contao\CoreBundle\Controller\AbstractController;
use ContaoIsotopeSherlockBundle\Checkout\Payment\SherlockNotificationProcessor;
use ContaoIsotopeSherlockBundle\Sherlock\NotificationResult;
use ContaoIsotopeSherlockBundle\Sherlock\ReturnUrl;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
class SherlockController extends AbstractController
{
    public const NOTIFY_ROUTE = 'sherlock_isotope_notify';

    public const RETURN_ROUTE = 'sherlock_isotope_return';

    public function __construct(
        private readonly SherlockNotificationProcessor $processor,
        private readonly UriSigner $uriSigner,
    ) {
    }

    /**
     * automaticResponseUrl: server-to-server call from Sherlock.
     */
    #[Route(
        path: '/_sherlock/notify',
        name: self::NOTIFY_ROUTE,
        methods: ['POST'],
        defaults: ['_scope' => 'frontend', '_token_check' => false, '_bypass_maintenance' => true],
    )]
    public function notify(Request $request): Response
    {
        $this->initializeContaoFramework();

        $result = $this->processor->process($request->request->all());

        return new Response('', NotificationResult::Invalid === $result ? Response::HTTP_BAD_REQUEST : Response::HTTP_OK);
    }

    /**
     * normalReturnUrl: the customer's browser, POSTed back by Sherlock.
     * The signed "target" is Isotope's success URL of the order page.
     */
    #[Route(
        path: '/_sherlock/return',
        name: self::RETURN_ROUTE,
        methods: ['GET', 'POST'],
        defaults: ['_scope' => 'frontend', '_token_check' => false],
    )]
    public function return(Request $request): Response
    {
        if (!$this->uriSigner->checkRequest($request) || !($target = $request->query->getString('target'))) {
            return new Response('Bad Request', Response::HTTP_BAD_REQUEST);
        }

        $this->initializeContaoFramework();

        $result = $this->processor->process($request->request->all());

        // Only a sealed refusal cancels the transaction. Anything else goes to the
        // success URL, which leaves the order "processing" until Sherlock's
        // automatic response arrives.
        return new RedirectResponse(
            NotificationResult::Refused === $result ? ReturnUrl::failed($target) : $target,
            Response::HTTP_SEE_OTHER,
        );
    }
}
