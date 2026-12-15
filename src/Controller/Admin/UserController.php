<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\User;
use App\Enum\Roles;
use App\Form\Model\UserAdminModel;
use App\Form\UserAdminType;
use App\Form\UserRestoreType;
use App\Service\UserManager;
use App\Service\UserRestoreService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class UserController extends AbstractController
{
    use DomainFilterTrait;

    /** Session key for a recovery token created by an admin, shown once on the user page. */
    private const string SESSION_NEW_TOKEN_KEY = 'admin_new_recovery_token';

    public function __construct(
        private readonly UserManager $manager,
        private readonly UserRestoreService $restoreService,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('/admin/users/', name: 'admin_user_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $search = $request->query->getString('search', '');
        $deleted = $request->query->getString('deleted', 'active');
        $role = $request->query->getString('role', '');
        $mailCrypt = $request->query->getString('mailCrypt', '');
        $twofactor = $request->query->getString('twofactor', '');
        [$domain, $domainId, $selectedDomainName] = $this->resolveDomainFilter($request, $this->em);

        return $this->render('Admin/User/index.html.twig', [
            'pagination' => $this->manager->findPaginated($request->query->getInt('page', 1), $search, $domain, $deleted, $role, $mailCrypt, $twofactor),
            'search' => $search,
            'deleted' => $deleted,
            'role' => $role,
            'mailCrypt' => $mailCrypt,
            'twofactor' => $twofactor,
            'all_roles' => Roles::getAll(),
            'selectedDomain' => $domainId,
            'selectedDomainName' => $selectedDomainName,
        ]);
    }

    #[Route('/admin/users/create', name: 'admin_user_create', methods: ['GET'])]
    public function create(): Response
    {
        $model = new UserAdminModel();
        $model->setRoles([Roles::USER]);
        $model->setPasswordChangeRequired(true);

        $form = $this->createForm(UserAdminType::class, $model, [
            'action' => $this->generateUrl('admin_user_create_post'),
            'method' => 'POST',
        ]);

        return $this->render('Admin/User/form.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/admin/users/create', name: 'admin_user_create_post', methods: ['POST'])]
    public function createSubmit(Request $request): Response
    {
        $model = new UserAdminModel();
        $model->setRoles([Roles::USER]);
        $model->setPasswordChangeRequired(true);

        $form = $this->createForm(UserAdminType::class, $model, [
            'validation_groups' => ['Default', 'create'],
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->denyAccessUnlessGranted('create', $model);

            $this->manager->create($model);
            $this->addFlash('success', 'admin.user.create.success');

            return $this->redirectToRoute('admin_user_index');
        }

        return $this->render('Admin/User/form.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/admin/users/edit/{id}', name: 'admin_user_edit', methods: ['GET'])]
    public function edit(#[MapEntity] User $user): Response
    {
        if ($user->isDeleted()) {
            throw $this->createNotFoundException();
        }

        $this->denyAccessUnlessGranted('edit', $user);

        $model = UserAdminModel::fromUser($user);

        $form = $this->createForm(UserAdminType::class, $model, [
            'action' => $this->generateUrl('admin_user_edit_post', ['id' => $user->getId()]),
            'method' => 'POST',
            'is_edit' => true,
            'has_mail_crypt' => $user->hasMailCryptSecretBox(),
            'totp_enabled' => $user->isTwofactorEnabled(),
        ]);

        return $this->render('Admin/User/form.html.twig', [
            'form' => $form,
            'user' => $user,
        ]);
    }

    #[Route('/admin/users/edit/{id}', name: 'admin_user_edit_post', methods: ['POST'])]
    public function editSubmit(#[MapEntity] User $user, Request $request): Response
    {
        if ($user->isDeleted()) {
            throw $this->createNotFoundException();
        }

        $this->denyAccessUnlessGranted('edit', $user);

        $model = new UserAdminModel();
        $form = $this->createForm(UserAdminType::class, $model, [
            'is_edit' => true,
            'has_mail_crypt' => $user->hasMailCryptSecretBox(),
            'totp_enabled' => $user->isTwofactorEnabled(),
            'validation_groups' => ['Default', 'edit'],
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Re-authorize: check submitted roles against the existing user's domain
            $model->setEmail($user->getEmail());
            $this->denyAccessUnlessGranted('edit', $model);

            $recoveryToken = $this->manager->update($user, $model);
            $this->addFlash('success', 'admin.user.edit.success');

            if (null !== $recoveryToken) {
                return $this->redirectToNewRecoveryToken($request, $user, $recoveryToken);
            }

            return $this->redirectToRoute('admin_user_index');
        }

        return $this->render('Admin/User/form.html.twig', [
            'form' => $form,
            'user' => $user,
        ]);
    }

    #[Route('/admin/users/{id}', name: 'admin_user_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(#[MapEntity] User $user, Request $request): Response
    {
        $this->denyAccessUnlessGranted('view', $user);

        return $this->render('Admin/User/show.html.twig', [
            'user' => $user,
            'stats' => $this->manager->getUserStats($user),
            'recovery_token' => $this->takeNewRecoveryToken($request, $user),
        ]);
    }

    #[Route('/admin/users/restore/{id}', name: 'admin_user_restore', methods: ['GET'])]
    public function restore(#[MapEntity] User $user): Response
    {
        if (!$user->isDeleted()) {
            throw $this->createNotFoundException();
        }

        $this->denyAccessUnlessGranted('edit', $user);

        $form = $this->createForm(UserRestoreType::class, null, [
            'action' => $this->generateUrl('admin_user_restore_post', ['id' => $user->getId()]),
            'method' => 'POST',
        ]);

        return $this->render('Admin/User/restore.html.twig', [
            'form' => $form,
            'user' => $user,
        ]);
    }

    #[Route('/admin/users/restore/{id}', name: 'admin_user_restore_post', methods: ['POST'])]
    public function restoreSubmit(#[MapEntity] User $user, Request $request): Response
    {
        if (!$user->isDeleted()) {
            throw $this->createNotFoundException();
        }

        $this->denyAccessUnlessGranted('edit', $user);

        $form = $this->createForm(UserRestoreType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $recoveryToken = $this->restoreService->restoreUser($user, $form->get('plainPassword')->getData());
            $this->addFlash('success', 'admin.user.restore.success');

            if (null !== $recoveryToken) {
                return $this->redirectToNewRecoveryToken($request, $user, $recoveryToken);
            }

            return $this->redirectToRoute('admin_user_show', ['id' => $user->getId()]);
        }

        return $this->render('Admin/User/restore.html.twig', [
            'form' => $form,
            'user' => $user,
        ]);
    }

    #[Route('/admin/users/delete/{id}', name: 'admin_user_delete', methods: ['POST'])]
    public function delete(#[MapEntity] User $user, Request $request): RedirectResponse
    {
        if ($user->isDeleted()) {
            return $this->redirectToRoute('admin_user_index');
        }

        if (!$this->isCsrfTokenValid('delete_user_'.$user->getId(), $request->request->get('_token'))) {
            return $this->redirectToRoute('admin_user_index');
        }

        $this->denyAccessUnlessGranted('delete', $user);

        $this->manager->delete($user);
        $this->addFlash('success', 'admin.user.delete.success');

        return $this->redirectToRoute('admin_user_index');
    }

    /**
     * Keeps a new recovery token in the session (out of URLs and flash messages)
     * and redirects to the user page, which shows it once.
     */
    private function redirectToNewRecoveryToken(Request $request, User $user, string $recoveryToken): RedirectResponse
    {
        $request->getSession()->set(self::SESSION_NEW_TOKEN_KEY, [
            'user' => $user->getId(),
            'token' => $recoveryToken,
        ]);

        return $this->redirectToRoute('admin_user_show', ['id' => $user->getId()]);
    }

    private function takeNewRecoveryToken(Request $request, User $user): ?string
    {
        $session = $request->getSession();
        $data = $session->get(self::SESSION_NEW_TOKEN_KEY);

        if (!is_array($data) || ($data['user'] ?? null) !== $user->getId() || !is_string($data['token'] ?? null)) {
            return null;
        }

        $session->remove(self::SESSION_NEW_TOKEN_KEY);

        return $data['token'];
    }
}
