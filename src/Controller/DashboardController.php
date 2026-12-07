<?php

namespace App\Controller;

use App\Entity\Company;
use App\Entity\User;
use App\Repository\CompanyRepository;
use App\Security\CompanyVoter;
use App\Service\TenantCompanyResolver;
use App\Tenant\TenantContext;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->redirectToRoute('admin_dashboard');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('NeoTrack');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToRoute('Dashboard', 'fa fa-home', 'admin_dashboard');
        yield MenuItem::linkToRoute('Integrations', 'fa fa-plug', 'admin_integrations');
        yield MenuItem::section('Agencies');
        yield MenuItem::linkToCrud('Agencies', 'fa fa-building', Company::class);
        yield MenuItem::linkToCrud('Lead finder', 'fa fa-search', \App\Entity\CompanyLeadFinderSettings::class);
        yield MenuItem::linkToCrud('Secrets', 'fa fa-key', \App\Entity\CompanySecret::class);
    }

    #[Route('/admin/dashboard', name: 'admin_dashboard')]
    public function dashboard(
        EntityManagerInterface $entityManager,
        TenantCompanyResolver $tenantCompanies,
        TenantContext $tenantContext,
        CompanyRepository $companies,
    ): Response {
        $user = $this->getUser();
        $company = $tenantCompanies->currentCompany();
        if ($company instanceof Company) {
            $this->denyAccessUnlessGranted(CompanyVoter::VIEW, $company);
        }

        $userCount = 0;
        $adminCount = 0;

        if ($company) {
            $userCount = $entityManager->getRepository(User::class)
                ->count(['company' => $company]);

            $companyUsers = $entityManager->getRepository(User::class)
                ->findBy(['company' => $company]);

            foreach ($companyUsers as $companyUser) {
                if (in_array('ROLE_ADMIN', $companyUser->getRoles(), true)) {
                    $adminCount++;
                }
            }
        }

        return $this->render('admin/dashboard.html.twig', [
            'user' => $user,
            'company' => $company,
            'companies' => $this->isGranted('ROLE_ADMIN') ? $companies->findBy([], ['name' => 'ASC']) : [],
            'tenantBypass' => $tenantContext->isBypassing(),
            'activeCompanyId' => $tenantContext->getCompanyId(),
            'userCount' => $userCount,
            'adminCount' => $adminCount,
            'activeCount' => $userCount,
        ]);
    }
}
