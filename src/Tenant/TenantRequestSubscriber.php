<?php

declare(strict_types=1);

namespace App\Tenant;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Enables the company SQL filter after the firewall has loaded the user.
 * Priority 7 runs immediately after the firewall listener (priority 8).
 */
final class TenantRequestSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private Security $security,
        private EntityManagerInterface $entityManager,
        private TenantContext $tenantContext,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 7],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            $this->tenantContext->apply(null, false, true);
            $this->disableFilter();

            return;
        }

        $platformAdmin = $this->security->isGranted('ROLE_ADMIN');
        $switchedCompanyId = $platformAdmin ? $this->switchedCompanyId($event) : null;

        if ($platformAdmin && $switchedCompanyId === null) {
            $this->tenantContext->apply(null, true, true);
            $this->disableFilter();

            return;
        }

        $companyId = $platformAdmin ? $switchedCompanyId : $user->getCompany()?->getId();
        $this->tenantContext->apply($companyId, $platformAdmin, false);
        $this->enableFilter($companyId ?? 0);
    }

    private function switchedCompanyId(RequestEvent $event): ?int
    {
        $session = $event->getRequest()->hasSession() ? $event->getRequest()->getSession() : null;
        if ($session === null || !$session->has(TenantContext::SESSION_KEY)) {
            return null;
        }

        $value = $session->get(TenantContext::SESSION_KEY);
        if (!is_numeric($value)) {
            return null;
        }

        $companyId = (int) $value;

        return $companyId > 0 ? $companyId : null;
    }

    private function enableFilter(int $companyId): void
    {
        $filter = $this->entityManager->getFilters()->enable('company_filter');
        $filter->setParameter('company_id', $companyId);
    }

    private function disableFilter(): void
    {
        $filters = $this->entityManager->getFilters();
        if ($filters->isEnabled('company_filter')) {
            $filters->disable('company_filter');
        }
    }
}
