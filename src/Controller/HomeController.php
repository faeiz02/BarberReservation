<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Repository\BarberRepository;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/search', name: 'app_search', methods: ['GET'])]
    public function search(Request $request, BarberRepository $barberRepository): Response
    {
        // Les barbers ne peuvent pas faire de recherche
        if ($this->isGranted('ROLE_BARBER')) {
            $this->addFlash('error', 'Les barbers ne sont pas autorisés à effectuer des recherches.');
            return $this->redirectToRoute('app_barber_dashboard');
        }
        $query = $request->query->get('q');
        $location = $request->query->get('location');
        $dateStr = $request->query->get('date');
        $timeStr = $request->query->get('time');
        
        // Support for multiple dates/times with "any time" option
        $dates = [];
        
        // Le JavaScript crée un champ caché 'dates' avec une valeur séparée par des virgules
        // Format: "2026-01-09" ou "2026-01-09T10:00,2026-01-10T14:30"
        $datesStr = $request->query->get('dates');
        
        if ($datesStr && is_string($datesStr)) {
            // Séparer par virgules et nettoyer
            $dates = array_filter(array_map('trim', explode(',', $datesStr)));
        } else {
            // Fallback: essayer de récupérer dates[] et times[] comme tableaux
            $datesArray = $request->query->all('dates');
            $timesArray = $request->query->all('times');
            
            if (is_array($datesArray) && !empty($datesArray)) {
                foreach ($datesArray as $index => $date) {
                    if (!empty($date) && is_string($date)) {
                        $time = isset($timesArray[$index]) && is_string($timesArray[$index]) ? $timesArray[$index] : 'any';
                        if ($time === 'any') {
                            $dates[] = $date;
                        } else {
                            $dates[] = $date . 'T' . $time;
                        }
                    }
                }
            }
        }

        $dateTimes = [];
        $datesOnly = []; // Pour les dates avec "n'importe quelle heure"
        
        if ($dateStr && $timeStr) {
            // Single date/time (backward compatibility)
            try {
                $dateTimes[] = new \DateTime($dateStr . ' ' . $timeStr);
            } catch (\Exception $e) {
                // Invalid date format
            }
        } elseif (!empty($dates)) {
            // Multiple dates/times
            foreach ($dates as $dateTimeStr) {
                $dateTimeStr = trim($dateTimeStr);
                if (empty($dateTimeStr)) continue;
                
                // Vérifier si c'est juste une date (format YYYY-MM-DD) ou une date+heure (format YYYY-MM-DDTHH:mm)
                if (strpos($dateTimeStr, 'T') !== false) {
                    // C'est une date avec heure précise
                    try {
                        $dateTimes[] = new \DateTime($dateTimeStr);
                    } catch (\Exception $e) {
                        // Invalid date format
                    }
                } else {
                    // C'est juste une date (n'importe quelle heure)
                    try {
                        $datesOnly[] = new \DateTime($dateTimeStr);
                    } catch (\Exception $e) {
                        // Invalid date format
                    }
                }
            }
        }

        // Search for barbers available at any of the requested times
        $results = [];
        
        // Chercher pour les dates avec heures précises
        if (!empty($dateTimes)) {
            foreach ($dateTimes as $dateTime) {
                $barbers = $barberRepository->search($query, $location, $dateTime);
                foreach ($barbers as $barber) {
                    if (!in_array($barber, $results, true)) {
                        $results[] = $barber;
                    }
                }
            }
        }
        
        // Chercher pour les dates sans heure précise (n'importe quelle heure)
        if (!empty($datesOnly)) {
            foreach ($datesOnly as $date) {
                // Pour "n'importe quelle heure", on cherche les barbers disponibles à n'importe quel moment de la journée
                // On vérifie plusieurs créneaux de la journée (toutes les heures de 8h à 20h)
                for ($hour = 8; $hour < 20; $hour++) {
                    $checkDateTime = clone $date;
                    $checkDateTime->setTime($hour, 0);
                    $barbers = $barberRepository->search($query, $location, $checkDateTime);
                    foreach ($barbers as $barber) {
                        if (!in_array($barber, $results, true)) {
                            $results[] = $barber;
                        }
                    }
                }
            }
        }
        
        // Si aucune date n'est spécifiée, retourner tous les barbers correspondants
        if (empty($dateTimes) && empty($datesOnly)) {
            $results = $barberRepository->search($query, $location, null);
        }

        return $this->render('home/search_results.html.twig', [
            'results' => $results,
            'query' => $query,
            'location' => $location,
            'date' => $dateStr,
            'time' => $timeStr,
            'dates' => $dates,
        ]);
    }
}