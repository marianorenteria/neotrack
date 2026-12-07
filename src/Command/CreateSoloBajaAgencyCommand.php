<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Company;
use App\Entity\CompanyLeadFinderSettings;
use App\Entity\User;
use App\LeadFinder\LeadFinderLeadType;
use App\Repository\CompanyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:agency:create-solo-baja',
    description: 'Create the Solo Baja agency and its default lead-finder settings',
)]
final class CreateSoloBajaAgencyCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CompanyRepository $companies,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('admin-email', null, InputOption::VALUE_REQUIRED, 'Optional admin user to attach to Solo Baja')
            ->addOption('admin-password', null, InputOption::VALUE_REQUIRED, 'Password used when that admin user does not exist yet');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $this->disableTenantFilter();

        $company = $this->companies->findOneBy(['name' => 'Solo Baja']);
        $createdCompany = false;
        if (!$company instanceof Company) {
            $company = (new Company())
                ->setName('Solo Baja')
                ->setWebsite('https://solobaja.mx');
            $this->entityManager->persist($company);
            $createdCompany = true;
        }

        $settings = null;
        if ($company->getId() !== null) {
            $settings = $this->entityManager->getRepository(CompanyLeadFinderSettings::class)->findOneBy(['company' => $company]);
        }
        if (!$settings instanceof CompanyLeadFinderSettings) {
            $settings = (new CompanyLeadFinderSettings())
                ->setCompany($company)
                ->setEnabled(false)
                ->setLeadTypes([LeadFinderLeadType::Both->value])
                ->setMarkets([
                    'San Diego County, California',
                    'Orange County, California',
                ])
                ->setZones([]);
            $this->entityManager->persist($settings);
        }

        $adminEmail = $input->getOption('admin-email');
        if (is_string($adminEmail) && $adminEmail !== '') {
            $attached = $this->attachAdmin($io, $input, $company, $adminEmail);
            if (!$attached) {
                return Command::FAILURE;
            }
        }

        $this->entityManager->flush();

        if ($createdCompany) {
            $io->success(sprintf('Created the Solo Baja agency (id %d). Lead finder is disabled until an admin turns it on.', (int) $company->getId()));
        } else {
            $io->success(sprintf('Solo Baja already exists (id %d). Lead-finder settings are present.', (int) $company->getId()));
        }

        return Command::SUCCESS;
    }

    private function attachAdmin(SymfonyStyle $io, InputInterface $input, Company $company, string $email): bool
    {
        $users = $this->entityManager->getRepository(User::class);
        $existing = $users->findOneBy(['email' => $email]);
        if ($existing instanceof User) {
            if ($existing->getCompany() !== null && $existing->getCompany()->getId() !== $company->getId()) {
                $io->warning(sprintf('%s already belongs to %s and was left unchanged.', $email, (string) $existing->getCompany()));

                return true;
            }

            $existing->setCompany($company);
            if (!in_array('ROLE_ADMIN', $existing->getRoles(), true)) {
                $existing->setRoles(array_values(array_unique([...$existing->getRoles(), 'ROLE_ADMIN'])));
            }
            $io->note(sprintf('Attached existing user %s to Solo Baja.', $email));

            return true;
        }

        $password = $input->getOption('admin-password');
        if ((!is_string($password) || $password === '') && $input->isInteractive()) {
            $password = $io->askHidden('Admin password');
        }
        if (!is_string($password) || $password === '') {
            $io->error('Pass --admin-password to create a new Solo Baja admin in non-interactive mode.');

            return false;
        }

        $user = (new User())
            ->setEmail($email)
            ->setFullName('Solo Baja Administrator')
            ->setRoles(['ROLE_ADMIN'])
            ->setCompany($company);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $io->note(sprintf('Created admin user %s on Solo Baja.', $email));

        return true;
    }

    private function disableTenantFilter(): void
    {
        $filters = $this->entityManager->getFilters();
        if ($filters->has('company_filter') && $filters->isEnabled('company_filter')) {
            $filters->disable('company_filter');
        }
    }
}
