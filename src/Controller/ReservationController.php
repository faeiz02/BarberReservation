<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Barber;
use App\Enum\ReservationStatus;
use App\Repository\BarberRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class ReservationController extends AbstractController
{
    #[Route('/barber/{id}/book', name: 'app_reservation_book', methods: ['GET', 'POST'])]
    public function book(
        Barber $barber,
        Request $request,
        EntityManagerInterface $entityManager,
        ReservationRepository $reservationRepository
    ): Response {
        /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();

        // Prevent barbers from booking themselves
        if ($barber->getUser() === $currentUser) {
            $this->addFlash('error', 'Vous ne pouvez pas réserver votre propre service.');
            return $this->redirectToRoute('app_barber_show', ['id' => $barber->getId()]);
        }

        if ($request->isMethod('POST')) {
            $service = $request->request->get('service');
            $dates = $request->request->get('dates', []);

            if (empty($dates) || !$service) {
                $this->addFlash('error', 'Veuillez sélectionner au moins une date/heure et un service.');
                return $this->redirectToRoute('app_barber_show', ['id' => $barber->getId()]);
            }

            $createdCount = 0;
            // Handle comma-separated dates
            $dateArray = is_array($dates) ? $dates : explode(',', $dates);
            
            foreach ($dateArray as $dateTimeStr) {
                $dateTimeStr = trim($dateTimeStr);
                if (empty($dateTimeStr)) continue;
                
                try {
                    $dateTime = new \DateTime($dateTimeStr);
                    
                    // Check if this time slot is already booked
                    $existingReservation = $reservationRepository->findOneBy([
                        'barber' => $barber,
                        'requestedTime' => $dateTime,
                        'status' => ReservationStatus::ACCEPTED,
                    ]);

                    if ($existingReservation) {
                        continue; // Skip this time slot
                    }

                    $reservation = new Reservation();
                    $reservation->setUser($currentUser);
                    $reservation->setBarber($barber);
                    $reservation->setRequestedTime($dateTime);
                    $reservation->setService($service);
                    $reservation->setStatus(ReservationStatus::PENDING);

                    $entityManager->persist($reservation);
                    $createdCount++;
                } catch (\Exception $e) {
                    // Skip invalid dates
                    continue;
                }
            }

            if ($createdCount > 0) {
                $entityManager->flush();
                $this->addFlash('success', "Votre demande de réservation pour {$createdCount} créneau(x) a été envoyée. Le barbier vous confirmera bientôt.");
                return $this->redirectToRoute('app_home');
            } else {
                $this->addFlash('error', 'Aucune réservation n\'a pu être créée. Les créneaux sélectionnés sont peut-être déjà réservés.');
            }
        }

        return $this->redirectToRoute('app_barber_show', ['id' => $barber->getId()]);
    }
}

