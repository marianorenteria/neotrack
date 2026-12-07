<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Company;
use App\Repository\CompanyRepository;
use App\Security\CompanyVoter;
use App\Tenant\TenantContext;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/tenant')]
#[IsGranted('ROLE_ADMIN')]
final class TenantSwitchController extends AbstractController
{
    #[Route('/switch', name: 'admin_tenant_switch', methods: ['POST'])]
    public function switch(Request $request, CompanyRepository $companies): Response
    {
        if (!$this->isCsrfTokenValid('switch_company', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $company = $companies->find($request->request->getInt('company_id'));
        if (!$company instanceof Company) {
            $this->addFlash('error', 'That agency does not exist.');

            return $this->redirectToRoute('admin_dashboard');
        }

        $this->denyAccessUnlessGranted(CompanyVoter::SWITCH, $company);
        $request->getSession()->set(TenantContext::SESSION_KEY, $company->getId());
        $this->addFlash('success', sprintf('Now working in %s. Tenant-owned records are limited to this agency.', $company->getName()));

        return $this->redirectToRoute('admin_dashboard');
    }

    #[Route('/clear', name: 'admin_tenant_clear', methods: ['POST'])]
    public function clear(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('switch_company', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $request->getSession()->remove(TenantContext::SESSION_KEY);
        $this->addFlash('success', 'Tenant filter bypassed. Platform admin can see every agency.');

        return $this->redirectToRoute('admin_dashboard');
    }
}
