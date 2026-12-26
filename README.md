# SoftEvents

Application web de gestion d'événements, de projets et de tâches en groupe (PHP 8.3, Symfony 6.4 LTS, Doctrine, MariaDB).

![Tableau de bord](docs/img/tableau_de_bord.png)

## Fonctionnalités

- **Comptes** : inscription avec vérification de l'adresse, connexion, mot de passe oublié, changement de mot de passe.
- **Groupes** : création, invitation par e-mail, rôles administrateur et membre.
- **Projets** : responsable, tâches, avancement calculé.
- **Tâches** : attribution, échéance, statut, retard signalé, commentaires.
- **Événements** : personnels ou de groupe, catégories, pièce jointe PDF, invitations, réponses de présence.
- **Agenda** : calendrier mensuel, Google Agenda, Outlook, fichier `.ics`, flux d'abonnement personnel.
- **E-mails** : vérification, réinitialisation, invitations, modifications, attribution de tâche, rappels 24 h avant.
- **Administration** : activation des comptes et catégories.
- **Interface** : adaptée au mobile, thème clair ou sombre selon le système.

| Connexion | Événement |
|---|---|
| ![Connexion](docs/img/connexion.png) | ![Événement](docs/img/evenement.png) |
| **Calendrier** | **Mode sombre** |
| ![Calendrier](docs/img/calendrier.png) | ![Sombre](docs/img/mode_sombre.png) |

## Démarrage

Prérequis : Docker (sous Windows : Docker Desktop avec l'intégration WSL).

```bash
./demarrer.sh                     # construit et lance
./demarrer.sh admin vous@exemple.fr   # crée un administrateur (mot de passe demandé)
./demarrer.sh stop
```

- Application : http://localhost:8080
- Boîte mail de test : http://localhost:8025

Comptes de démonstration (mot de passe `Demo-SoftEvents-2026`) : `admin@demo.test`, `chef@demo.test`, `membre@demo.test`.
**En production**, lancer avec `DEMO_DATA=0`.

## Architecture

```mermaid
flowchart TB
    N[Navigateur : Twig + CSS] --> F[Pare-feu : connexion, limitation, en-têtes]
    F --> C[Contrôleurs et formulaires]
    C --> V[Voters : droits sur chaque objet]
    C --> S[Services : e-mails, iCalendar, listes filtrées, jetons]
    S --> D[(Doctrine / MariaDB)]
    C --> D
    S --> M[Serveur SMTP]
    P[Planificateur : rappels] --> S
```

```mermaid
erDiagram
    USER ||--o{ MEMBERSHIP : a
    TEAM ||--o{ MEMBERSHIP : contient
    TEAM ||--o{ PROJECT : porte
    TEAM ||--o{ EVENT : organise
    PROJECT ||--o{ TASK : contient
    PROJECT ||--o{ EVENT : planifie
    EVENT ||--o{ TASK : contient
    EVENT ||--o{ PARTICIPATION : invite
    USER ||--o{ PARTICIPATION : repond
    USER ||--o{ TASK : realise
    TASK ||--o{ COMMENT : recoit
    CATEGORY ||--o{ EVENT : classe
```

```
src/Controller      pages et actions       src/Security   droits (Access, Voters), UserChecker
src/Entity, Enum    modèle                 src/Service    e-mails, agenda, jetons, filtres
src/Form            saisie et validation   src/Command    admin, rappels, démo
tests/              tests de sécurité      docker/        conteneurs
```

## Sécurité

| Risque | Protection |
|---|---|
| Accès non connecté | tout est protégé, sauf connexion, inscription, mot de passe et flux d'agenda |
| Accès aux données d'un autre groupe | Voters sur chaque objet, listes filtrées en base, choix de formulaires limités |
| Vol de mot de passe | hachage automatique, 12 caractères minimum |
| Essais répétés | 5 tentatives par 15 minutes ; envois d'e-mails limités |
| CSRF | jeton sur les formulaires et actions POST, déconnexion comprise |
| Jetons e-mail | aléatoires, à durée limitée, seule l'empreinte est enregistrée |
| Énumération des comptes | réponse identique à l'inscription et à l'oubli du mot de passe |
| XSS, clickjacking | échappement Twig, CSP, `X-Frame-Options` |
| Fichiers | PDF vérifié, nom aléatoire, hors dossier public, téléchargement contrôlé |
| Secrets | aucun dans Git ; générés par `demarrer.sh` |

Droits : l'**administrateur de l'application** voit tout ; l'**administrateur de groupe** gère membres, projets et tâches ; le **responsable** gère son projet ; le **membre** consulte, crée des événements et projets, et change le statut de ses tâches. Un membre retiré perd ses accès.

## Tests

```bash
composer install && vendor/bin/phpunit    # base MariaDB requise (DATABASE_URL)
```
Ils couvrent l'inscription, la connexion, le mot de passe oublié, les droits, le CSRF, les invitations, l'agenda et les rappels. GitHub Actions les exécute à chaque envoi.

## Avant une mise en ligne
- HTTPS obligatoire (proxy inverse), `APP_URL` en `https://` ;
- vrai serveur SMTP (`MAILER_DSN`, `MAIL_FROM`) ;
- `DEMO_DATA=0`, sauvegardes de la base et des fichiers ;
- passer à Symfony 7.4 LTS.

L'abonnement Google ou Outlook au flux personnel exige une application accessible sur Internet ; en local, utiliser le fichier `.ics`.

## Auteur
Nidhal SFAXI
