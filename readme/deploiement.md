# Déploiement

| Événement | Workflow | Cible |
| --- | --- | --- |
| push sur `develop` | `deploy-preprod.yml` | `~/preprod-codecookie` |
| push d'un tag `x.y.z` | `deploy-prod.yml` | `~/prod-codecookie` |

Rien ne part si la CI (`ci.yml`) ou CodeQL échoue. Le tag doit être la version de
`composer.json` et pointer sur un commit de `main`.

```
<remote_path>/
├── shared/       jamais écrasé : .env, .htaccess, .htpasswd, uploads/, cache/, plugins/
├── website/      release, DocumentRoot du domaine
├── composer.json release, le pied de page y lit la version
├── wp-cli.yml    release
└── old_release/  release précédente
```

`shared/.htaccess` est créé au premier déploiement depuis le fichier versionné.
Ensuite c'est lui qui est servi : une divergence est signalée dans le journal, et
se reporte à la main.

## Secrets GitHub

| Nom | Où | Rôle |
| --- | --- | --- |
| `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_KEY` (sans passphrase) | dépôt | connexion SSH |
| `COMPOSER_AUTH` | dépôt | lecture des modules privés `rapkalin-*` |
| `YOJIMO_TOKEN` | **environnement** `preprod` / `production` | veille des dépendances, facultatif |
| `YOJIMO_URL` | variable de dépôt | adresse de Yojimo, facultatif |

Un `YOJIMO_TOKEN` posé au niveau du dépôt ferait écrire la préprod et la
production dans la même fiche.

## `shared/.env`

Partir de `.env.example`. À changer :

- `WP_ENV='production'` (ou `'staging'`), `WP_HOME='https://…'` ;
- `DATABASE_*` : base IONOS ;
- les huit clés et sels, uniques par environnement (https://roots.io/salts.html) ;
- `PAGE_CACHE='true'` ;
- `LOGIN_SLUG` : adresse de connexion secrète, différente par environnement ;
- `MAIL_FROM` : une vraie adresse du domaine, dans tous les cas ;
- `SMTP_HOST=''` pour régler l'envoi dans *Réglages → Email*, sinon le bloc
  `SMTP_*` complet. **Ne pas laisser `mailpit`** ;
- `DISABLE_WP_CRON='true'`, avec la tâche planifiée ci-dessous.

## Tâches planifiées

`.htaccess` refuse `wp-cron.php` depuis un navigateur : c'est le cron du serveur
qui le lance. `crontab -e`, puis ajouter à la fin, sur **une seule ligne** :

```
*/15 * * * * /usr/bin/php8.5-cli /kunden/homepages/27/d471972429/htdocs/prod-codecookie/website/wordpress-core/wp-cron.php >/dev/null 2>&1
```

Contrôler ensuite que plus aucune tâche n'est en retard :

```
cd ~/prod-codecookie
export uiwpcli_PHP_FLAVOR=php8.5
wp cron event list
```

Retirer les blocs Docker et `PROD_*`, propres au poste de dev.

## Première mise en ligne

`~/prod-codecookie` a servi à l'ancien site : on repart d'un dossier neuf. Le
workflow refuse de toute façon un dossier qui contient d'anciens fichiers.

1. Regarder ce qui est en place :

   ```
   ls -la ~/prod-codecookie ~/prod-codecookie/shared ~/prod-codecookie/website/app
   ```

2. Mettre l'ancien site de côté, sans rien supprimer :

   ```
   cd ~
   mv prod-codecookie avant-codecookie
   mkdir -p prod-codecookie/shared/plugins
   cp -a avant-codecookie/shared/uploads prod-codecookie/shared/
   ```

   Si `uploads` était un vrai dossier, copier `avant-codecookie/website/app/uploads`.
   Compléter avec les médias locaux.
3. Déposer ACF Pro dans `shared/plugins/advanced-custom-fields-pro/` et écrire un
   `shared/.env` **neuf** (aucun `generateme` ni `localhost` restant), puis `chmod 600 ~/prod-codecookie/shared/.env`.
4. Importer l'export de la base locale migrée (`exports/`, hors Git) dans une base IONOS **neuve** : l'ancienne active
   le thème `vilva`, qui n'est plus livré (page blanche en 200).
5. IONOS : PHP 8.5 pour le domaine, DocumentRoot sur `prod-codecookie/website`.
6. Pousser le tag, puis sur le serveur :

   ```
   cd ~/prod-codecookie
   export uiwpcli_PHP_FLAVOR=php8.5
   wp search-replace http://localhost:8030 https://codecookie.rapkalin.fr --skip-columns=guid
   wp rapkalin-cache flush
   ```

7. Contrôler : `/.env` répond 403, `/` répond 200 sans boucle de redirection.

   ```
   curl -sI https://codecookie.rapkalin.fr/.env
   curl -sI https://codecookie.rapkalin.fr/
   ```

## Revenir en arrière

⚠️ Pas au tout premier déploiement : `old_release` est vide et ces commandes
laisseraient le site sans dossier. Remettre alors `avant-codecookie` en place, avec
son ancienne base et son ancienne version de PHP.

`old_release` contient la dernière release entièrement déployée sans erreur, sauf
si le tout premier déploiement a échoué : c'est alors la même version.

```
cd ~/prod-codecookie
rm -rf website_ko
mv website website_ko
cp -a old_release/website website
cp old_release/composer.json old_release/wp-cli.yml .
export uiwpcli_PHP_FLAVOR=php8.5
wp rapkalin-cache flush
```

Supprimer `website_ko` avant le déploiement suivant, qui le refuserait. La base
n'est pas restaurée : l'exporter avant chaque montée de version du cœur.

## En-têtes de sécurité

Ceux des pages sont dans `website/wp-config.php`, ceux des fichiers statiques dans
`website/.htaccess` : IONOS n'applique pas `Header` aux réponses de PHP. La CSP est **bloquante pour les visiteurs**, et
en Report-Only sur la page de connexion et pour les comptes connectés. Elle porte l'empreinte des trois scripts
inline : une mise à jour de WordPress ou d'Akismet, ou une modification de
`inc/scheme.php`, peut obliger à la recalculer (la console donne la nouvelle).

## Pages d'erreur

`website/app/php-error.php` (erreur PHP fatale) et `website/app/db-error.php` (base
injoignable) sont des fichiers que WordPress charge de lui-même. Ils sont versionnés
et partent avec le reste du code.

- WordPress peut être à moitié chargé : n'y appeler aucune de ses fonctions.
- L'éditeur reçoit du JSON ; en ligne de commande, WP-CLI affiche l'erreur lui-même.
