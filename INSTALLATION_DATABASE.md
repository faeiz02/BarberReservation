# Installation de la Base de Données

## Nom de la base de données : `barberss`

### Étape 1 : Créer la base de données

Vous pouvez créer la base de données de deux façons :

#### Option A : Via MySQL en ligne de commande
```bash
mysql -u root -p
CREATE DATABASE barberss DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

#### Option B : Via le fichier SQL fourni
```bash
mysql -u root -p < database_complete.sql
```

### Étape 2 : Configurer le fichier .env

Assurez-vous que votre fichier `.env` contient la bonne configuration :

```env
DATABASE_URL="mysql://root:password@127.0.0.1:3306/barberss?serverVersion=8.0.33&charset=utf8mb4"
```

Remplacez :
- `root` par votre nom d'utilisateur MySQL
- `password` par votre mot de passe MySQL
- `3306` par le port MySQL si différent
- `8.0.33` par votre version MySQL

### Étape 3 : Exécuter les migrations (optionnel)

Si vous utilisez Doctrine Migrations :

```bash
php bin/console doctrine:migrations:migrate
```

### Étape 4 : Vérifier la connexion

```bash
php bin/console doctrine:schema:validate
```

## Structure des tables

- **user** : Utilisateurs du système
- **barber** : Profils des barbiers (avec photo)
- **reservation** : Réservations des clients
- **doctrine_migration_versions** : Suivi des migrations

## Notes importantes

- Le champ `photo` dans la table `barber` stocke le nom du fichier
- Les fichiers photos sont stockés dans `/public/uploads/barbers/`
- Assurez-vous que ce dossier existe et est accessible en écriture


