# CyberAcademy

CyberAcademy est une plateforme de formations développée avec **Symfony 8.1**, **PHP**, **Twig**, **Doctrine ORM**, **MySQL**, **Tailwind CSS** et **DaisyUI**.

## 1. Prérequis

Avant d'installer le projet, disposer de :

- PHP 8.4 ou supérieur
- Composer
- MySQL (WampServer recommandé sous Windows)
- Node.js et npm
- Git
- Symfony CLI (recommandé)

## 2. Installation du projet

**Cloner le dépôt :**

```bash
git clone https://github.com/Thomas-Oswald/CyberAcademy_Site.git
cd CyberAcademy_Site
```

**Installer les dépendances PHP et front-end :**

```bash
composer install
npm install
```

**Compiler Tailwind CSS et DaisyUI :**

```bash
php bin/console tailwind:build
```

## 3. Configuration de MySQL

Créer un fichier `.env.local` à la racine du projet et configurer la connexion MySQL :

```dotenv
DATABASE_URL="mysql://root:@127.0.0.1:3306/cyberacademy?charset=utf8mb4"
```

Adapter les identifiants MySQL selon la configuration locale.

**Créer la base de données :**

```bash
php bin/console doctrine:database:create
```

**Exécuter les migrations :**

```bash
php bin/console doctrine:migrations:migrate
```

**Ajouter les données de démonstration :**

```bash
php bin/console doctrine:fixtures:load
```

Attention : les fixtures remplacent les données existantes. Cette commande est à utiliser uniquement sur une base de démonstration vide.

## 4. Démarrer le projet

Avec Symfony CLI :

```bash
symfony server:start
```

Ouvrir ensuite l'adresse locale indiquée dans le terminal, généralement :

`http://127.0.0.1:8000`

## 5. Configuration des e-mails

Le formulaire de contact utilise **Symfony Mailer** et **Mailpit** pour intercepter les e-mails en développement.

Configuration SMTP :

```dotenv
MAILER_DSN=smtp://127.0.0.1:1025
MAILER_FROM=contact@cyberacademy.test
```

Sous Windows, démarrer Mailpit :

```powershell
.\bin\mailpit.exe
```

Consulter les messages envoyés sur :

`http://localhost:8025`

## 6. Comptes de démonstration

Ces identifiants sont destinés uniquement à l'environnement de développement et à la présentation scolaire.

| Rôle | Adresse e-mail | Mot de passe |
|---|---|---|
| **SUPER_ADMIN** | `thomas.oswald@example.test` | `Test1234!` |
| **ADMIN** | `john.doe@example.test` | `Test1234!` |
| **USER** | `jane.doe@example.test` | `TEST1234!` |

**Important :** les comptes SUPER_ADMIN et ADMIN sont créés par les fixtures. Le compte USER `jane.doe@example.test` doit être créé manuellement avec le mot de passe indiqué, car les fixtures génèrent des utilisateurs avec des adresses aléatoires.

### SUPER_ADMIN — Super administrateur

Dispose de tous les accès administratifs. Il peut gérer les formations, les actualités, les commentaires et les utilisateurs, ainsi que promouvoir ou rétrograder les administrateurs.

### ADMIN — Administrateur

Peut gérer les formations, les actualités et les commentaires. Il peut également consulter, créer, activer et désactiver les comptes autorisés, mais ne peut pas attribuer les rôles administrateur.

### USER — Utilisateur

Peut consulter les formations, publier un commentaire par formation et gérer son profil, sa photo ainsi que son mot de passe. Il ne peut pas accéder au panneau d'administration.
