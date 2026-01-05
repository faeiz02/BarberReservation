<?php

namespace App\Controller;

use App\Entity\Barber;
use App\Enum\ReservationStatus;
use App\Form\BarberType;
use App\Repository\BarberRepository;
use App\Repository\ReservationRepository;
use App\Repository\UnavailabilityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/barber')]
final class BarberController extends AbstractController
{
    // List all barbers
    #[Route(name: 'app_barber_index', methods: ['GET'])]
    public function index(Request $request, BarberRepository $barberRepository): Response
    {
        $page = $request->query->getInt('page', 1);
        $limit = 10;
        $barbers = $barberRepository->findBy([], null, $limit, ($page - 1) * $limit);
        $totalBarbers = $barberRepository->count([]);
        $totalPages = ceil($totalBarbers / $limit);

        return $this->render('barber/index.html.twig', [
            'barbers' => $barbers,
            'currentPage' => $page,
            'totalPages' => $totalPages,
        ]);
    }

    // Show a single barber
    #[Route('/{id}', name: 'app_barber_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(?Barber $barber, ReservationRepository $reservationRepo, UnavailabilityRepository $unavailabilityRepo): Response
    {
        if (!$barber) {
            throw $this->createNotFoundException('Barber not found.');
        }

        // 1. Fetch future reservations (Accepted)
        // We only care about Accepted ones usually, but maybe Pending too? 
        // If Pending blocks the slot, include them. Let's include Accepted.
        // User request: "l'heur reservé ne peux pas etre afficher". Usually implies confirmed.
        // But to prevent double booking, we should probably block Pending too if they block the slot?
        // Let's stick to ACCEPTED + PENDING to be safe against double booking clashes.
        $reservations = $reservationRepo->createQueryBuilder('r')
            ->where('r.barber = :barber')
            ->andWhere('r.status IN (:statuses)')
            ->andWhere('r.requestedTime >= :now')
            ->setParameter('barber', $barber)
            ->setParameter('statuses', [ReservationStatus::ACCEPTED, ReservationStatus::PENDING])
            ->setParameter('now', new \DateTimeImmutable('today')) // Optimisation: fetching from today
            ->getQuery()
            ->getResult();

        // 2. Fetch future unavailabilities
        $unavailabilities = $unavailabilityRepo->createQueryBuilder('u')
            ->where('u.barber = :barber')
            ->andWhere('u.endTime >= :now')
            ->setParameter('barber', $barber)
            ->setParameter('now', new \DateTime('today'))
            ->getQuery()
            ->getResult();

        $occupiedRanges = [];

        foreach ($reservations as $res) {
            /** @var \App\Entity\Reservation $res */
            $start = $res->getRequestedTime();
            // Assuming 1 hour slot for reservations as seen in dashboard logic
            $end = $start->modify('+1 hour'); 
            
            $occupiedRanges[] = [
                'start' => $start->format('Y-m-d\TH:i:s'),
                'end' => $end->format('Y-m-d\TH:i:s'),
            ];
        }

        foreach ($unavailabilities as $unavail) {
            /** @var \App\Entity\Unavailability $unavail */
            $occupiedRanges[] = [
                'start' => $unavail->getStartTime()->format('Y-m-d\TH:i:s'),
                'end' => $unavail->getEndTime()->format('Y-m-d\TH:i:s'),
            ];
        }

        return $this->render('barber/show.html.twig', [
            'barber' => $barber,
            'occupiedRanges' => $occupiedRanges,
        ]);
    }

    // Edit a barber (by ID - for admin purposes)
    #[Route('/{id}/edit', name: 'app_barber_edit_by_id', methods: ['GET', 'POST'])]
    public function edit(Request $request, ?Barber $barber, EntityManagerInterface $entityManager): Response
    {
        if (!$barber) {
            throw $this->createNotFoundException('Barber not found.');
        }

        $this->denyAccessUnlessGranted('BARBER_EDIT', $barber);

        $form = $this->createForm(BarberType::class, $barber);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Barber updated successfully.');

            return $this->redirectToRoute('app_barber_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('barber/edit.html.twig', [
            'barber' => $barber,
            'form' => $form,
        ]);
    }

    // Delete a barber
    #[Route('/{id}', name: 'app_barber_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, ?Barber $barber, EntityManagerInterface $entityManager): Response
    {
        if (!$barber) {
            throw $this->createNotFoundException('Barber not found.');
        }

        $this->denyAccessUnlessGranted('BARBER_DELETE', $barber);

        $token = $request->request->get('_token');
        if ($this->isCsrfTokenValid('delete'.$barber->getId(), $token)) {
            $entityManager->remove($barber);
            $entityManager->flush();

            $this->addFlash('success', 'Barber deleted successfully.');
        } else {
            $this->addFlash('error', 'Invalid CSRF token.');
        }

        return $this->redirectToRoute('app_barber_index', [], Response::HTTP_SEE_OTHER);
    }
}
