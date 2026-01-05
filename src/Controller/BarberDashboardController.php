<?php

namespace App\Controller;

use App\Entity\Barber;
use App\Entity\Reservation;
use App\Entity\Unavailability;
use App\Enum\ReservationStatus;
use App\Repository\BarberRepository;
use App\Repository\ReservationRepository;
use App\Repository\UnavailabilityRepository;
use App\Form\BarberType;
use App\Form\UnavailabilityType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BARBER')]
class BarberDashboardController extends AbstractController
{
    // ---------------------------------------------
    // 1. Dashboard View (Fetches requests or redirects to creation) - Route: /barber/dashboard
    // ---------------------------------------------
    #[Route('/barber/dashboard', name: 'app_barber_dashboard')]
    public function dashboard(BarberRepository $barberRepository, ReservationRepository $reservationRepository, UnavailabilityRepository $unavailabilityRepository): Response
    {
        /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();

        // Check if a Barber profile exists for the current user
        $barber = $barberRepository->findOneBy(['user' => $currentUser]);

        if (!$barber) {
            $this->addFlash('warning', 'Please complete your barber profile setup to access the dashboard.');
            // CRITICAL: Redirect to the profile creation page
            return $this->redirectToRoute('app_barber_new'); 
        }

        // Fetch all PENDING reservation requests
        $pendingRequests = $reservationRepository->findBy([
            'barber' => $barber,
            'status' => ReservationStatus::PENDING,
        ], ['requestedTime' => 'ASC']);

        // Fetch all reservations for the calendar
        $allReservations = $reservationRepository->findBy(
            ['barber' => $barber],
            ['requestedTime' => 'ASC']
        );

        // Calculate statistics for today
        $today = new \DateTime('today');
        $todayEnd = new \DateTime('tomorrow');
        $todayCount = 0;
        foreach ($allReservations as $reservation) {
            $reservationDate = $reservation->getRequestedTime();
            // Convert to DateTime for comparison if needed
            if ($reservationDate instanceof \DateTimeImmutable) {
                $reservationDate = \DateTime::createFromImmutable($reservationDate);
            }
            if ($reservationDate >= $today && $reservationDate < $todayEnd) {
                $todayCount++;
            }
        }

        // Fetch all unavailabilities for the calendar
        $unavailabilities = $unavailabilityRepository->findBy(
            ['barber' => $barber],
            ['startTime' => 'ASC']
        );

        return $this->render('barber/dashboard.html.twig', [
            'barber' => $barber,
            'pendingRequests' => $pendingRequests,
            'allReservations' => $allReservations,
            'todayCount' => $todayCount,
            'unavailabilities' => $unavailabilities,
        ]);
    }

    // ---------------------------------------------
    // 2. Barber Profile Creation - Route: /barber/new
    // ---------------------------------------------
    #[Route('/barber/new', name: 'app_barber_new')]
    public function newBarber(Request $request, EntityManagerInterface $entityManager, BarberRepository $barberRepository): Response
    {
        /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();

        // Check if the profile already exists
        if ($barberRepository->findOneBy(['user' => $currentUser])) {
            $this->addFlash('info', 'Your barber profile already exists.');
            return $this->redirectToRoute('app_barber_dashboard');
        }

        $barber = new Barber();
        $form = $this->createForm(BarberType::class, $barber);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Handle photo upload
            $photoFile = $form->get('photo')->getData();
            if ($photoFile) {
                $newFilename = uniqid().'.'.$photoFile->guessExtension();
                $photoFile->move(
                    $this->getParameter('kernel.project_dir').'/public/uploads/barbers',
                    $newFilename
                );
                $barber->setPhoto($newFilename);
            }

            // Link the new Barber profile to the currently logged-in User
            $barber->setUser($currentUser);

            $entityManager->persist($barber);
            $entityManager->flush();

            $this->addFlash('success', 'Votre profil barbier a été créé avec succès !');
            return $this->redirectToRoute('app_barber_dashboard');
        }

        return $this->render('barber/new.html.twig', [
            'barberForm' => $form->createView(),
        ]);
    }

    // ---------------------------------------------
    // 3. Barber Profile Edit - Route: /barber/edit
    // ---------------------------------------------
    #[Route('/barber/edit', name: 'app_barber_edit', methods: ['GET', 'POST'])]
    public function editBarber(Request $request, EntityManagerInterface $entityManager, BarberRepository $barberRepository): Response
    {
        /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();

        // Get the barber profile for the current user
        $barber = $barberRepository->findOneBy(['user' => $currentUser]);

        if (!$barber) {
            $this->addFlash('warning', 'Votre profil barbier n\'existe pas. Veuillez d\'abord créer votre profil.');
            return $this->redirectToRoute('app_barber_new');
        }

        $form = $this->createForm(BarberType::class, $barber, ['is_edit' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Handle photo upload if a new photo is provided
            $photoFile = $form->get('photo')->getData();
            if ($photoFile) {
                // Delete old photo if exists
                if ($barber->getPhoto()) {
                    $oldPhotoPath = $this->getParameter('kernel.project_dir').'/public/uploads/barbers/'.$barber->getPhoto();
                    if (file_exists($oldPhotoPath)) {
                        unlink($oldPhotoPath);
                    }
                }
                
                $newFilename = uniqid().'.'.$photoFile->guessExtension();
                $photoFile->move(
                    $this->getParameter('kernel.project_dir').'/public/uploads/barbers',
                    $newFilename
                );
                $barber->setPhoto($newFilename);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Votre profil barbier a été mis à jour avec succès !');
            return $this->redirectToRoute('app_barber_dashboard');
        }

        return $this->render('barber/edit.html.twig', [
            'barber' => $barber,
            'form' => $form->createView(),
        ]);
    }

    // ---------------------------------------------
    // 4. Status Update Action - Route: /barber/reservation/{id}/{status}
    // ---------------------------------------------
    #[Route('/barber/reservation/{id}/{status}', name: 'app_reservation_status', methods: ['POST'])]
    public function updateReservationStatus(
        Request $request,
        Reservation $reservation, 
        string $status,
        EntityManagerInterface $entityManager
    ): Response
    {
        if (!$this->isCsrfTokenValid('update_status' . $reservation->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('app_barber_dashboard');
        }

        /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();
        
        // Security check: Ensure the logged-in barber owns this reservation's barber profile
        $barber = $reservation->getBarber();
        if ($barber === null || $barber->getUser() !== $currentUser) {
             $this->addFlash('error', 'Vous n\'avez pas la permission de modifier cette réservation.');
             return $this->redirectToRoute('app_barber_dashboard');
        }

        // Validate the status change
        $newStatus = ReservationStatus::tryFrom($status);
        if (!$newStatus || !in_array($newStatus, [ReservationStatus::ACCEPTED, ReservationStatus::REJECTED])) {
            $this->addFlash('error', 'Statut invalide fourni.');
            return $this->redirectToRoute('app_barber_dashboard');
        }
        
        // Coin Logic
        $prices = [
            'Coupe de cheveux classique' => 25,
            'Taille de barbe premium' => 15,
            'Formule Complète (Coupe + Barbe)' => 35,
        ];
        $servicePrice = $prices[$reservation->getService()] ?? 0;
        $oldStatus = $reservation->getStatus();

        // 1. Accepting
        if ($newStatus === ReservationStatus::ACCEPTED) {
            if ($oldStatus !== ReservationStatus::ACCEPTED) {
                $currentUser->addCoins($servicePrice);
                $entityManager->persist($currentUser);
            }
        }

        // 2. Rejecting
        if ($newStatus === ReservationStatus::REJECTED) {
            if ($oldStatus !== ReservationStatus::REJECTED) {
                // Refund Client
                $clientUser = $reservation->getUser();
                if ($clientUser) {
                    $clientUser->addCoins($servicePrice);
                    $entityManager->persist($clientUser);
                }

                // If it was accepted before, barber loses the coins
                if ($oldStatus === ReservationStatus::ACCEPTED) {
                    $currentUser->removeCoins($servicePrice);
                    $entityManager->persist($currentUser);
                }
            }
        }

        // Update and save
        $reservation->setStatus($newStatus);
        $entityManager->flush();

        $this->addFlash('success', 'La réservation a été ' . $newStatus->getLabel() . ' !');
        
        return $this->redirectToRoute('app_barber_dashboard');
    }

    // ---------------------------------------------
    // 5. Create Unavailability - Route: /barber/unavailability/new
    // ---------------------------------------------
    #[Route('/barber/unavailability/new', name: 'app_unavailability_new', methods: ['GET', 'POST'])]
    public function newUnavailability(Request $request, EntityManagerInterface $entityManager, BarberRepository $barberRepository): Response
    {
        /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();

        // Get the barber profile for the current user
        $barber = $barberRepository->findOneBy(['user' => $currentUser]);

        if (!$barber) {
            $this->addFlash('warning', 'Votre profil barbier n\'existe pas. Veuillez d\'abord créer votre profil.');
            return $this->redirectToRoute('app_barber_new');
        }

        $unavailability = new Unavailability();
        $form = $this->createForm(UnavailabilityType::class, $unavailability);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $unavailability->setBarber($barber);
            $entityManager->persist($unavailability);
            $entityManager->flush();

            $this->addFlash('success', 'Votre période d\'indisponibilité a été enregistrée avec succès !');
            return $this->redirectToRoute('app_barber_dashboard');
        }

        return $this->render('barber/unavailability_new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // ---------------------------------------------
    // 6. Delete Unavailability - Route: /barber/unavailability/{id}/delete
    // ---------------------------------------------
    #[Route('/barber/unavailability/{id}/delete', name: 'app_unavailability_delete', methods: ['POST'])]
    public function deleteUnavailability(
        Request $request,
        Unavailability $unavailability,
        EntityManagerInterface $entityManager
    ): Response {
        /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();

        // Security check: Ensure the logged-in barber owns this unavailability
        $barber = $unavailability->getBarber();
        if ($barber === null || $barber->getUser() !== $currentUser) {
            $this->addFlash('error', 'Vous n\'avez pas la permission de supprimer cette indisponibilité.');
            return $this->redirectToRoute('app_barber_dashboard');
        }

        if (!$this->isCsrfTokenValid('delete_unavailability' . $unavailability->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('app_barber_dashboard');
        }

        $entityManager->remove($unavailability);
        $entityManager->flush();

        $this->addFlash('success', 'L\'indisponibilité a été supprimée avec succès !');
        return $this->redirectToRoute('app_barber_dashboard');
    }
}