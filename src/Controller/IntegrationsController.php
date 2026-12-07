<?php

namespace App\Controller;

use App\Entity\Company;
use App\Entity\ZohoCRM;
use App\Security\CompanyVoter;
use App\Service\TenantCompanyResolver;
use App\Service\ZohoCRMService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin')]
class IntegrationsController extends AbstractController
{
    public function __construct(private TenantCompanyResolver $tenantCompanies)
    {
    }

    #[Route('/integrations', name: 'admin_integrations')]
    public function index(): Response
    {
        $user = $this->getUser();
        $company = $this->tenantCompanies->currentCompany();
        if ($company instanceof Company) {
            $this->denyAccessUnlessGranted(CompanyVoter::VIEW, $company);
        }
        $zohoCRM = $company?->getZohoCRM();

        return $this->render('admin/integrations.html.twig', [
            'user' => $user,
            'company' => $company,
            'zohoConnected' => $zohoCRM?->isIsActive() ?? false,
            'zohoLastSynced' => $zohoCRM?->getLastSynced(),
        ]);
    }

    #[Route('/zohocrm/connect', name: 'admin_zohocrm_connect')]
    public function connectZohoCRM(Request $request, ZohoCRMService $zohoCRMService): RedirectResponse
    {
        $company = $this->requireCompany();
        if ($company instanceof RedirectResponse) {
            return $company;
        }

        if (!$zohoCRMService->isConfigured()) {
            $this->addFlash('error', 'Zoho OAuth is not configured yet. Add the Zoho client ID, client secret, and callback URL to the environment.');

            return $this->redirectToRoute('admin_integrations');
        }

        $state = bin2hex(random_bytes(32));
        $request->getSession()->set('zoho_oauth_state', [
            'value' => $state,
            'company_id' => $company->getId(),
        ]);

        return $this->redirect($zohoCRMService->authorizationUrl($state));
    }

    #[Route('/zohocrm/callback', name: 'admin_zohocrm_callback')]
    public function zohoCallback(Request $request, EntityManagerInterface $entityManager, ZohoCRMService $zohoCRMService): RedirectResponse
    {
        $state = $request->getSession()->get('zoho_oauth_state');
        $request->getSession()->remove('zoho_oauth_state');

        if ($request->query->has('error')) {
            $this->addFlash('error', 'Zoho authorization was not completed: ' . $request->query->getString('error'));

            return $this->redirectToRoute('admin_integrations');
        }

        $company = $this->requireCompany();
        if ($company instanceof RedirectResponse) {
            return $company;
        }

        $receivedState = $request->query->getString('state');
        if (!is_array($state) || !isset($state['value'], $state['company_id'])
            || !hash_equals($state['value'], $receivedState) || $state['company_id'] !== $company->getId()) {
            $this->addFlash('error', 'The Zoho authorization request could not be verified. Please try connecting again.');

            return $this->redirectToRoute('admin_integrations');
        }

        $code = $request->query->getString('code');
        if ('' === $code) {
            $this->addFlash('error', 'Zoho did not return an authorization code.');

            return $this->redirectToRoute('admin_integrations');
        }

        try {
            $zohoCRM = $company->getZohoCRM() ?? (new ZohoCRM())->setCompany($company);
            $zohoCRMService->exchangeAuthorizationCode($zohoCRM, $code);
            $zohoCRM->setIsActive(true);

            $entityManager->persist($zohoCRM);
            $entityManager->flush();
        } catch (\RuntimeException $exception) {
            $this->addFlash('error', 'Zoho CRM could not be connected. ' . $exception->getMessage());

            return $this->redirectToRoute('admin_integrations');
        }

        $this->addFlash('success', 'Zoho CRM has been connected for ' . $company->getName() . '.');

        return $this->redirectToRoute('admin_integrations');
    }

    #[Route('/zohocrm/disconnect', name: 'admin_zohocrm_disconnect')]
    public function disconnectZohoCRM(EntityManagerInterface $entityManager): RedirectResponse
    {
        $company = $this->requireCompany();
        if ($company instanceof RedirectResponse) {
            return $company;
        }

        if ($zohoCRM = $company->getZohoCRM()) {
            $entityManager->remove($zohoCRM);
            $entityManager->flush();
            $this->addFlash('success', 'Zoho CRM has been disconnected.');
        } else {
            $this->addFlash('error', 'No active Zoho CRM integration found.');
        }

        return $this->redirectToRoute('admin_integrations');
    }

    #[Route('/zohocrm/sync', name: 'admin_zohocrm_sync')]
    public function syncZohoCRM(ZohoCRMService $zohoCRMService): RedirectResponse
    {
        $company = $this->requireCompany();
        if ($company instanceof RedirectResponse) {
            return $company;
        }
        $zohoCRM = $company?->getZohoCRM();

        if (!$zohoCRM || !$zohoCRM->isIsActive()) {
            $this->addFlash('error', 'No active Zoho CRM integration found.');

            return $this->redirectToRoute('admin_integrations');
        }

        $contacts = $zohoCRMService->getContacts($zohoCRM);
        $leads = $zohoCRMService->getLeads($zohoCRM);

        if ([] === $contacts && [] === $leads) {
            $this->addFlash('error', 'Failed to sync data from Zoho CRM. Reconnect the integration if its authorization has expired.');
        } else {
            $this->addFlash('success', sprintf('Successfully synced %d records from Zoho CRM.', count($contacts) + count($leads)));
        }

        return $this->redirectToRoute('admin_integrations');
    }

    private function requireCompany(): Company|RedirectResponse
    {
        $company = $this->tenantCompanies->currentCompany();
        if (!$company instanceof Company) {
            $this->addFlash('error', 'You must be associated with a company to manage integrations.');

            return $this->redirectToRoute('admin_integrations');
        }

        $this->denyAccessUnlessGranted(CompanyVoter::VIEW, $company);

        return $company;
    }
}
