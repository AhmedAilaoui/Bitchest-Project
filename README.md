# BitChest Project

Plateforme de gestion de portefeuille de cryptomonnaies avec interface utilisateur et administration.

## Structure du Projet

- **Backend**: Laravel (PHP) - `Bitchest_Back/bitchest_backend/`
- **Frontend**: Vue.js - `Bitchest_Front/bitchest/`

## Technologies Utilisées

### Backend
- Laravel
- MySQL
- Sanctum (Authentification)
- Mail (Notifications)

### Frontend
- Vue.js
- Vue Router
- Axios

## Installation

### Backend
```bash
cd Bitchest_Back/bitchest_backend
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

### Frontend
```bash
cd Bitchest_Front/bitchest
npm install
npm run serve
```

## Fonctionnalités

- Authentification utilisateur
- Gestion de portefeuille crypto
- Achat/Vente de cryptomonnaies
- Tableau de bord utilisateur
- Interface d'administration
- Système de notifications
- Historique des transactions

## Auteur

Ahmed Ailaoui

