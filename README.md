# BarberReservation (Fresha)

**BarberReservation** est une application web moderne de prise de rendez-vous pour salons de coiffure et barbiers. Développée avec le framework **Symfony 7.4**, elle offre une interface intuitive pour les clients et un tableau de bord complet pour les professionnels.

## 🚀 Fonctionnalités

### Pour les Clients
- **Inscription & Connexion** : Création de compte sécurisée.
- **Profil Utilisateur** : Gestion des informations personnelles.
- **Système de Réservation** : Prise de rendez-vous en ligne avec choix du barbier et du service.
- **Système de Coins** : Programme de fidélité intégré (Coins).
- **Historique** : Consultation des réservations passées et à venir.

### Pour les Barbiers
- **Tableau de Bord Dédié** : Vue d'ensemble des rendez-vous.
- **Gestion des Services** : Ajout et modification des prestations proposées.
- **Gestion des Indisponibilités** : Définition des créneaux où le barbier n'est pas disponible.
- **Profil Professionnel** : Personnalisation du profil avec photo.

## 🛠️ Technologies Utilisées
- **Backend** : PHP 8.2+ & Symfony 7.4
- **Base de données** : MySQL avec Doctrine ORM
- **Frontend** : Twig, Bootstrap 5.3 & CSS personnalisé
- **Migrations** : Doctrine Migrations

## 📋 Prérequis
Avant de commencer, assurez-vous d'avoir installé :
- PHP 8.2 ou supérieur
- Composer
- MySQL ou MariaDB
- Symfony CLI (recommandé)

## ⚙️ Installation

1. **Cloner le projet**
   ```bash
   git clone <url-du-depot>
   cd BarberReservation
   ```

2. **Installer les dépendances**
   ```bash
   composer install
   ```

3. **Configurer l'environnement**
   Copiez le fichier `.env` en `.env.local` et configurez votre base de données :
   ```bash
   cp .env .env.local
   ```
   Modifiez la ligne `DATABASE_URL` dans `.env.local` :
   ```env
   DATABASE_URL="mysql://db_user:db_password@127.0.0.1:3306/barberss?serverVersion=8.0.33&charset=utf8mb4"
   ```

4. **Initialiser la base de données**
   Référez-vous au fichier [INSTALLATION_DATABASE.md](./INSTALLATION_DATABASE.md) pour les instructions détaillées.
   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   ```

5. **Lancer le serveur**
   ```bash
   symfony serve:start

## 📂 Structure du Projet
- `src/Controller/` : Logique de contrôle de l'application.
- `src/Entity/` : Modèles de données (Barber, User, Reservation, etc.).
- `templates/` : Vues Twig pour le rendu HTML.
- `public/uploads/barbers/` : Stockage des photos de profil des barbiers.
- `migrations/` : Fichiers de migration de la base de données.

## 📸 Gestion des Images
Les photos des barbiers sont stockées dans le dossier `public/uploads/barbers/`. Assurez-vous que ce dossier possède les permissions d'écriture nécessaires.

## 📄 Licence
Ce projet est sous licence propriétaire. Voir le fichier `composer.json` pour plus de détails.

---
